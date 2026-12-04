<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Filament\Resources\MetadataResource\Pages as MetadataPages;
use App\Filament\Resources\RomantikResource\Pages as RomantikPages;
use App\Models\Dinas;
use App\Models\KegiatanStatistik;
use App\Models\Metadata;
use App\Models\Romantik;
use App\Models\User;
use App\Support\AlurStatus;
use App\Support\RekapMetadata;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Alur status Romantik dan Metadata serta hak akses per peran (revisi UAT):
 * Admin BPS bebas mengubah semua kolom, Diskominfo mengubah kolom Dinas dan Kominfo
 * mengikuti alur, Bappeda dan Dinas mengubah kolom Dinas milik sendiri.
 */
class AlurStatusTest extends TestCase
{
    use DatabaseTransactions;

    private function statusSaatIni(Romantik|Metadata $record): array
    {
        $record->refresh();

        return array_map(fn ($k) => $record->{$k}?->value ?? $record->{$k}, AlurStatus::KOLOM);
    }

    private function kegiatan(string $kode = '10200'): KegiatanStatistik
    {
        return KegiatanStatistik::create([
            'id_dinas' => Dinas::where('instansi_code', $kode)->value('id'),
            'nama' => 'UJI Alur Status', 'jenis' => 'survei', 'tahun' => 2026,
        ]);
    }

    private function sebagai(string $peran): User
    {
        $user = match ($peran) {
            'admin' => User::where('role', Role::ADMIN_BPS)->firstOrFail(),
            'kominfo' => User::where('role', Role::KOMINFO)->firstOrFail(),
            'dinas' => User::whereHas('dinas', fn ($q) => $q->where('instansi_code', '10200'))->where('role', Role::DINAS)->firstOrFail(),
            'bappeda' => User::updateOrCreate(['email' => 'bappeda-uji@bpsbantul.com'], [
                'nama' => 'Bappeda Uji', 'role' => Role::BAPPEDA, 'password' => 'Rahasia123',
                'id_dinas' => Dinas::where('instansi_code', '10500')->value('id'),
            ]),
        };
        $this->actingAs($user);

        $panel = Filament::getPanel($peran === 'admin' ? 'admin' : 'dinas');
        Filament::setCurrentPanel($panel);
        if ($peran !== 'admin') {
            Filament::setTenant($peran === 'dinas' ? $user->dinas : $user->getDefaultTenant($panel));
        }

        return $user;
    }

    /** Mengubah status dengan mengklik label status di tabel (pop-up konfirmasi). */
    private function ubahRomantik(string $peran, Romantik $r, string $kolom, string $nilai): void
    {
        $this->sebagai($peran);
        if (! \App\Filament\Resources\RomantikResource::dapatMengubahKolom($r->refresh(), $kolom)) {
            return; // label status tidak dapat diklik oleh peran ini
        }
        Livewire::test(RomantikPages\ListRomantik::class)->callTableAction('ubah_' . $kolom, $r, data: ['status' => $nilai]);
    }

    private function ubahMetadata(string $peran, Metadata $m, string $kolom, string $nilai): void
    {
        $this->sebagai($peran);
        if (! \App\Filament\Resources\MetadataResource::dapatMengubahKolom($m->refresh(), $kolom)) {
            return; // label status tidak dapat diklik oleh peran ini
        }
        Livewire::test(MetadataPages\ListMetadata::class)->callTableAction('ubah_' . $kolom, $m, data: ['status' => $nilai]);
    }

    public function test_status_awal_belum_diperiksa(): void
    {
        $k = $this->kegiatan();

        $this->assertSame(['belum_diajukan', 'belum_diperiksa', 'belum_diperiksa'], $this->statusSaatIni($k->romantik));
        $this->assertSame(['belum_menyusun', 'belum_diajukan', 'belum_diperiksa'], $this->statusSaatIni($k->romantik->metadata));
    }

    public function test_alur_romantik_lengkap_dengan_perbaikan(): void
    {
        $r = $this->kegiatan()->romantik;

        $this->ubahRomantik('dinas', $r, 'status_dinas', 'sudah_diajukan');
        $this->ubahRomantik('kominfo', $r, 'status_kominfo', 'sedang_diperiksa');
        $this->ubahRomantik('kominfo', $r, 'status_kominfo', 'disetujui');
        $this->ubahRomantik('admin', $r, 'status_bps', 'sedang_diperiksa');
        $this->ubahRomantik('admin', $r, 'status_bps', 'perlu_perbaikan');

        // BPS meminta perbaikan: berkas otomatis kembali ke Dinas.
        $this->assertSame(['belum_diperbaiki', 'disetujui', 'perlu_perbaikan'], $this->statusSaatIni($r));

        $this->ubahRomantik('dinas', $r, 'status_dinas', 'sudah_diperbaiki');
        $this->ubahRomantik('admin', $r, 'status_bps', 'sedang_diperiksa');
        $this->ubahRomantik('admin', $r, 'status_bps', 'disetujui');

        $this->assertSame(['sudah_diperbaiki', 'disetujui', 'disetujui'], $this->statusSaatIni($r));
    }

