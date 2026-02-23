<?php
declare(strict_types=1);

if (!function_exists('db_connect')) {
    function db_connect(): mysqli
    {
        mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

        $conn = new mysqli('localhost', 'root', '', 'sgv');
        $conn->set_charset('utf8mb4');
        return $conn;
    }
}

$conn = db_connect();
