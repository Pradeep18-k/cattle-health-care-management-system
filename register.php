<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/includes/routes.php';
require_once __DIR__ . '/includes/password_policy.php';
require_once __DIR__ . '/includes/user_approval.php';

function generate_register_captcha(): void
{
    $_SESSION['register_captcha_code'] = (string) random_int(1000, 9999);
}

if (isset($_GET['refresh_captcha'])) {
    generate_register_captcha();

    header('Content-Type: application/json');
    echo json_encode([
        'captcha' => $_SESSION['register_captcha_code'],
    ]);
    exit;
}

// Redirect if already logged in
if (!empty($_SESSION['user_id'])) {
    redirect_role_home($_SESSION['role'] ?? null);
}

require_once __DIR__ . '/includes/db.php';
ensure_user_approval_schema($conn);

$error   = "";
$success = "";

// Preserve form values on validation failure
$f = [
    'name'        => '',
    'email'       => '',
    'phone'       => '',
    'role'        => '',
    'clinic_name' => '',
    'farm_name'   => '',
    'address'     => '',
    'district'    => '',
    'taluk'       => '',
];

if (empty($_SESSION['register_captcha_code'])) {
    generate_register_captcha();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // ── Collect & sanitize inputs ──────────────────────────
    $f['name']        = trim($_POST['name']        ?? '');
    $f['email']       = trim($_POST['email']       ?? '');
    $f['phone']       = trim($_POST['phone']       ?? '');
    $password         = trim($_POST['password']    ?? '');
    $confirm          = trim($_POST['confirm']     ?? '');
    $f['role']        = trim($_POST['role']        ?? '');
    $f['clinic_name'] = trim($_POST['clinic_name'] ?? '');
    $f['farm_name']   = trim($_POST['farm_name']   ?? '');
    $f['address']     = trim($_POST['address']     ?? '');
    $f['district']    = trim($_POST['district']    ?? '');
    $f['taluk']       = trim($_POST['taluk']       ?? '');
    $captcha          = trim($_POST['captcha']     ?? '');
    $expectedCaptcha  = $_SESSION['register_captcha_code'] ?? '';

    // ── Validation ─────────────────────────────────────────
    if (empty($f['name']) || empty($f['email']) || empty($f['phone']) ||
        empty($password)  || empty($f['role'])) {
        $error = "All required fields must be filled in.";

    } elseif (!filter_var($f['email'], FILTER_VALIDATE_EMAIL)) {
        $error = "Please enter a valid email address.";

    } elseif (!preg_match('/^[0-9]{10}$/', $f['phone'])) {
        $error = "Phone number must be exactly 10 digits.";

    } elseif (!is_valid_password_policy($password)) {
        $error = PASSWORD_POLICY_MESSAGE;

    } elseif ($password !== $confirm) {
        $error = "Passwords do not match.";

    } elseif (!in_array($f['role'], ['vet', 'owner'])) {
        $error = "Invalid role selected.";

    } elseif ($f['role'] === 'vet' && empty($f['clinic_name'])) {
        $error = "Clinic name is required for Veterinarian registration.";

    } elseif ($f['role'] === 'owner' && empty($f['address'])) {
        $error = "Farm address is required for Owner registration.";

    } elseif ($f['role'] === 'owner' && empty($f['district'])) {
        $error = "District is required for Owner registration.";

    } elseif ($captcha === '') {
        $error = "Please enter the CAPTCHA code.";

    } elseif (!preg_match('/^[0-9]{4}$/', $captcha)) {
        $error = "CAPTCHA code must be exactly 4 digits.";

    } elseif (!hash_equals((string) $expectedCaptcha, $captcha)) {
        $error = "Incorrect CAPTCHA code. Please try again.";

    } else {

        // ── Check duplicate email ──────────────────────────
        $chk = $conn->prepare("SELECT user_id FROM users WHERE email = ? LIMIT 1");
        $chk->bind_param("s", $f['email']);
        $chk->execute();
        $chk->store_result();

        if ($chk->num_rows > 0) {
            $error = "An account with this email already exists.";
        } else {

            // ── Hash password ──────────────────────────────
            $hashed = password_hash($password, PASSWORD_BCRYPT);

            // ── BEGIN TRANSACTION ──────────────────────────
            $conn->begin_transaction();

            try {

                // ── Step 1: Insert into users ──────────────
                // Store clinic_name / address in users table too
                // (matches your schema: users has both columns)
                $approval_status = $f['role'] === 'admin' ? 'approved' : 'pending';

                $s1 = $conn->prepare(
                    "INSERT INTO users
                        (name, email, password, phone, role, approval_status)
                     VALUES (?, ?, ?, ?, ?, ?)"
                );
                $s1->bind_param(
                    "ssssss",
                    $f['name'], $f['email'], $hashed,
                    $f['phone'], $f['role'], $approval_status
                );

                if (!$s1->execute()) {
                    throw new Exception("Failed to create user account.");
                }

                $user_id = (int) $conn->insert_id;
                $s1->close();

                // ── Step 2: Insert into role table ─────────
                // ── COMMIT ─────────────────────────────────
                if ($f['role'] === 'vet') {
                    $s2 = $conn->prepare(
                        "INSERT INTO doctors (user_id, clinic_name)
                         VALUES (?, ?)"
                    );
                    $s2->bind_param("is", $user_id, $f['clinic_name']);
                } else {
                    $s2 = $conn->prepare(
                        "INSERT INTO farmers (user_id, farm_name, address, district, taluk)
                         VALUES (?, ?, ?, ?, ?)"
                    );
                    $s2->bind_param("issss", $user_id, $f['farm_name'], $f['address'], $f['district'], $f['taluk']);
                }

                if (!$s2->execute()) {
                    throw new Exception("Failed to create role profile.");
                }

                $s2->close();

                $conn->commit();

                $success = "Registration request submitted successfully. Please wait for admin approval before logging in.";
                unset($_SESSION['register_captcha_code']);
                generate_register_captcha();

                // Clear form
                $f = array_fill_keys(array_keys($f), '');

            } catch (Exception $e) {
                // ── ROLLBACK on any failure ────────────────
                $conn->rollback();
                $error = "Registration failed: " . $e->getMessage() . " Please try again.";
            }
        }

        $chk->close();
    }

    if ($error !== '') {
        generate_register_captcha();
    }
}

