<?php
require_once dirname(__DIR__) . '/includes/init.php';

// Strict admin-only access guard
if (!is_admin()) {
    $_SESSION['access_denied_popup'] = 'Access denied. Administrator privileges required.';
    redirect('index.php');
}

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$id || $id < 1) {
    redirect('admin_page/inventory.php');
}

$vehicle = get_vehicle($id);

if (!$vehicle) {
    redirect('admin_page/inventory.php');
}

$error = '';

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $year = trim($_POST['year'] ?? '');
    $color = trim($_POST['color'] ?? '');
    $mileage = trim($_POST['mileage_km'] ?? '');
    $condition = trim($_POST['vehicle_condition'] ?? '');
    $price = trim($_POST['price'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $status = trim($_POST['status'] ?? '');

    if (!hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'] ?? '')) {
        $error = 'Invalid form submission. Please refresh the page.';
    } elseif (
        !filter_var($year, FILTER_VALIDATE_INT) ||
        (int)$year < 1900 ||
        (int)$year > ((int)date('Y') + 1)
    ) {
        $error = 'Please enter a valid vehicle year.';
    } elseif ($color === '' || strlen($color) > 30) {
        $error = 'Please enter a valid color (maximum 30 characters).';
    } elseif (
        !filter_var($mileage, FILTER_VALIDATE_INT) ||
        (int)$mileage < 0
    ) {
        $error = 'Mileage must be a non-negative whole number.';
    } elseif (!in_array($condition, ['new', 'used'], true)) {
        $error = 'Invalid vehicle condition.';
    } elseif (!is_numeric($price) || (float)$price <= 0) {
        $error = 'Please enter a valid selling price.';
    } elseif (!in_array($status, ['available', 'reserved', 'sold'], true)) {
        $error = 'Invalid inventory status.';
    } else {
        try {
            $stmt = db()->prepare("
                UPDATE vehicles
                SET year = ?,
                    color = ?,
                    mileage_km = ?,
                    vehicle_condition = ?,
                    price = ?,
                    description = ?,
                    status = ?
                WHERE vehicle_id = ?
                  AND is_deleted = 0
            ");

            $stmt->execute([
                (int)$year,
                $color,
                (int)$mileage,
                $condition,
                (float)$price,
                $description !== '' ? $description : null,
                $status,
                $id
            ]);

            set_flash('success', 'Vehicle information updated successfully!');
            redirect('admin_page/inventory.php');

        } catch (PDOException $e) {
            error_log($e->getMessage());
            $error = 'Unable to update the vehicle. Please try again.';
        }
    }

    $vehicle['year'] = $year;
    $vehicle['color'] = $color;
    $vehicle['mileage_km'] = $mileage;
    $vehicle['vehicle_condition'] = $condition;
    $vehicle['price'] = $price;
    $vehicle['description'] = $description;
    $vehicle['status'] = $status;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Edit Vehicle | Bruce Wheels Admin</title>

<style>
:root {
    --bg: #0b0b0d;
    --sidebar: #111114;
    --card: #17171b;
    --yellow: #ffc914;
    --white: #f5f5f5;
    --muted: #92929b;
    --border: #29292f;
}

* { box-sizing: border-box; }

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

.logo span { color: var(--yellow); }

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
}

.nav-link:hover,
.nav-link.active {
    background: rgba(255,201,20,.12);
    color: var(--yellow);
}

.nav-link.active {
    border-left: 3px solid var(--yellow);
}

.main {
    flex: 1;
    min-width: 0;
    padding: 35px;
}

.page-title {
    font-size: 28px;
    margin: 0;
}

.subtitle {
    color: var(--muted);
    font-size: 14px;
    margin: 8px 0 30px;
}

.form-card {
    max-width: 900px;
    background: var(--card);
    border: 1px solid var(--border);
    border-radius: 12px;
    padding: 28px;
}

.section-title {
    font-size: 17px;
    margin: 5px 0 20px;
    padding-bottom: 13px;
    border-bottom: 1px solid var(--border);
}

.form-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0,1fr));
    gap: 20px;
    margin-bottom: 30px;
}

.field label {
    display: block;
    font-size: 13px;
    font-weight: bold;
    margin-bottom: 9px;
}

.field input,
.field select,
.field textarea {
    width: 100%;
    background: #101014;
    color: var(--white);
    border: 1px solid var(--border);
    border-radius: 7px;
    padding: 13px;
    font-size: 14px;
    outline: none;
}

.field input:focus,
.field select:focus,
.field textarea:focus {
    border-color: var(--yellow);
}

.field textarea {
    resize: vertical;
    min-height: 110px;
}

