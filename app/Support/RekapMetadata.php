<?php

namespace App\Support;

use App\Enums\JenisMetadata;
use App\Enums\StatusDinas;
use App\Models\Metadata;
use Illuminate\Database\Eloquent\Builder;

/**
 * Rekap penyusunan metadata untuk dasbor dan halaman publik.
 *
 * Setiap kegiatan memiliki satu metadata dengan satu jenis (Kegiatan, Variabel,
 * atau Indikator). "Sudah menyusun" mengikuti status Dinas.
 */
class RekapMetadata
{
    /**
     * @return array<string, array{total: int, sudah: int, belum: int, pct: int}>
     *         kunci: kegiatan, variabel, indikator, semua
     */
    public static function hitung(int $tahun): array
    {
        $baris = Metadata::query()
            ->where('tahun', $tahun)
            ->toBase()
            ->selectRaw('jenis, COUNT(*) as total, SUM(status_dinas = ?) as sudah', [StatusDinas::SUDAH_MENYUSUN->value])
            ->groupBy('jenis')
            ->get()
            ->keyBy('jenis');

        $hasil = [];
        foreach (JenisMetadata::cases() as $jenis) {
            $hasil[$jenis->value] = static::angka(
                (int) ($baris[$jenis->value]->total ?? 0),
                (int) ($baris[$jenis->value]->sudah ?? 0),
            );
        }

        $hasil['semua'] = static::angka(
            array_sum(array_column($hasil, 'total')),
            array_sum(array_column($hasil, 'sudah')),
        );

        return $hasil;
    }

    public static function sudahMenyusun(Builder $query): Builder
    {
        return $query->where('status_dinas', StatusDinas::SUDAH_MENYUSUN->value);
    }

    public static function belumMenyusun(Builder $query): Builder
    {
        return $query->where('status_dinas', '!=', StatusDinas::SUDAH_MENYUSUN->value);
    }

    /**
     * @return array{total: int, sudah: int, belum: int, pct: int}
     */
    protected static function angka(int $total, int $sudah): array
    {
        return [
            'total' => $total,
            'sudah' => $sudah,
            'belum' => $total - $sudah,
            'pct' => $total > 0 ? (int) round($sudah / $total * 100) : 0,
        ];
    }
}
