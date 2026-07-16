<?php

declare(strict_types=1);

namespace App;

use App\Support\HttpException;
use App\Support\Request;
use PDO;

final class Auth
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    public function issueToken(int $userId): array
    {
        $plainToken = bin2hex(random_bytes(32));
        $hash = hash('sha256', $plainToken);
        $expiresAt = (new \DateTimeImmutable('+30 days'))->format('Y-m-d H:i:s');

        $statement = $this->pdo->prepare(
            'INSERT INTO api_tokens (user_id, token_hash, expires_at) VALUES (:user_id, :token_hash, :expires_at)'
        );
        $statement->execute([
            'user_id' => $userId,
            'token_hash' => $hash,
            'expires_at' => $expiresAt,
        ]);

        return [
            'token' => $plainToken,
            'token_type' => 'Bearer',
            'expires_at' => $expiresAt,
        ];
    }

    public function user(Request $request): array
    {
        $token = $request->bearerToken();

        if ($token === null || $token === '') {
            throw new HttpException('Authentication token is required.', 401);
        }

        $statement = $this->pdo->prepare(
            'SELECT users.id, users.name, users.email, users.created_at
             FROM api_tokens
             INNER JOIN users ON users.id = api_tokens.user_id
             WHERE api_tokens.token_hash = :token_hash
               AND (api_tokens.expires_at IS NULL OR api_tokens.expires_at > CURRENT_TIMESTAMP)
             LIMIT 1'
        );
        $statement->execute([
            'token_hash' => hash('sha256', $token),
        ]);

        $user = $statement->fetch();

        if (! $user) {
            throw new HttpException('Authentication token is invalid or expired.', 401);
        }

        return $user;
    }
}
