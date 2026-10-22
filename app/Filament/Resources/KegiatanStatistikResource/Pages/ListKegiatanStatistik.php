<?php

namespace App\Filament\Resources\KegiatanStatistikResource\Pages;

use App\Filament\Resources\KegiatanStatistikResource;
use App\Imports\KegiatanStatistikImport;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Support\Facades\Storage;
use Maatwebsite\Excel\Facades\Excel;

class ListKegiatanStatistik extends ListRecords
{
    protected static string $resource = KegiatanStatistikResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('download_template')
                ->label(__('messages.import.download_template'))
                ->icon('heroicon-o-arrow-down-tray')
                ->color('info')
                ->visible(fn (): bool => auth()->user()?->isAdmin() ?? false)
                ->authorize(fn (): bool => auth()->user()?->isAdmin() ?? false)
                ->action(function () {
                    abort_unless(auth()->user()?->isAdmin(), 403);
                    $headers = "kode_instansi,nama_dinas,nama,jenis,tahun\n";
                    $sample = '11000,Dinas Sosial,Survei Penduduk,survei,' . date('Y') . "\n";
                    return response()->streamDownload(function () use ($headers, $sample) {
                        echo $headers . $sample;
                    }, 'template_import_kegiatan.csv', ['Content-Type' => 'text/csv']);
                }),
            Action::make('import')
                ->label(__('messages.import.import_excel'))
                ->icon('heroicon-o-document-arrow-up')
                ->color('success')
                ->visible(fn (): bool => auth()->user()?->isAdmin() ?? false)
                ->authorize(fn (): bool => auth()->user()?->isAdmin() ?? false)
                ->form([
                    \Filament\Forms\Components\TextInput::make('tahun')
                        ->label('Tahun Data')
                        ->numeric()
                        ->default(date('Y'))
                        ->required(),
                    FileUpload::make('file')
                        ->label(__('messages.import.choose_file'))
                        ->disk('local')
                        ->directory('imports')
                        ->acceptedFileTypes(['application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', 'application/vnd.ms-excel', 'text/csv', 'text/plain'])
                        ->required(),
                ])
                ->action(function (array $data) {
                    abort_unless(auth()->user()?->isAdmin(), 403);
                    try {
                        $filePath = Storage::disk('local')->path($data['file']);
                        Excel::import(new KegiatanStatistikImport($data['tahun']), $filePath);
                        Storage::disk('local')->delete($data['file']);

                        \Filament\Notifications\Notification::make()
                            ->title(__('messages.import.success'))
                            ->success()
                            ->send();
                    } catch (\Maatwebsite\Excel\Validators\ValidationException $e) {
                        Storage::disk('local')->delete($data['file']);
                        $failures = $e->failures();
                        $messages = [];
                        foreach ($failures as $failure) {
                            $messages[] = __('messages.import.row_error', ['row' => $failure->row(), 'errors' => implode(', ', $failure->errors())]);
                        }
                        \Filament\Notifications\Notification::make()
                            ->title(__('messages.import.validation_failed'))
                            ->body(implode('<br>', array_slice($messages, 0, 5)) . (count($messages) > 5 ? '<br>' . __('messages.import.more_errors', ['count' => count($messages) - 5]) : ''))
                            ->danger()
                            ->persistent()
                            ->send();
                    } catch (\Exception $e) {
                        Storage::disk('local')->delete($data['file']);
                        \Filament\Notifications\Notification::make()
                            ->title(__('messages.import.failed'))
                            ->body(__('messages.import.failed_body', ['error' => $e->getMessage()]))
                            ->danger()
                            ->persistent()
                            ->send();
                    }
                }),
            \Filament\Actions\CreateAction::make()
                ->visible(fn (): bool => KegiatanStatistikResource::canCreate()),
        ];
    }
}
