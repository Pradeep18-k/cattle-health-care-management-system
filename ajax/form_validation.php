<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/password_policy.php';

header('Content-Type: application/json; charset=UTF-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

function respond_json(array $payload, int $status = 200): void
{
    http_response_code($status);
    echo json_encode($payload);
    exit;
}

function password_rule_checks(string $password): array
{
    return [
        'length' => strlen($password) >= 8,
        'uppercase' => preg_match('/[A-Z]/', $password) === 1,
        'lowercase' => preg_match('/[a-z]/', $password) === 1,
        'digit' => preg_match('/[0-9]/', $password) === 1,
        'special' => preg_match('/[^A-Za-z0-9]/', $password) === 1,
    ];
}

$action = trim($_POST['action'] ?? $_GET['action'] ?? '');

if ($action === '') {
    respond_json([
        'ok' => false,
        'message' => 'Validation action is required.',
    ], 400);
}

switch ($action) {
    case 'register_email':
        $email = trim($_POST['email'] ?? '');

        if ($email === '') {
            respond_json([
                'ok' => true,
                'valid' => false,
                'message' => 'Email is required.',
            ]);
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            respond_json([
                'ok' => true,
                'valid' => false,
                'message' => 'Please enter a valid email address.',
            ]);
        }

        $stmt = $conn->prepare("SELECT user_id FROM users WHERE email = ? LIMIT 1");
        $stmt->bind_param('s', $email);
        $stmt->execute();
        $stmt->store_result();
        $exists = $stmt->num_rows > 0;
        $stmt->close();

        respond_json([
            'ok' => true,
            'valid' => !$exists,
            'message' => $exists ? 'An account with this email already exists.' : 'Email is available.',
        ]);
        break;

    case 'registered_email':
        $email = trim($_POST['email'] ?? '');

        if ($email === '') {
            respond_json([
                'ok' => true,
                'valid' => false,
                'message' => 'Email is required.',
            ]);
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            respond_json([
                'ok' => true,
                'valid' => false,
                'message' => 'Please enter a valid email address.',
            ]);
        }

        $stmt = $conn->prepare("SELECT user_id FROM users WHERE email = ? LIMIT 1");
        $stmt->bind_param('s', $email);
        $stmt->execute();
        $stmt->store_result();
        $exists = $stmt->num_rows > 0;
        $stmt->close();

        respond_json([
            'ok' => true,
            'valid' => $exists,
            'message' => $exists ? 'Account found. You can continue.' : 'No account found with that email address.',
        ]);
        break;

    case 'password_policy':
        $password = (string) ($_POST['password'] ?? '');
        $checks = password_rule_checks($password);
        $valid = !in_array(false, $checks, true);

        respond_json([
            'ok' => true,
            'valid' => $valid,
            'message' => $valid ? 'Password looks good.' : PASSWORD_POLICY_MESSAGE,
            'checks' => $checks,
        ]);
        break;

    default:
        respond_json([
            'ok' => false,
            'message' => 'Unknown validation action.',
        ], 400);
}