    public function test_romantik_tidak_boleh_melompati_urutan(): void
    {
        $r = $this->kegiatan()->romantik;

        // Kominfo belum bisa memeriksa sebelum Dinas mengajukan.
        $this->ubahRomantik('kominfo', $r, 'status_kominfo', 'sedang_diperiksa');
        // Status milik Metadata tidak boleh dipakai di Romantik.
        $this->ubahRomantik('dinas', $r, 'status_dinas', 'sudah_menyusun');

        $this->assertSame(['belum_diajukan', 'belum_diperiksa', 'belum_diperiksa'], $this->statusSaatIni($r));
    }

    public function test_hanya_peran_berwenang_yang_bisa_mengubah(): void
    {
        $r = $this->kegiatan()->romantik;

        // Dinas tidak boleh mengubah kolom Kominfo; Bappeda tidak boleh mengubah kegiatan OPD lain;
        // Diskominfo tidak boleh mengubah kolom BPS.
        $this->ubahRomantik('dinas', $r, 'status_kominfo', 'sedang_diperiksa');
        $this->ubahRomantik('bappeda', $r, 'status_dinas', 'sudah_diajukan');
        $this->ubahRomantik('kominfo', $r, 'status_bps', 'sedang_diperiksa');

        $this->assertSame(['belum_diajukan', 'belum_diperiksa', 'belum_diperiksa'], $this->statusSaatIni($r));
    }

    public function test_diskominfo_mengajukan_atas_nama_dinas_lalu_memeriksa(): void
    {
        $r = $this->kegiatan()->romantik;

        // Kominfo tetap mengikuti alur: belum bisa memeriksa sebelum Dinas mengajukan.
        $this->ubahRomantik('kominfo', $r, 'status_kominfo', 'sedang_diperiksa');
        $this->assertSame('belum_diperiksa', $this->statusSaatIni($r)[1]);

        $this->ubahRomantik('kominfo', $r, 'status_dinas', 'sudah_diajukan');
        $this->ubahRomantik('kominfo', $r, 'status_kominfo', 'sedang_diperiksa');
        $this->ubahRomantik('kominfo', $r, 'status_kominfo', 'disetujui');

        $this->assertSame(['sudah_diajukan', 'disetujui', 'belum_diperiksa'], $this->statusSaatIni($r));
    }

    public function test_klik_status_membuka_popup_dan_memberi_notifikasi(): void
    {
        $r = $this->kegiatan()->romantik;
        $this->sebagai('kominfo');

        // Diskominfo mengajukan atas nama Dinas, lalu mulai memeriksa.
        Livewire::test(RomantikPages\ListRomantik::class)
            ->callTableAction('ubah_status_dinas', $r, data: ['status' => 'sudah_diajukan'])
            ->assertHasNoTableActionErrors()
            ->assertNotified('Status berhasil diubah');
        Livewire::test(RomantikPages\ListRomantik::class)
            ->callTableAction('ubah_status_kominfo', $r->refresh(), data: ['status' => 'sedang_diperiksa'])
            ->assertNotified('Status berhasil diubah');

        $this->assertSame(['sudah_diajukan', 'sedang_diperiksa', 'belum_diperiksa'], $this->statusSaatIni($r));
    }

    public function test_popup_menolak_seluruh_perubahan_jika_satu_kolom_melanggar_alur(): void
    {
        $r = $this->kegiatan()->romantik;
        $this->sebagai('kominfo');

        // Dinas diajukan, tetapi Kominfo langsung "Disetujui" tanpa "Sedang Diperiksa": semuanya dibatalkan.
        $simpan = new \ReflectionMethod(\App\Filament\Resources\RomantikResource::class, 'simpanUbahStatus');
        $simpan->invoke(null, $r, ['status_dinas' => 'sudah_diajukan', 'status_kominfo' => 'disetujui']);

        \Filament\Notifications\Notification::assertNotified('Status tidak dapat diubah');
        $this->assertSame(['belum_diajukan', 'belum_diperiksa', 'belum_diperiksa'], $this->statusSaatIni($r));
    }

