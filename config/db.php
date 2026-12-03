<?php
// Read the database settings from the ".env" file in the project folder.
// Each line looks like NAME=value. Empty lines and lines starting with # are skipped.
function load_env($file) {
    $values = [];
    if (!is_readable($file)) {
        return $values;
    }
    $lines = file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        $line = trim($line);
        if ($line === '' || $line[0] === '#' || strpos($line, '=') === false) {
            continue;
        }
        $parts = explode('=', $line, 2);
        // Remove optional quotes around the value: DB_PASS="secret"
        $values[trim($parts[0])] = trim(trim($parts[1]), '"\'');
    }
    return $values;
}

$env = load_env(dirname(__DIR__) . '/.env');
if (count($env) === 0) {
    die('Missing .env file. Copy .env.example to .env and set your database login.');
}

$db_host = isset($env['DB_HOST']) ? $env['DB_HOST'] : 'localhost';
$db_user = isset($env['DB_USER']) ? $env['DB_USER'] : 'root';
$db_pass = isset($env['DB_PASS']) ? $env['DB_PASS'] : '';
$db_name = isset($env['DB_NAME']) ? $env['DB_NAME'] : 'medicare_db';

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
