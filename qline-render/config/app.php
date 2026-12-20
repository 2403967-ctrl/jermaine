<?php
/** App-wide settings. BASE_URL is detected automatically, so the project works in a
 *  subfolder (localhost/qline) and at the root of a website (Render). */
date_default_timezone_set('Asia/Manila');
define('APP_NAME', 'QLine');

$docroot = rtrim(str_replace('\\', '/', (string) realpath($_SERVER['DOCUMENT_ROOT'] ?? '')), '/');
$root    = rtrim(str_replace('\\', '/', (string) realpath(__DIR__ . '/..')), '/');
$base    = ($docroot !== '' && strpos($root, $docroot) === 0) ? substr($root, strlen($docroot)) : '';
define('BASE_URL', rtrim($base, '/'));
