<?php

namespace App\Imports;

use App\Models\Dinas;
use App\Models\KehadiranPembinaan;
use App\Models\Pembinaan;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\ToCollection;

class KehadiranPembinaanImport implements ToCollection
{
    public function __construct(protected Pembinaan $pembinaan)
    {
    }

    public function collection(Collection $rows): void
    {
        foreach ($rows as $index => $row) {
            $cells = collect($row)->map(fn ($v) => trim((string) $v))->all();

            if (empty(array_filter($cells, fn ($v) => $v !== ''))) {
                continue;
            }

            // Skip header row
            if ($index === 0 && $this->isHeaderRow($cells)) {
                continue;
            }

            [$dinas, $hadirRaw] = $this->extractDinasAndStatus($cells);

            if (! $dinas) {
                continue;
            }

            $hadir = $this->parseHadir($hadirRaw);

            KehadiranPembinaan::updateOrCreate(
                [
                    'id_pembinaan' => $this->pembinaan->id,
                    'id_dinas' => $dinas->id,
                ],
                [
                    'hadir' => $hadir,
                ]
            );
        }
    }

    protected function isHeaderRow(array $cells): bool
    {
        $first = strtolower($cells[0] ?? '');
        $second = strtolower($cells[1] ?? '');

        $headers = [
            'no', 'nomor', 'id', 'kode', 'kode_instansi', 'instansi_code',
            'nama_dinas', 'nama dinas', 'dinas', 'opd', 'nama_opd', 'nama opd', 'instansi',
            'hadir', 'status', 'kehadiran',
        ];

        return in_array($first, $headers, true) || in_array($second, $headers, true);
    }

    /**
     * @return array{0: ?Dinas, 1: string}
     */
    protected function extractDinasAndStatus(array $cells): array
    {
        $col0 = $cells[0] ?? '';
        $col1 = $cells[1] ?? '';
        $col2 = $cells[2] ?? '';

        // Format 3 kolom: kode_instansi / no, nama_dinas, hadir
        if (count($cells) >= 3 && ($col2 !== '' || is_numeric($col0))) {
            $dinas = $this->findDinas($col0) ?? $this->findDinas($col1);

            return [$dinas, $col2];
        }

        // Format 2 kolom: (kode_instansi atau nama_dinas), hadir
        $dinas = $this->findDinas($col0);
        if ($dinas) {
            return [$dinas, $col1];
        }

        // Fallback bila kolom 0 adalah nomor urut dan kolom 1 adalah nama dinas
        $dinas = $this->findDinas($col1);

        return [$dinas, $col2];
    }

    protected function findDinas(string $identifier): ?Dinas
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

    protected function parseHadir(string $raw): bool
    {
        $normalized = strtolower(trim($raw));

        if ($normalized === '') {
            return true;
        }

        $falseValues = ['tidak', 'tdk', 'tidak hadir', 'absen', 'alpa', '0', 'false', 'no', 'n', '-', 'x'];
        if (in_array($normalized, $falseValues, true)) {
            return false;
        }

        $trueValues = ['ya', 'y', 'hadir', '1', 'true', 'yes', 'v', '✓', 'ada'];
        if (in_array($normalized, $trueValues, true)) {
            return true;
        }

        return (bool) $normalized;
    }
}

