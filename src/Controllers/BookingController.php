<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Auth;
use App\Support\HttpException;
use App\Support\Request;
use DateTimeImmutable;
use Exception;
use PDO;

final class BookingController
{
    private const STATUSES = ['pending', 'confirmed', 'completed', 'cancelled'];

    public function __construct(
        private readonly PDO $pdo,
        private readonly Auth $auth
    ) {
    }

    public function index(Request $request): array
    {
        $user = $this->auth->user($request);
        $statement = $this->pdo->prepare(
            'SELECT b.id, b.user_id, b.artisan_id, a.name AS artisan_name, a.trade AS artisan_trade,
                    a.location AS artisan_location, b.service_description, b.booking_date,
                    b.status, b.created_at, b.updated_at
             FROM bookings b
             INNER JOIN artisans a ON a.id = b.artisan_id
             WHERE b.user_id = :user_id
             ORDER BY b.booking_date DESC, b.id DESC'
        );
        $statement->execute(['user_id' => (int) $user['id']]);

        return [
            'bookings' => array_map([$this, 'resource'], $statement->fetchAll()),
        ];
    }

    public function create(Request $request): array
    {
        $user = $this->auth->user($request);
        $data = $request->json();

        $artisanId = $this->requiredInt($data, 'artisan_id');
        $description = $this->requiredString($data, 'service_description');
        $bookingDate = $this->requiredDate($data, 'booking_date');

        if (! $this->activeArtisanExists($artisanId)) {
            throw new HttpException('Artisan was not found.', 404);
        }

        $statement = $this->pdo->prepare(
            'INSERT INTO bookings (user_id, artisan_id, service_description, booking_date)
             VALUES (:user_id, :artisan_id, :service_description, :booking_date)
             RETURNING id'
        );
        $statement->execute([
            'user_id' => (int) $user['id'],
            'artisan_id' => $artisanId,
            'service_description' => $description,
            'booking_date' => $bookingDate,
        ]);
        $bookingId = (int) $statement->fetchColumn();

        return [
            'booking' => $this->findUserBooking($bookingId, (int) $user['id']),
        ];
    }

    public function updateStatus(Request $request, int $bookingId): array
    {
        $user = $this->auth->user($request);
        $data = $request->json();
        $status = $this->requiredString($data, 'status');

        if (! in_array($status, self::STATUSES, true)) {
            throw new HttpException('Validation failed.', 422, [
                'status' => ['Status must be one of: ' . implode(', ', self::STATUSES) . '.'],
            ]);
        }

        if ($this->findUserBooking($bookingId, (int) $user['id']) === null) {
            throw new HttpException('Booking was not found.', 404);
        }

        $statement = $this->pdo->prepare(
            'UPDATE bookings
             SET status = :status, updated_at = CURRENT_TIMESTAMP
             WHERE id = :id AND user_id = :user_id'
        );
        $statement->execute([
            'status' => $status,
            'id' => $bookingId,
            'user_id' => (int) $user['id'],
        ]);

        return [
            'booking' => $this->findUserBooking($bookingId, (int) $user['id']),
        ];
    }

    private function activeArtisanExists(int $artisanId): bool
    {
        $statement = $this->pdo->prepare(
            'SELECT id FROM artisans WHERE id = :id AND is_active = TRUE LIMIT 1'
        );
        $statement->execute(['id' => $artisanId]);

        return (bool) $statement->fetchColumn();
    }

    private function findUserBooking(int $bookingId, int $userId): ?array
    {
        $statement = $this->pdo->prepare(
            'SELECT b.id, b.user_id, b.artisan_id, a.name AS artisan_name, a.trade AS artisan_trade,
                    a.location AS artisan_location, b.service_description, b.booking_date,
                    b.status, b.created_at, b.updated_at
             FROM bookings b
             INNER JOIN artisans a ON a.id = b.artisan_id
             WHERE b.id = :id AND b.user_id = :user_id
             LIMIT 1'
        );
        $statement->execute([
            'id' => $bookingId,
            'user_id' => $userId,
        ]);

        $booking = $statement->fetch();

        return $booking ? $this->resource($booking) : null;
    }

    private function requiredInt(array $data, string $key): int
    {
        $value = $data[$key] ?? null;

        if (! is_int($value) && ! (is_string($value) && ctype_digit($value))) {
            throw new HttpException('Validation failed.', 422, [
                $key => [ucfirst(str_replace('_', ' ', $key)) . ' is required and must be an integer.'],
            ]);
        }

        return (int) $value;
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

    private function requiredDate(array $data, string $key): string
    {
        $value = $this->requiredString($data, $key);

        try {
            return (new DateTimeImmutable($value))->format('Y-m-d H:i:s');
        } catch (Exception) {
            throw new HttpException('Validation failed.', 422, [
                $key => [ucfirst(str_replace('_', ' ', $key)) . ' must be a valid date.'],
            ]);
        }
    }

    private function resource(array $booking): array
    {
        return [
            'id' => (int) $booking['id'],
            'user_id' => (int) $booking['user_id'],
            'artisan' => [
                'id' => (int) $booking['artisan_id'],
                'name' => $booking['artisan_name'],
                'trade' => $booking['artisan_trade'],
                'location' => $booking['artisan_location'],
            ],
            'service_description' => $booking['service_description'],
            'booking_date' => $booking['booking_date'],
            'status' => $booking['status'],
            'created_at' => $booking['created_at'],
            'updated_at' => $booking['updated_at'],
        ];
    }
}
