<?php
// database.php — updated
// Simple, robust mysqli connection used by the app.
// Make sure you set correct credentials for your environment.

$servername = "localhost";
$username   = "root";
$password   = "";         // XAMPP default. Change if needed.
$dbname     = "indianlaw"; // Database name from your zip (indianlaw.sql)

$conn = new mysqli($servername, $username, $password, $dbname);

if ($conn->connect_errno) {
    // Stop execution with a clear message. In production, avoid echoing DB details.
    die("Database connection failed: (" . $conn->connect_errno . ") " . $conn->connect_error);
}

// ensure proper charset
$conn->set_charset("utf8mb4");
