<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Enums\StatusMonev;
use App\Filament\Resources\KegiatanStatistikResource;
use App\Filament\Resources\MetadataResource;
use App\Filament\Resources\PembinaanResource\RelationManagers\PresensiRelationManager;
use App\Filament\Resources\RomantikResource;
use App\Imports\KegiatanStatistikImport;
use App\Imports\KehadiranPembinaanImport;
use App\Livewire\MonevCalendar;
use App\Models\ActivityLog;
use App\Models\Dinas;
use App\Models\KegiatanPendampingan;
use App\Models\KegiatanStatistik;
use App\Models\MateriPembinaan;
use App\Models\Monev;
use App\Models\Pembinaan;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Collection;
use Livewire\Livewire;
use Tests\TestCase;

class Audit23PointsTest extends TestCase
{
    use DatabaseTransactions;

    public function test_point_1_and_7_pembinaan_relation_and_absensi_import(): void
    {
        $reflection = new \ReflectionClass(PresensiRelationManager::class);
        $prop = $reflection->getProperty('relationship');
        $prop->setAccessible(true);
        $this->assertSame('kehadiranPembinaan', $prop->getValue());

        $dinasSosial = Dinas::firstOrCreate(
            ['instansi_code' => '11000'],
            ['nama' => 'Dinas Sosial', 'singkatan' => 'DS']
        );
        $dinasKesehatan = Dinas::firstOrCreate(
            ['instansi_code' => '10200'],
            ['nama' => 'Dinas Kesehatan', 'singkatan' => 'DK']
        );

        $pembinaan = Pembinaan::create([
            'judul' => 'Sosialisasi Statistik Sektoral',
            'tanggal' => '2026-05-10',
        ]);

        $importer = new KehadiranPembinaanImport($pembinaan);
        $importer->collection(new Collection([
            ['nama_dinas', 'hadir'],
            ['Dinas Sosial', 'ya'],
            ['10200', 'tidak'],
        ]));

        $this->assertDatabaseHas('kehadiran_pembinaan', [
            'id_pembinaan' => $pembinaan->id,
            'id_dinas' => $dinasSosial->id,
            'hadir' => 1,
        ]);
        $this->assertDatabaseHas('kehadiran_pembinaan', [
            'id_pembinaan' => $pembinaan->id,
            'id_dinas' => $dinasKesehatan->id,
            'hadir' => 0,
        ]);
    }

    public function test_point_2_dinas_auto_generates_slug(): void
    {
        $dinasBaru = Dinas::create([
            'nama' => 'Dinas Pengujian Otomatis',
            'singkatan' => 'DPO',
            'instansi_code' => '99901',
        ]);
        $this->assertSame('dpo-99901', $dinasBaru->slug);
    }

    public function test_point_3_and_11_auto_create_romantik_metadata_and_public_metadata_page(): void
    {
        $dinas = Dinas::firstOrCreate(
            ['instansi_code' => '10200'],
            ['nama' => 'Dinas Kesehatan', 'singkatan' => 'DK']
        );

        $kegiatan = KegiatanStatistik::create([
            'id_dinas' => $dinas->id,
            'nama' => 'Survei Kesehatan Daerah 2026',
            'jenis' => 'survei',
            'tahun' => 2026,
        ]);

        $this->assertNotNull($kegiatan->romantik);
        $this->assertNotNull($kegiatan->romantik->metadata);
        $this->assertSame('kegiatan', $kegiatan->romantik->metadata->jenis);

        $response = $this->get('/metadata?tahun=2026');
        $response->assertStatus(200);
        $response->assertSee('Dinas Kesehatan');
        $response->assertSee('Survei Kesehatan Daerah 2026');
    }

