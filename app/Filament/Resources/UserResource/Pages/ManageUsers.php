<?php

namespace App\Filament\Resources\UserResource\Pages;

use Filament\Actions\CreateAction;
use App\Filament\Resources\UserResource;
use Filament\Resources\Pages\ManageRecords;

class ManageUsers extends ManageRecords
{
    protected static string $resource = UserResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label('Nuevo Usuario')
                ->icon('heroicon-o-plus')
                ->slideOver()
                ->modalHeading('Crear Nuevo Usuario')
                ->mutateDataUsing(function (array $data): array {
                    $data['status'] = true;

                    return $data;
                }),
        ];
    }
}
