<?php
require_once dirname(__DIR__) . '/includes/init.php';

// Strict admin-only access guard
if (!is_admin()) {
    $_SESSION['access_denied_popup'] = 'Access denied. Administrator privileges required.';
    redirect('index.php');
}

$selectedYear = filter_input(INPUT_GET, 'year', FILTER_VALIDATE_INT);
if (!$selectedYear || $selectedYear < 2000) {
    $selectedYear = null;
}

$saleYears             = get_sale_years();
$salesByMonth          = get_sales_per_month($selectedYear);
$reservationsByVehicle = get_reservations_per_vehicle();


$export = $_GET['export'] ?? '';

if ($export === 'sales') {
    $filename = $selectedYear ? "sales-per-month-{$selectedYear}.csv" : 'sales-per-month.csv';
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');

    $out = fopen('php://output', 'w');
    fputcsv($out, ['Month', 'Units Sold', 'Total Sale Amount (PHP)', 'Average Sale Price (PHP)']);
    foreach ($salesByMonth as $row) {
        fputcsv($out, [
            $row['month_label'],
            (int) $row['units_sold'],
            number_format((float) $row['total_revenue'], 2, '.', ''),
            number_format((float) $row['avg_sale_price'], 2, '.', ''),
        ]);
    }
    fclose($out);
    exit;
}

if ($export === 'reservations') {
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="reservations-per-vehicle.csv"');

    $out = fopen('php://output', 'w');
    fputcsv($out, [
        'Vehicle ID', 'Make', 'Model', 'Variant', 'Year', 'VIN',
        'Current Status', 'Pending', 'Confirmed', 'Cancelled', 'Sold', 'Total Reservations'
    ]);
    foreach ($reservationsByVehicle as $row) {
        fputcsv($out, [
            (int) $row['vehicle_id'],
            $row['make'],
            $row['model'],
            $row['variant'],
            (int) $row['year'],
            $row['vin'],
            $row['vehicle_status'],
            (int) $row['pending_count'],
            (int) $row['confirmed_count'],
            (int) $row['cancelled_count'],
            (int) $row['sold_count'],
            (int) $row['total_reservations'],
        ]);
    }
    fclose($out);
    exit;
}

// Compute summary totals for KPI cards and table footer.
$totalUnitsSold    = 0;
$totalSalesRevenue = 0.0;
foreach ($salesByMonth as $row) {
    $totalUnitsSold    += (int) $row['units_sold'];
    $totalSalesRevenue += (float) $row['total_revenue'];
}

$totalReservations = 0;
foreach ($reservationsByVehicle as $row) {
    $totalReservations += (int) $row['total_reservations'];
}