    public function test_point_4_and_5_monev_status_cast_export_and_calendar_counts(): void
    {
        $dinas = Dinas::firstOrCreate(
            ['instansi_code' => '10100'],
            ['nama' => 'Dinas Pendidikan, Kepemudaan dan Olahraga', 'singkatan' => 'DPKDO']
        );

        $k1 = KegiatanStatistik::create([
            'id_dinas' => $dinas->id,
            'nama' => 'Pendataan Sekolah 2027',
            'jenis' => 'pendataan_lengkap',
            'tahun' => 2027,
        ]);
        $k2 = KegiatanStatistik::create([
            'id_dinas' => $dinas->id,
            'nama' => 'Survei Guru 2027',
            'jenis' => 'survei',
            'tahun' => 2027,
        ]);

        Monev::create([
            'id_kegiatan' => $k1->id,
            'tahun' => 2027,
            'bulan' => 3,
            'status' => StatusMonev::TEPAT_WAKTU->value,
        ]);
        Monev::create([
            'id_kegiatan' => $k2->id,
            'tahun' => 2027,
            'bulan' => 4,
            'status' => StatusMonev::TERLAMBAT->value,
        ]);

        Livewire::test(MonevCalendar::class, ['tahunAwal' => 2027])
            ->assertViewHas('monevTepatWaktu', 1)
            ->assertViewHas('monevTerlambat', 1)
            ->assertSee('Dinas Pendidikan, Kepemudaan dan Olahraga');

        $excelHtml = view('exports.monev_excel', [
            'monevItems' => Monev::with(['kegiatanStatistik.dinas', 'kegiatanStatistik.romantik.metadata'])->where('tahun', 2027)->get(),
            'tahun' => 2027,
        ])->render();
        $this->assertStringContainsString('Tepat Waktu', $excelHtml);
        $this->assertStringContainsString('Terlambat', $excelHtml);
    }

    public function test_point_6_activity_log_uses_id_user_foreign_key(): void
    {
        $user = User::firstOrCreate(
            ['email' => 'admin-audit-test@bantulkab.go.id'],
            [
                'nama' => 'Admin BPS Test',
                'password' => 'Secret123!',
                'role' => Role::ADMIN_BPS,
            ]
        );

        $this->actingAs($user);

        $dinas = Dinas::create([
            'nama' => 'Dinas Uji Log',
            'singkatan' => 'DUL',
            'instansi_code' => '99902',
        ]);

        $log = ActivityLog::where('subject_type', $dinas->getMorphClass())
            ->where('subject_id', $dinas->id)
            ->first();

        $this->assertNotNull($log);
        $this->assertSame($user->id, $log->id_user);
        $this->assertSame($user->id, $log->user?->id);
    }

    public function test_point_8_kegiatan_statistik_import_matches_by_instansi_code_or_name(): void
    {
        $perumdam = Dinas::firstOrCreate(
            ['instansi_code' => '13100'],
            ['nama' => 'Perumdam Tirta Projotamansari Kabupaten Bantul', 'singkatan' => 'PTPKB']
        );
        $dinasSosial = Dinas::firstOrCreate(
            ['instansi_code' => '11000'],
            ['nama' => 'Dinas Sosial', 'singkatan' => 'DS']
        );

        $importer = new KegiatanStatistikImport(2026);
        $importer->collection(new Collection([
            ['11000', 'Dinas Sosial', 'Survei Kesejahteraan Sosial 2026', 'survei', '2026'],
        ]));

        $this->assertDatabaseHas('kegiatan_statistik', [
            'id_dinas' => $dinasSosial->id,
            'nama' => 'Survei Kesejahteraan Sosial 2026',
            'tahun' => 2026,
        ]);
        $this->assertDatabaseMissing('kegiatan_statistik', [
            'id_dinas' => $perumdam->id,
            'nama' => 'Survei Kesejahteraan Sosial 2026',
        ]);
    }

