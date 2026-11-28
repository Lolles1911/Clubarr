<?php

namespace App\Filament\Admin;

use Filament\Support\Contracts\HasLabel;

/** The admin menu's groups, in this order. */
enum NavigationGroup: string implements HasLabel
{
    case Members = 'members';
    case Servers = 'servers';
    case Mail = 'mail';
    case Site = 'site';
    case Insights = 'insights';
    case System = 'system';

    public function getLabel(): string
    {
        return match ($this) {
            self::Members => __('Members'),
            self::Servers => __('Servers'),
            self::Mail => __('Mail'),
            self::Site => __('Site'),
            self::Insights => __('Insights'),
            self::System => __('System'),
        };
    }
}
