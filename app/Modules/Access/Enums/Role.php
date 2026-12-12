<?php

namespace App\Modules\Access\Enums;

enum Role: string
{
    case Owner = 'owner';
    case Sales = 'sales';
    case Finance = 'finance';
    case Viewer = 'viewer';

    public function label(): string
    {
        return __('roles.'.$this->value);
    }
}
