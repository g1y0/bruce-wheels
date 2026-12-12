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
        SELECT file_path, is_primary
        FROM vehicle_photos
        WHERE vehicle_id = ?
        ORDER BY is_primary DESC, sort_order ASC
    ");
    $stmt->execute([(int) $vehicleId]);

    return $stmt->fetchAll();
}


// TODO: auth, wishlist, reservations