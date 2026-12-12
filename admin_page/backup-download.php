
<?php

require_once dirname(__DIR__) . '/includes/init.php';

// Strict admin-only access guard
if (!is_admin()) {
    http_response_code(403);
    exit('Access denied. Administrator privileges required.');
}

// Tables included in the backup.
// Parent tables are listed before dependent tables.
$tables = [
    'users',
    'makes',
    'models',
    'variants',
    'vehicles',
    'vehicle_photos',
    'reservations',
    'wishlists',
    'sales'
];

try {

    $pdo = db();

    // Prepare backup information.
    $backup = [
        'application' => 'Bruce Wheels',
        'backup_version' => 1,
        'backup_type' => 'database_data',
        'created_at' => date('Y-m-d H:i:s'),
        'tables' => []
    ];

    // Retrieve records from every table.
    foreach ($tables as $table) {

        // Table names come only from our predefined allowlist.
        $stmt = $pdo->query("SELECT * FROM `$table`");

        $backup['tables'][$table] = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Convert the backup data into JSON.
    $json = json_encode(
        $backup,
        JSON_PRETTY_PRINT |
        JSON_UNESCAPED_UNICODE |
        JSON_INVALID_UTF8_SUBSTITUTE
    );

    if ($json === false) {
        throw new RuntimeException('Unable to encode database backup.');
    }

    // Verify that the generated JSON is complete and valid.
    json_decode($json, true, 512, JSON_THROW_ON_ERROR);

    // Generate a filename using the current date and time.
    $filename = 'bruce_wheels_backup_' . date('Y-m-d_H-i-s') . '.json';

    // Remove any accidental buffered output.
    while (ob_get_level() > 0) {
        ob_end_clean();
    }

    // Send the JSON file as a download.
    header('Content-Type: application/json; charset=utf-8');

    header(
        'Content-Disposition: attachment; filename="' . $filename . '"'
    );

    header('Content-Length: ' . strlen($json));

    header('Cache-Control: no-store, no-cache, must-revalidate');

    // Output the complete JSON backup.
    echo $json;
    exit;

} catch (Throwable $e) {

    // Record the actual error in the server log.
    error_log('Bruce Wheels backup error: ' . $e->getMessage());

    // Show a generic error to the user.
    http_response_code(500);

    exit(
        'Unable to create database backup. Please check the server error log.'
    );
}
