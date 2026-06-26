<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/razorpay.php';

require_role('owner');

function h($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function payment_status_label(?string $status, ?string $method): string
{
    $status = $status ?: 'pending';
    $method = $method ?: 'online';

    if ($status === 'pending' && $method === 'cash') {
        return 'Cash Pending';
    }

    if ($status === 'paid' && $method === 'cash') {
        return 'Paid (Cash)';
    }

    if ($status === 'failed' && $method === 'cash') {
        return 'Cash Rejected';
    }

    return ucfirst($status);
}

$me = me();
$owner_id = (int) ($me['role_id'] ?? 0);
if (!$owner_id) {
    $owner_id = (int) $me['user_id'];
    $_SESSION['role_id'] = $owner_id;
}

$diagnosis_id = (int) (($_POST['diagnosis_id'] ?? 0) ?: ($_GET['id'] ?? 0));
if (!$diagnosis_id) {
    redirect_to_route('farmer/payments');
}

$stmt = $conn->prepare(
    "SELECT
        d.diagnosis_id,
        d.vet_id,
        d.disease_name,
        d.diagnosis_date,
        d.diagnosis_charges,
        c.tag_number,
        c.owner_id,
        vu.name AS vet_name,
        dv.clinic_name,
        ou.name AS owner_name,
        ou.email AS owner_email,
        ou.phone AS owner_phone,
        dv.razorpay_account_id,
        dv.payment_account_status AS account_status,
        p.payment_id,
        p.status AS payment_status,
        p.payment_method,
        p.paid_at,
        p.failure_reason
     FROM diagnosis d
     JOIN cattle c ON d.cattle_id = c.cattle_id
     JOIN users vu ON d.vet_id = vu.user_id AND vu.role = 'vet'
     LEFT JOIN doctors dv ON dv.user_id = vu.user_id
     JOIN users ou ON c.owner_id = ou.user_id AND ou.role = 'owner'
     LEFT JOIN payments p ON p.diagnosis_id = d.diagnosis_id
     WHERE d.diagnosis_id = ? AND c.owner_id = ?"
);
$stmt->bind_param('ii', $diagnosis_id, $owner_id);
$stmt->execute();
$invoice = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$invoice || (float) $invoice['diagnosis_charges'] <= 0) {
    redirect_to_route('farmer/payments', ['message' => 'Invoice is not available.']);
}

if (($invoice['payment_status'] ?? '') === 'paid') {
    redirect_to_route('farmer/payments', ['message' => 'This invoice is already paid.']);
}

$amount = (float) $invoice['diagnosis_charges'];
$payment_status = $invoice['payment_status'] ?: 'pending';
$payment_method = $invoice['payment_method'] ?: 'online';
$doctor_ready = !empty($invoice['razorpay_account_id']) && ($invoice['account_status'] ?? '') === 'active';

$error = '';
$order = null;
$payment_id = (int) ($invoice['payment_id'] ?? 0);
$transfer_warning = '';
$uses_route_transfer = true;
$mode = trim((string) ($_GET['mode'] ?? ''));

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && isset($_POST['request_cash_payment'])) {
    if ($payment_id > 0) {
        $update = $conn->prepare(
            "UPDATE payments
             SET amount = ?,
                 payment_method = 'cash',
                 currency = 'INR',
                 status = 'pending',
                 razorpay_order_id = NULL,
                 razorpay_payment_id = NULL,
                 razorpay_signature = NULL,
                 razorpay_transfer_account = NULL,
                 razorpay_transfer_id = NULL,
                 failure_reason = NULL,
                 paid_at = NULL
             WHERE payment_id = ? AND owner_id = ? AND status <> 'paid'"
        );
        $update->bind_param('dii', $amount, $payment_id, $owner_id);
        $update->execute();
        $update->close();
    } else {
        $insert = $conn->prepare(
            "INSERT INTO payments
                (diagnosis_id, vet_id, owner_id, amount, payment_method, currency, status)
             VALUES (?, ?, ?, ?, 'cash', 'INR', 'pending')"
        );
        $insert->bind_param(
            'iiid',
            $invoice['diagnosis_id'],
            $invoice['vet_id'],
            $owner_id,
            $amount
        );
        $insert->execute();
        $insert->close();
    }

    redirect_to_route('farmer/payments', [
        'message' => 'Cash payment request sent. Your doctor will approve it after receiving the amount.',
    ]);
}