$topReservedVehicle = $reservationsByVehicle[0] ?? null;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reports | Bruce Wheels Admin</title>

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
            font-size: 11px;
            color: var(--muted);
            letter-spacing: 1px;
            margin: 22px 0 10px;
        }

        .nav-link {
            display: block;
            text-decoration: none;
            color: var(--white);
            padding: 12px 14px;
            border-radius: 8px;
            margin-bottom: 6px;
            font-size: 14px;
            transition: background 0.2s ease, color 0.2s ease;
        }

        .nav-link:hover,
        .nav-link.active {
            background: rgba(255, 201, 20, 0.12);
            color: var(--yellow);
        }

        .nav-link.active {
            border-left: 3px solid var(--yellow);
        }

        /* MAIN */
        .main {
            flex: 1;
            padding: 32px 36px;
            min-width: 0;
        }

        .topbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 16px;
            flex-wrap: wrap;
            margin-bottom: 28px;
        }

        .page-title {
            margin: 0 0 6px;
            font-size: 28px;
        }

        .subtitle {
            margin: 0;
            color: var(--muted);
            font-size: 14px;
        }

        .admin-label {
            background: var(--card);
            border: 1px solid var(--border);
            padding: 10px 14px;
            border-radius: 8px;
            font-size: 13px;
            color: var(--muted);
        }

        .admin-label span {
            color: var(--yellow);
            font-weight: bold;
        }

        /* KPI CARDS */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(210px, 1fr));
            gap: 18px;
            margin-bottom: 26px;
        }

        .stat-card {
            background: var(--card);
            border: 1px solid var(--border);
            border-radius: 12px;
            padding: 20px;
        }

        .stat-card p {
            margin: 0 0 10px;
            color: var(--muted);
            font-size: 13px;
        }

        .stat-card h2 {
            margin: 0;
            font-size: 26px;
        }

        .stat-card h2.accent {
            color: var(--yellow);
        }

        .stat-sub {
            margin-top: 6px;
            font-size: 12px;
            color: var(--muted);
        }

        /* REPORT CARDS */
        .report-card {
            background: var(--card);
            border: 1px solid var(--border);
            border-radius: 14px;
            overflow: hidden;
            margin-bottom: 26px;
        }

        .report-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 14px;
            flex-wrap: wrap;
            padding: 18px 22px;
            border-bottom: 1px solid var(--border);
        }

        .report-header h2 {
            margin: 0 0 4px;
            font-size: 18px;
        }

        .report-header p {
            margin: 0;
            font-size: 13px;
            color: var(--muted);
        }

        .report-controls {
            display: flex;
            align-items: center;
            gap: 10px;
            flex-wrap: wrap;
        }

        .filter-select {
            background: var(--bg);
            color: var(--white);
            border: 1px solid var(--border);
            border-radius: 8px;
            padding: 9px 12px;
            font-size: 13px;
        }

        .btn-export {
            display: inline-block;
            text-decoration: none;
            background: var(--yellow);
            color: #111;
            padding: 9px 14px;
            border-radius: 8px;
            font-size: 13px;
            font-weight: bold;
        }

        .btn-export:hover {
            background: #ffd74a;
        }

        .table-wrapper {
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        th,
        td {
            padding: 14px 18px;
            text-align: left;
            border-bottom: 1px solid var(--border);
            font-size: 14px;
        }

        th {
            color: var(--muted);
            font-size: 12px;
            text-transform: uppercase;
            letter-spacing: 0.6px;
            background: rgba(255, 255, 255, 0.02);
        }

        tbody tr:hover {
            background: var(--card-hover);
        }

        tfoot td {
            font-weight: bold;
            background: rgba(255, 201, 20, 0.06);
            border-bottom: none;
        }

        .num {
            text-align: right;
        }

        .price {
            color: var(--yellow);
            font-weight: bold;
        }

        .vehicle-sub {
            font-size: 12px;
            color: var(--muted);
            margin-top: 3px;
        }

        .status {
            display: inline-block;
            padding: 4px 10px;
            border-radius: 999px;
            font-size: 12px;
            font-weight: bold;
            text-transform: capitalize;
        }

        .status.available {
            background: rgba(34, 197, 94, 0.16);
            color: #4ade80;
        }

        .status.reserved {
            background: rgba(255, 201, 20, 0.16);
            color: var(--yellow);
        }

        .status.sold {
            background: rgba(239, 68, 68, 0.16);
            color: #f87171;
        }

        .empty {
            text-align: center;
            color: var(--muted);
            padding: 28px;
        }

        @media (max-width: 850px) {
            .sidebar {
                width: 190px;
            }
            .main {
                padding: 25px 18px;
            }
        }

        @media (max-width: 680px) {
            .layout {
                flex-direction: column;
            }
            .sidebar {
                width: 100%;
                border-right: none;
                border-bottom: 1px solid var(--border);
                padding: 18px;
            }
            .logo {
                margin-bottom: 18px;
            }
            .nav-label {
                display: none;
            }
            .nav-link {
                display: inline-block;
                margin-right: 8px;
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
        <a href="<?= e(url('admin.php')) ?>" class="nav-link">Users &amp; Roles</a>
        <a href="inventory.php" class="nav-link">Inventory</a>
        <a href="vehicleadd.php" class="nav-link">Add Vehicle</a>
        <a href="reports.php" class="nav-link active">Reports</a>

        <div class="nav-label">SYSTEM</div>
        <a href="backup.php" class="nav-link">Backup &amp; Recovery</a>
        <a href="<?= e(url('index.php')) ?>" class="nav-link">&larr; Back to Site</a>
    </aside>

    <!-- MAIN CONTENT -->
    <main class="main">

        <div class="topbar">
            <div>
                <h1 class="page-title">Dealership Reports</h1>
                <p class="subtitle">Monthly sales performance and reservation demand per vehicle.</p>
            </div>
            <div class="admin-label">
                <span>ADMIN</span> &nbsp; Reports
            </div>
        </div>

        <!-- SUMMARY KPIS -->
        <section class="stats-grid">
            <div class="stat-card">
                <p>Total Sale Revenue<?= $selectedYear ? ' (' . (int) $selectedYear . ')' : '' ?></p>
                <h2 class="accent"><?= peso($totalSalesRevenue) ?></h2>
            </div>

            <div class="stat-card">
                <p>Vehicles Sold<?= $selectedYear ? ' (' . (int) $selectedYear . ')' : '' ?></p>
                <h2><?= $totalUnitsSold ?></h2>
            </div>

            <div class="stat-card">
                <p>Total Reservations</p>
                <h2><?= $totalReservations ?></h2>
            </div>

            <div class="stat-card">
                <p>Most Reserved Vehicle</p>
                <?php if ($topReservedVehicle): ?>
                    <h2 class="accent"><?= (int) $topReservedVehicle['total_reservations'] ?></h2>
                    <div class="stat-sub">
                        <?= e($topReservedVehicle['make'] . ' ' . $topReservedVehicle['model'] . ' ' . $topReservedVehicle['variant']) ?>
                    </div>
                <?php else: ?>
                    <h2>0</h2>
                <?php endif; ?>
            </div>
        </section>

        <!-- REPORT 1: SALES PER MONTH -->
        <section class="report-card">
            <div class="report-header">
                <div>
                    <h2>Sales per Month</h2>
                    <p>Vehicles sold and total sale amount grouped by month (newest first).</p>
                </div>

                <div class="report-controls">
                    <form method="get" action="reports.php">
                        <select name="year" class="filter-select" aria-label="Filter sales by year" onchange="this.form.submit()">
                            <option value="">All years</option>
                            <?php foreach ($saleYears as $yr): ?>
                                <option value="<?= (int) $yr ?>" <?= selected($selectedYear, $yr) ?>><?= (int) $yr ?></option>
                            <?php endforeach; ?>
                        </select>
                    </form>

                    <?php if (!empty($salesByMonth)): ?>
                        <a href="reports.php?export=sales<?= $selectedYear ? '&amp;year=' . (int) $selectedYear : '' ?>"
                           class="btn-export">
                            Export CSV
                        </a>
                    <?php endif; ?>
                </div>
            </div>

            <div class="table-wrapper">
                <table>
                    <thead>
                        <tr>
                            <th>Month</th>
                            <th class="num">Vehicles Sold</th>
                            <th class="num">Average Sale Price</th>
                            <th class="num">Total Sale Amount</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($salesByMonth)): ?>
                            <tr>
                                <td colspan="4" class="empty">No completed sales recorded for this selection.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($salesByMonth as $row): ?>
                                <tr>
                                    <td><?= e($row['month_label']) ?></td>
                                    <td class="num"><?= (int) $row['units_sold'] ?></td>
                                    <td class="num"><?= peso($row['avg_sale_price']) ?></td>
                                    <td class="num price"><?= peso($row['total_revenue']) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                    <?php if (!empty($salesByMonth)): ?>
                        <tfoot>
                            <tr>
                                <td>Total</td>
                                <td class="num"><?= $totalUnitsSold ?></td>
                                <td class="num"><?= $totalUnitsSold > 0 ? peso($totalSalesRevenue / $totalUnitsSold) : peso(0) ?></td>
                                <td class="num price"><?= peso($totalSalesRevenue) ?></td>
                            </tr>
                        </tfoot>
                    <?php endif; ?>
                </table>
            </div>
        </section>

        <!-- REPORT 2: RESERVATIONS PER VEHICLE -->
        <section class="report-card">
            <div class="report-header">
                <div>
                    <h2>Reservations per Vehicle</h2>
                    <p>Total reservation count and status breakdown for every reserved unit.</p>
                </div>

                <?php if (!empty($reservationsByVehicle)): ?>
                    <div class="report-controls">
                        <a href="reports.php?export=reservations" class="btn-export">Export CSV</a>
                    </div>
                <?php endif; ?>
            </div>

            <div class="table-wrapper">
                <table>
                    <thead>
                        <tr>
                            <th>Vehicle</th>
                            <th>Current Status</th>
                            <th class="num">Pending</th>
                            <th class="num">Confirmed</th>
                            <th class="num">Cancelled</th>
                            <th class="num">Sold</th>
                            <th class="num">Total</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($reservationsByVehicle)): ?>
                            <tr>
                                <td colspan="7" class="empty">No reservations have been recorded yet.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($reservationsByVehicle as $row): ?>
                                <tr>
                                    <td>
                                        <strong><?= e($row['make'] . ' ' . $row['model'] . ' ' . $row['variant']) ?></strong>
                                        <div class="vehicle-sub">
                                            <?= (int) $row['year'] ?> &middot; VIN: <?= e($row['vin']) ?>
                                        </div>
                                    </td>
                                    <td>
                                        <span class="status <?= e($row['vehicle_status']) ?>">
                                            <?= e($row['vehicle_status']) ?>
                                        </span>
                                    </td>
                                    <td class="num"><?= (int) $row['pending_count'] ?></td>
                                    <td class="num"><?= (int) $row['confirmed_count'] ?></td>
                                    <td class="num"><?= (int) $row['cancelled_count'] ?></td>
                                    <td class="num"><?= (int) $row['sold_count'] ?></td>
                                    <td class="num price"><?= (int) $row['total_reservations'] ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                    <?php if (!empty($reservationsByVehicle)): ?>
                        <tfoot>
                            <tr>
                                <td colspan="6">Total Reservations Across All Vehicles</td>
                                <td class="num price"><?= $totalReservations ?></td>
                            </tr>
                        </tfoot>
                    <?php endif; ?>
                </table>
            </div>
        </section>

    </main>
</div>

</body>
</html>
