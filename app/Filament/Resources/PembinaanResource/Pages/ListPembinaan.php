<?php
namespace App\Filament\Resources\PembinaanResource\Pages;
use App\Filament\Resources\PembinaanResource;
use Filament\Actions\Action;
use Filament\Resources\Pages\ListRecords;
class ListPembinaan extends ListRecords { protected static string $resource = PembinaanResource::class; protected function getHeaderActions(): array { return [
    Action::make('download_template_absensi')
        ->label('Download Template Absensi')
        ->icon('heroicon-o-arrow-down-tray')
        ->color('info')
        ->visible(fn (): bool => auth()->user()?->isAdmin() ?? false)
        ->authorize(fn (): bool => auth()->user()?->isAdmin() ?? false)
        ->action(fn () => \App\Support\ImportTemplate::kehadiran()),
    \Filament\Actions\CreateAction::make(),
]; } }
