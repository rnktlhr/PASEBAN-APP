<?php

namespace App\Livewire;

use App\Models\Dinas;
use App\Models\Monev;
use App\Models\KegiatanStatistik;
use App\Enums\StatusMonev;
use Livewire\Component;
use Livewire\Attributes\Url;

class MonevCalendar extends Component
{
    #[Url]
    public $tahun;

    #[Url]
    public $id_dinas = '';

    #[Url]
    public $status = '';

    #[Url(except: '')]
    public $search = '';

    #[Url]
    public $jenis_laporan = 'kegiatan';

    public function mount($tahunAwal)
    {
        $this->tahun = $this->tahun ?: $tahunAwal;
    }

    public function decrementTahun()
    {
        $this->tahun = (int) $this->tahun - 1;
    }

    public function incrementTahun()
    {
        $this->tahun = (int) $this->tahun + 1;
    }

    public function getMonevDataProperty()
    {
        $monevQuery = Monev::with(['kegiatanStatistik.dinas', 'kegiatanStatistik.romantik.metadata'])
            ->where('tahun', (int) $this->tahun);

        if (!empty($this->id_dinas)) {
            $dinasId = (int) $this->id_dinas;
            $monevQuery->whereHas('kegiatanStatistik', function ($q) use ($dinasId) {
                $q->where('id_dinas', $dinasId);
            });
        }

        if (!empty($this->status)) {
            $monevQuery->where('status', $this->status);
        }

        if (!empty($this->search)) {
            $escapedSearch = str_replace(['%', '_'], ['\%', '\_'], $this->search);
            $monevQuery->whereHas('kegiatanStatistik', function ($q) use ($escapedSearch) {
                $q->where('nama', 'like', '%' . $escapedSearch . '%');
            });
        }

        $items = $monevQuery->get();

        $tepatWaktu = $items->filter(fn ($i) => ($i->status instanceof StatusMonev ? $i->status->value : $i->status) === StatusMonev::TEPAT_WAKTU->value)->count();
        $terlambat = $items->filter(fn ($i) => ($i->status instanceof StatusMonev ? $i->status->value : $i->status) === StatusMonev::TERLAMBAT->value)->count();
        $total = $items->count();
        $pct = $total > 0 ? round(($tepatWaktu / $total) * 100) : 0;

        $totalKegiatan = KegiatanStatistik::where('tahun', (int) $this->tahun)->count();

        return [
            'items' => $items,
            'tepatWaktu' => $tepatWaktu,
            'terlambat' => $terlambat,
            'total' => $total,
            'pct' => $pct,
            'totalKegiatan' => $totalKegiatan,
        ];
    }

    public function render()
    {
        $data = $this->monevData;

        // Provide Dinas list to view instead of querying in Blade template
        $dinasList = Dinas::orderBy('nama')->get(['id', 'nama', 'singkatan']);

        return view('livewire.monev-calendar', [
            'monevItems' => $data['items'],
            'monevTepatWaktu' => $data['tepatWaktu'],
            'monevTerlambat' => $data['terlambat'],
            'pctKeberhasilan' => $data['pct'],
            'totalKegiatan' => $data['totalKegiatan'],
            'dinasList' => $dinasList,
        ]);
    }
}
