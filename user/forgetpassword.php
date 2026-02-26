<?php
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require 'PHPMailer/src/Exception.php';
require 'PHPMailer/src/PHPMailer.php';
require 'PHPMailer/src/SMTP.php';

include "connection.php";
session_start();

$message = "";
$step = 1;

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $step = isset($_POST['step']) ? (int)$_POST['step'] : 1;

    // Go back to step 1
    if (isset($_POST['back'])) {
        $step = 1;
        unset($_SESSION['otp']);
    }

    // Step 1: Submit email to receive OTP
    elseif ($step === 1 && isset($_POST['email'])) {
        $email = trim($_POST['email']);
        $_SESSION['reset_email'] = $email;
 
        $stmt = $conn->prepare("SELECT user_id,username FROM users WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $stmt->store_result();

        if ($stmt->num_rows > 0) {
            $stmt->bind_result($id, $username);
            $stmt->fetch();
            $otp = rand(100000, 999999);
            $_SESSION['otp'] = $otp;

            $mail = new PHPMailer(true);
            try {
                $mail->isSMTP();
                $mail->Host = 'smtp.gmail.com';
                $mail->SMTPAuth = true;
                $mail->Username = 'wolvyx10@gmail.com'; 
                $mail->Password = 'qtnc brdp pupg uxwc'; 
                $mail->SMTPSecure = 'tls';
                $mail->Port = 587;

                $mail->setFrom('FilmAura@gmail.com', 'FilmAura');
                $mail->addAddress($email);
                $mail->Subject = 'Code for Password Reset';
                $mail->Body = "Hi $username,

We received a request to reset your password.

Your verification code is:$otp

Enter this code on the password reset page to proceed.

If you didn’t request a password reset, please ignore this email or contact our support team immediately.

Stay safe,  
Team FilmAura
";

                $mail->send();
                $message = " Code sent to your email.";
                $step = 2;
            } catch (Exception $e) {
                $message = " Failed to send Code. Try again.";
                $step = 1;
            }
        } else {
            $message = " Email not found.";
            $step = 1;
        }
    }

    // Step 2: Verify OTP
    elseif ($step === 2 && isset($_POST['otp'])) {
        $enteredOtp = trim($_POST['otp']);
        if (isset($_SESSION['otp']) && $enteredOtp == $_SESSION['otp']) {
            unset($_SESSION['otp']);
            $_SESSION['otp_verified'] = true;
            header("Location: update_pass.php"); 
            exit();
        } else {
            $message = " Invalid Code. Try again.";
            $step = 2;
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>forget Password</title>
    <link rel="stylesheet" href="forgetpassword.css">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
</head>
<body>
<div class="wrapper">
    

    <!-- Step 1: Enter Email -->
    <?php if ($step === 1) : ?>
        <div class="form-container">
            <h2>Update Password</h2>
              <?php if (!empty($message)) : ?>
        <p style="color: red ;"><?= htmlspecialchars($message) ?></p>
    <?php endif; ?>
            <p>Enter your registered email address</p>
            <form action="" method="POST">
                <input type="hidden" name="step" value="1">
                <div class="input-box">
                    <input type="email" name="email" required>
                    <label>Email</label>
                </div>
                <button type="submit" class="btn">Send Verification Code</button>
            </form>
        </div>

    <!-- Step 2: Enter OTP -->
    <?php elseif ($step === 2) : ?>
        <div class="form-container">

            <p>Enter the OTP sent to your email</p>
            <h2>Verify OTP</h2>
            <!-- Verify OTP -->
            <form action="" method="POST">
                <input type="hidden" name="step" value="2">
                <div class="input-box">
                    <input type="text" name="otp" maxlength="6" required>
                    <label>6-digit OTP</label>
                </div>
                <button type="submit" class="btn">Verify OTP</button>
            </form>

            <!-- Back Button Form -->
            <form action="" method="POST" style="margin-top: 10px;">
                <input type="hidden" name="step" value="2">
                <button type="submit" name="back" class="btn">Back</button>
            </form>
        </div>
    <?php endif; ?>
</div>
</body>
</html>
