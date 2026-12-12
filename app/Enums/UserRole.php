<?php

namespace App\Enums;

enum UserRole: string
{
    case Manager = 'manager';
    case Operator = 'operator';

    public function label(): string
    {
        return ucfirst($this->value);
    }
}
