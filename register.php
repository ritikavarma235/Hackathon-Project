<?php
include 'database.php';

$message = "";

if (isset($_POST['register'])) {

    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);

    $sql = "INSERT INTO users (name, email, password)
            VALUES (?, ?, ?)";

    $stmt = mysqli_prepare($conn, $sql);

    mysqli_stmt_bind_param($stmt, "sss",
        $name, $email, $password);

    try {
        mysqli_stmt_execute($stmt);
        $message = "Registration Successful!";
    }
    catch (mysqli_sql_exception $e) {
        $message = "Registration failed. Check your email.";
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Register - VanRakshak</title>
</head>
<body>

    <h1>VanRakshak</h1>
    <h2>Create Account</h2>

    <form method="POST">

        <input type="text" name="name"
        placeholder="Full Name" required>

        <br><br>

        <input type="email" name="email"
        placeholder="Email Address" required>

        <br><br>

        <input type="password" name="password"
        placeholder="Password" minlength="6" required>

        <br><br>

        <button type="submit" name="register">
            Register
        </button>

    </form>

    <p><?php echo $message; ?></p>

    Already registered?
    <a href="login.php">Login</a>

</body>
</html>