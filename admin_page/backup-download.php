
<?php

require_once dirname(__DIR__) . '/includes/init.php';

if (!is_admin()) {
    http_response_code(403);
    exit('Access denied. Administrator privileges required.');
}

// parent tables before children for restore order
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

    $backup = [
        'application' => 'Bruce Wheels',
        'backup_version' => 1,
        'backup_type' => 'database_data',
        'created_at' => date('Y-m-d H:i:s'),
        'tables' => []
    ];

    foreach ($tables as $table) {

        // safe to interpolate from allowlist
        $stmt = $pdo->query("SELECT * FROM `$table`");

        $backup['tables'][$table] = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    $json = json_encode(
        $backup,
        JSON_PRETTY_PRINT |
        JSON_UNESCAPED_UNICODE |
        JSON_INVALID_UTF8_SUBSTITUTE
    );

    if ($json === false) {
        throw new RuntimeException('Unable to encode database backup.');
    }

    json_decode($json, true, 512, JSON_THROW_ON_ERROR);

    $filename = 'bruce_wheels_backup_' . date('Y-m-d_H-i-s') . '.json';

    // clear buffer so headers and json don't break
    while (ob_get_level() > 0) {
        ob_end_clean();
    }

    header('Content-Type: application/json; charset=utf-8');

    header(
        'Content-Disposition: attachment; filename="' . $filename . '"'
    );

    header('Content-Length: ' . strlen($json));

    header('Cache-Control: no-store, no-cache, must-revalidate');

    echo $json;
    exit;

} catch (Throwable $e) {

    error_log('Bruce Wheels backup error: ' . $e->getMessage());

    http_response_code(500);

    exit(
        'Unable to create database backup. Please check the server error log.'
    );
}
