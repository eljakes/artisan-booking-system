<?php

declare(strict_types=1);

use App\Auth;
use App\Controllers\ArtisanController;
use App\Controllers\AuthController;
use App\Controllers\BookingController;
use App\Database;
use App\Support\Env;
use App\Support\HttpException;
use App\Support\Request;
use App\Support\Response;

$root = dirname(__DIR__);
$autoload = $root . '/vendor/autoload.php';

if (is_file($autoload)) {
    require $autoload;
} else {
    spl_autoload_register(function (string $class) use ($root): void {
        $prefix = 'App\\';

        if (! str_starts_with($class, $prefix)) {
            return;
        }

        $relative = str_replace('\\', '/', substr($class, strlen($prefix)));
        $file = $root . '/src/' . $relative . '.php';

        if (is_file($file)) {
            require $file;
        }
    });
}

Env::load($root . '/.env');

$request = new Request();

if ($request->method() === 'OPTIONS') {
    Response::noContent();
    return;
}

try {
    $method = $request->method();
    $path = $request->path();

    if ($method === 'GET' && $path === '/api/health') {
        Response::json(['status' => 'ok']);
        return;
    }

    $pdo = Database::connect();
    $auth = new Auth($pdo);
    $authController = new AuthController($pdo, $auth);
    $artisanController = new ArtisanController($pdo);
    $bookingController = new BookingController($pdo, $auth);

    if ($method === 'POST' && $path === '/api/register') {
        Response::json($authController->register($request), 201);
        return;
    }

    if ($method === 'POST' && $path === '/api/login') {
        Response::json($authController->login($request));
        return;
    }

    if ($method === 'GET' && $path === '/api/artisans') {
        Response::json($artisanController->index($request));
        return;
    }

    if ($method === 'GET' && $path === '/api/bookings') {
        Response::json($bookingController->index($request));
        return;
    }

    if ($method === 'POST' && $path === '/api/bookings') {
        Response::json($bookingController->create($request), 201);
        return;
    }

    if ($method === 'PATCH' && preg_match('#^/api/bookings/(\d+)/status$#', $path, $matches)) {
        Response::json($bookingController->updateStatus($request, (int) $matches[1]));
        return;
    }

    throw new HttpException('Route was not found.', 404);
} catch (HttpException $exception) {
    Response::error($exception->getMessage(), $exception->statusCode(), $exception->errors());
} catch (Throwable $exception) {
    $debug = Env::bool('APP_DEBUG', false);
    Response::error(
        $debug ? $exception->getMessage() : 'Server error.',
        500
    );
}
