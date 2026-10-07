<?php

namespace App\Http\Controllers;

use App\Models\User;

abstract class Controller
{
    /**
     * Resolve the dashboard path for the given user / role.
     */
    public static function dashboardPathFor(User|string $user): string
    {
        $role = is_string($user) ? $user : $user->role;

        return match ($role) {
            'superadmin' => '/superadmin/dashboard',
            'admin' => '/admin/dashboard',
            'warga' => '/warga/dashboard',
            default => '/admin/dashboard',
        };
    }
}
