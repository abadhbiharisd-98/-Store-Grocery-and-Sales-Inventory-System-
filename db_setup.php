<?php
/**
 * Cure Grocery & Sales Inventory System
 * 1-Click Aiven Cloud MySQL Database Setup & Health Check Tool
 */

error_reporting(E_ALL);
ini_set('display_errors', '1');

require_once __DIR__ . '/db_config.php';

// Check if JSON health check requested
if (isset($_GET['json']) || isset($_GET['health'])) {
    header('Content-Type: application/json; charset=utf-8');
    $health = [
        'status' => 'unknown',
        'timestamp' => date('c'),
        'php_version' => PHP_VERSION,
        'db_configured' => false,
        'db_connected' => false,
        'ssl_enabled' => false,
        'tables_count' => 0,
        'admin_exists' => false,
    ];

    try {
        $dbConfig = new DatabaseConnection();
        $cfg = $dbConfig->getConfig();
        $health['db_configured'] = true;
        $health['ssl_enabled'] = $cfg['ssl'];

        $pdo = $dbConfig->getPdo();
        $health['db_connected'] = true;

        $stmt = $pdo->query("SHOW TABLES");
        $tables = $stmt->fetchAll(PDO::FETCH_COLUMN);
        $health['tables_count'] = count($tables);

        if (in_array('user', $tables)) {
            $userStmt = $pdo->query("SELECT COUNT(*) FROM user WHERE username='admin'");
            $health['admin_exists'] = ($userStmt->fetchColumn() > 0);
        }

        $health['status'] = ($health['db_connected'] && $health['tables_count'] > 0) ? 'healthy' : 'pending_setup';
    } catch (Exception $e) {
        $health['status'] = 'error';
        $health['error'] = $e->getMessage();
    }

    echo json_encode($health, JSON_PRETTY_PRINT);
    exit();
}

$dbConfig = new DatabaseConnection();
$config = $dbConfig->getConfig();

$connStatus = false;
$connError = null;
$sslCipher = null;
$serverVersion = null;
$tables = [];
$adminExists = false;
$cashierExists = false;
$importSuccess = false;
$importMessage = null;
$executedStatements = 0;

// Test Connection
try {
    $pdo = $dbConfig->getPdo();
    $connStatus = true;
    $serverVersion = $pdo->getAttribute(PDO::ATTR_SERVER_VERSION);

    // Check SSL status
    try {
        $sslStmt = $pdo->query("SHOW STATUS LIKE 'Ssl_cipher'");
        $sslRow = $sslStmt->fetch();
        if ($sslRow && !empty($sslRow['Value'])) {
            $sslCipher = $sslRow['Value'];
        }
    } catch (Exception $ex) {
        // Ignore status query failure
    }

    // Check existing tables
    $tableStmt = $pdo->query("SHOW TABLES");
    $tables = $tableStmt->fetchAll(PDO::FETCH_COLUMN);

    if (in_array('user', $tables)) {
        $uStmt = $pdo->query("SELECT COUNT(*) FROM user WHERE username = 'admin'");
        $adminExists = ($uStmt->fetchColumn() > 0);
    }

    if (in_array('cashier', $tables)) {
        $cStmt = $pdo->query("SELECT COUNT(*) FROM cashier WHERE username = 'cashier'");
        $cashierExists = ($cStmt->fetchColumn() > 0);
    }
} catch (Exception $e) {
    $connError = $e->getMessage();
}

