<?php
require_once dirname(__DIR__) . '/includes/init.php';

// Strict admin-only access guard
if (!is_admin()) {
    $_SESSION['access_denied_popup'] = 'Access denied. Administrator privileges required.';
    redirect('index.php');
}

// Generate CSRF token.
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Handle vehicle deletion.
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_vehicle'])) {

    if (!hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'] ?? '')) {
        set_flash('error', 'Invalid request. Please try again.');
        redirect('admin_page/inventory.php');
    }

    $vehicleId = filter_input(INPUT_POST, 'vehicle_id', FILTER_VALIDATE_INT);

    if ($vehicleId && $vehicleId > 0) {
        try {
            $stmt = db()->prepare("
                UPDATE vehicles
                SET is_deleted = 1
                WHERE vehicle_id = ? AND is_deleted = 0
            ");

            $stmt->execute([$vehicleId]);

            if ($stmt->rowCount() > 0) {
                set_flash('success', 'Vehicle successfully removed from inventory.');
            } else {
                set_flash('error', 'Vehicle could not be found.');
            }

        } catch (PDOException $e) {
            error_log($e->getMessage());
            set_flash('error', 'Unable to delete vehicle. Please try again.');
        }

    } else {
        set_flash('error', 'Invalid vehicle ID.');
    }

    redirect('admin_page/inventory.php');
}

// Load inventory data.
$vehicles = search_vehicles([], 'newest');
$stats = get_inventory_stats();

$totalVehicles = count($vehicles);
$reserved = 0;

foreach ($vehicles as $vehicle) {
    if ($vehicle['status'] === 'reserved') {
        $reserved++;
    }
}

