<?php

namespace App\Services;

use App\Services\Concerns\DatabaseConnection\ChecksConnections;
use App\Services\Concerns\DatabaseConnection\FiltersConnections;

class DatabaseConnectionChecker
{
    const CONNECTIONS = [
        'users' => [
            'name' => 'Taufiq (PostgreSQL)',
            'module' => 'User Management',
            'port' => 5432,
        ],
        'reporting' => [
            'name' => 'Eilya (MySQL)',
            'module' => 'Stray Reporting',
            'port' => 3306,
        ],
        'animals' => [
            'name' => 'Shafiqah (MySQL)',
            'module' => 'Animal Management',
            'port' => 3306,
        ],
        'shelter' => [
            'name' => 'Atiqah (MySQL)',
            'module' => 'Shelter Management',
            'port' => 3306,
        ],
        'booking' => [
            'name' => 'Danish (MariaDB)',
            'module' => 'Booking & Adoption',
            'port' => 3306,
        ],
    ];

    use ChecksConnections,
        FiltersConnections;
}
