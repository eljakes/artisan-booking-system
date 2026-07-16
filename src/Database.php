<?php

declare(strict_types=1);

namespace App;

use App\Support\Env;
use PDO;
use RuntimeException;

final class Database
{
    public static function connect(): PDO
    {
        $databaseUrl = Env::get('DATABASE_URL');

        if ($databaseUrl !== null && $databaseUrl !== '') {
            return self::fromUrl($databaseUrl);
        }

        $host = Env::get('DB_HOST', '127.0.0.1');
        $port = Env::get('DB_PORT', '5432');
        $database = Env::get('DB_DATABASE', 'artisan_booking');
        $username = Env::get('DB_USERNAME', 'postgres');
        $password = Env::get('DB_PASSWORD', '');

        return self::pdo("pgsql:host={$host};port={$port};dbname={$database}", $username, $password);
    }

    private static function fromUrl(string $databaseUrl): PDO
    {
        $parts = parse_url($databaseUrl);

        if ($parts === false || ! isset($parts['scheme'], $parts['host'], $parts['path'])) {
            throw new RuntimeException('DATABASE_URL is invalid.');
        }

        $scheme = $parts['scheme'];
        $database = ltrim($parts['path'], '/');
        $username = rawurldecode($parts['user'] ?? '');
        $password = rawurldecode($parts['pass'] ?? '');
        $port = $parts['port'] ?? 5432;

        if ($scheme === 'postgres') {
            $scheme = 'pgsql';
        }

        if ($scheme === 'pgsql') {
            return self::pdo("pgsql:host={$parts['host']};port={$port};dbname={$database}", $username, $password);
        }

        throw new RuntimeException('DATABASE_URL must use pgsql or postgres.');
    }

    private static function pdo(string $dsn, string $username, string $password): PDO
    {
        return new PDO($dsn, $username, $password, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
    }
}
