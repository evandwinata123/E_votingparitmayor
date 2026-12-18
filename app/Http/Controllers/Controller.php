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
            'admin' => '/admin/dashboard',
            'panitia' => '/panitia/dashboard',
            'warga' => '/warga/dashboard',
            default => '/admin/dashboard',
        };
    }
}
