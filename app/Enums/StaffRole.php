<?php

namespace App\Enums;

enum StaffRole: string
{
    case SuperAdmin = 'super_admin';
    case Admin = 'admin';
    case Gatekeeper = 'gatekeeper';

    public function label(): string
    {
        return match ($this) {
            self::SuperAdmin => 'Super admin',
            self::Admin => 'Admin',
            self::Gatekeeper => 'Gatekeeper',
        };
    }

    /** Roles allowed into /admin, in the format the `role` middleware expects. */
    public static function adminPanel(): string
    {
        return self::SuperAdmin->value.'|'.self::Admin->value;
    }

    /** Roles allowed into /gate, in the format the `role` middleware expects. */
    public static function gate(): string
    {
        return self::adminPanel().'|'.self::Gatekeeper->value;
    }
}
