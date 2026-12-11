<?php

namespace App\Filament\Resources\Concerns;

use App\Support\UserPermission;

trait HasResourcePermissions
{
    public static function getPermissionModule(): string
    {
        if (property_exists(static::class, 'permissionModule') && filled(static::$permissionModule)) {
            return (string) static::$permissionModule;
        }

        $model = static::getModel();

        return (new $model)->getTable();
    }

    public static function moduleAllows(string $ability): bool
    {
        $user = auth('web')->user();

        if (! $user) {
            return false;
        }

        $permission = static::getPermissionModule() . '.' . $ability;

        // Fail-closed: modul/aksi yang tidak terdaftar tidak boleh diakses.
        if (! in_array($permission, UserPermission::all(), true)) {
            return false;
        }

        // Owner otomatis memiliki seluruh izin yang terdaftar.
        return $user->hasPermission($permission);
    }

    public static function canViewAny(): bool
    {
        return static::moduleAllows('view');
    }

    public static function canView($record): bool
    {
        return static::moduleAllows('view');
    }

    public static function canCreate(): bool
    {
        return static::moduleAllows('create');
    }

    public static function canEdit($record): bool
    {
        return static::moduleAllows('edit');
    }

    public static function canDelete($record): bool
    {
        return static::moduleAllows('delete');
    }

    public static function canDeleteAny(): bool
    {
        return static::moduleAllows('delete');
    }

    public static function canExport(): bool
    {
        return static::moduleAllows('export');
    }
}
