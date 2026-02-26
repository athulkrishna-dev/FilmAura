<?php
if (isset($_POST['movie_id'])) {
    
    $movie_id = (int)$_POST['movie_id'];
    
    // Database connection
    $conn = mysqli_connect('localhost', 'root', '', 'filmaura');
    
    if (!$conn) {
        echo "error:Database connection failed";
        exit;
    }
    
    // Delete ratings first 
    $sql1 = "DELETE FROM ratings WHERE movie_id = $movie_id";
    mysqli_query($conn, $sql1);
    
    // Delete movie
    $sql2 = "DELETE FROM movies WHERE movie_id = $movie_id";
    $result = mysqli_query($conn, $sql2);
    
    if ($result && mysqli_affected_rows($conn) > 0) {
        echo "success:Movie has been deleted from database successfully";
    } else {
        echo "error:Failed to delete movie";
    }
    
    mysqli_close($conn);
    exit;
}
?>