    public function test_point_10_and_14_kominfo_permissions_and_default_tenant(): void
    {
        $perumdam = Dinas::firstOrCreate(
            ['instansi_code' => '13100'],
            ['nama' => 'Perumdam Tirta Projotamansari Kabupaten Bantul', 'singkatan' => 'PTPKB']
        );
        $kominfoDinas = Dinas::firstOrCreate(
            ['instansi_code' => '12500'],
            ['nama' => 'Dinas Komunikasi dan Informatika', 'singkatan' => 'DKDI', 'slug' => 'diskominfo']
        );

        $kominfoUser = User::firstOrCreate(
            ['email' => 'kominfo-test@bantulkab.go.id'],
            [
                'nama' => 'Walidata Kominfo',
                'password' => 'Secret123!',
                'role' => Role::KOMINFO,
                'id_dinas' => $kominfoDinas->id,
            ]
        );

        $kegiatan = KegiatanStatistik::create([
            'id_dinas' => $perumdam->id,
            'nama' => 'Statistik Air Bersih',
            'jenis' => 'kompromin',
            'tahun' => 2026,
        ]);

        $this->actingAs($kominfoUser);

        $panel = Filament::getPanel('dinas');
        $defaultTenant = $kominfoUser->getDefaultTenant($panel);
        $this->assertNotNull($defaultTenant);
        $this->assertSame($kominfoDinas->id, $defaultTenant->id);

        // Revisi UAT: Diskominfo menambah dan mengubah kegiatan seluruh OPD, menghapus khusus Admin BPS.
        $this->assertTrue(KegiatanStatistikResource::canCreate());
        $this->assertTrue(KegiatanStatistikResource::canEdit($kegiatan));
        $this->assertFalse(KegiatanStatistikResource::canDelete($kegiatan));
        $this->assertFalse(RomantikResource::canCreate());
        $this->assertFalse(RomantikResource::canDelete($kegiatan->romantik));
        $this->assertFalse(MetadataResource::canCreate());
        $this->assertFalse(MetadataResource::canDelete($kegiatan->romantik->metadata));

        // Halaman Edit khusus Admin BPS; Kominfo mengubah status Dinas dan Kominfo lewat tabel sesuai alur.
        $this->assertFalse(RomantikResource::canEdit($kegiatan->romantik));
        $this->assertFalse(MetadataResource::canEdit($kegiatan->romantik->metadata));
        $this->assertTrue(\App\Support\AlurStatus::pemilikKolom($kominfoUser, $kegiatan->romantik, 'status_kominfo'));
        $this->assertTrue(\App\Support\AlurStatus::pemilikKolom($kominfoUser, $kegiatan->romantik, 'status_dinas'));
        $this->assertFalse(\App\Support\AlurStatus::pemilikKolom($kominfoUser, $kegiatan->romantik, 'status_bps'));
    }

    public function test_point_18_20_21_22_kegiatan_pendampingan_year_filter_opd_scope_and_materi_jenis(): void
    {
        $opdNames = Dinas::opd()->pluck('nama');
        $this->assertFalse($opdNames->contains(fn ($n) => str_starts_with($n, 'Kalurahan ')));
        $this->assertFalse($opdNames->contains(fn ($n) => str_starts_with($n, 'Perumda')));

        $kp2025 = KegiatanPendampingan::create([
            'judul' => 'Pendampingan Khusus 2025',
            'tanggal' => '2025-06-15',
            'kategori' => 'sosialisasi',
            'gambar' => 'kegiatan-pendampingan/foto2025.jpg',
            'ringkasan' => 'Ringkasan 2025',
            'narasi' => '<p>Isi narasi 2025</p>',
        ]);
        $kp2026 = KegiatanPendampingan::create([
            'judul' => 'Pendampingan Khusus 2026',
            'tanggal' => '2026-06-15',
            'kategori' => 'evaluasi',
            'ringkasan' => 'Ringkasan 2026',
            'narasi' => '<p><img src="/storage/kegiatan-pendampingan/narasi2026.jpg" alt="Foto"></p>',
        ]);

        $this->assertStringEndsWith('/storage/kegiatan-pendampingan/foto2025.jpg', $kp2025->cover_url);
        $this->assertSame('/storage/kegiatan-pendampingan/narasi2026.jpg', $kp2026->cover_url);

        $response2025 = $this->get(route('kegiatan-pendampingan.index', ['tahun' => 2025]));
        $response2025->assertStatus(200);
        $response2025->assertSee('Pendampingan Khusus 2025');
        $response2025->assertDontSee('Pendampingan Khusus 2026');

        $materiVideo = MateriPembinaan::create([
            'judul' => 'Rekaman Sosialisasi',
            'link_url' => 'https://youtube.com/watch?v=123',
        ]);
        $materiDocx = MateriPembinaan::create([
            'judul' => 'Template Dokumen',
            'file_path' => 'materi-pembinaan/template.docx',
        ]);

        $this->assertSame('VIDEO', $materiVideo->jenis);
        $this->assertSame('DOCX', $materiDocx->jenis);
    }
}
