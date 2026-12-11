<?php
session_start();
require_once 'database.php';

if (!isset($_SESSION['user_id']) ||
    $_SESSION['role'] !== 'officer') {

    header("Location: login.php");
    exit();
}

if (empty($_SESSION['token'])) {
    $_SESSION['token'] = bin2hex(random_bytes(32));
}

// Update complaint status

if (isset($_POST['update'])) {

    if (!hash_equals($_SESSION['token'], $_POST['token'] ?? '')) {
        exit("Invalid request");
    }

    $id = (int) $_POST['id'];
    $status = $_POST['status'];

    if (in_array($status, ['Inspected', 'Resolved'], true)) {

        $previous = $status === 'Inspected' ? 'New' : 'Inspected';

        $sql = "UPDATE complaints
                SET status = ?,
                resolved_date = IF(? = 'Resolved', CURDATE(), NULL)
                WHERE id = ? AND status = ?";

        $stmt = mysqli_prepare($conn, $sql);

        mysqli_stmt_bind_param(
            $stmt, "ssis", $status, $status, $id, $previous
        );

        mysqli_stmt_execute($stmt);
    }

    header("Location: dashboard.php");
    exit();
}

// Get overdue limit

$setting = mysqli_query($conn,
    "SELECT overdue_days FROM settings WHERE id = 1");

$days = (int)(mysqli_fetch_assoc($setting)['overdue_days'] ?? 7);

// Dashboard statistics

$sql = "SELECT
        COUNT(*) AS total,
        COUNT(CASE WHEN status = 'New' THEN 1 END) AS new_cases,
        COUNT(CASE WHEN status = 'Inspected' THEN 1 END) AS inspected,
        COUNT(CASE WHEN status = 'Resolved' THEN 1 END) AS resolved,
        COUNT(CASE WHEN status != 'Resolved'
        AND DATEDIFF(CURDATE(), report_date) > $days
        THEN 1 END) AS overdue
        FROM complaints";

$stats = mysqli_fetch_assoc(mysqli_query($conn, $sql));

// All complaints

