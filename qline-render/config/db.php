<?php
/**
 * Database connection (shared by every page).
 *
 *   - Render / Docker : set the DB_* environment variables (see README.md)
 *   - Local (XAMPP)   : no DB_HOST variable -> root / empty password / qline_db
 *
 * Cloud databases such as TiDB Cloud require TLS, so SSL is on whenever DB_HOST
 * is set. Set DB_SSL=0 to turn it off (e.g. a database on Render's private network).
 */
$DB_HOST = getenv('DB_HOST');

if ($DB_HOST) {
    // ---- RENDER: values come from Environment Variables ----
    $DB_USER = getenv('DB_USER') ?: '';
    $DB_PASS = getenv('DB_PASS') ?: '';
    $DB_NAME = getenv('DB_NAME') ?: 'qline_db';
    $DB_PORT = (int) (getenv('DB_PORT') ?: 3306);
    $use_ssl = (getenv('DB_SSL') !== '0');
} else {
    // ---- LOCAL (XAMPP / Laragon) ----
    $DB_HOST = 'localhost';
    $DB_USER = 'root';
    $DB_PASS = '';
    $DB_NAME = 'qline_db';
    $DB_PORT = 3306;
    $use_ssl = false;
}

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
try {
    $conn = mysqli_init();
    if ($use_ssl) {
        $conn->ssl_set(null, null, '/etc/ssl/certs/ca-certificates.crt', null, null);
        $conn->real_connect($DB_HOST, $DB_USER, $DB_PASS, $DB_NAME, $DB_PORT, null, MYSQLI_CLIENT_SSL);
    } else {
        $conn->real_connect($DB_HOST, $DB_USER, $DB_PASS, $DB_NAME, $DB_PORT);
    }
    $conn->set_charset('utf8mb4');
    $conn->query("SET time_zone = '+08:00'");   // Philippine time
} catch (Throwable $e) {
    error_log('QLine DB error: ' . $e->getMessage());   // shows in Render > Logs only
    http_response_code(500);
    die('The system is temporarily unavailable. Please try again later.');
}
