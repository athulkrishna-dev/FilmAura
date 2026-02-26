<?php
session_start();
include "connection.php";

if (!isset($_SESSION['otp']) || !isset($_SESSION['email'])) {
    header("Location:login-register.php");
    exit();
}

$message = $error = "";
$status ="";

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $enteredOtp = $_POST['otp'];

    if ($enteredOtp == $_SESSION['otp']) {
        unset($_SESSION['otp']);
        $username = $_SESSION['username'];
        $email = $_SESSION['email'];
        $location = $_SESSION['location'];
        $password = password_hash($_SESSION['password'], PASSWORD_BCRYPT);

        $sql = "INSERT INTO users (username, email, password,location1) VALUES (?, ?, ?, ?)";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ssss", $username, $email, $password,$location1);
        $stmt ->execute();
        $message="registration is succesfull! you will be directed to home screen soon..";
        $status=$_POST['action'];
       
    } else {
        $error = "Invalid OTP. Please try again.";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Home</title>
    <link rel="stylesheet" href="login-register.css">
</head>
<body>
    <div class="wrapper">
         <div class="form-container" id="verify">
            <h2>Verification</h2>
            <p>Enter OTP to verify your Account</p>
            <form action="" method="POST">
                <div class="input-box">
                    <input type="hidden" name="action" value="verify">
                    <input type="text" name="otp" id="otp-input" maxlength="6" placeholder="Enter 6-digit OTP">
                    <br>
                    <?php
                    if ($message) {
                        echo "<p style='color:green;'>$message</p>";
                    } elseif ($error) {
                    echo "<p style='color:red;'>$error</p>";
                    }
                    ?>
                    <button  class="btn">Continue</button>
                </div>
            </form>
            <?php if (!empty($status)): ?>
                <script>
                    setTimeout(() => {
                     window.location.href = "index.php";
                     }, 2000);
                </script>
            <?php endif; ?>
        </div>
    </div>
    
</body>
</html>