<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Support\Request;
use PDO;

final class ArtisanController
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    public function index(Request $request): array
    {
        $conditions = ['is_active = TRUE'];
        $parameters = [];

        if ($trade = $request->query('trade')) {
            $conditions[] = 'trade ILIKE :trade';
            $parameters['trade'] = '%' . $trade . '%';
        }

        if ($location = $request->query('location')) {
            $conditions[] = 'location ILIKE :location';
            $parameters['location'] = '%' . $location . '%';
        }

        $where = implode(' AND ', $conditions);
        $statement = $this->pdo->prepare(
            "SELECT id, name, email, phone, trade, location, bio, hourly_rate, is_active, created_at, updated_at
             FROM artisans
             WHERE {$where}
             ORDER BY name ASC"
        );
        $statement->execute($parameters);

        return [
            'artisans' => array_map([$this, 'resource'], $statement->fetchAll()),
        ];
    }

    private function resource(array $artisan): array
    {
        return [
            'id' => (int) $artisan['id'],
            'name' => $artisan['name'],
            'email' => $artisan['email'],
            'phone' => $artisan['phone'],
            'trade' => $artisan['trade'],
            'location' => $artisan['location'],
            'bio' => $artisan['bio'],
            'hourly_rate' => $artisan['hourly_rate'] !== null ? (float) $artisan['hourly_rate'] : null,
            'is_active' => $this->toBool($artisan['is_active']),
            'created_at' => $artisan['created_at'],
            'updated_at' => $artisan['updated_at'],
        ];
    }

    private function toBool(mixed $value): bool
    {
        if (is_bool($value)) {
            return $value;
        }

        return in_array(strtolower((string) $value), ['1', 't', 'true', 'yes'], true);
    }
}
