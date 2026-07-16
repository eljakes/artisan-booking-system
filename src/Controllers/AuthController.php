<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Auth;
use App\Support\HttpException;
use App\Support\Request;
use PDO;

final class AuthController
{
    public function __construct(
        private readonly PDO $pdo,
        private readonly Auth $auth
    ) {
    }

    public function register(Request $request): array
    {
        $data = $request->json();

        $name = $this->requiredString($data, 'name');
        $email = strtolower($this->requiredString($data, 'email'));
        $password = $this->requiredString($data, 'password');

        $errors = [];

        if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = ['Email must be valid.'];
        }

        if (strlen($password) < 8) {
            $errors['password'] = ['Password must be at least 8 characters.'];
        }

        if ($errors !== []) {
            throw new HttpException('Validation failed.', 422, $errors);
        }

        if ($this->findUserByEmail($email) !== null) {
            throw new HttpException('Email is already registered.', 409);
        }

        $statement = $this->pdo->prepare(
            'INSERT INTO users (name, email, password_hash) VALUES (:name, :email, :password_hash)'
        );
        $statement->execute([
            'name' => $name,
            'email' => $email,
            'password_hash' => password_hash($password, PASSWORD_DEFAULT),
        ]);

        $user = $this->findUserByEmail($email);

        if ($user === null) {
            throw new HttpException('User could not be loaded.', 500);
        }

        return [
            'user' => $this->publicUser($user),
            'auth' => $this->auth->issueToken((int) $user['id']),
        ];
    }

    public function login(Request $request): array
    {
        $data = $request->json();

        $email = strtolower($this->requiredString($data, 'email'));
        $password = $this->requiredString($data, 'password');
        $user = $this->findUserByEmail($email, includePassword: true);

        if ($user === null || ! password_verify($password, (string) $user['password_hash'])) {
            throw new HttpException('Email or password is incorrect.', 401);
        }

        return [
            'user' => $this->publicUser($user),
            'auth' => $this->auth->issueToken((int) $user['id']),
        ];
    }

    private function requiredString(array $data, string $key): string
    {
        $value = $data[$key] ?? null;

        if (! is_string($value) || trim($value) === '') {
            throw new HttpException('Validation failed.', 422, [
                $key => [ucfirst(str_replace('_', ' ', $key)) . ' is required.'],
            ]);
        }

        return trim($value);
    }

    private function findUserByEmail(string $email, bool $includePassword = false): ?array
    {
        $columns = $includePassword
            ? 'id, name, email, password_hash, created_at'
            : 'id, name, email, created_at';

        $statement = $this->pdo->prepare("SELECT {$columns} FROM users WHERE email = :email LIMIT 1");
        $statement->execute(['email' => $email]);
        $user = $statement->fetch();

        return $user ?: null;
    }

    private function publicUser(?array $user): array
    {
        if ($user === null) {
            throw new HttpException('User could not be loaded.', 500);
        }

        return [
            'id' => (int) $user['id'],
            'name' => $user['name'],
            'email' => $user['email'],
            'created_at' => $user['created_at'],
        ];
    }
}
