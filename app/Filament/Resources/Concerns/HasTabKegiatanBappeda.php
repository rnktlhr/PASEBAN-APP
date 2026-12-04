<?php

namespace App\Filament\Resources\Concerns;

use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

/**
 * Tab untuk akun Bappeda di halaman daftar: "Kegiatan Bappeda" (milik sendiri, statusnya
 * dapat diubah) dan "Semua OPD" (hanya dilihat). Peran lain tidak melihat tab.
 */
trait HasTabKegiatanBappeda
{
    public function getTabs(): array
    {
        $user = auth()->user();
        if (! $user?->isBappeda() || ! $user->id_dinas) {
            return [];
        }

        $milik = fn (Builder $query): Builder => $this->filterMilikBappeda($query, (int) $user->id_dinas);

        return [
            'milik' => Tab::make('Kegiatan Bappeda')
                ->icon('heroicon-m-pencil-square')
                ->badge(fn (): int => $milik(static::getResource()::getEloquentQuery())->count())
                ->modifyQueryUsing($milik),
            'semua' => Tab::make('Semua OPD')
                ->icon('heroicon-m-eye')
                ->badge(fn (): int => static::getResource()::getEloquentQuery()->count()),
        ];
    }

    /**
     * Membatasi query ke kegiatan milik OPD tertentu. Romantik/Metadata menyimpan OPD
     * lewat relasi kegiatanStatistik; Kegiatan Statistik menyimpannya langsung.
     */
    protected function filterMilikBappeda(Builder $query, int $idDinas): Builder
    {
        $model = $query->getModel();

        return method_exists($model, 'kegiatanStatistik')
            ? $query->whereHas('kegiatanStatistik', fn (Builder $q) => $q->where('id_dinas', $idDinas))
            : $query->where('id_dinas', $idDinas);
    }
}
