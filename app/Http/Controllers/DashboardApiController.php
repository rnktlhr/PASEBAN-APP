<?php

namespace App\Http\Controllers;

use App\Enums\JenisKegiatan;
use App\Enums\JenisMetadata;
use App\Enums\StatusDinas;
use App\Enums\StatusKominfo;
use App\Models\KegiatanStatistik;
use App\Models\Metadata;
use App\Models\Romantik;
use App\Services\DashboardService;
use Illuminate\Http\Request;

class DashboardApiController extends Controller
{
    public function __construct(
        protected DashboardService $dashboardService
    ) {}

    protected function yearRule(): string
    {
        $min = (int) config('paseban.min_year', 2020);
        $max = (int) config('paseban.max_year', 2099);

        return "nullable|integer|min:{$min}|max:{$max}";
    }

    public function getChartData(Request $request)
    {
        $request->validate([
            'year' => $this->yearRule(),
            'type' => 'required|string|in:kegiatan,romantik,metadata,aliran',
        ]);

        $year = (int) $request->input('year', $this->dashboardService->getDefaultTahun());
        $type = $request->input('type');

        if ($type === 'kegiatan') {
            // Reuse DashboardService — menghilangkan duplikasi logic
            $chartData = $this->dashboardService->getChartData($year);
            return response()->json([
                'labels' => $chartData['jenisLabels'],
                'data' => $chartData['jenisValues'],
                'colors' => $chartData['jenisColors'],
            ]);
        }

        $totalKegiatan = KegiatanStatistik::where('tahun', $year)->count();

        if ($type === 'romantik') {
            $done = Romantik::where('tahun', $year)->whereIn('status_dinas', StatusDinas::submittedValues())->count();
            $belum = Romantik::where('tahun', $year)->where('status_dinas', StatusDinas::BELUM_DIAJUKAN->value)->count();
            $pct = $totalKegiatan > 0 ? round($done / $totalKegiatan * 100) : 0;
            return response()->json(['done' => $done, 'belum' => $belum, 'pct' => $pct]);
        }

        if ($type === 'metadata') {
            $meta = Metadata::where('tahun', $year)->where('jenis', JenisMetadata::KEGIATAN->value);
            $total = $meta->count();
            $done = (clone $meta)->whereIn('status_kominfo', StatusKominfo::completedValues())->count();
            $draft = (clone $meta)->where('status_kominfo', StatusKominfo::DRAFT->value)->count();
            $belum = $total - $done - $draft;
            $pct = $total > 0 ? round($done / $total * 100) : 0;
            return response()->json(['done' => $done, 'draft' => $draft, 'belum' => $belum, 'pct' => $pct]);
        }

        if ($type === 'aliran') {
            $summary = app(\App\Services\PublicDataService::class)->getAliranDataSummary($year);
            return response()->json([
                'done' => $summary['sudahTayang'] ?? 0,
                'belum' => $summary['belumTayang'] ?? 0,
                'pct' => $summary['pctTayang'] ?? 0,
            ]);
        }

        return response()->json(['error' => 'Invalid type'], 400);
    }

    public function getChartDetails(Request $request)
    {
        $request->validate([
            'year' => $this->yearRule(),
            'type' => 'required|string|in:kegiatan,romantik,metadata,aliran',
            'status' => 'required|string|max:50',
        ]);

        $defaultYear = KegiatanStatistik::max('tahun') ?? (int) date('Y');
        $year = (int) $request->input('year', $defaultYear);
        $type = $request->input('type');
        $status = $request->input('status');

        $items = [];
        $title = "Rincian Data";

        if ($type === 'kegiatan') {
            $jenisCase = JenisKegiatan::tryFrom($status);
            $jenisLabel = $jenisCase ? $jenisCase->label() : ucfirst($status);

            $title = "Daftar Kegiatan Statistik ($jenisLabel - $year)";
            $items = KegiatanStatistik::with('dinas')->where('tahun', $year)->where('jenis', $status)->get()->map(function($item) {
                return [
                    'kegiatan' => $item->nama,
                    'dinas' => $item->dinas->nama ?? '-',
                    'status_label' => $item->jenis instanceof JenisKegiatan ? $item->jenis->label() : ucfirst($item->jenis),
                    'status_color' => 'var(--navy)',
                    'status_bg' => '#eef2f6'
                ];
            });
        } elseif ($type === 'romantik') {
            $title = "Rincian Romantik ($year) - " . ($status === 'done' ? 'Sudah Diajukan' : 'Belum Diajukan');
            $query = Romantik::with('kegiatanStatistik.dinas')->where('tahun', $year);
            if ($status === 'done') {
                $query->whereIn('status_dinas', StatusDinas::submittedValues());
            } else {
                $query->where('status_dinas', StatusDinas::BELUM_DIAJUKAN->value);
            }
            $items = $query->get()->map(function($item) {
                $enum = StatusDinas::tryFrom($item->status_dinas);
                return [
                    'kegiatan' => $item->kegiatanStatistik->nama ?? '-',
                    'dinas' => $item->kegiatanStatistik->dinas->nama ?? '-',
                    'status_label' => $enum ? $enum->label() : '-',
                    'status_color' => $enum ? $enum->cssColor() : 'var(--muted)',
                    'status_bg' => $enum ? $enum->cssBgColor() : 'var(--line)',
                ];
            });
        } elseif ($type === 'metadata') {
            if ($status === 'done') {
                $title = "Rincian Metadata Kegiatan ($year) - Sudah Menyusun";
            } elseif ($status === 'draft') {
                $title = "Rincian Metadata Kegiatan ($year) - Draft";
            } else {
                $title = "Rincian Metadata Kegiatan ($year) - Belum Menyusun";
            }

            $query = Metadata::with('kegiatanStatistik.dinas')->where('tahun', $year)->where('jenis', JenisMetadata::KEGIATAN->value);
            if ($status === 'done') {
                $query->whereIn('status_kominfo', StatusKominfo::completedValues());
            } elseif ($status === 'draft') {
                $query->where('status_kominfo', StatusKominfo::DRAFT->value);
            } else {
                $query->whereNotIn('status_kominfo', StatusKominfo::completedValues())
                      ->where('status_kominfo', '!=', StatusKominfo::DRAFT->value);
            }
            $items = $query->get()->map(function($item) {
                $enum = StatusKominfo::tryFrom($item->status_kominfo);
                return [
                    'kegiatan' => $item->kegiatanStatistik->nama ?? '-',
                    'dinas' => $item->kegiatanStatistik->dinas->nama ?? '-',
                    'status_label' => $enum ? $enum->label() : '-',
                    'status_color' => $enum ? $enum->cssColor() : 'var(--muted)',
                    'status_bg' => $enum ? $enum->cssBgColor() : 'var(--line)',
                ];
            });
        } elseif ($type === 'aliran') {
            $title = "Rincian Aliran Data (Sedang dinonaktifkan sementara)";
            $items = collect([]);
        }

        return response()->json([
            'title' => $title,
            'items' => $items
        ]);
    }
}