if ($mode === 'online') {
    if (!$doctor_ready) {
        $error = 'This doctor has not enabled Razorpay payments yet, but you can still choose cash payment below.';
    } elseif (!razorpay_is_configured()) {
        $error = 'Razorpay platform API keys are not configured right now. You can still choose cash payment below.';
    } else {
        try {
            if ($payment_id > 0) {
                $update = $conn->prepare(
                    "UPDATE payments
                     SET amount = ?,
                         payment_method = 'online',
                         currency = 'INR',
                         status = 'pending',
                         razorpay_order_id = NULL,
                         razorpay_payment_id = NULL,
                         razorpay_signature = NULL,
                         razorpay_transfer_account = ?,
                         razorpay_transfer_id = NULL,
                         failure_reason = NULL,
                         paid_at = NULL
                     WHERE payment_id = ? AND owner_id = ? AND status <> 'paid'"
                );
                $update->bind_param('dsii', $amount, $invoice['razorpay_account_id'], $payment_id, $owner_id);
                $update->execute();
                $update->close();
            } else {
                $insert = $conn->prepare(
                    "INSERT INTO payments
                        (diagnosis_id, vet_id, owner_id, amount, payment_method, currency, status, razorpay_transfer_account)
                     VALUES (?, ?, ?, ?, 'online', 'INR', 'pending', ?)"
                );
                $insert->bind_param(
                    'iiids',
                    $invoice['diagnosis_id'],
                    $invoice['vet_id'],
                    $owner_id,
                    $amount,
                    $invoice['razorpay_account_id']
                );
                $insert->execute();
                $payment_id = $conn->insert_id;
                $insert->close();
            }

            $payment_payload = [
                'payment_id' => $payment_id,
                'diagnosis_id' => $invoice['diagnosis_id'],
                'vet_id' => $invoice['vet_id'],
                'owner_id' => $owner_id,
                'amount' => $amount,
                'razorpay_account_id' => $invoice['razorpay_account_id'],
            ];
            $checkout_order = razorpay_create_checkout_order($payment_payload);
            $order = $checkout_order['order'];
            $transfer_warning = (string) ($checkout_order['warning'] ?? '');
            $uses_route_transfer = (bool) ($checkout_order['uses_route_transfer'] ?? true);
            $order_id = $order['id'] ?? '';
            $transfer_id = $order['transfers'][0]['id'] ?? null;

            $save_order = $conn->prepare(
                "UPDATE payments
                 SET razorpay_order_id = ?, razorpay_transfer_id = ?, status = 'pending', failure_reason = NULL
                 WHERE payment_id = ? AND owner_id = ?"
            );
            $save_order->bind_param('ssii', $order_id, $transfer_id, $payment_id, $owner_id);
            $save_order->execute();
            $save_order->close();

            $payment_method = 'online';
        } catch (Throwable $e) {
            $error = $e->getMessage();
            if ($payment_id) {
                $fail = $conn->prepare(
                    "UPDATE payments
                     SET status='failed', payment_method='online', failure_reason=?
                     WHERE payment_id=? AND owner_id=?"
                );
                $fail->bind_param('sii', $error, $payment_id, $owner_id);
                $fail->execute();
                $fail->close();
            }
        }
    }
}

