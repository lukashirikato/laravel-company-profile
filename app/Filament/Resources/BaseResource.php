<?php

namespace App\Filament\Resources;

use App\Filament\Resources\Concerns\HasResourcePermissions;
use Filament\Resources\Resource;

abstract class BaseResource extends Resource
{
    use HasResourcePermissions;

    protected static ?string $permissionModule = null;
}