$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register — Cattle Healthcare</title>
    <link rel="stylesheet" href="/cattlev2/css/register.css">
    <link rel="stylesheet" href="/cattlev2/css/form-validation.css">
</head>
<body>

<div class="register-card">

    <!-- ── Left: Image Panel ── -->
    <div class="image-panel">
        <img
            src="/cattlev2/assets/cow.png"
            alt="Cattle Healthcare"
            onerror="this.outerHTML='<div style=\'font-size:90px;text-align:center\'>🐄</div>'"
        >
        <div class="tagline">
            <strong>CattleCare</strong>
            Livestock Health<br>Management System
        </div>
    </div>

    <!-- ── Right: Form Panel ── -->
    <div class="form-panel">
        <h1>Create Account</h1>
        <p class="subtitle">Register as a Veterinarian or Farmer</p>

        <?php if (!empty($success)): ?>
            <div class="alert alert-success">
                ✅ <?= htmlspecialchars($success) ?>
                <a href="<?= htmlspecialchars(route_url('login')) ?>" style="font-weight:600;margin-left:6px;">Login now →</a>
            </div>
        <?php endif; ?>

        <?php if (!empty($error)): ?>
            <div class="alert alert-danger">⚠️ <?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <form method="post" action="<?= htmlspecialchars(route_url('register')) ?>" id="regForm">

            <!-- Row 1: Name + Phone -->
            <div class="form-row">
                <div class="input-group">
                    <label>Full Name *</label>
                    <input
                        type="text"
                        name="name"
                        placeholder="Your full name"
                        value="<?= htmlspecialchars($f['name']) ?>"
                        required
                    >
                </div>
                <div class="input-group">
                    <label>Phone Number *</label>
                    <input
                        type="tel"
                        id="registerPhone"
                        name="phone"
                        placeholder="10-digit number"
                        value="<?= htmlspecialchars($f['phone']) ?>"
                        maxlength="10"
                        required
                    >
                </div>
            </div>

            <!-- Row 2: Email -->
            <div class="form-row single">
                <div class="input-group">
                    <label>Email Address *</label>
                    <input
                        type="email"
                        id="registerEmail"
                        name="email"
                        placeholder="you@example.com"
                        value="<?= htmlspecialchars($f['email']) ?>"
                        required
                    >
                </div>
            </div>

            <!-- Row 3: Password + Confirm -->
            <div class="form-row">
                <div class="input-group">
                    <label>Password *</label>
                    <div class="password-field" data-password-toggle>
                        <input
                            type="password"
                            name="password"
                            placeholder="Min. 8 chars, Aa, 1, @"
                            id="pw"
                            minlength="8"
                            pattern="<?= htmlspecialchars(PASSWORD_POLICY_PATTERN) ?>"
                            title="<?= htmlspecialchars(PASSWORD_POLICY_MESSAGE) ?>"
                            required
                        >
                        <button
                            type="button"
                            class="password-toggle"
                            aria-label="Show password"
                            aria-pressed="false"
                            onclick="window.togglePasswordField && window.togglePasswordField(this)"
                            title="Show password"
                        ></button>
                    </div>
                </div>
                <div class="input-group">
                    <label>Confirm Password *</label>
                    <div class="password-field" data-password-toggle>
                        <input
                            type="password"
                            name="confirm"
                            placeholder="Re-enter password"
                            id="cpw"
                            minlength="8"
                            pattern="<?= htmlspecialchars(PASSWORD_POLICY_PATTERN) ?>"
                            title="<?= htmlspecialchars(PASSWORD_POLICY_MESSAGE) ?>"
                            required
                        >
                        <button
                            type="button"
                            class="password-toggle"
                            aria-label="Show password"
                            aria-pressed="false"
                            onclick="window.togglePasswordField && window.togglePasswordField(this)"
                            title="Show password"
                        ></button>
                    </div>
                </div>
            </div>

            <!-- Row 4: Role -->
            <div class="form-row single">
                <div class="input-group">
                    <label>Register As *</label>
                    <div class="select-wrap">
                        <select name="role" id="roleSelect" onchange="toggleFields()" required>
                            <option value="">— Select your role —</option>
                            <option value="vet"   <?= $f['role']==='vet'   ? 'selected':'' ?>>
                                🩺 Veterinarian
                            </option>
                            <option value="owner" <?= $f['role']==='owner' ? 'selected':'' ?>>
                                🌾 Farmer / Livestock Owner
                            </option>
                        </select>
                    </div>
                </div>
            </div>

            <!-- Vet: Clinic Name -->
            <div class="form-row single extra-field <?= $f['role']==='vet' ? 'visible':'' ?>" id="vetField">
                <div class="input-group">
                    <label>Clinic Name *</label>
                    <input
                        type="text"
                        id="clinicName"
                        name="clinic_name"
                        placeholder="Your veterinary clinic name"
                        value="<?= htmlspecialchars($f['clinic_name']) ?>"
                    >
                </div>
            </div>

            <!-- Owner: Farm Name + Address -->
            <div class="extra-field <?= $f['role']==='owner' ? 'visible':'' ?>" id="ownerFields">
                <div class="form-row">
                    <div class="input-group">
                        <label>Farm Name</label>
                        <input
                            type="text"
                            name="farm_name"
                            placeholder="Your farm name (optional)"
                            value="<?= htmlspecialchars($f['farm_name']) ?>"
                        >
                    </div>
                    <div class="input-group">
                        <label>Farm Address *</label>
                        <input
                            type="text"
                            id="ownerAddress"
                            name="address"
                            placeholder="Village / Town / District"
                            value="<?= htmlspecialchars($f['address']) ?>"
                        >
                    </div>
                </div>
                <div class="form-row">
                    <div class="input-group">
                        <label>District *</label>
                        <input
                            type="text"
                            id="ownerDistrict"
                            name="district"
                            placeholder="Enter district"
                            value="<?= htmlspecialchars($f['district']) ?>"
                        >
                    </div>
                    <div class="input-group">
                        <label>Taluk</label>
                        <input
                            type="text"
                            name="taluk"
                            placeholder="Enter taluk"
                            value="<?= htmlspecialchars($f['taluk']) ?>"
                        >
                    </div>
                </div>
            </div>

            <div class="captcha-group">
                <label for="captcha">Security Check *</label>
                <div class="captcha-row">
                    <div class="captcha-challenge">
                        <span class="captcha-code" id="captchaCode">
                            <?= htmlspecialchars($_SESSION['register_captcha_code'] ?? '') ?>
                        </span>
                        <button
                            type="button"
                            class="captcha-refresh"
                            id="refreshCaptcha"
                            aria-label="Refresh CAPTCHA"
                            title="Refresh CAPTCHA"
                        >
                            Refresh
                        </button>
                    </div>
                    <input
                        type="text"
                        id="captcha"
                        name="captcha"
                        placeholder="Enter code"
                        inputmode="numeric"
                        pattern="[0-9]{4}"
                        maxlength="4"
                        autocomplete="off"
                        required
                    >
                </div>
            </div>

            <button type="submit" class="btn-register">Create Account</button>

        </form>

        <p class="login-link">
            Already have an account? <a href="<?= htmlspecialchars(route_url('login')) ?>">Login Here</a>
        </p>
    </div>