$complaints = mysqli_query($conn,
    "SELECT *,
     DATEDIFF(CURDATE(), report_date) AS age
     FROM complaints
     ORDER BY FIELD(status,'New','Inspected','Resolved'),
     FIELD(severity,'High','Medium','Low'),
     report_date ASC");

// Area-wise analysis

$areas = mysqli_query($conn,
    "SELECT area,
     COUNT(*) AS pending,
     SUM(severity = 'High') AS high_count,
     SUM(DATEDIFF(CURDATE(), report_date) > $days) AS overdue_count
     FROM complaints
     WHERE status != 'Resolved'
     GROUP BY area
     ORDER BY pending DESC");

// Monthly resolution report

$monthly = mysqli_query($conn,
    "SELECT DATE_FORMAT(resolved_date, '%Y-%m') AS month,
     COUNT(*) AS total
     FROM complaints
     WHERE status = 'Resolved'
     AND resolved_date IS NOT NULL
     GROUP BY DATE_FORMAT(resolved_date, '%Y-%m')
     ORDER BY month DESC");

// Hotspot detection

$hotspots = mysqli_query($conn,
    "SELECT area, COUNT(*) AS incidents
     FROM complaints
     WHERE report_date BETWEEN
     DATE_SUB(CURDATE(), INTERVAL 6 DAY) AND CURDATE()
     GROUP BY area
     HAVING COUNT(*) >= 3");

function escape($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}
?>

<!DOCTYPE html>
<html>
<head>

    <title>Officer Dashboard - VanRakshak</title>
    <link rel="stylesheet" href="style.css">

</head>
<body>

<nav class="navbar">

    <h2>VanRakshak</h2>

    <div class="nav-links">

        <a href="dashboard.php">Dashboard</a>
        <a href="#complaints">Complaints</a>
        <a href="#analytics">Analytics</a>
        <a href="#hotspots">Hotspots</a>
        <a href="logout.php">Logout</a>

    </div>

</nav>

<div class="dashboard-container">

    <h1>Forest Officer Dashboard</h1>

    <h3>
        Welcome, <?= escape($_SESSION['name']) ?>
    </h3>

    <!-- Statistics -->

    <section class="statistics">

        <div class="stat-card">
            <h3>Total Complaints</h3>
            <h2><?= $stats['total'] ?></h2>
        </div>

        <div class="stat-card">
            <h3>New Complaints</h3>
            <h2><?= $stats['new_cases'] ?></h2>
        </div>

        <div class="stat-card">
            <h3>Inspected</h3>
            <h2><?= $stats['inspected'] ?></h2>
        </div>

        <div class="stat-card">
            <h3>Resolved</h3>
            <h2><?= $stats['resolved'] ?></h2>
        </div>

        <div class="stat-card overdue">
            <h3>Overdue</h3>
            <h2><?= $stats['overdue'] ?></h2>
        </div>

    </section>

    <!-- Hotspot Detection -->

    <section id="hotspots" class="hotspot-section">

        <h2>Illegal Logging Hotspots</h2>

        <?php if (mysqli_num_rows($hotspots) > 0) { ?>

            <?php while ($hot = mysqli_fetch_assoc($hotspots)) { ?>

                <div class="hotspot-alert">

                    <h3>⚠ Potential Hotspot Detected</h3>

                    <p>
                        <?= escape($hot['area']) ?>:
                        <?= $hot['incidents'] ?>
                        complaints reported in the last 7 days.
                    </p>

                    <strong>Priority review recommended.</strong>

                </div>

            <?php } ?>

        <?php } else { ?>

            <p>No hotspots detected.</p>

        <?php } ?>

    </section>

    <!-- Complaint Management -->

    <section id="complaints">

        <h2>Manage Complaints</h2>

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
                    <th>Alert</th>
                    <th>Action</th>
                </tr>
            </thead>

            <tbody>

            <?php while ($row = mysqli_fetch_assoc($complaints)) { ?>

                <tr>

                    <td><?= escape($row['complaint_id']) ?></td>

                    <td><?= escape($row['area']) ?></td>

                    <td><?= escape($row['location']) ?></td>

                    <td><?= escape($row['description']) ?></td>

                    <td>
                        <span class="severity <?= strtolower($row['severity']) ?>">
                            <?= escape($row['severity']) ?>
                        </span>
                    </td>

                    <td><?= escape($row['report_date']) ?></td>

                    <td>
                        <span class="status <?= strtolower($row['status']) ?>">
                            <?= escape($row['status']) ?>
                        </span>
                    </td>

                    <td>

                        <?php
                        if ($row['status'] == 'Resolved') {

                            echo "Completed";

                        } elseif ($row['age'] > $days) {

                            echo '<strong class="overdue">
                                  Overdue
                                  </strong>';

                        } else {

                            echo "On Time";
                        }
                        ?>

                    </td>

                    <td>

                    <?php if ($row['status'] != 'Resolved') { ?>

                        <form method="POST">

                            <input type="hidden" name="id"
                            value="<?= $row['id'] ?>">

                            <input type="hidden" name="token"
                            value="<?= $_SESSION['token'] ?>">

                            <?php
                            $next = $row['status'] == 'New'
                                ? 'Inspected'
                                : 'Resolved';
                            ?>

                            <input type="hidden" name="status"
                            value="<?= $next ?>">

                            <button type="submit" name="update"
                            class="update-btn">

                                Mark <?= $next ?>

                            </button>

                        </form>

                    <?php } else { ?>

                        Completed

                    <?php } ?>

                    </td>

                </tr>

            <?php } ?>

            </tbody>

        </table>

        </div>

    </section>

    <!-- Smart Risk Detection -->

    <section id="analytics" class="analytics-section">

        <h2>Area-wise Smart Risk Analysis</h2>

        <table class="risk-table">

            <tr>
                <th>Forest Area</th>
                <th>Pending Cases</th>
                <th>High Severity</th>
                <th>Overdue Cases</th>
                <th>Risk Score</th>
                <th>Risk Level</th>
            </tr>

            <?php while ($area = mysqli_fetch_assoc($areas)) {

                $score = min(100,
                    ($area['pending'] * 10) +
                    ($area['high_count'] * 15) +
                    ($area['overdue_count'] * 10)
                );

                if ($score >= 75) {

                    $risk = "Critical";

                } elseif ($score >= 50) {

                    $risk = "High";

                } elseif ($score >= 25) {

                    $risk = "Medium";

                } else {

                    $risk = "Low";
                }
            ?>

                <tr>

                    <td><?= escape($area['area']) ?></td>

                    <td><?= $area['pending'] ?></td>

                    <td><?= $area['high_count'] ?></td>

                    <td><?= $area['overdue_count'] ?></td>

                    <td>
                        <progress value="<?= $score ?>" max="100">
                        </progress>

                        <?= $score ?>/100
                    </td>

                    <td class="<?= strtolower($risk) ?>">
                        <?= $risk ?>
                    </td>

                </tr>

            <?php } ?>

        </table>

    </section>

    <!-- Monthly Reports -->

    <section class="monthly-report">

        <h2>Monthly Resolution Report</h2>

        <table class="report-table">

            <tr>
                <th>Month</th>
                <th>Resolved Complaints</th>
            </tr>

            <?php while ($month = mysqli_fetch_assoc($monthly)) { ?>

                <tr>

                    <td><?= escape($month['month']) ?></td>

                    <td><?= $month['total'] ?></td>

                </tr>

            <?php } ?>

        </table>

        <?php if (mysqli_num_rows($monthly) == 0) { ?>

            <p>No complaints resolved yet.</p>

        <?php } ?>

    </section>

</div>

<footer class="footer">

    <p>© 2026 VanRakshak | Protect Our Forests</p>

</footer>

</body>
</html>