    public function test_popup_tanpa_perubahan_dan_kolom_bukan_wewenang_ditolak(): void
    {
        $r = $this->kegiatan()->romantik;
        $this->sebagai('kominfo');

        // Simpan tanpa mengubah apa pun.
        Livewire::test(RomantikPages\ListRomantik::class)
            ->callTableAction('ubah_status_dinas', $r, data: ['status' => 'belum_diajukan'])
            ->assertNotified('Tidak ada status yang diubah');

        // Label BPS tidak dapat diklik Diskominfo; bila tetap dikirim paksa, server menolaknya.
        $simpan = new \ReflectionMethod(\App\Filament\Resources\RomantikResource::class, 'simpanUbahStatus');
        $simpan->invoke(null, $r->refresh(), ['status_bps' => 'sedang_diperiksa']);
        \Filament\Notifications\Notification::assertNotified('Status tidak dapat diubah');

        $this->assertSame(['belum_diajukan', 'belum_diperiksa', 'belum_diperiksa'], $this->statusSaatIni($r));
    }

    public function test_status_tidak_dapat_diklik_jika_tidak_ada_yang_bisa_diubah(): void
    {
        $milikDinkes = $this->kegiatan()->romantik;
        $this->sebagai('bappeda');
        Livewire::test(RomantikPages\ListRomantik::class)
            ->set('activeTab', 'semua')
            ->assertTableActionHidden('ubah_status_dinas', $milikDinkes);

        $milikDinkes->update(['status_dinas' => 'sudah_diajukan', 'status_kominfo' => 'disetujui', 'status_bps' => 'disetujui']);
        $this->sebagai('kominfo');
        Livewire::test(RomantikPages\ListRomantik::class)
            ->assertTableActionHidden('ubah_status_dinas', $milikDinkes->refresh())
            ->assertTableActionHidden('ubah_status_kominfo', $milikDinkes);
        $this->sebagai('admin');
        Livewire::test(RomantikPages\ListRomantik::class)->assertTableActionVisible('ubah_status_bps', $milikDinkes);
    }

    public function test_bappeda_punya_tab_kegiatan_sendiri_dan_semua_opd(): void
    {
        $milikBappeda = $this->kegiatan('10500');
        $milikDinkes = $this->kegiatan();
        $this->sebagai('bappeda');

        // Tab pertama: hanya kegiatan Bappeda. Tab "Semua OPD": seluruh data.
        foreach ([
            [RomantikPages\ListRomantik::class, $milikBappeda->romantik, $milikDinkes->romantik],
            [MetadataPages\ListMetadata::class, $milikBappeda->romantik->metadata, $milikDinkes->romantik->metadata],
            [\App\Filament\Resources\KegiatanStatistikResource\Pages\ListKegiatanStatistik::class, $milikBappeda, $milikDinkes],
        ] as [$halaman, $sendiri, $lain]) {
            $this->assertNotNull($sendiri, $halaman);
            Livewire::test($halaman)
                ->assertSet('activeTab', 'milik')
                ->assertCanSeeTableRecords([$sendiri])
                ->assertCanNotSeeTableRecords([$lain])
                ->set('activeTab', 'semua')
                ->assertCanSeeTableRecords([$sendiri, $lain]);
        }

        // Peran lain tidak mendapat tab.
        $this->sebagai('kominfo');
        $this->assertSame([], Livewire::test(RomantikPages\ListRomantik::class)->instance()->getTabs());
    }

    public function test_dasbor_bappeda_menampilkan_rekap_pemantauan(): void
    {
        $this->sebagai('bappeda');
        $this->assertTrue(\App\Filament\Widgets\RekapPemantauanWidget::canView());
        $this->assertFalse(\App\Filament\Widgets\StatsOverviewWidget::canView());

        Livewire::test(\App\Filament\Widgets\RekapPemantauanWidget::class)
            ->assertSee('Rekap Pemantauan Seluruh OPD')
            ->assertSee(['Kegiatan Statistik', 'Romantik', 'Metadata', 'Aliran Data', 'Monitoring &amp; Evaluasi'], false)
            ->assertSee('romantiks?tab=semua', false);

        foreach (['dinas', 'kominfo', 'admin'] as $peran) {
            $this->sebagai($peran);
            $this->assertFalse(\App\Filament\Widgets\RekapPemantauanWidget::canView(), $peran);
            $this->assertTrue(\App\Filament\Widgets\StatsOverviewWidget::canView(), $peran);
        }
    }

