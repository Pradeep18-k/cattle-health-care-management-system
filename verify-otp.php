<?php
require_once __DIR__ . '/includes/routes.php';

// Include config file
require_once "config.php";

// Check if OTP and email are set in session
if (!isset($_SESSION["reset_otp"]) || !isset($_SESSION["reset_email"])) {
    // If not, redirect to forgot password page
    header('Location: ' . route_url('forgot'));
    exit();
}

// Capture and clear any status message from previous step
$status = null;
if (isset($_SESSION["status"])) {
    $status_message = $_SESSION["status"];
    unset($_SESSION["status"]);
}

// Handle form submission
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $entered_otp = $_POST["otp"];
    $stored_otp = $_SESSION["reset_otp"];
    $otp_time = $_SESSION["otp_time"];

    // Check if OTP is expired (valid for 10 minutes)
    if (time() - $otp_time > 600) {
       $error = "OTP has expired. Please request a new one.";
       unset($_SESSION["reset_otp"]);
       unset($_SESSION["otp_time"]);
    }

    // Verify OTP
    else if ($entered_otp == $stored_otp) {
       $_SESSION['otp_verified'] = true;
       header('Location: ' . route_url('reset-password'));
        exit();
    } else {
        // OTP is incorrect, show error message
        $error = "Invalid OTP. Please try again.";
    }
}

?>


<!DOCTYPE html>
<html lang="en">    
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verify OTP</title>
    <link rel="stylesheet" href="css/otpstyles.css">
</head>
<body>
    <div class="container">
        <form method="POST" class="form">
            <h2>Verify OTP</h2>
            
            <?php if (isset($error)){ ?>
                <div class="error"><?php echo $error; ?></div>
            <?php } ?>

            <?php if (isset($status)){ ?>
                <div class="success"><?php echo $status; ?></div>
            <?php } ?>


            <div class="form-group">
                <label for="otp">Enter the OTP sent to your email:</label>
                <input type="text" id="otp" name="otp" required>
            </div>
            <button type="submit">VERIFY OTP</button>
            <div class="links">
                <a href="<?= htmlspecialchars(route_url('forgot')) ?>">Resend OTP</a>
            </div>

        </form>
    </div>
    </body>
    </html>
