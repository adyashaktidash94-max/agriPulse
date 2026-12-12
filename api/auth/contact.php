<?php
/**
 * POST /api/auth/contact.php
 * Persists public contact form inquiries securely.
 */

declare(strict_types=1);

require_once __DIR__ . '/../../includes/functions.php';

requireHttpMethod('POST');
startSecureSession();

$input = getJsonBody();
if (empty($input)) {
    $input = $_POST;
}

if (!verifyCsrfToken($input['csrf_token'] ?? null)) {
    jsonError('Invalid or expired security token. Please refresh and try again.', 403);
}

$name = trim((string) ($input['name'] ?? ''));
$email = strtolower(trim((string) ($input['email'] ?? '')));
$subject = trim((string) ($input['subject'] ?? ''));
$message = trim((string) ($input['message'] ?? ''));

$errors = [];
if (mb_strlen($name) < 2 || mb_strlen($name) > 120) {
    $errors['name'] = 'Please enter your full name (2-120 characters).';
}
if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 191) {
    $errors['email'] = 'Please enter a valid email address.';
}
if (mb_strlen($subject) < 3 || mb_strlen($subject) > 180) {
    $errors['subject'] = 'Please enter a subject (3-180 characters).';
}
if (mb_strlen($message) < 10 || mb_strlen($message) > 3000) {
    $errors['message'] = 'Please enter a detailed message (at least 10 characters).';
}

if (!empty($errors)) {
    jsonError('Please review the form errors.', 422, $errors);
}

try {
    $pdo = getDBConnection();
    $stmt = $pdo->prepare(
        'INSERT INTO contact_messages (name, email, subject, message) VALUES (:name, :email, :subject, :message)'
    );
    $stmt->execute([
        ':name' => $name,
        ':email' => $email,
        ':subject' => $subject,
        ':message' => $message,
    ]);

    jsonResponse([
        'success' => true,
        'message' => 'Thank you! Your inquiry has been recorded and our AgriTech support team will respond shortly.',
    ], 201);
} catch (Throwable $e) {
    error_log('Contact form error: ' . $e->getMessage());
    jsonError('Unable to submit your message right now. Please try again later.', 500);
}
