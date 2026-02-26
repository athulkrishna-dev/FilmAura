<?php
session_start();
include 'connection.php';

if (!isset($_SESSION['user_id'])) {
    echo "<script>alert('You must be logged in to join a room!'); window.location.href='login.php';</script>";
    exit();
}

if (!isset($_GET['id'])) {
    header("Location: community.php");
    exit();
}

$room_id = intval($_GET['id']);
$user_id = $_SESSION['user_id'];

//CHECK IF USER ALREADY JOINED THE ROOM//
$sql = "SELECT member_id FROM room_members WHERE room_id = ? AND user_id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("ii", $room_id, $user_id);
$stmt->execute();
$stmt->store_result();

if ($stmt->num_rows == 0) {


    //INSERT NEW MEMBER INTO THE ROOM
    $stmt->close();

    $sql = "INSERT INTO room_members 
            (room_id, user_id, role, is_active, is_banned) 
            VALUES (?, ?, 'Member', 1, 0)";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ii", $room_id, $user_id);
    $stmt->execute();
}

$stmt->close();


//    REDIRECT USER TO THE ROOM PAGE
header("Location: community_room.php?id=" . $room_id);
exit();

?>
