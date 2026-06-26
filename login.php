<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/includes/routes.php';
require_once __DIR__ . '/includes/user_approval.php';

function generate_login_captcha(): void
{
    $_SESSION['login_captcha_code'] = (string) random_int(1000, 9999);
}

if (isset($_GET['refresh_captcha'])) {
    generate_login_captcha();

    header('Content-Type: application/json');
    echo json_encode([
        'captcha' => $_SESSION['login_captcha_code'],
    ]);
    exit;
}

// Redirect if already logged in
if (!empty($_SESSION['user_id'])) {
    redirect_role_home($_SESSION['role'] ?? null);
}

require_once __DIR__ . '/includes/db.php';
ensure_user_approval_schema($conn);

$error = "";

if (empty($_SESSION['login_captcha_code'])) {
    generate_login_captcha();
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $email    = trim($_POST["email"]    ?? "");
    $password = trim($_POST["password"] ?? "");
    $captcha  = trim($_POST["captcha"]  ?? "");
    $expectedCaptcha = $_SESSION['login_captcha_code'] ?? '';

    if (empty($email) || empty($password)) {
        $error = "Please enter both email and password.";
    } elseif ($captcha === '') {
        $error = "Please enter the CAPTCHA code.";
        generate_login_captcha();
    } elseif (!preg_match('/^[0-9]{4}$/', $captcha)) {
        $error = "CAPTCHA code must be exactly 4 digits.";
        generate_login_captcha();
    } elseif (!hash_equals((string) $expectedCaptcha, $captcha)) {
        $error = "Incorrect CAPTCHA code. Please try again.";
        generate_login_captcha();
    } else {
        $stmt = $conn->prepare(
            "SELECT user_id, name, password, role, approval_status
             FROM users
             WHERE email = ? LIMIT 1"
        );
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();
        $user   = $result->fetch_assoc();
        $stmt->close();

        if (!$user || !password_verify($password, $user['password'])) {
            $error = "Invalid email or password. Please try again.";
            generate_login_captcha();
        } elseif (($user['role'] ?? '') !== 'admin' && ($user['approval_status'] ?? 'approved') !== 'approved') {
            if (($user['approval_status'] ?? '') === 'pending') {
                $error = "Your registration is awaiting admin approval. Please try again later.";
            } else {
                $error = "Your registration request was rejected by the admin. Please contact support or admin.";
            }
            generate_login_captcha();
        } else {
            session_regenerate_id(true);

            unset($_SESSION['login_captcha_code']);

            // Set session
            $_SESSION['user_id'] = $user['user_id'];
            $_SESSION['name']    = $user['name'];
            $_SESSION['role']    = $user['role'];
            $_SESSION['user']    = [
                'id' => $user['user_id'],
                'name' => $user['name'],
                'role' => $user['role'],
            ];

            // After merging 1-to-1 role tables into users, the role key is the user_id.
            if (in_array($user['role'], ['vet', 'owner'], true)) {
                $_SESSION['role_id'] = (int) $user['user_id'];
            }

            $conn->close();

            redirect_role_home($user['role']);
        }
    }
}
$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cattle Healthcare Login</title>
    <link rel="stylesheet" href="/cattlev2/css/login.css">
</head>
<body>

<div class="login-card">

    <!-- ── Left: Form ── -->
    <div class="form-panel">
        <h1>Cattle Healthcare Login</h1>

        <?php if (!empty($error)): ?>
            <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <form method="post" action="<?= htmlspecialchars(route_url('login')) ?>">

            <div class="input-group">
                <input
                    type="email"
                    name="email"
                    placeholder="Email"
                    value="<?= htmlspecialchars($_POST['email'] ?? '') ?>"
                    required
                    autofocus
                >
            </div>

            <div class="input-group">
                <div class="password-field" data-password-toggle>
                    <input
                        type="password"
                        name="password"
                        placeholder="Password"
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

            <div class="captcha-group">
                <label for="captcha">Security Check</label>
                <div class="captcha-row">
                    <div class="captcha-challenge">
                        <span class="captcha-code" id="captchaCode">
                            <?= htmlspecialchars($_SESSION['login_captcha_code'] ?? '') ?>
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

            <div class="forgot-link">
                <a href="<?= htmlspecialchars(route_url('forgot')) ?>">Forgot Password?</a>
            </div>

            <button type="submit" class="btn-login">Login</button>

        </form>

        <p class="register-link">
            New User? <a href="<?= htmlspecialchars(route_url('register')) ?>">Register Here</a>
        </p>
    </div>

    <!-- ── Right: Cow Image ── -->
    <div class="image-panel">
       
        <img
            src="/cattlev2/assets/cow.png"
            alt="Cattle Healthcare"
            onerror="this.style.fontSize='80px';this.style.textAlign='center';this.outerHTML='<div style=\'font-size:100px;text-align:center\'>🐄</div>'"
        >
    </div>

</div>

<script>
document.getElementById('refreshCaptcha').addEventListener('click', function() {
    var button = this;
    var captchaCode = document.getElementById('captchaCode');
    var captchaInput = document.getElementById('captcha');

    button.disabled = true;
    button.textContent = 'Refreshing...';

    fetch(<?= json_encode(route_url('login', ['refresh_captcha' => 1])) ?> + '&_=' + Date.now(), {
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
<script src="<?= htmlspecialchars(app_url('assets/js/password-toggle.js') . '?v=' . filemtime(__DIR__ . '/assets/js/password-toggle.js')) ?>"></script>

</body>
</html>
