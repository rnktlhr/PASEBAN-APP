<?php

namespace App\Filament\Resources;

use App\Enums\JenisKegiatan;
use App\Filament\Resources\KegiatanStatistikResource\Pages;
use App\Models\KegiatanStatistik;
use Filament\Forms;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class KegiatanStatistikResource extends Resource
{
    protected static ?string $model = KegiatanStatistik::class;
    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-clipboard-document-list';
    protected static ?string $pluralModelLabel = 'Kegiatan Statistik';
    protected static string | \UnitEnum | null $navigationGroup = 'Pemantauan';
    protected static ?string $navigationLabel = 'Kegiatan Statistik';
    protected static ?int $navigationSort = 1;
    protected static bool $isScopedToTenant = false;

    public static function canAccess(): bool
    {
        $user = auth()->user();
        return $user && ($user->isAdmin() || $user->isKominfo() || $user->isBappeda() || $user->isDinas());
    }

    /**
     * Admin BPS dan Diskominfo mengelola kegiatan seluruh OPD; Dinas dan Bappeda
     * mengelola kegiatan milik OPD-nya sendiri. Menghapus hanya Admin BPS.
     */
    public static function canCreate(): bool
    {
        $user = auth()->user();
        return $user !== null && ($user->isAdmin() || $user->isKominfo() || $user->isBappeda() || $user->isDinas());
    }

    public static function canEdit(Model $record): bool
    {
        $user = auth()->user();
        if (! $user) {
            return false;
        }
        if ($user->isAdmin() || $user->isKominfo()) {
            return true;
        }
        return static::hanyaOpdSendiri($user) && (int) $record->id_dinas === (int) $user->id_dinas;
    }

    /** Dinas dan Bappeda hanya boleh mengisi kegiatan untuk OPD-nya sendiri. */
    protected static function hanyaOpdSendiri($user): bool
    {
        return $user && ($user->isDinas() || $user->isBappeda());
    }

    public static function canDelete(Model $record): bool
    {
        return auth()->user()?->isAdmin() ?? false;
    }

    public static function canDeleteAny(): bool
    {
        return auth()->user()?->isAdmin() ?? false;
    }

    public static function form(Schema $form): Schema
    {
        return $form->components([
            Forms\Components\Select::make('id_dinas')
                ->relationship('dinas', 'nama')
                ->options(function () {
                    $user = auth()->user();
                    if (static::hanyaOpdSendiri($user)) {
                        return \App\Models\Dinas::where('id', $user->id_dinas)->pluck('nama', 'id');
                    }
                    return \App\Models\Dinas::orderBy('nama')->pluck('nama', 'id');
                })
                ->default(fn () => static::hanyaOpdSendiri(auth()->user()) ? auth()->user()->id_dinas : null)
                ->in(fn (Forms\Components\Select $component): array => array_keys($component->getEnabledOptions()))
                ->searchable()
                ->preload()
                ->required()
                ->label('Dinas / OPD'),
            Forms\Components\TextInput::make('nama')
                ->required()
                ->maxLength(255),
            Forms\Components\Select::make('jenis')
                ->options(JenisKegiatan::options())
                ->required(),
            Forms\Components\TextInput::make('tahun')
                ->numeric()
                ->required()
                ->default(date('Y')),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'desc')
            ->defaultPaginationPageOption(25)
            ->striped()
            ->columns([
                Tables\Columns\TextColumn::make('dinas.nama')
                    ->label('Dinas / OPD')
                    ->searchable()
                    ->sortable()
                    ->wrap()
                    ->width('30%'),
                Tables\Columns\TextColumn::make('nama')
                    ->searchable()
                    ->sortable()
                    ->wrap()
                    ->width('45%'),
                Tables\Columns\TextColumn::make('jenis')
                    ->badge()
                    ->alignCenter()
                    ->width('15%')
                    ->color(fn ($state) => $state instanceof JenisKegiatan ? $state->color() : 'gray'),
                Tables\Columns\TextColumn::make('tahun')
                    ->alignCenter()
                    ->sortable()
                    ->width('10%'),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('id_dinas')
                    ->label('Dinas / OPD')
                    ->relationship('dinas', 'nama')
                    ->searchable()
                    ->preload()
                    ->visible(fn (): bool => ! (auth()->user()?->isDinas() ?? false)),
                Tables\Filters\SelectFilter::make('tahun')
                    ->options(fn () => KegiatanStatistik::distinct()->pluck('tahun', 'tahun')->toArray()),
                Tables\Filters\SelectFilter::make('jenis')
                    ->options(JenisKegiatan::options()),
            ])
            ->actions([
                \Filament\Actions\ActionGroup::make([
                    \Filament\Actions\EditAction::make()
                        ->visible(fn (Model $record): bool => static::canEdit($record)),
                    \Filament\Actions\DeleteAction::make()
                        ->visible(fn (Model $record): bool => static::canDelete($record)),
                ]),
            ])
            ->bulkActions([
                \Filament\Actions\BulkActionGroup::make([
                    \Filament\Actions\DeleteBulkAction::make()
                        ->visible(fn (): bool => static::canDeleteAny()),
                ]),
            ]);
    }

    public static function getEloquentQuery(): \Illuminate\Database\Eloquent\Builder
    {
        $query = parent::getEloquentQuery()->with('dinas');
        $user = auth()->user();
        if ($user?->isDinas() && $user->id_dinas) {
            $query->where('id_dinas', $user->id_dinas);
        }
        return $query;
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListKegiatanStatistik::route('/'),
            'create' => Pages\CreateKegiatanStatistik::route('/create'),
            'edit' => Pages\EditKegiatanStatistik::route('/{record}/edit'),
        ];
    }
}