    public function test_bappeda_mengubah_status_kegiatan_miliknya(): void
    {
        $m = $this->kegiatan('10500')->romantik->metadata;

        $this->ubahMetadata('bappeda', $m, 'status_dinas', 'sudah_menyusun');
        // Kolom Kominfo bukan kewenangan Bappeda.
        $this->ubahMetadata('bappeda', $m, 'status_kominfo', 'disetujui');

        $this->assertSame(['sudah_menyusun', 'belum_diajukan', 'belum_diperiksa'], $this->statusSaatIni($m));
    }

    public function test_admin_bebas_mengubah_semua_kolom_kapan_pun(): void
    {
        $r = $this->kegiatan()->romantik;

        // Admin boleh melompati urutan dan mengubah kolom Dinas maupun Kominfo.
        $this->ubahRomantik('admin', $r, 'status_kominfo', 'disetujui');
        $this->ubahRomantik('admin', $r, 'status_bps', 'disetujui');
        $this->assertSame(['belum_diajukan', 'disetujui', 'disetujui'], $this->statusSaatIni($r));

        // Setelah disetujui pun Admin tetap bisa mengubah.
        $this->ubahRomantik('admin', $r, 'status_dinas', 'sudah_diajukan');
        $this->assertSame('sudah_diajukan', $this->statusSaatIni($r)[0]);
    }

    public function test_status_boleh_mundur_selama_pihak_berikutnya_belum_memproses(): void
    {
        $r = $this->kegiatan()->romantik;

        $this->ubahRomantik('dinas', $r, 'status_dinas', 'sudah_diajukan');
        $this->ubahRomantik('dinas', $r, 'status_dinas', 'belum_diajukan');
        $this->assertSame('belum_diajukan', $this->statusSaatIni($r)[0]);

        $this->ubahRomantik('dinas', $r, 'status_dinas', 'sudah_diajukan');
        $this->ubahRomantik('kominfo', $r, 'status_kominfo', 'sedang_diperiksa');
        // Kominfo sudah memproses, Dinas tidak bisa mundur lagi.
        $this->ubahRomantik('dinas', $r, 'status_dinas', 'belum_diajukan');
        $this->assertSame('sudah_diajukan', $this->statusSaatIni($r)[0]);
    }

    public function test_semua_terkunci_setelah_bps_menyetujui(): void
    {
        $r = $this->kegiatan()->romantik;
        $r->update(['status_dinas' => 'sudah_diajukan', 'status_kominfo' => 'disetujui', 'status_bps' => 'disetujui']);

        foreach (['kominfo', 'dinas'] as $peran) {
            $user = $this->sebagai($peran);
            foreach (AlurStatus::KOLOM as $kolom) {
                $this->assertSame([], AlurStatus::tujuan($r->refresh(), $kolom, $user));
            }
        }
        $this->assertNotSame([], AlurStatus::tujuan($r, 'status_bps', $this->sebagai('admin')));
    }

    public function test_alur_metadata_lengkap_dengan_perbaikan(): void
    {
        $m = $this->kegiatan()->romantik->metadata;

        // Kominfo baru bisa menyetujui setelah Dinas menyusun.
        $this->ubahMetadata('kominfo', $m, 'status_kominfo', 'disetujui');
        $this->assertSame('belum_diajukan', $this->statusSaatIni($m)[1]);

        $this->ubahMetadata('dinas', $m, 'status_dinas', 'sudah_menyusun');
        $this->ubahMetadata('kominfo', $m, 'status_kominfo', 'disetujui');
        $this->ubahMetadata('kominfo', $m, 'status_kominfo', 'draft');
        $this->ubahMetadata('kominfo', $m, 'status_kominfo', 'submit');
        $this->ubahMetadata('admin', $m, 'status_bps', 'sedang_diperiksa');
        $this->ubahMetadata('admin', $m, 'status_bps', 'perlu_perbaikan');
        $this->ubahMetadata('kominfo', $m, 'status_kominfo', 'sudah_diperbaiki');
        $this->ubahMetadata('admin', $m, 'status_bps', 'sedang_diperiksa');
        $this->ubahMetadata('admin', $m, 'status_bps', 'disetujui');

        $this->assertSame(['sudah_menyusun', 'sudah_diperbaiki', 'disetujui'], $this->statusSaatIni($m));
    }

