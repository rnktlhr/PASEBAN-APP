<?php

namespace App\Filament\Resources\MateriPembinaanResource\Pages;

use App\Filament\Resources\MateriPembinaanResource;
use Filament\Resources\Pages\CreateRecord;

class CreateMateriPembinaan extends CreateRecord
{
    protected static string $resource = MateriPembinaanResource::class;

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
