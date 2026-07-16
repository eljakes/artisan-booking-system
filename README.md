# Artisan Booking System API

A small PHP API for FixAm that lets clients register, log in, browse artisans, create bookings, and update booking status. It uses PDO with PostgreSQL.

## Requirements

- PHP 8.1 or newer
- PostgreSQL 13+
- PHP `pdo_pgsql` extension
- Composer is optional. The app includes its own simple autoloader, but Composer scripts are available if you prefer them.

## Setup

1. Copy the environment file:

   ```bash
   cp .env.example .env
   ```

2. Update `.env` with your PostgreSQL credentials.

   ```env
   DB_HOST=127.0.0.1
   DB_PORT=5432
   DB_DATABASE=artisan_booking
   DB_USERNAME=postgres
   DB_PASSWORD=secret
   ```

   You can also use a PostgreSQL database URL:

   ```env
   DATABASE_URL=pgsql://postgres:secret@127.0.0.1:5432/artisan_booking
   ```

3. Create the PostgreSQL database:

   ```bash
   createdb artisan_booking
   ```

4. Run migrations and seed sample artisans:

   ```bash
   php scripts/migrate.php
   php scripts/seed.php
   ```

5. Start the API:

   ```bash
   php -S 127.0.0.1:8000 -t public public/index.php
   ```

   If you use Composer, you can also run:

   ```bash
   composer serve
   ```

## Endpoints

### Health Check

```http
GET /api/health
```

### Register

```http
POST /api/register
Content-Type: application/json
```

```json
{
  "name": "Jane Client",
  "email": "jane@example.com",
  "password": "password123"
}
```

Returns the user and a bearer token.

### Log In

```http
POST /api/login
Content-Type: application/json
```

```json
{
  "email": "jane@example.com",
  "password": "password123"
}
```

### List Artisans

```http
GET /api/artisans
```

Optional filters:

```http
GET /api/artisans?trade=plumber&location=accra
```

### List My Bookings

```http
GET /api/bookings
Authorization: Bearer YOUR_TOKEN
```

### Create Booking

```http
POST /api/bookings
Authorization: Bearer YOUR_TOKEN
Content-Type: application/json
```

```json
{
  "artisan_id": 1,
  "service_description": "Fix leaking kitchen sink",
  "booking_date": "2026-08-01 10:00:00"
}
```

### Update Booking Status

```http
PATCH /api/bookings/1/status
Authorization: Bearer YOUR_TOKEN
Content-Type: application/json
```

```json
{
  "status": "confirmed"
}
```

Allowed statuses are `pending`, `confirmed`, `completed`, and `cancelled`.

## Project Structure

```text
public/index.php           API front controller and routing
src/Database.php           PDO database connection
src/Auth.php               Bearer token authentication
src/Controllers/           Endpoint controllers
src/Support/               Request, response, env, and exception helpers
scripts/migrate.php        PostgreSQL schema setup
scripts/seed.php           Sample artisan data
```