    public function test_hak_akses_kegiatan_statistik_per_peran(): void
    {
        $milikDinkes = $this->kegiatan('10200');
        $milikBappeda = $this->kegiatan('10500');
        $resource = \App\Filament\Resources\KegiatanStatistikResource::class;

        $this->sebagai('kominfo');
        $this->assertTrue($resource::canCreate());
        $this->assertTrue($resource::canEdit($milikDinkes));
        $this->assertFalse($resource::canDelete($milikDinkes));

        $this->sebagai('bappeda');
        $this->assertTrue($resource::canCreate());
        $this->assertTrue($resource::canEdit($milikBappeda));
        $this->assertFalse($resource::canEdit($milikDinkes));
        $this->assertFalse($resource::canDelete($milikBappeda));

        $this->sebagai('dinas');
        $this->assertTrue($resource::canEdit($milikDinkes));
        $this->assertFalse($resource::canEdit($milikBappeda));

        $this->sebagai('admin');
        $this->assertTrue($resource::canDelete($milikDinkes));
    }

    public function test_hak_akses_monitoring_evaluasi_per_peran(): void
    {
        $resource = \App\Filament\Resources\MonevResource::class;
        $monev = \App\Models\Monev::create(['id_kegiatan' => $this->kegiatan()->id, 'tahun' => 2026, 'bulan' => 11, 'status' => 'tepat_waktu']);

        $this->sebagai('kominfo');
        $this->assertTrue($resource::canAccess());
        $this->assertTrue($resource::canCreate());
        $this->assertTrue($resource::canEdit($monev));
        $this->assertFalse($resource::canDelete($monev));

        $this->sebagai('bappeda');
        $this->assertTrue($resource::canAccess());
        $this->assertFalse($resource::canCreate());
        $this->assertFalse($resource::canEdit($monev));
        // Tombol Buat tidak tampil dan halaman tambah tidak dapat dibuka langsung.
        Livewire::test(\App\Filament\Resources\MonevResource\Pages\ListMonev::class)->assertActionHidden('create');
        $this->get('/dinas/' . Filament::getTenant()->slug . '/monevs/create')->assertForbidden();

        $this->sebagai('dinas');
        $this->assertFalse($resource::canAccess());
    }

    public function test_hanya_admin_yang_bisa_membuka_halaman_edit(): void
    {
        $r = $this->kegiatan()->romantik;

        $this->sebagai('dinas');
        $this->assertFalse(\App\Filament\Resources\RomantikResource::canEdit($r));
        $this->sebagai('kominfo');
        $this->assertFalse(\App\Filament\Resources\MetadataResource::canEdit($r->metadata));
    }

    public function test_rekap_metadata_mengikuti_status_dinas(): void
    {
        $sebelum = RekapMetadata::hitung(2026);
        $m = $this->kegiatan()->romantik->metadata;

        $this->assertSame($sebelum['semua']['total'] + 1, RekapMetadata::hitung(2026)['semua']['total']);
        $this->assertSame($sebelum['semua']['sudah'], RekapMetadata::hitung(2026)['semua']['sudah']);

        $m->update(['status_dinas' => 'sudah_menyusun']);
        $sesudah = RekapMetadata::hitung(2026);

        $this->assertSame($sebelum['semua']['sudah'] + 1, $sesudah['semua']['sudah']);
        $this->assertSame($sesudah['semua']['sudah'] + $sesudah['semua']['belum'], $sesudah['semua']['total']);
    }

    public function test_halaman_publik_dan_dasbor_tetap_terbuka(): void
    {
        $this->kegiatan();

        foreach (['/', '/romantik?tahun=2026', '/metadata?tahun=2026', '/api/dashboard/chart-data?type=metadata&year=2026',
            '/api/dashboard/chart-details?type=metadata&status=done&year=2026', '/romantik/export?format=excel', '/metadata/export?format=pdf'] as $url) {
            $this->get($url)->assertOk();
        }
    }

    public function test_romantik_dalam_perbaikan_tetap_dihitung_sudah_diajukan(): void
    {
        $dasbor = app(\App\Services\DashboardService::class);
        $publik = app(\App\Services\PublicDataService::class);
        $r = $this->kegiatan()->romantik;
        $r->update(['status_dinas' => 'sudah_diajukan', 'status_kominfo' => 'disetujui', 'status_bps' => 'sedang_diperiksa']);

        $diajukanSebelum = $dasbor->getSummaryCards(2026)['romantikDiajukan'];
        $perbaikanSebelum = $publik->getRomantikSummary(2026)['perbaikan'];

        $this->ubahRomantik('admin', $r, 'status_bps', 'perlu_perbaikan');

        // Dinas otomatis "Belum Diperbaiki", tetapi tetap terhitung sudah mengajukan.
        $this->assertSame($diajukanSebelum, $dasbor->getSummaryCards(2026)['romantikDiajukan']);
        $this->assertSame($perbaikanSebelum + 1, $publik->getRomantikSummary(2026)['perbaikan']);
    }
}
