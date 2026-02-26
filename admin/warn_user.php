<?php
session_start();
ob_clean();
require __DIR__ . '/../user/connection.php';

//  Load PHPMailer classes properly
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

// If you don't use Composer, uncomment these instead:
require 'C:/xampp/htdocs/FilmAura/user/PHPMailer/src/Exception.php';
require 'C:/xampp/htdocs/FilmAura/user/PHPMailer/src/PHPMailer.php';
require 'C:/xampp/htdocs/FilmAura/user/PHPMailer/src/SMTP.php';

// Set content type to JSON
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['user_id'])) {
    $user_id = intval($_POST['user_id']);
    
    // Fetch user email and username
    $stmt = $conn->prepare("SELECT email, username FROM users WHERE user_id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $stmt->bind_result($email, $username);
    $stmt->fetch();
    $stmt->close();
    
    if ($email) {
        $mail = new PHPMailer(true);
        
        try {
            $mail->isSMTP();
            $mail->Host = 'smtp.gmail.com';
            $mail->SMTPAuth = true;
            $mail->Username = 'wolvyx10@gmail.com';
            $mail->Password = 'qtnc brdp pupg uxwc';
            
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
            $mail->Port = 587;
            
            $mail->setFrom('FilmAura@gmail.com', 'FilmAura Admin');
            $mail->addAddress($email);
            
            $mail->Subject = 'Warning from FilmAura';
            $mail->Body = "Hi $username,\n\nWe have noticed some activities on your account that violate our community guidelines.\n\nThis is a warning. Please review the rules and ensure your behavior complies.\n\nRepeated violations may result in account suspension.\n\nBest regards,\nTeam FilmAura";
            
            $mail->send();
            
            echo json_encode(['success' => true, 'message' => 'Warning email sent to user']);
        } catch (Exception $e) {
            echo json_encode(['success' => false, 'message' => 'Mailer Error: ' . $mail->ErrorInfo]);
        }
    } else {
        echo json_encode(['success' => false, 'message' => 'User not found']);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request']);
}
?>