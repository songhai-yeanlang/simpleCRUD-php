<?php

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$hostname = "localhost";
$username = "root";
$password = "12345678";
$dbname = "Group06DB";
$port = 3306;

try {
    $connection = new mysqli($hostname, $username, $password, $dbname, $port);
    $connection->set_charset("utf8mb4");
} catch (mysqli_sql_exception $e) {
    http_response_code(500);
    die("Cannot connect to MySQL database.");
}
