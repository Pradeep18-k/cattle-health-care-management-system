<?php
// Fix #1: session_start() must be first
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/includes/routes.php';
require_once __DIR__ . '/includes/password_policy.php';
require_once "config.php";

// Fix #2: Correct session check
if (!isset($_SESSION['otp_verified']) || !isset($_SESSION['reset_email'])) {
    header('Location: ' . route_url('forgot'));
    exit();
}

$error = "";

// Handle form submission
if ($_SERVER["REQUEST_METHOD"] == "POST") {

    // Fix #6: Match the input field name
    $password         = $_POST["new_password"];
    $confirm_password = $_POST["confirm_password"];

    if (empty($password) || empty($confirm_password)) {
        $error = "Please fill in both fields.";

    } elseif (!is_valid_password_policy($password)) {
        $error = PASSWORD_POLICY_MESSAGE;

    } elseif ($password !== $confirm_password) {
        $error = "Passwords do not match.";

    } else {
        $email = $_SESSION['reset_email'];

        // Fix #3: Use password_hash() instead of md5()
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);

        $stmt = $conn->prepare("UPDATE users SET password = ? WHERE email = ?");
        $stmt->bind_param("ss", $hashed_password, $email);

        // Fix #4: Properly closed all braces
        if ($stmt->execute() && $stmt->affected_rows > 0) {
            $stmt->close();

            // Clear all reset session data
            session_unset();
            session_destroy();

            header('Location: ' . route_url('login', ['reset' => 'success']));
            exit();
        } else {
            $error = "Error updating password. Please try again.";
        }

        $stmt->close();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Password</title>
    <link rel="stylesheet" href="css/resetstyles.css">
    <link rel="stylesheet" href="/cattlev2/css/form-validation.css">
</head>
<body>
    <div class="container">
        <form method="POST" class="form" id="resetPasswordForm">
            <h2>Reset Password</h2>

           
            <?php if (!empty($error)): ?>
                <div class="error"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>

            <div class="form-group">
                <label for="new_password">New Password:</label>
                <!-- Fix #6: name matches $_POST["new_password"] -->
                <div class="password-field" data-password-toggle>
                    <input
                        type="password"
                        id="new_password"
                        name="new_password"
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
            <div class="form-group">
                <label for="confirm_password">Confirm New Password:</label>
                <div class="password-field" data-password-toggle>
                    <input
                        type="password"
                        id="confirm_password"
                        name="confirm_password"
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
            <button type="submit">RESET PASSWORD</button>
        </form>
    </div>
    <script>
    window.CATTLECARE_VALIDATION_URL = <?= json_encode(route_url('ajax/form_validation')) ?>;
    </script>
    <script src="<?= htmlspecialchars(app_url('assets/js/live-validation.js') . '?v=' . filemtime(__DIR__ . '/assets/js/live-validation.js')) ?>"></script>
    <script src="<?= htmlspecialchars(app_url('assets/js/password-toggle.js') . '?v=' . filemtime(__DIR__ . '/assets/js/password-toggle.js')) ?>"></script>
</body>
</html>
