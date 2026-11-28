<?php

declare(strict_types=1);

namespace App\Enum;

enum teamRolesEnum: string
{
    case ROLE_OWNER = 'ROLE_OWNER';
    case ROLE_EDITOR = 'ROLE_EDITOR';
    case ROLE_VIEWER = 'ROLE_VIEWER';

    public function label(): string
    {
        return match ($this) {
            self::ROLE_OWNER => 'Propriétaire',
            self::ROLE_EDITOR => 'Éditeur',
            self::ROLE_VIEWER => 'Lecteur',
        };
    }

    /**
     * @return array<string, string> label of each role, indexed by its value
     */
    public static function labels(): array
    {
        $labels = [];
        foreach (self::cases() as $role) {
            $labels[$role->value] = $role->label();
        }

        return $labels;
    }
}
