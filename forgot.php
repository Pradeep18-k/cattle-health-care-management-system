<?php
// Start session before any output or session usage
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/includes/routes.php';

// Include configuration file
require_once "config.php";

// Import PHPMailer classes into the global namespace
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;
require 'PHPMailer/Exception.php';
require 'PHPMailer/PHPMailer.php';
require 'PHPMailer/SMTP.php';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {

    // Fix #3: Sanitize and validate email before use
    $email = filter_var(trim($_POST['email']), FILTER_SANITIZE_EMAIL);

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Please enter a valid email address.";
    } else {

        // Check if email exists in database
        $stmt = $conn->prepare("SELECT user_id FROM users WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows > 0) {

            // Fix #6: Use random_int() instead of rand() for cryptographic security
            $otp = random_int(100000, 999999);

            // Create a new PHPMailer instance
            $mail = new PHPMailer(true);

            try {
                // Server settings
                $mail->isSMTP();
                $mail->Host       = $smtphost;
                $mail->SMTPAuth   = true;
                $mail->Username   = $smtpusername;
                $mail->Password   = $smtppassword;
                $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
                $mail->Port       = $smtpPort;

                // Recipients
                $mail->setFrom($smtpFromEmail, $smtpFromName);
                $mail->addAddress($email);

                // Content
                $mail->isHTML(true);
                $mail->Subject = "Password Reset OTP";
                $mail->Body    = "Your OTP for password reset is: <b>$otp</b>. It is valid for 10 minutes.";

                // Fix #5: Set plain-text fallback for non-HTML email clients
                $mail->AltBody = "Your OTP for password reset is: $otp. It is valid for 10 minutes.";

                if ($mail->send()) {

                    // Fix #4: Only store OTP in session AFTER email sends successfully
                    $_SESSION["reset_otp"]   = $otp;
                    $_SESSION["reset_email"] = $email;
                    $_SESSION["otp_time"]    = time();

                    $_SESSION["status_message"] = "OTP sent to your email. Please check your inbox.";

                    // Fix #1 & #2: Single close, only here before redirect
                    $stmt->close();
                    header('Location: ' . route_url('verify-otp'));
                    exit();

                } else {
                    $error = "Message could not be sent. Mailer Error: {$mail->ErrorInfo}";
                }

            } catch (Exception $e) {
                $error = "Message could not be sent. Mailer Error: {$mail->ErrorInfo}";
            }

        } else {
            $error = "No account found with that email address.";
        }

        // Fix #1 & #2: Close statement once, only if redirect did not already close it
        if (isset($stmt) && !isset($_SESSION["status_message"])) {
            $stmt->close();
        }
    }
}
?>
<!DOCTYPE html>
<html>
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Forgot Password - Cattle Healthcare</title>
        <link rel="stylesheet" href="css/forgot.css">
        <link rel="stylesheet" href="/cattlev2/css/form-validation.css">
    </head>
    <body>
        <div class="container">
            <form method="POST" class="form" id="forgotForm">
                <h2>Forgot Password</h2>

                <?php if (isset($error)): ?>
                    <div class="error"><?php echo htmlspecialchars($error); ?></div>
                <?php endif; ?>

                <div class="form-group">
                    <label for="email">Enter your registered email address:</label>
                    <input type="email" id="email" name="email" value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" required>
                </div>
                <button type="submit">SEND OTP</button>
                <div class="links">
                    <a href="<?= htmlspecialchars(route_url('login')) ?>">Back to Login</a>
                </div>
            </form>
        </div>
        <script>
        window.CATTLECARE_VALIDATION_URL = <?= json_encode(route_url('ajax/form_validation')) ?>;
        </script>
        <script src="<?= htmlspecialchars(app_url('assets/js/live-validation.js') . '?v=' . filemtime(__DIR__ . '/assets/js/live-validation.js')) ?>"></script>
    </body>
</html>
