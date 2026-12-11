<?php
session_start();
require_once 'database.php';

if (!isset($_SESSION['user_id']) ||
    $_SESSION['role'] !== 'user') {
    header("Location: login.php");
    exit();
}

$message = $_SESSION['success'] ?? "";
unset($_SESSION['success']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $user_id = $_SESSION['user_id'];

    $area = trim($_POST['area'] ?? '');
    $location = trim($_POST['location'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $severity = $_POST['severity'] ?? '';

    $complaint_id = "VR" . strtoupper(bin2hex(random_bytes(5)));

    if ($area == "" || $location == "" ||
        $description == "" ||
        !in_array($severity, ['Low','Medium','High'], true)) {

        $message = "Please fill all fields correctly.";

    } else {

        $sql = "INSERT INTO complaints
        (complaint_id, user_id, area, location,
        description, severity, status, report_date)
        VALUES (?, ?, ?, ?, ?, ?, 'New', CURDATE())";

        $stmt = mysqli_prepare($conn, $sql);

        mysqli_stmt_bind_param(
            $stmt,
            "sissss",
            $complaint_id,
            $user_id,
            $area,
            $location,
            $description,
            $severity
        );

        try {

            mysqli_stmt_execute($stmt);

            $_SESSION['success'] =
                "Complaint submitted successfully! Your Complaint ID: "
                . $complaint_id;

            header("Location: report.php");
            exit();

        } catch (mysqli_sql_exception $e) {

            $message = "Unable to submit complaint.";
        }
    }
}
?>

<!DOCTYPE html>
<html>
<head>

    <title>Report Complaint - VanRakshak</title>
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

<div class="report-container">

    <h1>Report Illegal Logging</h1>

    <p>Your report can help save our forests.</p>

    <form method="POST" class="report-form">

        <label>Forest Area</label>
        <br>

        <input type="text" name="area"
        placeholder="Enter forest area"
        maxlength="100" required>

        <br><br>

        <label>Exact Location</label>
        <br>

        <input type="text" name="location"
        placeholder="Enter location or landmark"
        maxlength="255" required>

        <br><br>

        <label>Severity Level</label>
        <br>

        <select name="severity" required>

            <option value="">Select Severity</option>
            <option value="Low">Low</option>
            <option value="Medium">Medium</option>
            <option value="High">High</option>

        </select>

        <br><br>

        <label>Complaint Description</label>
        <br>

        <textarea name="description"
        rows="5"
        placeholder="Describe the incident"
        required></textarea>

        <br><br>

        <button type="submit" class="submit-btn">
            Submit Complaint
        </button>

    </form>

    <p class="message">
        <?php echo htmlspecialchars($message); ?>
    </p>

    <a href="track.php">Track My Complaints</a>

</div>

</body>
</html>