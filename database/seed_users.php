<?php
/**
 * One-Time Demo User Seeder (CLI or Local Setup)
 * Generates real bcrypt hashes via PHP password_hash() for initial testing.
 *
 * Usage (CLI): php database/seed_users.php
 */

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('This setup script may only be run from the command line.');
}

require_once __DIR__ . '/../config/database.php';

$pdo = getDBConnection();

$users = [
    [
        'full_name' => 'Dr. Ananya Panda (Agri Expert)',
        'email' => 'admin@agripulse.local',
        'phone' => '9800000001',
        'password' => 'Admin@1234',
        'role' => 'admin',
        'preferred_lang' => 'en',
    ],
    [
        'full_name' => 'Ramesh Pradhan',
        'email' => 'farmer@agripulse.local',
        'phone' => '9800000002',
        'password' => 'Farmer@1234',
        'role' => 'farmer',
        'preferred_lang' => 'en',
    ],
];

$stmt = $pdo->prepare(
    'INSERT INTO users (full_name, email, phone, password_hash, role, preferred_lang, status)
     VALUES (:full_name, :email, :phone, :password_hash, :role, :preferred_lang, "active")
     ON DUPLICATE KEY UPDATE full_name = VALUES(full_name)'
);

foreach ($users as $u) {
    $stmt->execute([
        ':full_name' => $u['full_name'],
        ':email' => $u['email'],
        ':phone' => $u['phone'],
        ':password_hash' => password_hash($u['password'], PASSWORD_BCRYPT, ['cost' => 12]),
        ':role' => $u['role'],
        ':preferred_lang' => $u['preferred_lang'],
    ]);
    echo "Seeded user: {$u['email']} ({$u['role']})\n";
}

// Create default farmer profile & sample farm if not present
$farmerStmt = $pdo->prepare('SELECT id FROM users WHERE email = :email LIMIT 1');
$farmerStmt->execute([':email' => 'farmer@agripulse.local']);
$farmerId = $farmerStmt->fetchColumn();

if ($farmerId) {
    $locId = $pdo->query("SELECT id FROM locations WHERE state = 'Odisha' AND district = 'Cuttack' LIMIT 1")->fetchColumn();
    $pdo->prepare(
        'INSERT IGNORE INTO farmer_profiles (user_id, location_id, address_line, experience_years, farming_type)
         VALUES (:uid, :lid, "Near Salepur Canal Road", 12, "irrigated")'
    )->execute([':uid' => $farmerId, ':lid' => $locId ?: null]);

    $pdo->prepare(
        'INSERT IGNORE INTO farms (farmer_id, location_id, farm_name, latitude, longitude, area_hectares, soil_type, irrigation_source, is_primary)
         VALUES (:fid, :lid, "East Canal Paddy Plot", 20.476500, 86.110800, 2.50, "Alluvial Clay Loam", "canal", 1)'
    )->execute([':fid' => $farmerId, ':lid' => $locId ?: null]);

    $farmStmt = $pdo->prepare('SELECT id FROM farms WHERE farmer_id = :fid LIMIT 1');
    $farmStmt->execute([':fid' => $farmerId]);
    $farmId = $farmStmt->fetchColumn();

    $paddyStmt = $pdo->prepare("SELECT id FROM crops WHERE crop_code = 'PADDY' LIMIT 1");
    $paddyStmt->execute();
    $paddyId = $paddyStmt->fetchColumn();

    $stageId = null;
    if ($paddyId) {
        $stageStmt = $pdo->prepare('SELECT id FROM crop_stages WHERE crop_id = :cid AND stage_order = 2 LIMIT 1');
        $stageStmt->execute([':cid' => $paddyId]);
        $stageId = $stageStmt->fetchColumn();
    }

    if ($farmId && $paddyId) {
        $pdo->prepare(
            'INSERT IGNORE INTO farm_crops (farm_id, crop_id, current_stage_id, sowing_date, planted_area_hectares, status)
             VALUES (:farm_id, :crop_id, :stage_id, DATE_SUB(CURDATE(), INTERVAL 35 DAY), 2.50, "active")'
        )->execute([
            ':farm_id' => $farmId,
            ':crop_id' => $paddyId,
            ':stage_id' => $stageId ?: null,
        ]);
    }
}

echo "User and sample farm seeding complete.\n";
