
<?php
session_start();
require_once 'database.php';

$message = "";

if (isset($_POST['login'])) {

    $name = trim($_POST['name']);
    $password = $_POST['password'];

    $sql = "SELECT * FROM users WHERE name = ?";

    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "s", $name);
    mysqli_stmt_execute($stmt);

    $result = mysqli_stmt_get_result($stmt);

    if (mysqli_num_rows($result) == 1) {

        $user = mysqli_fetch_assoc($result);

        if (password_verify($password, $user['password'])) {

            session_regenerate_id(true);

            $_SESSION['user_id'] = $user['id'];
            $_SESSION['name'] = $user['name'];
            $_SESSION['role'] = $user['role'];

            if ($user['role'] == 'officer') {

                header("Location: dashboard.php");

            } else {

                header("Location: index.php");
            }

            exit();

        } else {
            $message = "Incorrect password!";
        }

    } elseif (mysqli_num_rows($result) > 1) {

        $message = "Multiple accounts have this name.";

    } else {

        $message = "User not found!";
    }
}
?>

<!DOCTYPE html>
<html>
<head>

    <title>Login - VanRakshak</title>
    <link rel="stylesheet" href="style.css">

</head>

<body>

<div class="login-container">

    <h1>VanRakshak</h1>
    <h2>Welcome Back</h2>

    <form method="POST">

        <input type="text" name="name"
        placeholder="Enter Name" required>

        <br><br>

        <input type="password" name="password"
        placeholder="Enter Password" required>

        <br><br>

        <button type="submit" name="login"
        class="login-btn">
            Login
        </button>

    </form>

    <p class="message">
        <?php echo $message; ?>
    </p>

    <p>Don't have an account?
        <a href="register.php">Register</a>
    </p>

</div>

</body>
</html>