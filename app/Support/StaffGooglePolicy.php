<?php

namespace App\Support;

use App\Models\User;

final class StaffGooglePolicy
{
    public static function enabled(): bool
    {
        return (bool) config('services.google.enabled');
    }

    public static function isSuperAdmin(?User $user): bool
    {
        return $user?->hasRole('SuperAdmin') ?? false;
    }

    public static function isStudent(?User $user): bool
    {
        return $user !== null && $user->getRoleNames()->unique()->values()->all() === ['Student'];
    }

    public static function isStaff(User $user): bool
    {
        return ! static::isSuperAdmin($user)
            && ! $user->hasRole('Student')
            && $user->roles->isNotEmpty();
    }

    public static function allowsLegacyApi(?User $user): bool
    {
        return ! static::enabled() || ($user !== null
            && (static::isStudent($user) || $user->roles->isEmpty()));
    }
}
