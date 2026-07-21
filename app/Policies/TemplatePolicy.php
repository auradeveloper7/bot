<?php

namespace App\Policies;

use App\Enums\Permission;
use App\Enums\Role;
use App\Models\Template;
use App\Models\User;

class TemplatePolicy
{
    public function before(User $user, string $ability): ?bool
    {
        if ($user->hasRole(Role::PlatformAdmin) && $user->hasPermission(Permission::PlatformAccess)) {
            return true;
        }

        return null;
    }

    public function managePlatformTemplates(User $user): bool
    {
        return $user->hasRole(Role::PlatformAdmin)
            && $user->hasPermission(Permission::PlatformAccess);
    }

    public function view(User $user, Template $template): bool
    {
        return $template->isPublished()
            || $this->managePlatformTemplates($user);
    }
}
