<?php

namespace App\Filament\Resources\Users\Pages;

use App\Filament\Resources\Users\UserResource;
use Filament\Resources\Pages\CreateRecord;

class CreateUser extends CreateRecord
{
    public const string DEFAULT_PASSWORD = 'password';

    protected static string $resource = UserResource::class;

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['password'] = self::DEFAULT_PASSWORD;

        return $data;
    }

    protected function afterCreate(): void
    {
        $this->getRecord()->markEmailAsVerified();
    }
}
