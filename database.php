<?php

$conn = mysqli_connect(
    "localhost",
    "root",
    "",
    "vaan"
);

if (!$conn) {
    die("Database connection failed");
}

mysqli_set_charset($conn, "utf8mb4");

echo "Database Connected Successfully";

?>