<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/razorpay.php';

require_role('owner');

$me = me();
$owner_id = (int) ($me['role_id'] ?? 0);
if (!$owner_id) {
    $owner_id = (int) $me['user_id'];
    $_SESSION['role_id'] = $owner_id;
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    redirect_to_route('farmer/payments');
}

$payment_id = (int) ($_POST['payment_id'] ?? 0);
$razorpay_order_id = trim($_POST['razorpay_order_id'] ?? '');
$razorpay_payment_id = trim($_POST['razorpay_payment_id'] ?? '');
$razorpay_signature = trim($_POST['razorpay_signature'] ?? '');
$failure_reason = trim($_POST['failure_reason'] ?? '');

if (!$payment_id || $razorpay_order_id === '') {
    redirect_to_route('farmer/payments', ['message' => 'Invalid payment response.']);
}

$stmt = $conn->prepare(
    "SELECT payment_id, status, razorpay_order_id
     FROM payments
     WHERE payment_id = ? AND owner_id = ?
     LIMIT 1"
);
$stmt->bind_param('ii', $payment_id, $owner_id);
$stmt->execute();
$payment = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$payment) {
    redirect_to_route('farmer/payments', ['message' => 'Payment record was not found.']);
}

if ($payment['status'] === 'paid') {
    redirect_to_route('farmer/payments', ['message' => 'Payment is already marked paid.']);
}

if (!hash_equals((string) $payment['razorpay_order_id'], $razorpay_order_id)) {
    $message = 'Razorpay order mismatch.';
    $fail = $conn->prepare("UPDATE payments SET status='failed', failure_reason=? WHERE payment_id=? AND owner_id=?");
    $fail->bind_param('sii', $message, $payment_id, $owner_id);
    $fail->execute();
    $fail->close();
    redirect_to_route('farmer/payments', ['message' => $message]);
}

if ($failure_reason !== '') {
    $fail = $conn->prepare("UPDATE payments SET status='failed', failure_reason=? WHERE payment_id=? AND owner_id=?");
    $fail->bind_param('sii', $failure_reason, $payment_id, $owner_id);
    $fail->execute();
    $fail->close();
    redirect_to_route('farmer/payments', ['message' => 'Payment failed. Please try again.']);
}

if ($razorpay_payment_id === '' || $razorpay_signature === '') {
    $message = 'Missing Razorpay payment verification data.';
    $fail = $conn->prepare("UPDATE payments SET status='failed', failure_reason=? WHERE payment_id=? AND owner_id=?");
    $fail->bind_param('sii', $message, $payment_id, $owner_id);
    $fail->execute();
    $fail->close();
    redirect_to_route('farmer/payments', ['message' => $message]);
}

if (!razorpay_verify_signature($razorpay_order_id, $razorpay_payment_id, $razorpay_signature)) {
    $message = 'Payment signature verification failed.';
    $fail = $conn->prepare("UPDATE payments SET status='failed', razorpay_payment_id=?, razorpay_signature=?, failure_reason=? WHERE payment_id=? AND owner_id=?");
    $fail->bind_param('sssii', $razorpay_payment_id, $razorpay_signature, $message, $payment_id, $owner_id);
    $fail->execute();
    $fail->close();
    redirect_to_route('farmer/payments', ['message' => $message]);
}

$paid = $conn->prepare(
    "UPDATE payments
     SET status='paid', razorpay_payment_id=?, razorpay_signature=?, failure_reason=NULL, paid_at=NOW()
     WHERE payment_id=? AND owner_id=?"
);
$paid->bind_param('ssii', $razorpay_payment_id, $razorpay_signature, $payment_id, $owner_id);
$paid->execute();
$paid->close();

redirect_to_route('farmer/payments', ['message' => 'Payment completed successfully.']);