.field input[readonly] {
    color: var(--muted);
    background: #202025;
}

.full { grid-column: 1 / -1; }

.error {
    background: rgba(239,68,68,.12);
    color: #f87171;
    border: 1px solid rgba(239,68,68,.3);
    padding: 13px;
    border-radius: 7px;
    margin-bottom: 22px;
    font-size: 13px;
}

.actions {
    display: flex;
    justify-content: flex-end;
    gap: 12px;
    border-top: 1px solid var(--border);
    padding-top: 22px;
}

.button {
    display: inline-block;
    padding: 13px 20px;
    border-radius: 7px;
    font-size: 13px;
    font-weight: bold;
    text-decoration: none;
    border: none;
    cursor: pointer;
}

.cancel {
    background: #29292f;
    color: var(--white);
}

.save {
    background: var(--yellow);
    color: #111;
}

.save:hover { background: #e8b600; }

@media(max-width:850px) {
    .sidebar { width:190px; }
    .main { padding:25px 18px; }
}

@media(max-width:600px) {
    .layout { flex-direction:column; }
    .sidebar {
        width:100%;
        padding:18px;
        border-right:none;
        border-bottom:1px solid var(--border);
    }
    .logo { margin-bottom:15px; }
    .nav-label { display:none; }
    .nav-link {
        display:inline-block;
        margin:0 5px 0 0;
    }
    .form-grid { grid-template-columns:1fr; }
    .full { grid-column:auto; }
    .form-card { padding:18px; }
}
</style>
</head>

<body>
<div class="layout">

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

<main class="main">

    <h1 class="page-title">Edit Vehicle</h1>
    <p class="subtitle">Update the information of an existing vehicle.</p>

    <div class="form-card">

        <?php if ($error): ?>
            <div class="error"><?= e($error) ?></div>
        <?php endif; ?>

        <form method="POST">

            <input type="hidden" name="csrf_token"
                   value="<?= e($_SESSION['csrf_token']) ?>">

            <h2 class="section-title">Vehicle Identification</h2>

            <div class="form-grid">

                <div class="field">
                    <label>Make</label>
                    <input type="text" value="<?= e($vehicle['make']) ?>" readonly>
                </div>

                <div class="field">
                    <label>Model</label>
                    <input type="text" value="<?= e($vehicle['model']) ?>" readonly>
                </div>

                <div class="field">
                    <label>Variant</label>
                    <input type="text" value="<?= e($vehicle['variant']) ?>" readonly>
                </div>

                <div class="field">
                    <label>VIN</label>
                    <input type="text" value="<?= e($vehicle['vin']) ?>" readonly>
                </div>

            </div>

            <h2 class="section-title">Editable Vehicle Details</h2>

            <div class="form-grid">

                <div class="field">
                    <label>Year *</label>
                    <input type="number" name="year" min="1900"
                           max="<?= (int)date('Y') + 1 ?>"
                           value="<?= e($vehicle['year']) ?>" required>
                </div>

                <div class="field">
                    <label>Color *</label>
                    <input type="text" name="color" maxlength="30"
                           value="<?= e($vehicle['color']) ?>" required>
                </div>

                <div class="field">
                    <label>Mileage (km) *</label>
                    <input type="number" name="mileage_km" min="0"
                           value="<?= e($vehicle['mileage_km']) ?>" required>
                </div>

                <div class="field">
                    <label>Condition *</label>
                    <select name="vehicle_condition" required>
                        <option value="new" <?= selected($vehicle['vehicle_condition'], 'new') ?>>New</option>
                        <option value="used" <?= selected($vehicle['vehicle_condition'], 'used') ?>>Used</option>
                    </select>
                </div>

                <div class="field">
                    <label>Selling Price (PHP) *</label>
                    <input type="number" name="price" min="1" step="0.01"
                           value="<?= e($vehicle['price']) ?>" required>
                </div>

                <div class="field">
                    <label>Inventory Status *</label>
                    <select name="status" required>
                        <option value="available" <?= selected($vehicle['status'], 'available') ?>>Available</option>
                        <option value="reserved" <?= selected($vehicle['status'], 'reserved') ?>>Reserved</option>
                        <option value="sold" <?= selected($vehicle['status'], 'sold') ?>>Sold</option>
                    </select>
                </div>

                <div class="field full">
                    <label>Description</label>
                    <textarea name="description"><?= e($vehicle['description'] ?? '') ?></textarea>
                </div>

            </div>

            <div class="actions">
                <a href="inventory.php" class="button cancel">Cancel</a>
                <button type="submit" class="button save">Save Changes</button>
            </div>

        </form>
    </div>

</main>
</div>
</body>
</html>