<?php
session_start();
require_once 'database.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

if ($_SESSION['role'] == 'officer') {
    header("Location: dashboard.php");
    exit();
}

$user_id = (int) $_SESSION['user_id'];

$sql = "SELECT 
        COUNT(*) AS total,
        COUNT(CASE WHEN status != 'Resolved' THEN 1 END) AS pending,
        COUNT(CASE WHEN status = 'Resolved' THEN 1 END) AS resolved
        FROM complaints
        WHERE user_id = ?";

$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "i", $user_id);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);
$data = mysqli_fetch_assoc($result);
?>

<!DOCTYPE html>
<html>
<head>

    <title>VanRakshak - Home</title>
    <link rel="stylesheet" href="style.css">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

</head>
<body>

<nav class="navbar">

    <h2>VanRakshak</h2>

    <div class="nav-links">
        <a href="index.php">Home</a>
        <a href="report.php">Report Complaint</a>
        <a href="track.php">Track Complaint</a>
        <a href="logout.php">Logout</a>
    </div>

</nav>

<section class="hero">

    <h1>
        Welcome,
        <?php echo htmlspecialchars($_SESSION['name']); ?>!
    </h1>

    <h2>Protect Forests, Protect Our Future</h2>

    <p>
        Report illegal logging activities and help
        protect our forests for future generations.
    </p>

    <div class="hero-buttons">

        <a href="report.php" class="report-btn">
            Report Complaint
        </a>

        <a href="track.php" class="track-btn">
            Track Complaint
        </a>

    </div>

</section>

<section class="statistics">

    <div class="stat-card">

        <h3>Total Complaints</h3>

        <h2>
            <?php echo $data['total']; ?>
        </h2>

    </div>

    <div class="stat-card">

        <h3>Pending Complaints</h3>

        <h2>
            <?php echo $data['pending']; ?>
        </h2>

    </div>

    <div class="stat-card">

        <h3>Resolved Complaints</h3>

        <h2>
            <?php echo $data['resolved']; ?>
        </h2>

    </div>

</section>

<section class="about">

    <h2>About VanRakshak</h2>

    <p>
        VanRakshak is a digital forest protection
        platform that connects citizens with forest
        officers to report, monitor and resolve
        illegal logging complaints.
    </p>

</section>

<footer class="footer">

    <p>© 2026 VanRakshak | Report Today, Protect Tomorrow.</p>

</footer>

</body>
</html>