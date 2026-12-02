<?php

$host = "localhost";
$database = "biodata";
$username = "root";
$password = "";

mysqli_report(MYSQLI_REPORT_OFF);

try {
    $conn = new mysqli($host, $username, $password, $database);
} catch (mysqli_sql_exception $exception) {
    http_response_code(500);
    error_log("Database connection failed: " . $exception->getMessage());
    exit("A database error occurred. Please try again later.");
}

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$conn->set_charset("utf8mb4");