$flash = get_flash();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Inventory | Bruce Wheels Admin</title>

    <style>
        :root {
            --bg: #0b0b0d;
            --sidebar: #111114;
            --card: #17171b;
            --card-hover: #202025;
            --yellow: #ffc914;
            --white: #f5f5f5;
            --muted: #92929b;
            --border: #29292f;
        }

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            font-family: Arial, sans-serif;
            background: var(--bg);
            color: var(--white);
        }

        .layout {
            display: flex;
            min-height: 100vh;
        }

        /* SIDEBAR */

        .sidebar {
            width: 245px;
            background: var(--sidebar);
            border-right: 1px solid var(--border);
            padding: 30px 20px;
            flex-shrink: 0;
        }

        .logo {
            font-size: 23px;
            font-weight: 900;
            letter-spacing: 1px;
            margin-bottom: 45px;
        }

        .logo span {
            color: var(--yellow);
        }

        .nav-label {
            color: var(--muted);
            font-size: 11px;
            font-weight: bold;
            letter-spacing: 1.5px;
            margin: 25px 12px 12px;
        }

        .nav-link {
            display: block;
            padding: 13px 15px;
            margin-bottom: 7px;
            border-radius: 7px;
            color: var(--muted);
            text-decoration: none;
            font-size: 14px;
            transition: 0.2s;
        }

        .nav-link:hover,
        .nav-link.active {
            background: rgba(255, 201, 20, 0.12);
            color: var(--yellow);
        }

        .nav-link.active {
            border-left: 3px solid var(--yellow);
        }

        /* MAIN CONTENT */

        .main {
            flex: 1;
            min-width: 0;
            padding: 35px;
        }

        .topbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 15px;
            margin-bottom: 35px;
        }

        .page-title {
            font-size: 28px;
            font-weight: 800;
            margin: 0;
        }

        .subtitle {
            color: var(--muted);
            font-size: 14px;
            margin-top: 8px;
        }

        .admin-label {
            background: var(--card);
            border: 1px solid var(--border);
            padding: 11px 16px;
            border-radius: 8px;
            font-size: 13px;
        }

        .admin-label span {
            color: var(--yellow);
            font-weight: bold;
        }

        /* FLASH MESSAGES */

        .flash {
            padding: 14px 17px;
            border-radius: 7px;
            margin-bottom: 22px;
            font-size: 13px;
        }

        .flash.success {
            background: rgba(34, 197, 94, 0.13);
            color: #4ade80;
            border: 1px solid rgba(34, 197, 94, 0.3);
        }

        .flash.error {
            background: rgba(239, 68, 68, 0.12);
            color: #f87171;
            border: 1px solid rgba(239, 68, 68, 0.3);
        }

        /* STATISTICS */

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 20px;
            margin-bottom: 30px;
        }

        .stat-card {
            background: var(--card);
            border: 1px solid var(--border);
            border-radius: 12px;
            padding: 23px;
        }

        .stat-card p {
            color: var(--muted);
            font-size: 13px;
            margin: 0 0 15px;
        }

        .stat-card h2 {
            font-size: 30px;
            margin: 0;
        }

        .stat-card .accent {
            color: var(--yellow);
        }

        /* INVENTORY TABLE */

        .inventory-card {
            background: var(--card);
            border: 1px solid var(--border);
            border-radius: 12px;
            padding: 25px;
        }

        .inventory-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 15px;
            margin-bottom: 20px;
        }

        .inventory-header h2 {
            font-size: 19px;
            margin: 0;
        }

        .add-button {
            display: inline-block;
            background: var(--yellow);
            color: #111;
            text-decoration: none;
            font-size: 13px;
            font-weight: bold;
            padding: 12px 18px;
            border-radius: 7px;
            transition: 0.2s;
        }

        .add-button:hover {
            background: #e8b600;
            transform: translateY(-2px);
        }

        .table-wrapper {
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 1050px;
        }

        th, td {
            padding: 16px 13px;
            text-align: left;
            border-bottom: 1px solid var(--border);
            font-size: 13px;
            white-space: nowrap;
        }

        th {
            color: var(--muted);
            font-size: 11px;
            text-transform: uppercase;
            letter-spacing: 1px;
            background: #1d1d22;
        }

        td {
            color: #dedee2;
        }

        tbody tr:hover {
            background: var(--card-hover);
        }

        /* STATUS BADGES */

        .status {
            display: inline-block;
            padding: 6px 11px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: bold;
            text-transform: capitalize;
        }

        .available {
            background: rgba(34, 197, 94, 0.13);
            color: #4ade80;
        }

        .reserved {
            background: rgba(255, 201, 20, 0.13);
            color: var(--yellow);
        }

        .sold {
            background: rgba(239, 68, 68, 0.13);
            color: #f87171;
        }

        /* ACTION BUTTONS */

        .action-buttons {
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .edit-button {
            display: inline-block;
            color: var(--yellow);
            text-decoration: none;
            font-weight: bold;
            padding: 7px 12px;
            border: 1px solid rgba(255, 201, 20, 0.3);
            border-radius: 5px;
            transition: 0.2s;
        }

        .edit-button:hover {
            background: rgba(255, 201, 20, 0.12);
        }

        .delete-button {
            display: inline-block;
            background: rgba(239, 68, 68, 0.12);
            color: #f87171;
            border: 1px solid rgba(239, 68, 68, 0.3);
            padding: 7px 12px;
            border-radius: 5px;
            font-weight: bold;
            font-size: 13px;
            cursor: pointer;
            transition: 0.2s;
        }

        .delete-button:hover {
            background: rgba(239, 68, 68, 0.25);
        }

        .empty {
            text-align: center;
            padding: 45px;
            color: var(--muted);
        }

        /* RESPONSIVE */

        @media (max-width: 850px) {
            .sidebar {
                width: 190px;
            }

            .main {
                padding: 25px 18px;
            }

            .stats-grid {
                grid-template-columns: 1fr;
            }
        }

        @media (max-width: 600px) {
            .layout {
                flex-direction: column;
            }

            .sidebar {
                width: 100%;
                padding: 18px;
                border-right: none;
                border-bottom: 1px solid var(--border);
            }

            .logo {
                margin-bottom: 15px;
            }

            .nav-label {
                display: none;
            }

            .nav-link {
                display: inline-block;
                margin: 0 5px 0 0;
            }

            .topbar {
                align-items: flex-start;
                flex-direction: column;
            }

            .inventory-header {
                align-items: flex-start;
                flex-direction: column;
            }
        }
    </style>
</head>

<body>

<div class="layout">

    <!-- SIDEBAR -->
    <aside class="sidebar">

        <div class="logo">BRUCE <span>WHEELS.</span></div>

        <div class="nav-label">MAIN MENU</div>

        <a href="../admin.php" class="nav-link">Users & Roles</a>
        <a href="inventory.php" class="nav-link active">Inventory</a>
        <a href="vehicleadd.php" class="nav-link">Add Vehicle</a>
        <a href="reports.php" class="nav-link">Reports</a>

        <div class="nav-label">SYSTEM</div>

        <a href="backup.php" class="nav-link">Backup & Recovery</a>
        <a href="../index.php" class="nav-link">&larr; Back to Site</a>

    </aside>

    <!-- MAIN CONTENT -->
    <main class="main">

        <div class="topbar">

            <div>
                <h1 class="page-title">Vehicle Inventory</h1>

                <p class="subtitle">
                    Manage and monitor your dealership's vehicles.
                </p>
            </div>

            <div class="admin-label">
                <span>ADMIN</span>   Management Panel
            </div>

        </div>

        <!-- FLASH MESSAGE -->
        <?php if ($flash): ?>

            <div class="flash <?= e($flash['type']) ?>">
                <?= e($flash['message']) ?>
            </div>

        <?php endif; ?>

        <!-- STATISTICS -->
        <section class="stats-grid">

            <div class="stat-card">
                <p>Total Vehicles</p>
                <h2><?= $totalVehicles ?></h2>
            </div>

            <div class="stat-card">
                <p>Available Vehicles</p>
                <h2 class="accent"><?= $stats['available'] ?></h2>
            </div>

            <div class="stat-card">
                <p>Reserved Vehicles</p>
                <h2><?= $reserved ?></h2>
            </div>

        </section>

        <!-- INVENTORY TABLE -->
        <section class="inventory-card">

            <div class="inventory-header">

                <h2>All Vehicles</h2>

                <a href="vehicleadd.php" class="add-button">
                    + Add Vehicle
                </a>

            </div>

            <div class="table-wrapper">

                <table>

                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Make</th>
                            <th>Model</th>
                            <th>Variant</th>
                            <th>Year</th>
                            <th>Color</th>
                            <th>Condition</th>
                            <th>Price</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>

                    <tbody>

                    <?php if (empty($vehicles)): ?>

                        <tr>
                            <td colspan="10" class="empty">
                                No vehicles found in the inventory.
                            </td>
                        </tr>

                    <?php else: ?>

                        <?php foreach ($vehicles as $vehicle): ?>

                            <tr>

                                <td>
                                    #<?= e($vehicle['vehicle_id']) ?>
                                </td>

                                <td>
                                    <?= e($vehicle['make']) ?>
                                </td>

                                <td>
                                    <?= e($vehicle['model']) ?>
                                </td>

                                <td>
                                    <?= e($vehicle['variant']) ?>
                                </td>

                                <td>
                                    <?= e($vehicle['year']) ?>
                                </td>

                                <td>
                                    <?= e($vehicle['color']) ?>
                                </td>

                                <td>
                                    <?= e($vehicle['vehicle_condition']) ?>
                                </td>

                                <td>
                                    <?= peso($vehicle['price']) ?>
                                </td>

                                <td>
                                    <span class="status <?= e($vehicle['status']) ?>">
                                        <?= e($vehicle['status']) ?>
                                    </span>
                                </td>

                                <td>

                                    <div class="action-buttons">

                                        <!-- EDIT -->
                                        <a
                                            href="vehicleedit.php?id=<?= (int)$vehicle['vehicle_id'] ?>"
                                            class="edit-button">
                                            Edit
                                        </a>

                                        <!-- DELETE -->
                                        <form
                                            method="POST"
                                            onsubmit="return confirm('Are you sure you want to remove this vehicle from inventory?');">

                                            <input
                                                type="hidden"
                                                name="csrf_token"
                                                value="<?= e($_SESSION['csrf_token']) ?>">

                                            <input
                                                type="hidden"
                                                name="vehicle_id"
                                                value="<?= (int)$vehicle['vehicle_id'] ?>">

                                            <button
                                                type="submit"
                                                name="delete_vehicle"
                                                value="1"
                                                class="delete-button">
                                                Delete
                                            </button>

                                        </form>

                                    </div>

                                </td>

                            </tr>

                        <?php endforeach; ?>

                    <?php endif; ?>

                    </tbody>

                </table>

            </div>

        </section>

    </main>

</div>

</body>
</html>