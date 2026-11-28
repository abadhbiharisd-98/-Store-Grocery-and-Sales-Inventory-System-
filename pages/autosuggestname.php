<?php
require_once __DIR__ . '/connect.php';

$db = isset($conn) ? $conn : null;

if (!$db) {
    echo 'Could not connect to the database.';
} else {
    if (isset($_POST['queryString'])) {
        $queryString = $db->real_escape_string($_POST['queryString']);
        
        if (strlen($queryString) > 0) {
            $query = $db->query("SELECT customer_name FROM customer WHERE customer_name LIKE '$queryString%' LIMIT 10");
            if ($query && $query instanceof mysqli_result) {
                echo '<ul>';
                while ($result = $query->fetch_object()) {
                    if ($result && isset($result->customer_name)) {
                        echo '<li onClick="fill(\''.addslashes($result->customer_name).'\');">'.htmlspecialchars($result->customer_name).'</li>';
                    }
                }
                echo '</ul>';
            } else {
                echo '<ul><li>No records found</li></ul>';
            }
        }
    } else {
        echo 'There should be no direct access to this script!';
    }
}
?>