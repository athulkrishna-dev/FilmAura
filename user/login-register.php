<?php
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require 'PHPMailer/src/Exception.php';
require 'PHPMailer/src/PHPMailer.php';
require 'PHPMailer/src/SMTP.php';

include "connection.php";
session_start();

$error = "";
$message = "";
$success = null;
$msg="";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
   $action=$_POST['action'];
   if($action == 'login')
   {
    $email = $_POST["email"];
    $password = $_POST["password"];

    $query = "SELECT user_id, username,email, password, profile_pic,is_suspended FROM users WHERE email=?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $stmt->store_result();
    $stmt->bind_result($user_id, $username,$email, $hashed_password,$profile_pic,$is_suspended);

    if ($stmt->fetch() && password_verify($password, $hashed_password)) {
        $_SESSION["user_id"] = $user_id;
        $_SESSION["username"] = $username;
        $_SESSION["email"] = $email;
        $_SESSION["profile_pic"] = $profile_pic;
        if ($is_suspended == 1) {
        $message = "Your Account is Suspended ,Please Contact Our Team";
        $msg = "red";
        }else{
        $success = true;
        $message = "Login successful! Redirecting to home page";
        $msg="green";}
    } else {
         $message = " Please check your email or password.";
         $msg="red";
    }
   }
   elseif ($action == 'register') {
    $success=null;
    $email=$_POST['email'];
    $_SESSION['username']=$_POST['username'];
    $username=$_SESSION['username'];
    $_SESSION['email']=$_POST['email'];
    $_SESSION['password']=$_POST['password'];
    $_SESSION['location']=$_POST['location'];

    if (filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $otp = rand(100000, 999999);

        $_SESSION['email'] = $email;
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
            $mail->Subject = 'FilmAura Verification';
            $mail->Body = "Hi $username,

Thank you for requesting verification.

Your verification code is: $otp

Please enter this code on the website to complete the verification process.

If you did not request this, please ignore this message or contact our support team.

Best regards,  
Team FilmAura ";

            $mail->send();

            $_SESSION['username'] = $_POST['username'];
            $_SESSION['password'] = $_POST['password'];
            $_SESSION['location'] = strtoupper($_POST['location']);

             $success = true;
        } catch (Exception $e) {
            $error = "Mailer Error: " . $mail->ErrorInfo;
        }
    } else {
        $error = "Invalid email address.";
    }
   }
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>FilmAura</title>
  <link rel="stylesheet" href="login-register.css">
</head>
<body>

  <div class="wrapper">
    </span>

    <!-- Register Form -->
    <div class="form-container" id="register">
      <h2>Create Account</h2>
      <p>You'll find what you're looking for in the<br> ocean of movies</p>
      <form action="login-register.php" method="POST">
        <input type="hidden" name="action" value="register">
        <div class="input-box">
          <input type="text" name="username" required>
          <label>Name</label>
        </div>
        <div class="input-box">
          <input type="email" name="email" required>
          <label>Email</label>
        </div>
        <div class="input-box">
          <input type="password" name="password" minlength="8" maxlength="8" required>
          <label>Password</label>
        </div>
        <!-- <div class="input-box">
          <input type="text" name="location" placeholder=" ">
          <label>Location (optional)</label>
          <p>Share your location to help us spot movie trends in different places!</p>
        </div> -->
        <button type="submit" class="btn" id="reg">Register</button>
        <div class="login-register">
          <p>Already have an account? <a href="" id="login-link" class="tab-btn active" onclick="showForm('login')"> Signin </a></p>
        </div>
      </form>
    </div>

    <!-- Login Form -->
    <div class="form-container active" id="login">
      <h2>Login</h2>
      <p>You'll find what you're looking for in the<br> ocean of movies</p>
      <form action="" method="POST">
        <input type="hidden" name="action" value="login">
        <div class="input-box">
          <input type="email" name="email" required>
          <label>Email</label>
        </div>
        <div class="input-box">
          <input type="password" name="password" maxlength="8" minlength="8" required>
          <label>Password</label>
        </div>
         <?php if (!empty($message) && $msg == "green") : ?>
            <p style="color:green; margin-top:10px;"><?php echo $message; ?></p>
          <?php elseif (!empty($message) && $msg == "red"): ?>
            <p style="color:red; margin-top:10px;"><?php echo $message; ?></p>
        <?php endif; ?>
        <button type="submit" class="btn">Login</button>
        <div class="login-register">
          <p><a href="forgetpassword.php">Forget password?</a></p>
          <br>
          <p>Don't have an account? <a href="" id="register-link" class="tab-btn" onclick="showForm('register')">Register</a></p>
        </div>
      </form>
    </div>
  </div> 

  <script src="login-register.js"></script>
  <script type="module" src="https://unpkg.com/ionicons@7.1.0/dist/ionicons/ionicons.esm.js"></script>
  <script nomodule src="https://unpkg.com/ionicons@7.1.0/dist/ionicons/ionicons.js"></script>

<?php if ($success): ?>
    <script>
        <?php if ($action == 'login'): ?>
            setTimeout(() => {
                window.location.href = "index.php";
            }, 2000);
        <?php elseif ($action == 'register'): ?>
            window.location.href = "verify.php";
        <?php endif; ?>
    </script>
<?php endif; ?>
</body>
</html>
