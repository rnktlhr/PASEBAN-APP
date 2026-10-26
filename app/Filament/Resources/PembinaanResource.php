<?php

namespace App\Filament\Resources;

use App\Filament\Resources\PembinaanResource\Pages;
use App\Models\Pembinaan;
use Filament\Forms;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Table;

class PembinaanResource extends Resource
{
    protected static ?string $model = Pembinaan::class;
    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-academic-cap';
    protected static ?string $pluralModelLabel = 'Pembinaan Statistik';
    protected static string | \UnitEnum | null $navigationGroup = 'Pembinaan';
    protected static ?string $navigationLabel = 'Sesi Pembinaan';
    protected static ?int $navigationSort = 1;
    protected static bool $isScopedToTenant = false;

    public static function canAccess(): bool
    {
        return auth()->user()?->isAdmin() ?? false;
    }

    public static function form(Schema $form): Schema
    {
        return $form->components([
            Forms\Components\TextInput::make('judul')->required()->maxLength(255)->columnSpanFull(),
            Forms\Components\DatePicker::make('tanggal')->required(),
            Forms\Components\Textarea::make('deskripsi')->columnSpanFull(),
            Forms\Components\FileUpload::make('file_absensi')
                ->label('Upload Absensi (CSV/Spreadsheet)')
                ->acceptedFileTypes(['text/csv', 'application/vnd.ms-excel', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'])
                ->helperText('Gunakan file dari tombol "Download Template Absensi" di halaman Sesi Pembinaan: kolom Kode Instansi, Nama OPD, Hadir (Ya/Tidak).')
                ->maxSize(5120)
                ->disk('local')
                ->directory('absensi')
                ->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultPaginationPageOption(25)
            ->striped()
            ->columns([
                Tables\Columns\TextColumn::make('judul')
                    ->label('Judul Sesi')
                    ->limit(50)
                    ->searchable(),
                Tables\Columns\TextColumn::make('tanggal')
                    ->date('d M Y')
                    ->sortable(),
                Tables\Columns\TextColumn::make('kehadiran_pembinaan_count')
                    ->counts('kehadiranPembinaan')
                    ->label('Total Presensi')
                    ->alignCenter(),
                Tables\Columns\TextColumn::make('file_absensi')
                    ->label('File')
                    ->limit(20),
            ])
            ->actions([
                \Filament\Actions\EditAction::make(),
                \Filament\Actions\DeleteAction::make(),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            \App\Filament\Resources\PembinaanResource\RelationManagers\PresensiRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListPembinaan::route('/'),
            'create' => Pages\CreatePembinaan::route('/create'),
            'edit' => Pages\EditPembinaan::route('/{record}/edit'),
        ];
    }
}
