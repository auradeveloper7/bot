<?php

namespace App\Platform;

use App\Identity\PlatformAdminGate as IdentityPlatformAdminGate;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;

/**
 * Platform Admin console gate — delegates to Identity foundation.
 */
final class PlatformAdminGate
{
    public static function assert(User $actor): void
    {
        IdentityPlatformAdminGate::assert($actor);
    }

    public static function allows(User $actor): bool
    {
        return IdentityPlatformAdminGate::allows($actor);
    }
}
