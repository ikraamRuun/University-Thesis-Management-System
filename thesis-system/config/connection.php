<?php
// Database connection (MySQLi). Creates $conn.
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT); // errors become exceptions

try {
    $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    $conn->set_charset('utf8mb4');
} catch (mysqli_sql_exception $e) {
    error_log($e->getMessage());           // details go to the log only
    http_response_code(500);
    exit('Cannot connect to the database. Please try again later.');
}
