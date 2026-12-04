<?php

namespace App\Imports;

use App\Models\KegiatanStatistik;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Template: Kode Instansi | Nama OPD | Judul Kegiatan | Tahun | Jenis Metadata | Status Dinas | Status Kominfo | Status BPS
 */
class MetadataImport extends StatusImport
{
    protected const JENIS = ['kegiatan', 'variabel', 'indikator'];

    protected function statusColumns(): array
    {
        return [
            'status_dinas' => ['belum_menyusun', 'sudah_menyusun'],
            'status_kominfo' => ['belum_diajukan', 'disetujui', 'draft', 'submit', 'sudah_diperbaiki'],
            'status_bps' => ['belum_diperiksa', 'sedang_diperiksa', 'perlu_perbaikan', 'disetujui'],
        ];
    }

    protected function apply(KegiatanStatistik $kegiatan, array $changes, Collection $row): ?string
    {
        $rawJenis = trim((string) $row->get('jenis_metadata'));
        if ($rawJenis !== '') {
            // Terima "Kegiatan", "Metadata Variabel", dsb.
            $jenis = Str::of($rawJenis)->lower()->replace('metadata', '')->trim()->value();
            if (! in_array($jenis, self::JENIS, true)) {
                return "jenis metadata \"{$rawJenis}\" tidak valid (Kegiatan/Variabel/Indikator)";
            }
            $changes['jenis'] = $jenis;
        }

        $romantik = $kegiatan->romantik()->firstOrCreate([], ['tahun' => $kegiatan->tahun]);
        $metadata = $romantik->metadata()->firstOrCreate([], ['jenis' => $changes['jenis'] ?? 'kegiatan', 'tahun' => $kegiatan->tahun]);
        $metadata->update($changes);

        return null;
    }
}
