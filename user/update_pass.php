<?php
include "connection.php";
session_start();

if (!isset($_SESSION['reset_email']) || !isset($_SESSION['otp_verified'])) {
    header("Location: forgot_pass.php");
    exit();
}

$passError = $matchError = $message = "";
$msg = null;

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $new_pass = $_POST['new_pass'];
    $con_pass = $_POST['con_pass'];

    if (strlen($new_pass) < 8) {
        $passError = "Password should be at least 8 characters.";
        $msg = false;
    } elseif ($new_pass !== $con_pass) {
        $matchError = "Passwords do not match.";
        $msg = false;
    } else {
        $email = $_SESSION['reset_email'];
        $hashed_pass = password_hash($new_pass, PASSWORD_DEFAULT);

        $sql = "UPDATE users SET password = ? WHERE email = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ss", $hashed_pass, $email);

        if ($stmt->execute()) {
            unset($_SESSION['reset_email']);
            unset($_SESSION['otp_verified']);
            $message = "Password updated successfully!";
            $msg = true;
        } else {
            $message = "Error updating password. Please try again.";
            $msg = false;
        }
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Update Password</title>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="login-register.css">
    <style>
        .error-text { color: red; font-size: 14px; }
        .success-text { color: green; font-size: 14px; }
    </style>
</head>
<body>
    <div class="wrapper">
        <div class="form-container" id="Update">
            <h2>Set New Password</h2>

            <form action="" method="POST" id="passwordForm">
                <div class="input-box">
                    <input type="password" name="new_pass" id="new_pass" required>
                    <label>Enter new password:</label>
                    <small id="passError" class="error-text"><?php echo $passError; ?></small>
                </div>
                <div class="input-box">
                    <input type="password" name="con_pass" id="con_pass" required>
                    <label>Confirm your password:</label>
                    <small id="matchError" class="error-text"><?php echo $matchError; ?></small>
                </div>  
                <button type="submit" class="btn" name="update_btn">Update</button>
            </form>

            <?php if (!empty($message)): ?>
                <p class="<?= $msg ? 'success-text' : 'error-text' ?>" style="margin-top: 10px;">
                    <?= $message ?>
                </p>
            <?php endif; ?>

            <?php if ($msg): ?>
                <script>
                    setTimeout(() => {
                        window.location.href = "login-register.php";
                    }, 2000);
                </script>
            <?php endif; ?>
        </div>
    </div>
    <script src="update_pass.js"></script>
</body>
</html>
