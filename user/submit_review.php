<?php
session_start();
error_reporting(E_ALL & ~E_WARNING & ~E_NOTICE);
ini_set('display_errors', 0);
header('Content-Type: application/json');

require 'C:\xampp\htdocs\FilmAura\user\connection.php'; 
require __DIR__ . '/../user/moderation.php'; // contains GeminiContentModerator + ModerationDatabase
require __DIR__ . '/../config.php';

$reviewer_id = $_SESSION['user_id'] ?? null; 

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $rating = $_POST['rating'] ?? null;
    $review_text = $_POST['review_text'] ?? null;
    $movie_id = $_POST['movie_id'] ?? null;

    if ($reviewer_id && $movie_id && $rating && trim($review_text) !== '') {

        //  Moderate review using Gemini class
        // $config = loadConfig();
        $moderator = new GeminiContentModerator(GEMINI_API_KEY);
        $moderation = $moderator->moderateContent($review_text);

        if (!$moderation['success']) {
            http_response_code(500);
            echo json_encode([
                "status"  => "error",
                "message" => $moderation['error'] ?? "Moderation service unavailable. Try again later."
            ]);
            exit;
        }

        // Extract normalized result
        $result = $moderation['data'] ?? [];

        //  Reject inappropriate content
       if (isset($moderation['result']['flagged']) && $moderation['result']['flagged'] === true) {
    http_response_code(403);
    echo json_encode([
        "status"  => "rejected",
        "message" => "Review rejected: We have noticed use of inappropriate or offensive language. Please remove such words and try again."
    ]);
    exit;
}


        // Insert into DB
        $stmt = $conn->prepare("INSERT INTO ratings (movie_id, reviewer_id, rating, review) VALUES (?, ?, ?, ?)");
        if ($stmt) {
            $stmt->bind_param("iiis", $movie_id, $reviewer_id, $rating, $review_text);
            if ($stmt->execute()) {
                $review_id = $stmt->insert_id;

                // Fetch reviewer info
                $userStmt = $conn->prepare("SELECT username, profile_pic FROM users WHERE user_id = ?");
                $userStmt->bind_param("i", $reviewer_id);
                $userStmt->execute();
                $user = $userStmt->get_result()->fetch_assoc();
                $userStmt->close();

                // Build review card
                $reviewCard = '
                    <div class="movie-box review-box" id="review-' . $review_id . '">
                        <div class="review-card">
                            <div class="user-info">
                                <img src="' . htmlspecialchars($user['profile_pic'] ?? 'default.jpg') . '" alt="">
                                <h3>' . htmlspecialchars($user['username'] ?? 'You') . '</h3>
                            </div>
                            <div class="rating">
                                <i class="bi bi-star-fill"></i> Rating: ' . $rating . '/5
                            </div>
                            <div class="review-text">' . nl2br(htmlspecialchars($review_text)) . '</div>
                            <div class="actions">
                                <span class="like-count">Just now</span>
                            </div>
                        </div>
                    </div>';

                http_response_code(200);
                echo json_encode([
                    'status' => 'success',
                    'message' => 'Review submitted successfully!',
                    'html' => $reviewCard
                ]);
            } else {
                http_response_code(500);
                echo json_encode(['status' => 'error', 'message' => 'Failed to save review.']);
            }
            $stmt->close();
        } else {
            http_response_code(500);
            echo json_encode(['status' => 'error', 'message' => 'SQL prepare failed.']);
        }

    } else {
        http_response_code(400);
        echo json_encode(['status' => 'error', 'message' => 'Missing required data.']);
    }
    exit;
} else {
    http_response_code(405);
    echo json_encode(['status' => 'error', 'message' => 'Invalid request method']);
}
