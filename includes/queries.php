<?php

const VEHICLE_LIST_SQL = "
    SELECT v.vehicle_id, v.year, v.color, v.vehicle_condition, v.price, v.status,
           mk.make_id, mk.name AS make,
           m.model_id, m.name AS model,
           va.variant_id, va.name AS variant,
           (SELECT p.file_path
              FROM vehicle_photos p
             WHERE p.vehicle_id = v.vehicle_id
             ORDER BY p.is_primary DESC, p.sort_order ASC
             LIMIT 1) AS photo
    FROM vehicles v
    JOIN variants va ON va.variant_id = v.variant_id
    JOIN models m    ON m.model_id = va.model_id
    JOIN makes mk    ON mk.make_id = m.make_id
";



function get_makes()
{
    return db()->query("SELECT make_id, name FROM makes ORDER BY name")
        ->fetchAll(PDO::FETCH_KEY_PAIR);
}

function get_inventory_stats()
{
    $row = db()->query("
        SELECT SUM(CASE WHEN status = 'available' THEN 1 ELSE 0 END) AS available,
               SUM(CASE WHEN status = 'sold'      THEN 1 ELSE 0 END) AS sold
        FROM vehicles
        WHERE is_deleted = 0
    ")->fetch();

    return [
        'available' => (int) ($row['available'] ?? 0),
        'sold'      => (int) ($row['sold'] ?? 0),
        'makes'     => count(get_makes()),
    ];
}

function get_featured_vehicles($limit = 3)
{
    $stmt = db()->prepare(VEHICLE_LIST_SQL . "
        WHERE v.is_deleted = 0 AND v.status = 'available'
        ORDER BY v.created_at DESC, v.vehicle_id DESC
        LIMIT :limit
    ");
    $stmt->bindValue(':limit', (int) $limit, PDO::PARAM_INT);
    $stmt->execute();

    return $stmt->fetchAll();
}

function search_vehicles($filters, $sort = 'newest')
{
    $where  = ['v.is_deleted = 0'];
    $params = [];

    if (!empty($filters['make'])) {
        $where[] = 'mk.make_id = :make';
        $params[':make'] = (int) $filters['make'];
    }
    if (!empty($filters['model'])) {
        $where[] = 'm.model_id = :model';
        $params[':model'] = (int) $filters['model'];
    }
    if (!empty($filters['variant'])) {
        $where[] = 'va.variant_id = :variant';
        $params[':variant'] = (int) $filters['variant'];
    }
    if (!empty($filters['year'])) {
        $where[] = 'v.year = :year';
        $params[':year'] = (int) $filters['year'];
    }
    if (!empty($filters['min_price'])) {
        $where[] = 'v.price >= :min_price';
        $params[':min_price'] = (float) $filters['min_price'];
    }
    if (!empty($filters['max_price'])) {
        $where[] = 'v.price <= :max_price';
        $params[':max_price'] = (float) $filters['max_price'];
    }
    if (!empty($filters['vehicle_condition'])) {
        $where[] = 'v.vehicle_condition = :vehicle_condition';
        $params[':vehicle_condition'] = $filters['vehicle_condition'];
    }
    if (!empty($filters['status'])) {
        $where[] = 'v.status = :status';
        $params[':status'] = $filters['status'];
    }

    // allowed sort values so user input can never inject SQL into ORDER BY.
    $orderOptions = [
        'newest'     => 'v.created_at DESC, v.vehicle_id DESC',
        'price_asc'  => 'v.price ASC',
        'price_desc' => 'v.price DESC',
    ];
    $orderBy = $orderOptions[$sort] ?? $orderOptions['newest'];

    $sql = VEHICLE_LIST_SQL . ' WHERE ' . implode(' AND ', $where) . ' ORDER BY ' . $orderBy;
    $stmt = db()->prepare($sql);
    $stmt->execute($params);

    return $stmt->fetchAll();
}

function get_filter_options()
{
    $pdo = db();

    return [
        'makes'    => get_makes(),
        'models'   => $pdo->query("SELECT model_id, make_id, name FROM models ORDER BY name")->fetchAll(),
        'variants' => $pdo->query("
            SELECT va.variant_id, va.model_id, m.make_id, va.name
            FROM variants va
            JOIN models m ON m.model_id = va.model_id
            ORDER BY va.name
        ")->fetchAll(),
        'years'    => $pdo->query("SELECT DISTINCT year FROM vehicles WHERE is_deleted = 0 ORDER BY year DESC")
            ->fetchAll(PDO::FETCH_COLUMN),
    ];
}

function get_vehicle($id)
{
    $stmt = db()->prepare("
        SELECT v.*,
               mk.name AS make, m.name AS model, m.body_type,
               va.name AS variant, va.engine, va.transmission, va.fuel_type, va.seats
        FROM vehicles v
        JOIN variants va ON va.variant_id = v.variant_id
        JOIN models m    ON m.model_id = va.model_id
        JOIN makes mk    ON mk.make_id = m.make_id
        WHERE v.vehicle_id = ? AND v.is_deleted = 0
    ");
    $stmt->execute([(int) $id]);

    return $stmt->fetch() ?: null;
}

function get_vehicle_photos($vehicleId)
{
    $stmt = db()->prepare("
        SELECT photo_id, file_path, is_primary, sort_order
        FROM vehicle_photos
        WHERE vehicle_id = ?
        ORDER BY is_primary DESC, sort_order ASC, photo_id ASC
    ");
    $stmt->execute([(int) $vehicleId]);

    return $stmt->fetchAll();
}


function validate_uploaded_photos($files, $maxCount = 5)
{
    $validPhotos = [];
    if (!is_array($files) || !isset($files['name']) || !is_array($files['name'])) {
        return ['photos' => [], 'error' => ''];
    }

    $allowedExt  = ['jpg', 'jpeg', 'png', 'webp'];
    $maxFileSize = 5 * 1024 * 1024; // 5 MB per image
    $fileCount   = count($files['name']);

    for ($i = 0; $i < $fileCount; $i++) {
        $errCode = $files['error'][$i] ?? UPLOAD_ERR_NO_FILE;
        if ($errCode === UPLOAD_ERR_NO_FILE) {
            continue;
        }
        if ($errCode !== UPLOAD_ERR_OK) {
            return ['photos' => [], 'error' => 'One of the selected photos failed to upload.'];
        }
        if (count($validPhotos) >= $maxCount) {
            return ['photos' => [], 'error' => "You can upload up to {$maxCount} photos at a time."];
        }

        $tmpName  = $files['tmp_name'][$i];
        $fileSize = (int) ($files['size'][$i] ?? 0);
        $ext      = strtolower(pathinfo($files['name'][$i], PATHINFO_EXTENSION));

        if (!in_array($ext, $allowedExt, true)) {
            return ['photos' => [], 'error' => 'Photos must be JPG, JPEG, PNG, or WEBP files.'];
        }
        if ($fileSize <= 0 || $fileSize > $maxFileSize) {
            return ['photos' => [], 'error' => 'Each photo must be 5 MB or smaller.'];
        }
        if (!is_uploaded_file($tmpName) || @getimagesize($tmpName) === false) {
            return ['photos' => [], 'error' => 'One of the uploaded files is not a valid image.'];
        }

        $validPhotos[] = [
            'tmp_name' => $tmpName,
            'ext'      => $ext,
        ];
    }

    return ['photos' => $validPhotos, 'error' => ''];
}


function save_vehicle_photos($pdo, $vehicleId, $validPhotos, $startOrder = 1, $firstAsPrimary = false)
{
    if (empty($validPhotos)) {
        return [];
    }

    $uploadDir = ROOT_PATH . '/assets/img/vehicles';
    if (!is_dir($uploadDir) && !mkdir($uploadDir, 0755, true)) {
        throw new RuntimeException('Unable to create photo upload directory.');
    }

    $photoStmt = $pdo->prepare(
        "INSERT INTO vehicle_photos (vehicle_id, file_path, is_primary, sort_order)
         VALUES (?, ?, ?, ?)"
    );

    $savedFiles = [];
    $sortOrder  = (int) $startOrder;

    foreach ($validPhotos as $index => $photo) {
        $filename = $vehicleId . '-' . $sortOrder . '.' . $photo['ext'];
        while (file_exists($uploadDir . '/' . $filename)) {
            $sortOrder++;
            $filename = $vehicleId . '-' . $sortOrder . '.' . $photo['ext'];
        }

        $destPath = $uploadDir . '/' . $filename;
        $dbPath   = 'assets/img/vehicles/' . $filename;

        if (!move_uploaded_file($photo['tmp_name'], $destPath)) {
            throw new RuntimeException('Unable to save uploaded photo.');
        }

        $savedFiles[] = $destPath;
        $isPrimary    = ($firstAsPrimary && $index === 0) ? 1 : 0;
        $photoStmt->execute([(int) $vehicleId, $dbPath, $isPrimary, $sortOrder]);
        $sortOrder++;
    }

    return $savedFiles;
}

 
function get_wishlist($userId)
{
    $stmt = db()->prepare(VEHICLE_LIST_SQL . "
        JOIN wishlists w ON w.vehicle_id = v.vehicle_id
        WHERE w.user_id = ? AND v.is_deleted = 0
        ORDER BY w.added_at DESC, v.vehicle_id DESC
    ");
    $stmt->execute([(int) $userId]);

    return $stmt->fetchAll();
}

function is_wishlisted($userId, $vehicleId)
{
    $stmt = db()->prepare("SELECT 1 FROM wishlists WHERE user_id = ? AND vehicle_id = ? LIMIT 1");
    $stmt->execute([(int) $userId, (int) $vehicleId]);

    return (bool) $stmt->fetchColumn();
}

function toggle_wishlist($userId, $vehicleId)
{
    $stmt = db()->prepare("DELETE FROM wishlists WHERE user_id = ? AND vehicle_id = ?");
    $stmt->execute([(int) $userId, (int) $vehicleId]);

    if ($stmt->rowCount() > 0) {
        return 'removed';
    }

    db()->prepare("INSERT IGNORE INTO wishlists (user_id, vehicle_id) VALUES (?, ?)")
        ->execute([(int) $userId, (int) $vehicleId]);

    return 'added';
}

function remove_from_wishlist($userId, $vehicleId)
{
    $stmt = db()->prepare("DELETE FROM wishlists WHERE user_id = ? AND vehicle_id = ?");
    $stmt->execute([(int) $userId, (int) $vehicleId]);
}


function get_sale_years()
{
    return db()->query("
        SELECT DISTINCT YEAR(sold_at) AS sale_year
        FROM sales
        ORDER BY sale_year DESC
    ")->fetchAll(PDO::FETCH_COLUMN);
}

function get_sales_per_month($year = null)
{
    $where  = '';
    $params = [];

    if (!empty($year)) {
        $where = 'WHERE YEAR(sold_at) = :year';
        $params[':year'] = (int) $year;
    }

    $stmt = db()->prepare("
        SELECT DATE_FORMAT(sold_at, '%Y-%m') AS month_key,
               DATE_FORMAT(sold_at, '%M %Y') AS month_label,
               COUNT(*)                      AS units_sold,
               SUM(sale_price)               AS total_revenue,
               AVG(sale_price)               AS avg_sale_price
        FROM sales
        $where
        GROUP BY DATE_FORMAT(sold_at, '%Y-%m'), DATE_FORMAT(sold_at, '%M %Y')
        ORDER BY month_key DESC
    ");
    $stmt->execute($params);

    return $stmt->fetchAll();
}

function get_reservations_per_vehicle()
{
    return db()->query("
        SELECT v.vehicle_id,
               v.vin,
               v.year,
               v.status AS vehicle_status,
               mk.name  AS make,
               m.name   AS model,
               va.name  AS variant,
               COUNT(r.reservation_id)                                  AS total_reservations,
               SUM(CASE WHEN r.status = 'pending'   THEN 1 ELSE 0 END)  AS pending_count,
               SUM(CASE WHEN r.status = 'confirmed' THEN 1 ELSE 0 END)  AS confirmed_count,
               SUM(CASE WHEN r.status = 'cancelled' THEN 1 ELSE 0 END)  AS cancelled_count,
               SUM(CASE WHEN r.status = 'sold'      THEN 1 ELSE 0 END)  AS sold_count,
               MAX(r.reserved_at)                                       AS latest_reserved_at
        FROM reservations r
        JOIN vehicles v  ON v.vehicle_id = r.vehicle_id
        JOIN variants va ON va.variant_id = v.variant_id
        JOIN models m    ON m.model_id = va.model_id
        JOIN makes mk    ON mk.make_id = m.make_id
        WHERE v.is_deleted = 0
        GROUP BY v.vehicle_id, v.vin, v.year, v.status, mk.name, m.name, va.name
        ORDER BY total_reservations DESC, latest_reserved_at DESC, v.vehicle_id DESC
    ")->fetchAll();
}

function get_customer_active_reservation($userId, $vehicleId)
{
    $stmt = db()->prepare("
        SELECT reservation_id, status, reserved_at, updated_at
        FROM reservations
        WHERE user_id = ? AND vehicle_id = ? AND status IN ('pending', 'confirmed')
        ORDER BY FIELD(status, 'confirmed', 'pending'), reserved_at DESC
        LIMIT 1
    ");
    $stmt->execute([(int) $userId, (int) $vehicleId]);

    return $stmt->fetch() ?: null;
}

function get_customer_reservations($userId)
{
    $stmt = db()->prepare("
        SELECT r.reservation_id, r.vehicle_id, r.status, r.reserved_at, r.updated_at,
               v.year, v.color, v.price, v.status AS vehicle_status,
               mk.name AS make, m.name AS model, va.name AS variant,
               (SELECT p.file_path
                  FROM vehicle_photos p
                 WHERE p.vehicle_id = v.vehicle_id
                 ORDER BY p.is_primary DESC, p.sort_order ASC
                 LIMIT 1) AS photo
        FROM reservations r
        JOIN vehicles v  ON v.vehicle_id = r.vehicle_id
        JOIN variants va ON va.variant_id = v.variant_id
        JOIN models m    ON m.model_id = va.model_id
        JOIN makes mk    ON mk.make_id = m.make_id
        WHERE r.user_id = ? AND v.is_deleted = 0
        ORDER BY FIELD(r.status, 'pending', 'confirmed', 'sold', 'cancelled'),
                 r.reserved_at DESC, r.reservation_id DESC
    ");
    $stmt->execute([(int) $userId]);

    return $stmt->fetchAll();
}

function get_reservation_counts()
{
    $row = db()->query("
        SELECT COUNT(*)                                               AS total,
               SUM(CASE WHEN r.status = 'pending'   THEN 1 ELSE 0 END) AS pending,
               SUM(CASE WHEN r.status = 'confirmed' THEN 1 ELSE 0 END) AS confirmed,
               SUM(CASE WHEN r.status = 'cancelled' THEN 1 ELSE 0 END) AS cancelled,
               SUM(CASE WHEN r.status = 'sold'      THEN 1 ELSE 0 END) AS sold
        FROM reservations r
        JOIN vehicles v ON v.vehicle_id = r.vehicle_id
        WHERE v.is_deleted = 0
    ")->fetch();

    return [
        'total'     => (int) ($row['total'] ?? 0),
        'pending'   => (int) ($row['pending'] ?? 0),
        'confirmed' => (int) ($row['confirmed'] ?? 0),
        'cancelled' => (int) ($row['cancelled'] ?? 0),
        'sold'      => (int) ($row['sold'] ?? 0),
    ];
}

function get_reservations($statusFilter = '')
{
    $allowed = ['pending', 'confirmed', 'cancelled', 'sold'];
    $where   = ['v.is_deleted = 0'];
    $params  = [];

    if (in_array($statusFilter, $allowed, true)) {
        $where[]           = 'r.status = :status';
        $params[':status'] = $statusFilter;
    }

    $sql = "
        SELECT r.reservation_id, r.user_id, r.vehicle_id, r.status,
               r.handled_by, r.reserved_at, r.updated_at,
               u.full_name AS customer_name, u.email AS customer_email, u.phone AS customer_phone,
               h.full_name AS handler_name,
               v.year, v.vin, v.color, v.price, v.status AS vehicle_status,
               mk.name AS make, m.name AS model, va.name AS variant
        FROM reservations r
        JOIN users u      ON u.user_id = r.user_id
        LEFT JOIN users h ON h.user_id = r.handled_by
        JOIN vehicles v   ON v.vehicle_id = r.vehicle_id
        JOIN variants va  ON va.variant_id = v.variant_id
        JOIN models m     ON m.model_id = va.model_id
        JOIN makes mk     ON mk.make_id = m.make_id
        WHERE " . implode(' AND ', $where) . "
        ORDER BY FIELD(r.status, 'pending', 'confirmed', 'sold', 'cancelled'),
                 r.reserved_at DESC, r.reservation_id DESC
    ";

    $stmt = db()->prepare($sql);
    $stmt->execute($params);

    return $stmt->fetchAll();
}