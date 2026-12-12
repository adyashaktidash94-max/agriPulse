<?php
/**
 * GET / POST /api/farmer/profile.php
 * Manages farmer profile, location hierarchy, language preference, and password changes.
 */

declare(strict_types=1);

require_once __DIR__ . '/../../includes/auth-check.php';

$user = requireRole('farmer', true);
$method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');

try {
    $pdo = getDBConnection();

    if ($method === 'GET') {
        $stmt = $pdo->prepare(
            'SELECT u.id, u.full_name, u.email, u.phone, u.preferred_lang, u.created_at,
                    fp.location_id, fp.address_line, fp.experience_years, fp.farming_type, fp.sms_opt_in,
                    l.state, l.district, l.block, l.village, l.pincode
             FROM users u
             LEFT JOIN farmer_profiles fp ON fp.user_id = u.id
             LEFT JOIN locations l ON l.id = fp.location_id
             WHERE u.id = :id
             LIMIT 1'
        );
        $stmt->execute([':id' => (int) $user['id']]);
        $profile = $stmt->fetch();

        jsonResponse([
            'success' => true,
            'profile' => $profile ?: $user,
        ]);
    }

    if ($method !== 'POST') {
        jsonError('Method not allowed.', 405);
    }

    $input = getJsonBody();
    if (empty($input)) {
        $input = $_POST;
    }

    if (!verifyCsrfToken($input['csrf_token'] ?? null)) {
        jsonError('Invalid or expired security token.', 403);
    }

    $action = trim((string) ($input['action'] ?? 'update_profile'));

    if ($action === 'change_password') {
        $currentPassword = (string) ($input['current_password'] ?? '');
        $newPassword = (string) ($input['new_password'] ?? '');
        $confirmPassword = (string) ($input['confirm_password'] ?? '');

        $errors = [];
        if ($currentPassword === '') {
            $errors['current_password'] = 'Current password is required.';
        }
        if (strlen($newPassword) < 8) {
            $errors['new_password'] = 'New password must be at least 8 characters.';
        }
        if ($newPassword !== $confirmPassword) {
            $errors['confirm_password'] = 'New passwords do not match.';
        }
        if (!empty($errors)) {
            jsonError('Please review password fields.', 422, $errors);
        }

        $pwStmt = $pdo->prepare('SELECT password_hash FROM users WHERE id = :id LIMIT 1');
        $pwStmt->execute([':id' => (int) $user['id']]);
        $hash = (string) $pwStmt->fetchColumn();

        if (!password_verify($currentPassword, $hash)) {
            jsonError('Current password is incorrect.', 422, ['current_password' => 'Incorrect current password.']);
        }

        $newHash = password_hash($newPassword, PASSWORD_BCRYPT, ['cost' => 12]);
        $pdo->prepare('UPDATE users SET password_hash = :hash WHERE id = :id')
            ->execute([':hash' => $newHash, ':id' => (int) $user['id']]);

        logAudit((int) $user['id'], 'password_changed', 'user', (int) $user['id']);
        jsonResponse(['success' => true, 'message' => 'Password updated successfully.']);
    }

    // Default: update_profile
    $fullName = trim((string) ($input['full_name'] ?? ''));
    $phone = preg_replace('/\s+/', '', trim((string) ($input['phone'] ?? '')));
    $preferredLang = trim((string) ($input['preferred_lang'] ?? DEFAULT_LANGUAGE));
    $locationId = isset($input['location_id']) && $input['location_id'] !== '' ? (int) $input['location_id'] : null;
    $addressLine = trim((string) ($input['address_line'] ?? ''));
    $experienceYears = isset($input['experience_years']) && $input['experience_years'] !== '' ? (int) $input['experience_years'] : null;
    $farmingType = trim((string) ($input['farming_type'] ?? 'mixed'));
    $smsOptIn = !empty($input['sms_opt_in']) ? 1 : 0;

    $errors = [];
    if (mb_strlen($fullName) < 2 || mb_strlen($fullName) > 120) {
        $errors['full_name'] = 'Full name must be between 2 and 120 characters.';
    }
    if ($phone !== '' && !preg_match('/^[0-9+\-]{7,20}$/', $phone)) {
        $errors['phone'] = 'Phone number must be 7 to 20 digits.';
    }
    if (!array_key_exists($preferredLang, SUPPORTED_LANGUAGES)) {
        $errors['preferred_lang'] = 'Unsupported language selection.';
    }
    if ($experienceYears !== null && ($experienceYears < 0 || $experienceYears > 80)) {
        $errors['experience_years'] = 'Experience years must be between 0 and 80.';
    }
    if (!in_array($farmingType, ['irrigated', 'rainfed', 'mixed'], true)) {
        $farmingType = 'mixed';
    }

    if (!empty($errors)) {
        jsonError('Please fix the highlighted profile fields.', 422, $errors);
    }

    if ($phone !== '') {
        $dupPhone = $pdo->prepare('SELECT id FROM users WHERE phone = :phone AND id <> :id LIMIT 1');
        $dupPhone->execute([':phone' => $phone, ':id' => (int) $user['id']]);
        if ($dupPhone->fetchColumn()) {
            jsonError('This mobile number is already linked to another account.', 409, ['phone' => 'Phone number already in use.']);
        }
    }

    if ($locationId !== null) {
        $locStmt = $pdo->prepare('SELECT id FROM locations WHERE id = :id AND is_active = 1 LIMIT 1');
        $locStmt->execute([':id' => $locationId]);
        if (!$locStmt->fetchColumn()) {
            $locationId = null;
        }
    }

    $pdo->beginTransaction();

    $pdo->prepare(
        'UPDATE users SET full_name = :full_name, phone = :phone, preferred_lang = :preferred_lang WHERE id = :id'
    )->execute([
        ':full_name' => $fullName,
        ':phone' => $phone !== '' ? $phone : null,
        ':preferred_lang' => $preferredLang,
        ':id' => (int) $user['id'],
    ]);

    $pdo->prepare(
        'INSERT INTO farmer_profiles (user_id, location_id, address_line, experience_years, farming_type, sms_opt_in)
         VALUES (:user_id, :location_id, :address_line, :experience_years, :farming_type, :sms_opt_in)
         ON DUPLICATE KEY UPDATE
            location_id = VALUES(location_id),
            address_line = VALUES(address_line),
            experience_years = VALUES(experience_years),
            farming_type = VALUES(farming_type),
            sms_opt_in = VALUES(sms_opt_in)'
    )->execute([
        ':user_id' => (int) $user['id'],
        ':location_id' => $locationId,
        ':address_line' => $addressLine !== '' ? mb_substr($addressLine, 0, 255) : null,
        ':experience_years' => $experienceYears,
        ':farming_type' => $farmingType,
        ':sms_opt_in' => $smsOptIn,
    ]);

    $pdo->commit();

    $_SESSION['user']['full_name'] = $fullName;
    $_SESSION['user']['preferred_lang'] = $preferredLang;
    $_SESSION['preferred_lang'] = $preferredLang;

    logAudit((int) $user['id'], 'profile_updated', 'farmer_profile', (int) $user['id'], [
        'location_id' => $locationId,
        'preferred_lang' => $preferredLang,
    ]);

    jsonResponse([
        'success' => true,
        'message' => 'Profile and preferences saved successfully.',
    ]);
} catch (Throwable $e) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('Farmer profile API error: ' . $e->getMessage());
    jsonError('Unable to process profile request.', 500);
}