// Handle 1-Click Import
if (isset($_POST['action']) && $_POST['action'] === 'import') {
    if (!$connStatus) {
        $importMessage = "Database connection failed. Please check environment variables first.";
    } else {
        $sqlPath = __DIR__ . '/db/inventory.sql';
        if (!file_exists($sqlPath)) {
            $sqlPath = __DIR__ . '/sales/sales/db/inventory.sql';
        }

        if (!file_exists($sqlPath)) {
            $importMessage = "Error: SQL file not found at " . htmlspecialchars($sqlPath);
        } else {
            try {
                $sqlContent = file_get_contents($sqlPath);
                
                // Disable foreign key checks & primary key requirements for clean import
                $pdo->exec("SET SESSION sql_require_primary_key = 0;");
                $pdo->exec("SET FOREIGN_KEY_CHECKS = 0;");
                $pdo->exec("SET SQL_MODE = 'NO_AUTO_VALUE_ON_ZERO';");
                $pdo->exec("SET NAMES utf8mb4;");

                // Parse and execute individual queries
                $lines = explode("\n", $sqlContent);
                $query = '';
                $count = 0;

                foreach ($lines as $line) {
                    $trimmed = trim($line);
                    // Skip comment lines
                    if ($trimmed === '' || str_starts_with($trimmed, '--') || str_starts_with($trimmed, '/*') || str_starts_with($trimmed, '//') || str_starts_with($trimmed, '#')) {
                        continue;
                    }

                    $query .= $line . "\n";

                    if (str_ends_with($trimmed, ';')) {
                        try {
                            $pdo->exec($query);
                            $count++;
                        } catch (PDOException $qe) {
                            // Ignore harmless duplicate / already exists notices
                            if (!str_contains($qe->getMessage(), 'already exists')) {
                                error_log("SQL Notice in setup: " . $qe->getMessage());
                            }
                        }
                        $query = '';
                    }
                }

                $pdo->exec("SET FOREIGN_KEY_CHECKS = 1;");

                $importSuccess = true;
                $executedStatements = $count;
                $importMessage = "Database imported successfully! Executed {$count} SQL statements.";

                // Re-fetch tables and users
                $tableStmt = $pdo->query("SHOW TABLES");
                $tables = $tableStmt->fetchAll(PDO::FETCH_COLUMN);

                if (in_array('user', $tables)) {
                    $uStmt = $pdo->query("SELECT COUNT(*) FROM user WHERE username = 'admin'");
                    $adminExists = ($uStmt->fetchColumn() > 0);
                }

                if (in_array('cashier', $tables)) {
                    $cStmt = $pdo->query("SELECT COUNT(*) FROM cashier WHERE username = 'cashier'");
                    $cashierExists = ($cStmt->fetchColumn() > 0);
                }
            } catch (Exception $e) {
                $importMessage = "Import error: " . $e->getMessage();
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Database Setup & Health Check - Cure Grocery</title>
    <link href="vendor/bootstrap/css/bootstrap.min.css" rel="stylesheet">
    <link href="vendor/font-awesome/css/font-awesome.min.css" rel="stylesheet">
    <style>
        body {
            background-color: #f4f6f9;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            color: #333;
            padding-top: 30px;
            padding-bottom: 50px;
        }
        .header-box {
            background: linear-gradient(135deg, #1e3c72 0%, #2a5298 100%);
            color: white;
            padding: 25px 30px;
            border-radius: 8px 8px 0 0;
            margin-bottom: 0;
        }
        .card-main {
            background: white;
            border-radius: 8px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.08);
            margin-bottom: 30px;
            border: none;
        }
        .card-body {
            padding: 30px;
        }
        .status-badge {
            font-size: 14px;
            padding: 6px 14px;
            border-radius: 20px;
            font-weight: 600;
            display: inline-block;
        }
        .badge-success { background-color: #28a745; color: white; }
        .badge-danger { background-color: #dc3545; color: white; }
        .badge-warning { background-color: #ffc107; color: #212529; }
        .badge-info { background-color: #17a2b8; color: white; }
        .stat-card {
            background: #f8f9fa;
            border-radius: 6px;
            padding: 15px;
            margin-bottom: 15px;
            border-left: 4px solid #2a5298;
        }
        .stat-card.success { border-left-color: #28a745; }
        .stat-card.warning { border-left-color: #ffc107; }
        .stat-card.danger { border-left-color: #dc3545; }
        .table-list {
            max-height: 220px;
            overflow-y: auto;
            border: 1px solid #e9ecef;
            border-radius: 4px;
            padding: 10px;
            background: #fafafa;
        }
        .btn-action {
            padding: 12px 25px;
            font-size: 16px;
            font-weight: 600;
            border-radius: 6px;
        }
    </style>
</head>
<body>
<div class="container">
    <div class="row">
        <div class="col-md-10 col-md-offset-1">
            <div class="card-main">
                <div class="header-box">
                    <h2><i class="fa fa-database"></i> Aiven Cloud MySQL Setup & Health Check</h2>
                    <p style="margin-bottom: 0; opacity: 0.9;">Cure Grocery & Sales Inventory Management System</p>
                </div>

                <div class="card-body">
                    <?php if ($importMessage): ?>
                        <div class="alert <?php echo $importSuccess ? 'alert-success' : 'alert-danger'; ?> alert-dismissible" role="alert">
                            <button type="button" class="close" data-dismiss="alert" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                            <h4><i class="fa <?php echo $importSuccess ? 'fa-check-circle' : 'fa-exclamation-triangle'; ?>"></i> <?php echo $importSuccess ? 'Success!' : 'Notice'; ?></h4>
                            <?php echo htmlspecialchars($importMessage); ?>
                        </div>
                    <?php endif; ?>

                    <!-- Connection Status Panel -->
                    <div class="row">
                        <div class="col-md-6">
                            <div class="stat-card <?php echo $connStatus ? 'success' : 'danger'; ?>">
                                <h4>
                                    Database Connection: 
                                    <?php if ($connStatus): ?>
                                        <span class="status-badge badge-success"><i class="fa fa-check"></i> Connected</span>
                                    <?php else: ?>
                                        <span class="status-badge badge-danger"><i class="fa fa-times"></i> Failed</span>
                                    <?php endif; ?>
                                </h4>
                                <ul class="list-unstyled" style="margin-top: 10px; font-size: 14px;">
                                    <li><strong>Host:</strong> <?php echo htmlspecialchars($config['server']); ?></li>
                                    <li><strong>Port:</strong> <?php echo (int)$config['port']; ?></li>
                                    <li><strong>Database:</strong> <?php echo htmlspecialchars($config['database']); ?></li>
                                    <li><strong>User:</strong> <?php echo htmlspecialchars($config['username']); ?></li>
                                </ul>
                                <?php if ($connError): ?>
                                    <div class="alert alert-danger" style="margin-top: 10px; font-size: 12px; padding: 8px;">
                                        <strong>Error:</strong> <?php echo htmlspecialchars($connError); ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>

                        <div class="col-md-6">
                            <div class="stat-card <?php echo ($sslCipher || $config['ssl']) ? 'success' : 'warning'; ?>">
                                <h4>
                                    Security & SSL:
                                    <?php if ($sslCipher): ?>
                                        <span class="status-badge badge-success"><i class="fa fa-shield"></i> SSL Active</span>
                                    <?php elseif ($config['ssl']): ?>
                                        <span class="status-badge badge-info"><i class="fa fa-lock"></i> SSL Configured</span>
                                    <?php else: ?>
                                        <span class="status-badge badge-warning">Plain Text</span>
                                    <?php endif; ?>
                                </h4>
                                <ul class="list-unstyled" style="margin-top: 10px; font-size: 14px;">
                                    <li><strong>SSL Cipher:</strong> <?php echo $sslCipher ? htmlspecialchars($sslCipher) : 'N/A'; ?></li>
                                    <li><strong>Server Version:</strong> <?php echo $serverVersion ? htmlspecialchars($serverVersion) : 'Unknown'; ?></li>
                                    <li><strong>PHP Version:</strong> <?php echo PHP_VERSION; ?></li>
                                </ul>
                            </div>
                        </div>
                    </div>

                    <!-- Database State & Tables -->
                    <div class="row" style="margin-top: 15px;">
                        <div class="col-md-6">
                            <h4><i class="fa fa-table"></i> Database Tables (<?php echo count($tables); ?>)</h4>
                            <?php if (count($tables) > 0): ?>
                                <div class="table-list">
                                    <ul class="list-group" style="margin-bottom: 0;">
                                        <?php foreach ($tables as $t): ?>
                                            <li class="list-group-item" style="padding: 6px 12px; font-size: 13px;">
                                                <i class="fa fa-check text-success"></i> <?php echo htmlspecialchars($t); ?>
                                            </li>
                                        <?php endforeach; ?>
                                    </ul>
                                </div>
                            <?php else: ?>
                                <div class="alert alert-warning">
                                    <i class="fa fa-info-circle"></i> No tables found in database. Click <strong>"1-Click Import Database"</strong> below to populate schema and initial data.
                                </div>
                            <?php endif; ?>
                        </div>

                        <div class="col-md-6">
                            <h4><i class="fa fa-users"></i> System Accounts</h4>
                            <div class="stat-card <?php echo $adminExists ? 'success' : 'warning'; ?>">
                                <strong>Admin Account:</strong>
                                <?php if ($adminExists): ?>
                                    <span class="label label-success">Ready</span>
                                    <p style="margin: 5px 0 0; font-size: 13px;">Username: <code>admin</code> | Password: <code>admin123</code></p>
                                <?php else: ?>
                                    <span class="label label-warning">Not Created</span>
                                    <p style="margin: 5px 0 0; font-size: 13px;">Will be installed during import</p>
                                <?php endif; ?>
                            </div>

                            <div class="stat-card <?php echo $cashierExists ? 'success' : 'warning'; ?>">
                                <strong>Cashier Account:</strong>
                                <?php if ($cashierExists): ?>
                                    <span class="label label-success">Ready</span>
                                    <p style="margin: 5px 0 0; font-size: 13px;">Username: <code>cashier</code> | Password: <code>12345</code></p>
                                <?php else: ?>
                                    <span class="label label-warning">Not Created</span>
                                    <p style="margin: 5px 0 0; font-size: 13px;">Will be installed during import</p>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                    <hr style="margin: 30px 0;">

                    <!-- Action Buttons -->
                    <div class="row text-center">
                        <div class="col-md-12">
                            <form method="post" style="display: inline-block; margin-right: 15px;">
                                <input type="hidden" name="action" value="import">
                                <button type="submit" class="btn btn-primary btn-action" <?php echo !$connStatus ? 'disabled' : ''; ?> onclick="return confirm('Do you want to import / refresh the inventory database?');">
                                    <i class="fa fa-upload"></i> 1-Click Import Database
                                </button>
                            </form>

                            <a href="pages/index.php" class="btn btn-success btn-action" style="margin-right: 15px;">
                                <i class="fa fa-sign-in"></i> Go to Login Page
                            </a>

                            <a href="db_setup.php?json=1" target="_blank" class="btn btn-default btn-action">
                                <i class="fa fa-code"></i> JSON Health Check
                            </a>
                        </div>
                    </div>

                </div>
            </div>

            <div class="text-center text-muted" style="font-size: 13px;">
                Cure Grocery & Sales Inventory System &bull; Fully Configured for Render & Aiven Cloud MySQL
            </div>
        </div>
    </div>
</div>

<script src="vendor/jquery/jquery.min.js"></script>
<script src="vendor/bootstrap/js/bootstrap.min.js"></script>
</body>
</html>
