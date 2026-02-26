<?php
include 'C:\xampp\htdocs\FilmAura\user\connection.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['user_id'])) {
    $user_id = intval($_POST['user_id']);

    // First, check current suspension status
    $stmt = $conn->prepare("SELECT is_suspended FROM users WHERE user_id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $stmt->bind_result($is_suspended);
    $stmt->fetch();
    $stmt->close();

    if ($is_suspended == 0) {
        // Suspend user
        $update = $conn->prepare("UPDATE users SET is_suspended = 1 WHERE user_id = ?");
        $update->bind_param("i", $user_id);
        $update->execute();
        $update->close();
        echo "suspended";
    } else {
        // Unsuspend user
        $update = $conn->prepare("UPDATE users SET is_suspended = 0 WHERE user_id = ?");
        $update->bind_param("i", $user_id);
        $update->execute();
        $update->close();
        echo "unsuspended";
    }
}
?>
