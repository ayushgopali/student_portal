<?php
/**
 * Database Configuration (PDO - MySQL)
 * Supports local XAMPP defaults AND environment variables for cloud hosting.
 */

define('DB_HOST', getenv('DB_HOST') ?: '127.0.0.1');
define('DB_PORT', getenv('DB_PORT') ?: '3306');
define('DB_NAME', getenv('DB_NAME') ?: 'college_portal_db');
define('DB_USER', getenv('DB_USER') ?: 'root');
define('DB_PASS', getenv('DB_PASS') !== false ? getenv('DB_PASS') : '');
define('DB_CHARSET', 'utf8mb4');

define('COLLEGE_NAME', 'Jyothy Institute of Technology');
define('COLLEGE_SHORT', 'JIT');
define('COLLEGE_TAGLINE', 'Integrated College Management & Student Services Portal');
define('COLLEGE_EMAIL', 'registrar@jyothyit.ac.in');
define('COLLEGE_PHONE', '+91 80 2843 5052');
define('COLLEGE_ADDRESS', 'Tataguni, Off Kanakapura Road, Bengaluru, Karnataka 560082');
define('CURRENT_ACADEMIC_YEAR', '2026-2027');

/**
 * Returns a shared PDO instance using prepared statements strictly.
 */
function getDB(): PDO
{
    static $pdo = null;

    if ($pdo === null) {
        $dsn = sprintf(
            'mysql:host=%s;port=%s;dbname=%s;charset=%s',
            DB_HOST,
            DB_PORT,
            DB_NAME,
            DB_CHARSET
        );

        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ];

        $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
    }

    return $pdo;
}
