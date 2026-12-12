<?php
/**
 * POST /api/auth/register.php
 * Registers a new farmer account with optional hierarchical location & profile.
 */

declare(strict_types=1);

require_once __DIR__ . '/../../includes/auth-check.php';

requireHttpMethod('POST');
startSecureSession();

$input = getJsonBody();
if (empty($input)) {
    $input = $_POST;
}

if (!verifyCsrfToken($input['csrf_token'] ?? null)) {
    jsonError('Invalid or expired security token. Please refresh and try again.', 403);
}

$fullName = trim((string) ($input['full_name'] ?? ''));
$email = strtolower(trim((string) ($input['email'] ?? '')));
$phone = preg_replace('/\s+/', '', trim((string) ($input['phone'] ?? '')));
$password = (string) ($input['password'] ?? '');
$confirmPassword = (string) ($input['confirm_password'] ?? '');
$preferredLang = trim((string) ($input['preferred_lang'] ?? DEFAULT_LANGUAGE));
$locationId = isset($input['location_id']) && $input['location_id'] !== '' ? (int) $input['location_id'] : null;
$farmingType = trim((string) ($input['farming_type'] ?? 'mixed'));
$addressLine = trim((string) ($input['address_line'] ?? ''));

$errors = [];
if (mb_strlen($fullName) < 2 || mb_strlen($fullName) > 120) {
    $errors['full_name'] = 'Full name must be between 2 and 120 characters.';
}
if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 191) {
    $errors['email'] = 'Please enter a valid email address.';
}
if ($phone !== '' && !preg_match('/^[0-9+\-]{7,20}$/', $phone)) {
    $errors['phone'] = 'Phone number must be 7 to 20 digits.';
}
if (strlen($password) < 8) {
    $errors['password'] = 'Password must be at least 8 characters long.';
}
if ($password !== $confirmPassword) {
    $errors['confirm_password'] = 'Passwords do not match.';
}
if (!array_key_exists($preferredLang, SUPPORTED_LANGUAGES)) {
    $preferredLang = DEFAULT_LANGUAGE;
}
if (!in_array($farmingType, ['irrigated', 'rainfed', 'mixed'], true)) {
    $farmingType = 'mixed';
}

if (!empty($errors)) {
    jsonError('Please correct the registration errors.', 422, $errors);
}

try {
    $pdo = getDBConnection();

    // Check email / phone uniqueness
    $dupStmt = $pdo->prepare('SELECT id, email, phone FROM users WHERE email = :email OR (:phone_check <> "" AND phone = :phone_val) LIMIT 1');
    $dupStmt->execute([
        ':email' => $email,
        ':phone_check' => $phone,
        ':phone_val' => $phone,
    ]);
    $existing = $dupStmt->fetch();
    if ($existing) {
        if (strtolower((string) $existing['email']) === $email) {
            jsonError('An account with this email address already exists.', 409, ['email' => 'Email is already registered.']);
        }
        jsonError('An account with this phone number already exists.', 409, ['phone' => 'Phone number is already registered.']);
    }

    // Validate optional location_id
    if ($locationId !== null) {
        $locStmt = $pdo->prepare('SELECT id FROM locations WHERE id = :id AND is_active = 1 LIMIT 1');
        $locStmt->execute([':id' => $locationId]);
        if (!$locStmt->fetchColumn()) {
            $locationId = null;
        }
    }

    $pdo->beginTransaction();

    $insertUser = $pdo->prepare(
        'INSERT INTO users (full_name, email, phone, password_hash, role, preferred_lang, status, last_login_at)
         VALUES (:full_name, :email, :phone, :password_hash, "farmer", :preferred_lang, "active", NOW())'
    );
    $insertUser->execute([
        ':full_name' => $fullName,
        ':email' => $email,
        ':phone' => $phone !== '' ? $phone : null,
        ':password_hash' => password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]),
        ':preferred_lang' => $preferredLang,
    ]);
    $userId = (int) $pdo->lastInsertId();

    $insertProfile = $pdo->prepare(
        'INSERT INTO farmer_profiles (user_id, location_id, address_line, farming_type)
         VALUES (:user_id, :location_id, :address_line, :farming_type)'
    );
    $insertProfile->execute([
        ':user_id' => $userId,
        ':location_id' => $locationId,
        ':address_line' => $addressLine !== '' ? mb_substr($addressLine, 0, 255) : null,
        ':farming_type' => $farmingType,
    ]);

    $pdo->commit();

    session_regenerate_id(true);
    $_SESSION['user'] = [
        'id' => $userId,
        'full_name' => $fullName,
        'email' => $email,
        'role' => 'farmer',
        'preferred_lang' => $preferredLang,
    ];
    $_SESSION['preferred_lang'] = $preferredLang;
    $_SESSION['last_activity'] = time();
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

    logAudit($userId, 'farmer_registered', 'user', $userId, [
        'location_id' => $locationId,
        'preferred_lang' => $preferredLang,
    ]);

    jsonResponse([
        'success' => true,
        'message' => 'Registration successful. Welcome to AgriPulse!',
        'user' => $_SESSION['user'],
        'redirect' => appUrl('farmer/dashboard.php'),
    ], 201);
} catch (Throwable $e) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('Registration error: ' . $e->getMessage());
    jsonError('Registration failed due to a server error. Please try again.', 500);
}
