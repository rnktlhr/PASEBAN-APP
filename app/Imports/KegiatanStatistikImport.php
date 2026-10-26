<?php

namespace App\Imports;

use App\Models\Dinas;
use App\Models\KegiatanStatistik;
use App\Support\DinasMatcher;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithStartRow;

class KegiatanStatistikImport implements ToCollection, WithStartRow
{

    protected int $tahun;

    protected DinasMatcher $matcher;

    protected int $saved = 0;

    /** @var array<int, string> nomor baris di Excel => alasan dilewati */
    protected array $skipped = [];

    public function __construct($tahun = null)
    {
        $this->tahun = (int) ($tahun ?? date('Y'));
        $this->matcher = new DinasMatcher;
    }

    public function startRow(): int
    {
        return 2; // Data starts at row 2 (skip 1 header row)
    }

    public function collection(Collection $rows)
    {
        foreach ($rows->values() as $index => $row) {
            $excelRow = $index + $this->startRow();
            $cells = collect($row)->map(fn ($v) => trim((string) $v))->all();

            if (empty(array_filter($cells, fn ($v) => $v !== ''))) {
                continue;
            }

            [$dinasIdentifier, $fallbackDinasName, $namaKegiatan, $caraPengumpulan, $tahunRow] = $this->parseRow($cells);

            if ($namaKegiatan === '') {
                $this->skipped[$excelRow] = 'judul kegiatan kosong';
                continue;
            }

            $jenis = $this->resolveJenis($caraPengumpulan);
            if (! $jenis) {
                $this->skipped[$excelRow] = "cara pengumpulan \"{$caraPengumpulan}\" tidak dikenali (gunakan 1, 2, atau 3)";
                continue;
            }

            $dinas = $this->resolveDinas($dinasIdentifier, $fallbackDinasName);
            if (! $dinas) {
                $this->skipped[$excelRow] = "unit kerja \"{$dinasIdentifier}\" tidak ditemukan di data Dinas/OPD";
                continue;
            }

            $tahun = is_numeric($tahunRow) && (int) $tahunRow >= 2000 ? (int) $tahunRow : $this->tahun;

            KegiatanStatistik::updateOrCreate([
                'id_dinas' => $dinas->id,
                'nama' => $namaKegiatan,
                'tahun' => $tahun,
            ], [
                'jenis' => $jenis,
            ]);
            $this->saved++;
        }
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

    /**
     * Mendukung:
     * 1. Template 5 kolom: kode_instansi, nama_dinas, nama, jenis, tahun
     * 2. Template 4 kolom: kode_instansi/nama_dinas, nama, jenis, tahun
     * 3. Format Identifikasi BPS (7+ kolom): [2]=judul kegiatan, [5]=unit kerja produsen data, [6]=cara pengumpulan
     *
     * @return array{0: string, 1: string, 2: string, 3: string, 4: string}
     */
    protected function parseRow(array $cells): array
    {
        $col0 = $cells[0] ?? '';
        $col1 = $cells[1] ?? '';
        $col2 = $cells[2] ?? '';
        $col3 = $cells[3] ?? '';
        $col4 = $cells[4] ?? '';
        $col5 = $cells[5] ?? '';
        $col6 = $cells[6] ?? '';

        // Format Identifikasi BPS (7+ kolom di mana kolom ke-6 [index 5] berisi unit kerja)
        if ($col5 !== '' && count($cells) >= 6) {
            return [$col5, '', $col2, $col6, ''];
        }

        // Format template 5 kolom: kode_instansi, nama_dinas, nama, jenis, tahun
        if ($col4 !== '' || in_array(strtolower($col3), ['survei', 'pendataan_lengkap', 'kompromin'], true)) {
            return [$col0, $col1, $col2, $col3, $col4];
        }

        // Format template 4 kolom: kode_instansi/nama_dinas, nama, jenis, tahun
        return [$col0, '', $col1, $col2, $col3];
    }

    /**
     * Kode cara pengumpulan pada form identifikasi BPS: 1 = pendataan lengkap/sensus,
     * 2 = survei, 3 = kompilasi produk administrasi. Kode 4 (cara lain) belum punya
     * padanan jenis, sehingga dilaporkan sebagai baris yang dilewati.
     */
    protected function resolveJenis(string $caraPengumpulan): ?string
    {
        $raw = strtolower(trim($caraPengumpulan));

        if (preg_match('/^1\b/', $raw) || $raw === 'pendataan_lengkap' || str_contains($raw, 'lengkap') || str_contains($raw, 'sensus')) {
            return 'pendataan_lengkap';
        }

        if (preg_match('/^2\b/', $raw) || str_contains($raw, 'survei')) {
            return 'survei';
        }

        if (preg_match('/^3\b/', $raw) || str_contains($raw, 'kompilasi') || str_contains($raw, 'kompromin')) {
            return 'kompromin';
        }

        return null;
    }

    protected function resolveDinas(string $primaryIdentifier, string $fallbackName = ''): ?Dinas
    {
        $user = auth()->user();
        if ($user && $user->isDinas() && $user->id_dinas) {
            return Dinas::find($user->id_dinas);
        }

        return $this->matcher->find($primaryIdentifier) ?? $this->matcher->find($fallbackName);
    }
}
