<?php
// Procedural MySQLi database connection for XAMPP
$db_host = 'localhost';
$db_user = 'root';
$db_pass = '';
$db_name = 'bidding';

mysqli_report(MYSQLI_REPORT_OFF);

$conn = @mysqli_connect($db_host, $db_user, $db_pass, $db_name);

if (!$conn) {
    // Attempt to auto-create database and schema on first XAMPP launch
    $init_conn = @mysqli_connect($db_host, $db_user, $db_pass);
    if (!$init_conn) {
        die('Database connection failed. Please make sure MySQL is running in XAMPP.');
    }

    mysqli_query($init_conn, "CREATE DATABASE IF NOT EXISTS `{$db_name}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    mysqli_select_db($init_conn, $db_name);

    $sql_file = __DIR__ . '/../bidding.sql';
    if (file_exists($sql_file)) {
        $sql_raw = file_get_contents($sql_file);
        if ($sql_raw !== false) {
            mysqli_multi_query($init_conn, $sql_raw);
            while (mysqli_more_results($init_conn) && mysqli_next_result($init_conn)) {
                $res = mysqli_store_result($init_conn);
                if ($res instanceof mysqli_result) {
                    mysqli_free_result($res);
                }
            }
        }
    }
    mysqli_close($init_conn);

    $conn = mysqli_connect($db_host, $db_user, $db_pass, $db_name);
    if (!$conn) {
        die('Unable to connect to bidding database: ' . mysqli_connect_error());
    }
}

mysqli_set_charset($conn, 'utf8mb4');
