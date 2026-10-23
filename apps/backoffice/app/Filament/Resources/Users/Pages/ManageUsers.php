<?php

namespace App\Filament\Resources\Users\Pages;

use App\Filament\ManageDomainRecords;
use App\Filament\Resources\Users\UsersResource;

class ManageUsers extends ManageDomainRecords
{
    protected static string $resource = UsersResource::class;
}
