<?php

namespace App\Imports;

use App\Models\KegiatanStatistik;
use App\Support\DinasMatcher;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

/**
 * Dasar import pembaruan status Romantik/Metadata. Romantik dan Metadata sudah dibuat
 * otomatis saat kegiatan statistik ditambahkan, jadi import ini hanya memperbarui
 * statusnya. Baris dicocokkan lewat Kode Instansi/Nama OPD + Judul Kegiatan + Tahun,
 * bukan ID internal database.
 */
abstract class StatusImport implements ToCollection, WithHeadingRow
{

    protected DinasMatcher $matcher;

    protected int $saved = 0;

    /** @var array<int, string> nomor baris di Excel => alasan dilewati */
    protected array $skipped = [];

    public function __construct(protected ?int $tahunDefault = null)
    {
        $this->matcher = new DinasMatcher;
    }

    /**
     * Kolom status => daftar nilai yang diizinkan.
     *
     * @return array<string, array<int, string>>
     */
    abstract protected function statusColumns(): array;

    /** Simpan perubahan; kembalikan pesan error jika baris harus dilewati. */
    abstract protected function apply(KegiatanStatistik $kegiatan, array $changes, Collection $row): ?string;

    public function collection(Collection $rows): void
    {
        foreach ($rows->values() as $index => $row) {
            $excelRow = $index + 2;

            if ($row->filter(fn ($v) => trim((string) $v) !== '')->isEmpty()) {
                continue;
            }

            $error = $this->importRow($row);
            if ($error) {
                $this->skipped[$excelRow] = $error;
            } else {
                $this->saved++;
            }
        }
    }

    protected function importRow(Collection $row): ?string
    {
        $judul = trim((string) $row->get('judul_kegiatan'));
        if ($judul === '') {
            return 'judul kegiatan kosong';
        }

        $opd = trim((string) ($row->get('kode_instansi') ?: $row->get('nama_opd')));
        $dinas = $this->matcher->find((string) $row->get('kode_instansi'))
            ?? $this->matcher->find((string) $row->get('nama_opd'));
        if (! $dinas) {
            return "OPD \"{$opd}\" tidak ditemukan di data Dinas/OPD";
        }

        $tahun = (int) ($row->get('tahun') ?: $this->tahunDefault);
        $kegiatan = KegiatanStatistik::where('id_dinas', $dinas->id)
            ->where('tahun', $tahun)
            ->whereRaw('LOWER(nama) = ?', [Str::lower($judul)])
            ->first();
        if (! $kegiatan) {
            return "kegiatan \"{$judul}\" ({$dinas->nama}, {$tahun}) belum ada; import kegiatan statistik terlebih dahulu";
        }

        $changes = [];
        foreach ($this->statusColumns() as $column => $allowed) {
            $raw = trim((string) $row->get($column));
            if ($raw === '') {
                continue;
            }
            $value = Str::slug($raw, '_');
            if (! in_array($value, $allowed, true)) {
                return "nilai {$column} \"{$raw}\" tidak valid";
            }
            $changes[$column] = $value;
        }

        return $this->apply($kegiatan, $changes, $row);
    }

    public function savedCount(): int
    {
        return $this->saved;
    }

    /** @return array<int, string> */
    public function skippedRows(): array
    {
        return $this->skipped;
    }
}
