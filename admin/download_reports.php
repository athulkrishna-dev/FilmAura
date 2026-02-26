<?php
require 'C:\xampp\htdocs\FilmAura\connection.php';

if ($conn->connect_error) die("Connection failed: " . $conn->connect_error);

$action = $_GET['action'] ?? 'users';
$format = $_GET['format'] ?? 'csv';
$data = [];

// USERS
if ($action === 'users') {
    $status = $_GET['status'] ?? '';
    $from   = $_GET['from'] ?? '';
    $to     = $_GET['to'] ?? '';

    $sql = "SELECT user_id, username, email, created_at FROM users WHERE 1=1";

    // Filter by suspension status
    if ($status !== '') {
        $sql .= " AND is_suspended = " . intval($status);
    }

    // Filter by date
    if ($from !== '' && $to !== '') {
        $sql .= " AND DATE(created_at) BETWEEN '" . $conn->real_escape_string($from) . "' AND '" . $conn->real_escape_string($to) . "'";
    }

    $result = $conn->query($sql);
    if (!$result) {
        die("SQL Error: " . $conn->error);
    }

    $data[] = ["ID", "Name", "Email", "Registered"];
    while ($row = $result->fetch_assoc()) {
        $data[] = [
            $row['user_id'],
            $row['username'],
            $row['email'],
            $row['created_at']
        ];
    }
}




//  MOVIES 
elseif ($action === 'movies') {
    $genre = $_GET['genre'] ?? '';
    $yearFrom = $_GET['yearFrom'] ?? '';
    $yearTo   = $_GET['yearTo'] ?? '';

    $sql = "SELECT m.movie_id, m.title, GROUP_CONCAT(g.name SEPARATOR ', ') as genres, m.release_year
            FROM movies m
            LEFT JOIN genre_movie gm ON m.movie_id = gm.movie_id
            LEFT JOIN genres g ON gm.genre_id = g.genre_id
            WHERE 1=1";

    if ($genre !== '') $sql .= " AND m.movie_id IN (SELECT movie_id FROM genre_movie WHERE genre_id = ".intval($genre).")";
    if ($yearFrom !== '' && $yearTo !== '') $sql .= " AND m.release_year BETWEEN ".intval($yearFrom)." AND ".intval($yearTo);

    $sql .= " GROUP BY m.movie_id ORDER BY m.title ASC";

    $result = $conn->query($sql);
    $data[] = ["ID","Title","Genres","Year"];
    while ($row = $result->fetch_assoc()) {
        $data[] = [$row['movie_id'],$row['title'],$row['genres'],$row['release_year']];
    }
}

// RATINGS 
elseif ($action === 'ratings') {
    $title = $_GET['title'] ?? '';
    $min   = $_GET['min'] ?? '';
    $max   = $_GET['max'] ?? '';

    $sql = "SELECT r.rating_id, m.title, u.username, r.rating, r.review, r.review_date
            FROM ratings r
            JOIN movies m ON r.movie_id = m.movie_id
            JOIN users u ON r.reviewer_id = u.user_id
            WHERE 1=1";

    if ($title !== '') $sql .= " AND m.title LIKE '%".$conn->real_escape_string($title)."%'";
    if ($min !== '' && $max !== '') $sql .= " AND r.rating BETWEEN ".intval($min)." AND ".intval($max);

    $sql .= " ORDER BY r.review_date DESC";

    $result = $conn->query($sql);
    $data[] = ["ID","Movie","Reviewer","Rating","Review","Date"];
    while ($row = $result->fetch_assoc()) {
        $data[] = [$row['rating_id'],$row['title'],$row['username'],$row['rating'],$row['review'],$row['review_date']];
    }
}

//  TOP MOVIES 
elseif ($action === 'top_movies') {
    $sql = "SELECT m.title, ROUND(AVG(r.rating),1) as avg_rating
            FROM movies m
            JOIN ratings r ON m.movie_id = r.movie_id
            GROUP BY m.movie_id
            ORDER BY avg_rating DESC
            LIMIT 10";
    $result = $conn->query($sql);
    $data[] = ["Rank","Title","Avg Rating"];
    $rank = 1;
    while ($row = $result->fetch_assoc()) {
        $data[] = [$rank++,$row['title'],$row['avg_rating']];
    }
}

//  EXPORT
if ($format === 'csv') {
    header("Content-Type: text/csv");
    header("Content-Disposition: attachment; filename={$action}_report.csv");
    $out = fopen("php://output","w");
    foreach ($data as $row) fputcsv($out, $row);
    fclose($out);
} else {
    require_once __DIR__.'/TCPDF-main/tcpdf.php';
    $pdf = new TCPDF();
    $pdf->AddPage();
    $pdf->SetFont("helvetica","",12);

    $html = "<h2>".ucfirst(str_replace("_"," ",$action))." Report</h2><table border='1' cellpadding='4'>";
    foreach ($data as $row) $html .= "<tr><td>".implode("</td><td>",$row)."</td></tr>";
    $html .= "</table>";

    $pdf->writeHTML($html);
    $pdf->Output("{$action}_report.pdf","D");
}

$conn->close();
?>
