<?php

namespace App\Filament\Widgets;

use App\Enums\StatusBps;
use App\Enums\StatusMonev;
use App\Models\KegiatanStatistik;
use App\Models\Metadata;
use App\Models\Monev;
use App\Models\Romantik;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class StatsOverviewWidget extends BaseWidget
{
    // Bappeda memakai RekapPemantauanWidget yang lebih lengkap.
    public static function canView(): bool
    {
        return ! (auth()->user()?->isBappeda() ?? false);
    }

    protected function getStats(): array
    {
        $tahun = (int) (KegiatanStatistik::max('tahun') ?? date('Y'));

        // Dinas hanya melihat angka OPD-nya sendiri; peran lain melihat seluruh OPD.
        $user = auth()->user();
        $idDinas = $user?->isDinas() ? $user->id_dinas : null;
        $milik = fn ($q) => $idDinas ? $q->whereHas('kegiatanStatistik', fn ($k) => $k->where('id_dinas', $idDinas)) : $q;

        $totalKegiatan = KegiatanStatistik::where('tahun', $tahun)->when($idDinas, fn ($q) => $q->where('id_dinas', $idDinas))->count();
        $romantikDisetujui = $milik(Romantik::where('tahun', $tahun))->where('status_bps', StatusBps::DISETUJUI)->count();
        $totalMetadata = $milik(Metadata::where('tahun', $tahun))->count();
        $metadataSelesai = $milik(Metadata::where('tahun', $tahun))->where('status_bps', StatusBps::DISETUJUI)->count();
        $aliranSummary = app(\App\Services\PublicDataService::class)->getAliranDataSummary($tahun);
        $aliranTayang = $aliranSummary['sudahTayang'] ?? 0;
        $aliranTotal = $aliranSummary['totalData'] ?? 0;
        $monevTepat = $milik(Monev::where('tahun', $tahun))->where('status', StatusMonev::TEPAT_WAKTU)->count();
        $monevTerlambat = $milik(Monev::where('tahun', $tahun))->where('status', StatusMonev::TERLAMBAT)->count();

        return [
            Stat::make('Kegiatan Statistik ' . $tahun, $totalKegiatan)
                ->description('Total kegiatan tahun ini')
                ->descriptionIcon('heroicon-m-clipboard-document-list')
                ->color('primary'),
            Stat::make('Romantik Disetujui', $romantikDisetujui . ' / ' . $totalKegiatan)
                ->description(($totalKegiatan > 0 ? round($romantikDisetujui / $totalKegiatan * 100) : 0) . '% disetujui BPS')
                ->color('success'),
            Stat::make('Metadata Disetujui', $metadataSelesai . ' / ' . $totalMetadata)
                ->description('Disetujui BPS')
                ->color('warning'),
            Stat::make('Aliran Data Tayang', $aliranTayang . ' / ' . $aliranTotal)
                ->description('Di Sedata Sebantul')
                ->color('success'),
            Stat::make('Realisasi Tepat Waktu', $monevTepat)
                ->description('Kegiatan selesai tepat waktu')
                ->color('success'),
            Stat::make('Terlambat', $monevTerlambat)
                ->description('Kegiatan terlambat')
                ->color('danger'),
        ];
    }
}
