<?php
session_start();
require_once 'database.php';

if (!isset($_SESSION['user_id']) ||
    $_SESSION['role'] !== 'user') {

    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

$search = trim($_GET['search'] ?? '');

if ($search != "") {

    $sql = "SELECT * FROM complaints
            WHERE user_id = ?
            AND complaint_id = ?";

    $stmt = mysqli_prepare($conn, $sql);

    mysqli_stmt_bind_param(
        $stmt, "is", $user_id, $search
    );

} else {

    $sql = "SELECT * FROM complaints
            WHERE user_id = ?
            ORDER BY id DESC";

    $stmt = mysqli_prepare($conn, $sql);

    mysqli_stmt_bind_param(
        $stmt, "i", $user_id
    );
}

mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);
?>

<!DOCTYPE html>
<html>
<head>

    <title>Track Complaint - VanRakshak</title>
    <link rel="stylesheet" href="style.css">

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

<div class="track-container">

    <h1>Track Your Complaint</h1>

    <form method="GET" class="search-form">

        <input type="text" name="search"
        placeholder="Enter Complaint ID"
        value="<?php echo htmlspecialchars($search); ?>">

        <button type="submit" class="search-btn">
            Track
        </button>

        <a href="track.php">View All</a>

    </form>

    <h2>My Complaints</h2>

    <?php if (mysqli_num_rows($result) > 0) { ?>

        <div class="table-container">

        <table class="complaint-table">

            <thead>
                <tr>
                    <th>Complaint ID</th>
                    <th>Area</th>
                    <th>Location</th>
                    <th>Description</th>
                    <th>Severity</th>
                    <th>Date</th>
                    <th>Status</th>
                    <th>Resolved Date</th>
                </tr>
            </thead>

            <tbody>

            <?php while ($row = mysqli_fetch_assoc($result)) { ?>

                <tr>

                    <td>
                        <?= htmlspecialchars($row['complaint_id']) ?>
                    </td>

                    <td>
                        <?= htmlspecialchars($row['area']) ?>
                    </td>

                    <td>
                        <?= htmlspecialchars($row['location']) ?>
                    </td>

                    <td>
                        <?= htmlspecialchars($row['description']) ?>
                    </td>

                    <td>
                        <span class="severity <?= strtolower($row['severity']) ?>">
                            <?= htmlspecialchars($row['severity']) ?>
                        </span>
                    </td>

                    <td>
                        <?= htmlspecialchars($row['report_date']) ?>
                    </td>

                    <td>
                        <span class="status <?= strtolower($row['status']) ?>">
                            <?= htmlspecialchars($row['status']) ?>
                        </span>
                    </td>

                    <td>
                        <?= htmlspecialchars($row['resolved_date'] ?? 'Pending') ?>
                    </td>

                </tr>

            <?php } ?>

            </tbody>

        </table>

        </div>

    <?php } else { ?>

        <p class="message">No complaints found.</p>

    <?php } ?>

</div>

</body>
</html>