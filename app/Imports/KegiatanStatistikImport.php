<?php

namespace App\Imports;

use App\Models\Dinas;
use App\Models\KegiatanStatistik;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithStartRow;

class KegiatanStatistikImport implements ToCollection, WithStartRow
{
    protected int $tahun;

    public function __construct($tahun = null)
    {
        $this->tahun = (int) ($tahun ?? date('Y'));
    }

    public function startRow(): int
    {
        return 2; // Data starts at row 2 (skip 1 header row)
    }

    public function collection(Collection $rows)
    {
        foreach ($rows as $row) {
            $cells = collect($row)->map(fn ($v) => trim((string) $v))->all();

            if (empty(array_filter($cells, fn ($v) => $v !== ''))) {
                continue;
            }

            [$dinasIdentifier, $fallbackDinasName, $namaKegiatan, $caraPengumpulan, $tahunRow] = $this->parseRow($cells);

            if ($namaKegiatan === '') {
                continue;
            }

            $jenis = $this->resolveJenis($caraPengumpulan);
            $tahun = is_numeric($tahunRow) && (int) $tahunRow >= 2000 ? (int) $tahunRow : $this->tahun;

            $dinas = $this->resolveDinas($dinasIdentifier, $fallbackDinasName);

            if (! $dinas) {
                continue;
            }

            KegiatanStatistik::updateOrCreate([
                'id_dinas' => $dinas->id,
                'nama' => $namaKegiatan,
                'tahun' => $tahun,
            ], [
                'jenis' => $jenis,
            ]);
        }
    }

    /**
     * Mendukung:
     * 1. Template 5 kolom: kode_instansi, nama_dinas, nama, jenis, tahun
     * 2. Template 4 kolom: kode_instansi/nama_dinas, nama, jenis, tahun
     * 3. Spreadsheet lengkap (7+ kolom): [2]=nama_kegiatan, [5]=nama_dinas/kode_instansi, [6]=cara_pengumpulan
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

        // Format spreadsheet lengkap (7+ kolom di mana kolom ke-6 [index 5] berisi nama/kode dinas)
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

    protected function resolveJenis(string $caraPengumpulan): string
    {
        $raw = strtolower(trim($caraPengumpulan));

        if ($raw === '1' || $raw === 'pendataan_lengkap' || str_contains($raw, 'lengkap')) {
            return 'pendataan_lengkap';
        }

        if ($raw === '3' || $raw === 'kompromin' || str_contains($raw, 'kompilasi') || str_contains($raw, 'kompromin')) {
            return 'kompromin';
        }

        return 'survei';
    }

    protected function resolveDinas(string $primaryIdentifier, string $fallbackName = ''): ?Dinas
    {
        $user = auth()->user();
        if ($user && $user->isDinas() && $user->id_dinas) {
            return Dinas::find($user->id_dinas);
        }

        return $this->findDinasByCodeOrName($primaryIdentifier)
            ?? $this->findDinasByCodeOrName($fallbackName);
    }

    protected function findDinasByCodeOrName(string $identifier): ?Dinas
    {
        $identifier = trim($identifier);
        if ($identifier === '') {
            return null;
        }

        return Dinas::where('instansi_code', $identifier)->first()
            ?? Dinas::whereRaw('LOWER(nama) = ?', [strtolower($identifier)])->first()
            ?? Dinas::whereRaw('LOWER(singkatan) = ?', [strtolower($identifier)])->first()
            ?? (! is_numeric($identifier)
                ? Dinas::where('nama', 'like', '%' . $identifier . '%')->first()
                : null);
    }
}
