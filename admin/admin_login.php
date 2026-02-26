<?php
session_start();
require 'C:\xampp\htdocs\FilmAura\connection.php';

$msg = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $user_name = $_POST['username'];
    $password = $_POST['password'];
     
    $query = "SELECT user_id, username,email,password, profile_pic 
              FROM users 
              WHERE username=? AND is_admin = '1'";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("s", $user_name);
    $stmt->execute();
    $stmt->store_result();
    $stmt->bind_result($user_id, $username, $email, $hashed_password, $profile_pic);

    if ($stmt->fetch() && password_verify($password, $hashed_password)) {
        $_SESSION["user_id"] = $user_id;
        $_SESSION["username"] = $username;
        $_SESSION["email"] = $email;
        $_SESSION["profile_pic"] = $profile_pic;
        $_SESSION['admin_logged_in'] = true;
        header("Location: admin_index.php");
        exit();
    } else {
        $msg = "Invalid login credentials!";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin login</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">
    <link rel="stylesheet" href="admin_login.css">
</head>
<body>
    <div class="login-box">
        <h1>FilmAura</h1>
        <p>ADMIN LOGIN</p>

        <?php if (!empty($msg)): ?>
            <div class="alert alert-danger text-center"><?= htmlspecialchars($msg) ?></div>
        <?php endif; ?>

        <form method="post" action="">
            <div class="mb-3">
                <input type="text" class="form-control" name="username" placeholder="UserName" required>
            </div>
            <div class="mb-3">
                <input type="password" class="form-control" name="password" placeholder="Password" required>
            </div>
            <button type="submit" class="btn-login">LOGIN</button>
        </form>

        <!-- Forgot Password Link -->
        <div class="forgot mt-3 text-center">
            <a href="#" class="text-decoration-none" data-bs-toggle="modal" data-bs-target="#forgotModal">
                Forgot password?
            </a>
        </div>
    </div>

    <!-- Forgot Password Modal -->
    <div class="modal fade" id="forgotModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content shadow-lg rounded-3">
                <div class="modal-header bg-danger text-white">
                    <h5 class="modal-title">Forgot Password</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body text-center">
                    <p class="mb-2">If you are an <strong>Admin</strong> and forgot your password:</p>
                    <p>Please contact the developers:</p>
                    
                    <!-- Clickable mailto link -->
                    <p class="fw-bold">
                        <a href="mailto:support@filmaura.com?subject=Admin%20Password%20Reset%20Request&body=Hello%20Team,%0D%0A%0D%0AI%20forgot%20my%20admin%20password.%20Please%20help%20me%20reset%20it."
                           class="text-primary text-decoration-none">
                            support@filmaura.com
                        </a>
                    </p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
