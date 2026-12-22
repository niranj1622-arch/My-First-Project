<?php
/**
 * SkillSwap - Database Connection
 * Configures connection using PDO for secure prepared statements.
 */

$db_host = 'localhost';
$db_name = 'skillswap';
$db_user = 'root';
$db_pass = '';

try {
    $pdo = new PDO("mysql:host=$db_host;dbname=$db_name;charset=utf8mb4", $db_user, $db_pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
} catch (PDOException $e) {
    // If the database connection fails, print a clean error page with details for debugging.
    die("Database Connection Failed: " . $e->getMessage() . ". <br>Please make sure Apache and MySQL are running in your XAMPP Control Panel, and the database has been imported using schema.sql.");
}
?>
