<?php
mysqli_report(MYSQLI_REPORT_OFF);

$host = 'localhost';
$dbUser = 'root';
$dbPass = '';
$dbName = 'Saint_Marc_25RP00721';

$conn = mysqli_connect($host, $dbUser, $dbPass, $dbName);

if (!$conn) {
    die('Database connection failed. Please check that MySQL is running.');
}

mysqli_set_charset($conn, 'utf8mb4');