$checkout_options = null;
if ($order && $error === '') {
    $checkout_options = [
        'key' => razorpay_key_id(),
        'amount' => (int) ($order['amount'] ?? razorpay_amount_to_paise($amount)),
        'currency' => 'INR',
        'name' => 'CattleCare',
        'description' => 'Consultation invoice #' . $invoice['diagnosis_id'],
        'order_id' => $order['id'],
        'prefill' => [
            'name' => $invoice['owner_name'],
            'email' => $invoice['owner_email'],
            'contact' => $invoice['owner_phone'],
        ],
        'notes' => [
            'payment_id' => (string) $payment_id,
            'diagnosis_id' => (string) $invoice['diagnosis_id'],
            'doctor' => 'Dr. ' . $invoice['vet_name'],
        ],
        'theme' => [
            'color' => '#2d6a35',
        ],
    ];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Pay Invoice - Farmer Portal</title>
    <link rel="stylesheet" href="/cattlev2/css/farmer.css">
</head>
<body>
<div class="layout">
    <?php include __DIR__ . '/../includes/sidebar_farmer.php'; ?>

    <div class="main">
        <div class="topbar">
            <h1>Pay Consultation</h1>
            <a href="<?= h(route_url('farmer/payments')) ?>" class="btn btn-secondary btn-sm">Back</a>
        </div>
        <div class="page-content">
            <?php if ($error): ?>
                <div class="alert alert-warning"><?= h($error) ?></div>
            <?php endif; ?>

            <div class="card" style="max-width:860px;">
                <div class="card-header"><h3>Invoice #<?= h($invoice['diagnosis_id']) ?></h3></div>
                <div class="card-body">
                    <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px;margin-bottom:18px;">
                        <div>
                            <label style="font-size:.72rem;font-weight:700;color:#8ab48e;text-transform:uppercase;">Doctor</label>
                            <p>Dr. <?= h($invoice['vet_name']) ?><br><small><?= h($invoice['clinic_name'] ?: '-') ?></small></p>
                        </div>
                        <div>
                            <label style="font-size:.72rem;font-weight:700;color:#8ab48e;text-transform:uppercase;">Cattle</label>
                            <p><?= h($invoice['tag_number']) ?></p>
                        </div>
                        <div>
                            <label style="font-size:.72rem;font-weight:700;color:#8ab48e;text-transform:uppercase;">Diagnosis</label>
                            <p><?= h($invoice['disease_name']) ?></p>
                        </div>
                        <div>
                            <label style="font-size:.72rem;font-weight:700;color:#8ab48e;text-transform:uppercase;">Date</label>
                            <p><?= h(date('d M Y', strtotime($invoice['diagnosis_date']))) ?></p>
                        </div>
                    </div>

                    <div style="background:#f5faf5;border:1px solid #d8edda;border-radius:8px;padding:18px;margin-bottom:18px;">
                        <div style="font-size:.8rem;color:#5a7a5e;text-transform:uppercase;font-weight:700;">Amount Payable</div>
                        <div style="font-size:2rem;font-weight:700;color:#2d6a35;">Rs. <?= number_format($amount, 2) ?></div>
                        <div style="font-size:.82rem;color:#5a7a5e;margin-top:6px;">
                            Current status:
                            <strong><?= h(payment_status_label($payment_status, $payment_method)) ?></strong>
                            <?php if (!empty($invoice['paid_at'])): ?>
                                on <?= h(date('d M Y', strtotime($invoice['paid_at']))) ?>
                            <?php endif; ?>
                        </div>
                        <?php if (!empty($invoice['failure_reason'])): ?>
                            <div style="font-size:.78rem;color:#b45309;margin-top:8px;">
                                <?= h($invoice['failure_reason']) ?>
                            </div>
                        <?php endif; ?>
                    </div>

                    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(280px,1fr));gap:16px;">
                        <div style="border:1px solid #d8edda;border-radius:12px;padding:18px;background:#fff;">
                            <h4 style="margin:0 0 10px;color:#1e5c23;">Online Payment</h4>
                            <?php if ($doctor_ready): ?>
                                <p style="font-size:.84rem;color:#5a7a5e;line-height:1.5;margin:0 0 14px;">
                                    Pay through Razorpay. The amount is linked to this doctor's payout account.
                                </p>
                                <?php if ($transfer_warning !== ''): ?>
                                    <div class="alert alert-warning" style="margin-bottom:14px;"><?= h($transfer_warning) ?></div>
                                <?php endif; ?>
                                <?php if ($checkout_options): ?>
                                    <?php if ($uses_route_transfer): ?>
                                        <div style="font-size:.78rem;color:#8ab48e;margin-bottom:12px;">Payment is routed to the doctor's linked account.</div>
                                    <?php else: ?>
                                        <div style="font-size:.78rem;color:#b7791f;margin-bottom:12px;">Payment will be collected online and settled to the doctor manually.</div>
                                    <?php endif; ?>
                                    <button type="button" id="payNowBtn" class="btn btn-primary">Pay Online Now</button>
                                <?php else: ?>
                                    <a href="<?= h(route_url('farmer/pay_invoice', ['id' => $invoice['diagnosis_id'], 'mode' => 'online'])) ?>" class="btn btn-primary">
                                        Continue to Online Payment
                                    </a>
                                <?php endif; ?>
                            <?php else: ?>
                                <p style="font-size:.84rem;color:#8a6d3b;line-height:1.5;margin:0;">
                                    Online payment is unavailable because this doctor has not enabled Razorpay yet.
                                </p>
                            <?php endif; ?>
                        </div>

                        <div style="border:1px solid #d8edda;border-radius:12px;padding:18px;background:#fff;">
                            <h4 style="margin:0 0 10px;color:#1e5c23;">Cash / Offline Payment</h4>
                            <p style="font-size:.84rem;color:#5a7a5e;line-height:1.5;margin:0 0 14px;">
                                Pay the doctor directly in cash. After receiving the amount, the respective doctor will approve the payment in their portal.
                            </p>
                            <?php if ($payment_status === 'pending' && $payment_method === 'cash'): ?>
                                <div class="alert alert-info" style="margin-bottom:14px;">
                                    Cash payment has already been requested. It will show as paid after the doctor approves it.
                                </div>
                            <?php endif; ?>
                            <form method="post">
                                <input type="hidden" name="diagnosis_id" value="<?= (int) $invoice['diagnosis_id'] ?>">
                                <button type="submit" name="request_cash_payment" value="1" class="btn btn-secondary">
                                    <?= ($payment_status === 'pending' && $payment_method === 'cash') ? 'Resend Cash Request' : 'Mark as Cash Payment' ?>
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php if ($checkout_options): ?>
<form method="post" action="<?= h(route_url('farmer/razorpay_callback')) ?>" id="paymentCallbackForm">
    <input type="hidden" name="payment_id" value="<?= h($payment_id) ?>">
    <input type="hidden" name="razorpay_order_id" id="razorpayOrderId">
    <input type="hidden" name="razorpay_payment_id" id="razorpayPaymentId">
    <input type="hidden" name="razorpay_signature" id="razorpaySignature">
    <input type="hidden" name="failure_reason" id="failureReason">
</form>
<script src="https://checkout.razorpay.com/v1/checkout.js"></script>
<script>
var options = <?= json_encode($checkout_options, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;
options.handler = function (response) {
    document.getElementById('razorpayOrderId').value = response.razorpay_order_id || '';
    document.getElementById('razorpayPaymentId').value = response.razorpay_payment_id || '';
    document.getElementById('razorpaySignature').value = response.razorpay_signature || '';
    document.getElementById('paymentCallbackForm').submit();
};
options.modal = {
    ondismiss: function () {
        window.location.href = <?= json_encode(route_url('farmer/payments', ['message' => 'Payment was cancelled.'])) ?>;
    }
};

var razorpay = new Razorpay(options);
document.getElementById('payNowBtn').addEventListener('click', function () {
    razorpay.open();
});
</script>
<?php endif; ?>
</body>
</html>
<?php $conn->close(); ?>
