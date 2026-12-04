<?php

namespace App\Filament\Widgets;

use App\Enums\StatusMonev;
use App\Filament\Resources\KegiatanStatistikResource;
use App\Filament\Resources\MetadataResource;
use App\Filament\Resources\MonevResource;
use App\Filament\Resources\RomantikResource;
use App\Models\KegiatanStatistik;
use App\Models\Monev;
use App\Services\PublicDataService;
use Filament\Widgets\Widget;

/**
 * Dasbor Bappeda: rekap pemantauan seluruh OPD (seperti halaman publik) untuk Kegiatan
 * Statistik, Romantik, Metadata, Aliran Data, dan Monev. Hanya untuk dilihat.
 */
class RekapPemantauanWidget extends Widget
{
    protected string $view = 'filament.widgets.rekap-pemantauan';

    protected int|string|array $columnSpan = 'full';

    protected static ?int $sort = 2;

    public static function canView(): bool
    {
        return auth()->user()?->isBappeda() ?? false;
    }

    protected function getViewData(): array
    {
        $service = app(PublicDataService::class);
        $tahun = (int) (KegiatanStatistik::max('tahun') ?? date('Y'));
        $pct = fn (int $n, int $total): int => $total > 0 ? (int) round($n / $total * 100) : 0;
        $semuaOpd = ['tab' => 'semua']; // membuka tab "Semua OPD" di tabel

        $kegiatan = $service->getKegiatanSummary($tahun);
        $romantik = $service->getRomantikSummary($tahun);
        $metadata = $service->getMetadataSummary($tahun);
        $aliran = $service->getAliranDataSummary($tahun);

        $monevTotal = Monev::where('tahun', $tahun)->count();
        $monev = [];
        foreach (StatusMonev::cases() as $status) {
            $n = Monev::where('tahun', $tahun)->where('status', $status->value)->count();
            $monev[] = [$status->label(), $n, $pct($n, $monevTotal), $status->color()];
        }

        $kartu = [
            [
                'judul' => 'Kegiatan Statistik',
                'ikon' => 'heroicon-o-clipboard-document-list',
                'angka' => $kegiatan['totalKegiatan'],
                'keterangan' => 'kegiatan tahun ' . $tahun,
                'baris' => [
                    ['Survei', $kegiatan['survei'], $kegiatan['pctSurvei'], 'primary'],
                    ['Pendataan Lengkap', $kegiatan['pendataanLengkap'], $kegiatan['pctPendataanLengkap'], 'info'],
                    ['Kompromin', $kegiatan['kompromin'], $kegiatan['pctKompromin'], 'warning'],
                ],
                'tautan' => KegiatanStatistikResource::getUrl('index', $semuaOpd),
            ],
            [
                'judul' => 'Romantik',
                'ikon' => 'heroicon-o-document-check',
                'angka' => $romantik['diajukan'] . ' / ' . $romantik['totalKegiatan'],
                'keterangan' => 'sudah diajukan',
                'baris' => [
                    ['Sudah Diajukan', $romantik['diajukan'], $romantik['pctDiajukan'], 'primary'],
                    ['Disetujui BPS', $romantik['disetujui'], $romantik['pctDisetujui'], 'success'],
                    ['Belum Diajukan', $romantik['belumDiajukan'], $romantik['pctBelum'], 'warning'],
                ],
                'tautan' => RomantikResource::getUrl('index', $semuaOpd),
            ],
            [
                'judul' => 'Metadata',
                'ikon' => 'heroicon-o-circle-stack',
                'angka' => $metadata['metaKegiatanDone'] . ' / ' . $metadata['totalKegiatan'],
                'keterangan' => 'sudah menyusun metadata kegiatan',
                'baris' => [
                    ['Metadata Kegiatan', $metadata['metaKegiatanDone'], $metadata['pctKegiatan'], 'primary'],
                    ['Metadata Variabel', $metadata['metaVariabelDone'], $metadata['pctVariabel'], 'info'],
                    ['Metadata Indikator', $metadata['metaIndikatorDone'], $metadata['pctIndikator'], 'success'],
                ],
                'tautan' => MetadataResource::getUrl('index', $semuaOpd),
            ],
            [
                'judul' => 'Aliran Data',
                'ikon' => 'heroicon-o-arrow-path',
                'angka' => $aliran['sudahTayang'] . ' / ' . $aliran['totalData'],
                'keterangan' => 'OPD datanya tayang di Sedata Sebantul',
                'baris' => [
                    ['Sudah Tayang', $aliran['sudahTayang'], $aliran['pctTayang'], 'success'],
                    ['Belum Tayang', $aliran['belumTayang'], $aliran['pctBelum'], 'warning'],
                ],
                'catatan' => $aliran['totalIndikator'] > 0
                    ? number_format($aliran['totalIndikator'], 0, ',', '.') . ' indikator, pemutakhiran terbaru ' . $aliran['terbaruPemutakhiran']
                    : null,
                'tautan' => route('public.aliran_data'),
                'tautanBaru' => true,
            ],
            [
                'judul' => 'Monitoring & Evaluasi',
                'ikon' => 'heroicon-o-calendar-days',
                'angka' => $monevTotal,
                'keterangan' => 'jadwal kegiatan tahun ' . $tahun,
                'baris' => $monev,
                'tautan' => MonevResource::getUrl('index'),
            ],
        ];

        return compact('tahun', 'kartu');
    }
}
