<?php
require 'connection.php';
require 'header.php';
include 'header_html.php';
//Thriller
$s_clusters = [];

$sql = "
    SELECT cluster_id, clus_name, clus_descr, cluster_cov 
    FROM clusters
    WHERE clus_priv = 0 LIMIT 30
";

$stmt = $conn->prepare($sql);
if (!$stmt) {
    die("Prepare failed: (" . $conn->errno . ") " . $conn->error);
}

$stmt->execute();
$result = $stmt->get_result();

while ($row = $result->fetch_assoc()) {
    $s_clusters[] = [
        'cluster_id'  => $row['cluster_id'],
        'clus_name'   => $row['clus_name'],
        'clus_descr'  => $row['clus_descr'],
        'cluster_cov' => $row['cluster_cov']
    ];
}

$stmt->close();
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bootstrap Movie Clusters</title>
    <!-- bootstrap icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.1/font/bootstrap-icons.min.css" />
    <!-- bootsrap css -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.6/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-4Q6Gf2aSP4eDXB8Miphtr37CMZZQ5oXLH2yaXMJ2w8e2ZtHTl7GptT4jmndRuHDT" crossorigin="anonymous">
    <link rel="stylesheet" href="stylesuser.css">
    <link rel="stylesheet" href="styles.css">
    <style>
        /* Cluster Section */
        .clusters-section {
            padding: 60px 0;
        }

        .section-heading {
            margin-bottom: 3rem;
        }

        .section-title {
            font-size: 2rem;
            font-weight: 400;
            margin-bottom: 0;
        }

        .heading {
            background: var(--container-color);
            color: var(--dark-color);
            padding: 8px 14px;
            border: 1px solid hsl(200 100% 99% / 5%);
            border: black solid 1px;
        }

        /* Cluster Cards */
        .cluster-card {
            position: relative;
            height: 280px;
            background: var(--section-color);
            border-radius: 20px;
            overflow: hidden;
            box-shadow: 0 12px 30px rgba(0, 0, 0, 0.3);
            margin-bottom: 2rem;
            transition: transform 0.3s ease;
        }

        .cluster-card:hover {
            transform: translateY(-5px);
        }

        .collage-container {
            position: absolute;
            top: 20px;
            left: 0;
            width: 100%;
            height: 200px;
            transition: all 0.5s ease;
        }

        .cluster-card:hover .collage-container {
            filter: grayscale(0.4);
            transform: scale(1.05);
        }

        .rhombus {
            width: 90px;
            height: 190px;
            transform: rotate(45deg) scale(1.4);
            overflow: hidden;
            border-radius: 12px;
            box-shadow: 0 6px 12px rgba(0, 0, 0, 0.3);
            position: absolute;
        }

        .rhombus img {
            width: 140%;
            height: 140%;
            object-fit: cover;
            transform: rotate(-45deg) scale(1.1);
            transform-origin: center center;
        }

        /* Palindrome Layout Positioning */
        .rhombus:nth-child(1) {
            top: 40px;
            left: 20px;
            z-index: 1;
        }

        .rhombus:nth-child(2) {
            top: 20px;
            left: 100px;
            z-index: 2;
        }

        .rhombus:nth-child(3) {
            top: 10px;
            left: 180px;
            z-index: 3;
        }

        .rhombus:nth-child(4) {
            top: 20px;
            left: 260px;
            z-index: 2;
        }

        .rhombus:nth-child(5) {
            top: 40px;
            left: 340px;
            z-index: 1;
        }

        .cluster-text {
            position: absolute;
            bottom: 20px;
            width: 100%;
            padding: 20px;
            background: linear-gradient(to top, rgba(0, 0, 0, 0.85), transparent);
            color: var(--text-color);
            text-align: center;
            z-index: 5;
        }

        .cluster-text h2 {
            font-size: 2rem;
            margin: 0;
            font-weight: bold;
        }

        .cluster-text p {
            font-size: 1.1rem;
            opacity: 0.8;
            margin-top: 6px;
            margin-bottom: 0;
            color: var(--text-color);
        }

        .cluster-seemore-btn {
            position: absolute;
            left: 10px;
            bottom: 10px;
            z-index: 6;
            /* background: rgba(255, 0, 0, 0.6); */
            color: var(--text-color);
            border-radius: 6px;
            padding: 8px 12px;
            text-decoration: none;
        }

        .cluster-seemore-btn:hover {
            transform: scaleX(1.1);
            box-shadow: 0 6px 20px rgba(255, 193, 7, 0.2);
        }

        /* Floating Create Cluster Button */
        .create-cluster-btn {
            position: fixed;
            bottom: 20px;
            right: 20px;
            background-color: var(--main-color);
            color: black;
            border: none;
            border-radius: 50px;
            padding: 12px 20px;
            font-weight: bold;
            box-shadow: 0px 5px 15px rgba(0, 0, 0, 0.3);
            text-decoration: none;
            transition: all 0.3s ease;
            z-index: 999;
        }

        .create-cluster-btn:hover {
            background-color: var(--hover-color);
            /* color: white; */
            transform: scale(1.05);
        }

        /* Responsive adjustments */
        @media (max-width: 768px) {
            .rhombus {
                width: 70px;
                height: 150px;
                transform: rotate(45deg) scale(1.2);
            }

            .rhombus:nth-child(1) {
                left: 10px;
            }

            .rhombus:nth-child(2) {
                left: 70px;
            }

            .rhombus:nth-child(3) {
                left: 130px;
            }

            .rhombus:nth-child(4) {
                left: 190px;
            }

            .rhombus:nth-child(5) {
                left: 250px;
            }

            .cluster-text h2 {
                font-size: 1.5rem;
            }

            .cluster-text p {
                font-size: 1rem;
            }
        }

        @media (max-width: 576px) {
            .cluster-card {
                height: 240px;
            }

            .rhombus {
                width: 60px;
                height: 130px;
                transform: rotate(45deg) scale(1.1);
            }

            .rhombus:nth-child(1) {
                left: 5px;
            }

            .rhombus:nth-child(2) {
                left: 55px;
            }

            .rhombus:nth-child(3) {
                left: 105px;
            }

            .rhombus:nth-child(4) {
                left: 155px;
            }

            .rhombus:nth-child(5) {
                left: 205px;
            }
        }
    </style>
</head>

<body>
    <section class="clusters-section" id="Clusters">
        <div class="container">
            <!-- heading -->
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h2 class="fw-bold">Users Pick</h2>
            </div>
            <!-- Cluster Cards Grid -->
            <div class="row g-4">
                <?php foreach ($s_clusters as $cluster): ?>
                    <div class="col-lg-4 col-md-6">
                        <div class="cluster-card">
                            <div class="collage-container">
                                <img src="<?= htmlspecialchars($cluster['cluster_cov']) ?>"></img>
                            </div>
                            <a href="cluster_details.php?id=<?= $cluster['cluster_id'] ?>"><i class="bi bi-view-list cluster-seemore-btn"></i></a>
                            <div class="cluster-text">
                                <h2><?= htmlspecialchars($cluster['clus_name']) ?></h2>
                                <p><?= htmlspecialchars($cluster['clus_descr']) ?></p>
                            </div>
                        </div>
                    </div>
                <?php endforeach ?>
            </div>
        </div>

    </section>

    <!--  Floating Create Cluster Button -->
    <a href="create_cluster.php" class="create-cluster-btn">+ Create Cluster</a>

    <!-- Bootstrap JS -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.2/js/bootstrap.bundle.min.js"></script>
    <footer class="" id="footer">
        <?php include 'footer.php'; ?>
    </footer>
</body>

</html>