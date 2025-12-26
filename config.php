<?php

$DB_HOST = 'localhost';
$DB_NAME = 'umysqlusername';
$DB_USER = 'mysqlusername';
$DB_PASS = 'mysqlpassword';

$mysqli = new mysqli($DB_HOST, $DB_USER, $DB_PASS, $DB_NAME);

if ($mysqli->connect_error) {
    die('Database connection failed: ' . $mysqli->connect_error);
}

// Report errors as exceptions (makes debugging easier)
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$mysqli->set_charset('utf8mb4');
