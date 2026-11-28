<?php
require_once __DIR__ . '/connect.php';

$db = isset($conn) ? $conn : null;

if (!$db) {
    echo 'Could not connect to the database.';
} else {
    if (isset($_POST['queryString'])) {
        $queryString = $db->real_escape_string($_POST['queryString']);
        
        if (strlen($queryString) > 0) {
            $c = 'credit';
            $query = $db->query("SELECT * FROM sales WHERE type='$c' AND name LIKE '$queryString%' LIMIT 10");
            if ($query && $query instanceof mysqli_result) {
                echo '<ul>';
                while ($result = $query->fetch_object()) {
                    if ($result && isset($result->invoice_number) && isset($result->name)) {
                        echo '<li onClick="fill(\''.addslashes($result->invoice_number).'\');">'.htmlspecialchars($result->name).' - '.htmlspecialchars($result->invoice_number).'</li>';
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