
<?php

require_once dirname(__DIR__) . '/includes/init.php';

if (!is_admin()) {
    $_SESSION['access_denied_popup'] = 'Access denied. Administrator privileges required.';
    redirect('index.php');
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('admin_page/backup.php');
}

$sessionToken = $_SESSION['csrf_token'] ?? '';
$submittedToken = $_POST['csrf_token'] ?? '';

if (
    !$sessionToken ||
    !$submittedToken ||
    !hash_equals($sessionToken, $submittedToken)
) {
    set_flash('error', 'Invalid request. Please try again.');
    redirect('admin_page/backup.php');
}

if (($_POST['backup_confirmed'] ?? '') !== '1') {
    set_flash('error', 'Please confirm that you downloaded a current backup.');
    redirect('admin_page/backup.php');
}

if (
    !isset($_FILES['backup_file']) ||
    $_FILES['backup_file']['error'] !== UPLOAD_ERR_OK
) {
    set_flash('error', 'Please select a valid backup file.');
    redirect('admin_page/backup.php');
}

$file = $_FILES['backup_file'];

$maxFileSize = 20 * 1024 * 1024;

if ($file['size'] <= 0 || $file['size'] > $maxFileSize) {
    set_flash('error', 'Backup file must be between 1 byte and 20 MB.');
    redirect('admin_page/backup.php');
}

$extension = strtolower(
    pathinfo($file['name'], PATHINFO_EXTENSION)
);

if ($extension !== 'json') {
    set_flash('error', 'Only JSON backup files are accepted.');
    redirect('admin_page/backup.php');
}

if (!is_uploaded_file($file['tmp_name'])) {
    set_flash('error', 'Invalid uploaded file.');
    redirect('admin_page/backup.php');
}


// allowlisted schema, ignore table/col names from upload
$schema = [

    'users' => [
        'user_id',
        'full_name',
        'email',
        'password_hash',
        'phone',
        'role',
        'created_at'
    ],

    'makes' => [
        'make_id',
        'name'
    ],

    'models' => [
        'model_id',
        'make_id',
        'name',
        'body_type'
    ],

    'variants' => [
        'variant_id',
        'model_id',
        'name',
        'engine',
        'transmission',
        'fuel_type',
        'seats',
        'base_price'
    ],

    'vehicles' => [
        'vehicle_id',
        'variant_id',
        'vin',
        'year',
        'color',
        'mileage_km',
        'vehicle_condition',
        'price',
        'description',
        'status',
        'is_deleted',
        'created_at',
        'updated_at'
    ],

    'vehicle_photos' => [
        'photo_id',
        'vehicle_id',
        'file_path',
        'is_primary',
        'sort_order'
    ],

    'reservations' => [
        'reservation_id',
        'user_id',
        'vehicle_id',
        'status',
        'handled_by',
        'reserved_at',
        'updated_at'
    ],

    'wishlists' => [
        'user_id',
        'vehicle_id',
        'added_at'
    ],

    'sales' => [
        'sale_id',
        'vehicle_id',
        'customer_id',
        'sold_by',
        'reservation_id',
        'sale_price',
        'sold_at'
    ]

];


try {

    $json = file_get_contents($file['tmp_name']);

    if ($json === false) {
        throw new RuntimeException('Unable to read uploaded file.');
    }

    $backup = json_decode(
        $json,
        true,
        512,
        JSON_THROW_ON_ERROR
    );

} catch (Throwable $e) {

    error_log('Bruce Wheels backup file error: ' . $e->getMessage());

    set_flash('error', 'The uploaded file is not valid JSON.');
    redirect('admin_page/backup.php');
}


if (
    !is_array($backup) ||
    ($backup['application'] ?? null) !== 'Bruce Wheels' ||
    ($backup['backup_version'] ?? null) !== 1 ||
    ($backup['backup_type'] ?? null) !== 'database_data' ||
    !isset($backup['tables']) ||
    !is_array($backup['tables'])
) {
    set_flash('error', 'This is not a valid Bruce Wheels database backup.');
    redirect('admin_page/backup.php');
}


$expectedTables = array_keys($schema);
$uploadedTables = array_keys($backup['tables']);

sort($expectedTables);
sort($uploadedTables);

if ($expectedTables !== $uploadedTables) {
    set_flash('error', 'The backup does not contain the expected database tables.');
    redirect('admin_page/backup.php');
}


foreach ($schema as $table => $columns) {

    $rows = $backup['tables'][$table];

    if (!is_array($rows)) {
        set_flash('error', 'Invalid data found in table: ' . $table);
        redirect('admin_page/backup.php');
    }

    foreach ($rows as $row) {

        if (!is_array($row)) {
            set_flash('error', 'Invalid record found in table: ' . $table);
            redirect('admin_page/backup.php');
        }

        $rowColumns = array_keys($row);

        $expectedColumns = $columns;

        sort($rowColumns);
        sort($expectedColumns);

        if ($rowColumns !== $expectedColumns) {
            set_flash('error', 'Unexpected columns found in table: ' . $table);
            redirect('admin_page/backup.php');
        }

        // reject nested objects or arrays
        foreach ($row as $value) {

            if (
                !is_null($value) &&
                !is_scalar($value)
            ) {
                set_flash('error', 'Invalid record value found in table: ' . $table);
                redirect('admin_page/backup.php');
            }
        }
    }
}


$pdo = db();

try {

    $pdo->exec('SET FOREIGN_KEY_CHECKS = 0');

    $pdo->beginTransaction();

    // delete instead of truncate so rollback works
    $deleteOrder = [
        'sales',
        'wishlists',
        'reservations',
        'vehicle_photos',
        'vehicles',
        'variants',
        'models',
        'makes',
        'users'
    ];

    foreach ($deleteOrder as $table) {
        $pdo->exec("DELETE FROM `$table`");
    }


    foreach ($schema as $table => $columns) {

        $rows = $backup['tables'][$table];

        if (empty($rows)) {
            continue;
        }

        $columnList = '`' . implode('`, `', $columns) . '`';

        $placeholders = implode(
            ', ',
            array_fill(0, count($columns), '?')
        );

        $sql = "
            INSERT INTO `$table` ($columnList)
            VALUES ($placeholders)
        ";

        $stmt = $pdo->prepare($sql);

        foreach ($rows as $row) {

            $values = [];

            foreach ($columns as $column) {
                $values[] = $row[$column];
            }

            $stmt->execute($values);
        }
    }


    $pdo->commit();

    set_flash('success', 'Database successfully restored from backup.');

} catch (Throwable $e) {

    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    error_log('Bruce Wheels restore error: ' . $e->getMessage());

    set_flash(
        'error',
        'Database restoration failed. Your previous records were preserved if the transaction was rolled back.'
    );

} finally {

    try {
        $pdo->exec('SET FOREIGN_KEY_CHECKS = 1');
    } catch (Throwable $e) {
        error_log('Unable to re-enable foreign key checks: ' . $e->getMessage());
    }

}

redirect('admin_page/backup.php');
