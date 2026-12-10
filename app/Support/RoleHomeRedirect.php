<?php

namespace App\Support;

use App\Models\User;

final class RoleHomeRedirect
{
    /**
     * Menentukan URL tujuan utama berdasarkan peran pengguna.
     */
    public static function pathFor(?User $user): string
    {
        if ($user === null) {
            return route('ticketing.index', absolute: false);
        }

        return match ($user->role) {
            'admin' => route('admin.dashboard', absolute: false),
            'gate_officer' => route('gate.index', absolute: false),
            default => route('ticketing.index', absolute: false),
        };
    }

    /**
     * Label peran berbahasa Indonesia untuk tampilan navigasi dan panel.
     */
    public static function labelFor(?User $user): string
    {
        if ($user === null) {
            return 'Tamu';
        }

        return match ($user->role) {
            'admin' => 'Admin',
            'gate_officer' => 'Petugas Gate',
            default => 'Suporter',
        };
    }
}
