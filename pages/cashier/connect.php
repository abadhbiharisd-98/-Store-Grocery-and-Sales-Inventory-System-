<?php
/**
 * Cashier Database config
 * Compatible with PHP 8.x, Aiven Cloud MySQL (SSL enforce, custom ports)
 */
require_once __DIR__ . '/../../db_config.php';

try {
    $dbConfig = new DatabaseConnection();
    $db = $dbConfig->getPdo();
    $conn = $dbConfig->getMysqli();
    $mysqli = $conn;
} catch (Exception $e) {
    error_log("Cashier database connection error: " . $e->getMessage());
    $db_connection_error = $e->getMessage();
}
?>