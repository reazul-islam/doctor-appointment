<?php
// Database connection settings. Change these if your MySQL is different.
$db_host = 'localhost';
$db_user = 'root';
$db_pass = 'admin';
$db_name = 'medicare_db';

// Use the clinic's local time for all dates and times
date_default_timezone_set('Asia/Dhaka');

// BASE_URL = the web path of this project, found automatically.
// Example: http://localhost/doctor-appointment/  ->  BASE_URL is "/doctor-appointment"
// If you run "php -S localhost:8000" inside the project folder, BASE_URL is empty.
$project_folder = str_replace('\\', '/', dirname(__DIR__));
$web_root = str_replace('\\', '/', $_SERVER['DOCUMENT_ROOT']);
if (stripos($project_folder, $web_root) === 0) {
    define('BASE_URL', substr($project_folder, strlen($web_root)));
} else {
    // The project is outside the web root (alias / virtual host). Set it by hand:
    define('BASE_URL', '/doctor-appointment');
}

// Connect to MySQL. $conn is used by the helper functions in includes/functions.php
$conn = mysqli_connect($db_host, $db_user, $db_pass, $db_name);
if (!$conn) {
    die('Database connection failed: ' . mysqli_connect_error());
}
mysqli_set_charset($conn, 'utf8mb4');

// Make MySQL use the same clock as PHP (Dhaka time). Without this, CURDATE() in the SQL queries
// could be a different day than PHP's date() when the MySQL server is set to another time zone.
mysqli_query($conn, "SET time_zone = '" . date('P') . "'");
