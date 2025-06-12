<?php

namespace App\Twig;

use Twig\Extension\AbstractExtension;
use Twig\TwigFilter;

class RolesExtension extends AbstractExtension
{
    public function getFilters(): array
    {
        return [
            new TwigFilter('roleLabels', [$this, 'roleLabels']),
        ];
    }

    public function roleLabels(array $roles): ?string
    {
        if (count($roles) > 1) {
            $roles = array_filter($roles, fn($role) => $role !== 'ROLE_CONSUMER');
        }

        array_walk($roles, function (&$role) {
            $labels = [
                'ROLE_CONSUMER' => 'roles.consumer',
                'ROLE_MANAGER' => 'roles.manager',
                'ROLE_ADMIN' => 'roles.administrator',
            ];
            $role = $labels[$role] ?? $role;
        });

        return array_pop($roles);
    }
}
