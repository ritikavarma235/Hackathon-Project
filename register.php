
<?php
include 'database.php';

$message = "";

if (isset($_POST['role'])) {

    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
    $role = $_POST['role'];

    if (!in_array($role, ['user', 'officer'], true)) {
        exit("Invalid role");
    }

    $sql = "INSERT INTO users (name, email, password, role)
            VALUES (?, ?, ?, ?)";

    $stmt = mysqli_prepare($conn, $sql);

    mysqli_stmt_bind_param($stmt, "ssss",
        $name, $email, $password, $role);

    try {
        mysqli_stmt_execute($stmt);
        $message = "Registration Successful!";
    }
    catch (mysqli_sql_exception $e) {
        $message = "Registration failed. Check your details.";
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Register - VanRakshak</title>
    <link rel="stylesheet" href="style.css">
</head>

<body>

<div class="register-container">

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

        <button type="submit" name="role"
        value="user" class="user-btn">
            Register as User
        </button>

        <button type="submit" name="role"
        value="officer" class="officer-btn">
            Register as Officer
        </button>

    </form>

    <p><?php echo $message; ?></p>

    <p>Already registered?
        <a href="login.php">Login</a>
    </p>

</div>

</body>
</html>