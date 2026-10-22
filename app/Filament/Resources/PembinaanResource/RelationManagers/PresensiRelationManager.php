<?php

namespace App\Filament\Resources\PembinaanResource\RelationManagers;

use App\Models\KehadiranPembinaan;
use Filament\Forms;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rules\Unique;

class PresensiRelationManager extends RelationManager
{
    protected static string $relationship = 'kehadiranPembinaan';

    protected static ?string $recordTitleAttribute = 'id';

    public function form(Schema $form): Schema
    {
        return $form
            ->components([
                Forms\Components\Select::make('id_dinas')
                    ->label('Dinas / OPD')
                    ->relationship(
                        name: 'dinas',
                        titleAttribute: 'nama',
                        modifyQueryUsing: function (Builder $query, ?Model $record): Builder {
                            $pembinaanId = $this->getOwnerRecord()->getKey();

                            return $query->whereDoesntHave('kehadiranPembinaan', function (Builder $q) use ($pembinaanId, $record) {
                                $q->where('id_pembinaan', $pembinaanId);
                                if ($record) {
                                    $q->where('id', '!=', $record->getKey());
                                }
                            })->orderBy('nama');
                        }
                    )
                    ->unique(
                        table: KehadiranPembinaan::class,
                        column: 'id_dinas',
                        ignoreRecord: true,
                        modifyRuleUsing: fn (Unique $rule) => $rule->where('id_pembinaan', $this->getOwnerRecord()->getKey()),
                    )
                    ->validationMessages([
                        'unique' => 'Kehadiran untuk dinas ini sudah tercatat pada sesi pembinaan yang sama.',
                    ])
                    ->required()
                    ->searchable()
                    ->preload(),
                Forms\Components\Toggle::make('hadir')
                    ->label('Hadir')
                    ->default(true),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('id')
            ->columns([
                Tables\Columns\TextColumn::make('dinas.nama')
                    ->label('Dinas / OPD')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\IconColumn::make('hadir')
                    ->boolean()
                    ->label('Hadir'),
            ])
            ->filters([
                //
            ])
            ->headerActions([
                \Filament\Actions\CreateAction::make(),
            ])
            ->actions([
                \Filament\Actions\EditAction::make(),
                \Filament\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                \Filament\Actions\BulkActionGroup::make([
                    \Filament\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }
}