</div>

<script>
// Show/hide role-specific fields
function toggleFields() {
    var role = document.getElementById('roleSelect').value;
    var vet   = document.getElementById('vetField');
    var owner = document.getElementById('ownerFields');

    vet.classList.remove('visible');
    owner.classList.remove('visible');

    if (role === 'vet')   vet.classList.add('visible');
    if (role === 'owner') owner.classList.add('visible');
}

// Run on page load to restore state after PHP validation failure
toggleFields();
</script>
<script>
document.getElementById('refreshCaptcha').addEventListener('click', function() {
    var button = this;
    var captchaCode = document.getElementById('captchaCode');
    var captchaInput = document.getElementById('captcha');

    button.disabled = true;
    button.textContent = 'Refreshing...';

    fetch(<?= json_encode(route_url('register', ['refresh_captcha' => 1])) ?> + '&_=' + Date.now(), {
        headers: {
            'X-Requested-With': 'XMLHttpRequest'
        },
        cache: 'no-store'
    })
        .then(function(response) {
            if (!response.ok) {
                throw new Error('Unable to refresh CAPTCHA');
            }
            return response.json();
        })
        .then(function(data) {
            captchaCode.textContent = data.captcha;
            captchaInput.value = '';
            captchaInput.focus();
        })
        .catch(function() {
            alert('Could not refresh CAPTCHA. Please try again.');
        })
        .finally(function() {
            button.disabled = false;
            button.textContent = 'Refresh';
        });
});
</script>
<script>
window.CATTLECARE_VALIDATION_URL = <?= json_encode(route_url('ajax/form_validation')) ?>;
</script>
<script src="<?= htmlspecialchars(app_url('assets/js/live-validation.js') . '?v=' . filemtime(__DIR__ . '/assets/js/live-validation.js')) ?>"></script>
<script src="<?= htmlspecialchars(app_url('assets/js/password-toggle.js') . '?v=' . filemtime(__DIR__ . '/assets/js/password-toggle.js')) ?>"></script>

</body>
</html>
