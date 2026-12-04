<?php

namespace App\Imports;

use App\Models\KegiatanStatistik;
use Illuminate\Support\Collection;

/**
 * Template: Kode Instansi | Nama OPD | Judul Kegiatan | Tahun | Status Dinas | Status Kominfo | Status BPS
 */
class RomantikImport extends StatusImport
{
    protected function statusColumns(): array
    {
        return [
            'status_dinas' => ['belum_diajukan', 'sudah_diajukan', 'belum_diperbaiki', 'sudah_diperbaiki'],
            'status_kominfo' => ['belum_diperiksa', 'sedang_diperiksa', 'disetujui'],
            'status_bps' => ['belum_diperiksa', 'sedang_diperiksa', 'perlu_perbaikan', 'disetujui'],
        ];
    }

    protected function apply(KegiatanStatistik $kegiatan, array $changes, Collection $row): ?string
    {
        // Romantik normalnya sudah ada (dibuat otomatis); firstOrCreate untuk data lama yang belum punya.
        $romantik = $kegiatan->romantik()->firstOrCreate([], ['tahun' => $kegiatan->tahun]);
        $romantik->update($changes);

        return null;
    }
}
