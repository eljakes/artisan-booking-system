<?php

declare(strict_types=1);

use App\Database;

require __DIR__ . '/bootstrap.php';

$pdo = Database::connect();

$artisans = [
    [
        'name' => 'Ama Mensah',
        'email' => 'ama.mensah@example.com',
        'phone' => '+233241112233',
        'trade' => 'Plumber',
        'location' => 'Accra',
        'bio' => 'Residential plumbing repairs, installations, and emergency leak fixes.',
        'hourly_rate' => 85.00,
    ],
    [
        'name' => 'Kwame Boateng',
        'email' => 'kwame.boateng@example.com',
        'phone' => '+233242223344',
        'trade' => 'Electrician',
        'location' => 'Kumasi',
        'bio' => 'Electrical wiring, fixture installation, inspection, and troubleshooting.',
        'hourly_rate' => 95.00,
    ],
    [
        'name' => 'Efua Addo',
        'email' => 'efua.addo@example.com',
        'phone' => '+233243334455',
        'trade' => 'Carpenter',
        'location' => 'Tema',
        'bio' => 'Custom furniture, door repairs, cabinets, and wood finishing.',
        'hourly_rate' => 90.00,
    ],
];

$sql = 'INSERT INTO artisans (name, email, phone, trade, location, bio, hourly_rate)
        VALUES (:name, :email, :phone, :trade, :location, :bio, :hourly_rate)
        ON CONFLICT (email) DO NOTHING';

$statement = $pdo->prepare($sql);

foreach ($artisans as $artisan) {
    $statement->execute($artisan);
}

echo "Seeded PostgreSQL artisans.\n";
