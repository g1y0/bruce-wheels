<?php
require_once dirname(__DIR__) . '/includes/init.php';

// Strict admin-only access guard
if (!is_admin()) {
    $_SESSION['access_denied_popup'] = 'Access denied. Administrator privileges required.';
    redirect('index.php');
}

$error = '';
$success = '';

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $form = [
        'make' => trim($_POST['make'] ?? ''),
        'model' => trim($_POST['model'] ?? ''),
        'body_type' => trim($_POST['body_type'] ?? ''),
        'variant' => trim($_POST['variant'] ?? ''),
        'engine' => trim($_POST['engine'] ?? ''),
        'transmission' => trim($_POST['transmission'] ?? ''),
        'fuel_type' => trim($_POST['fuel_type'] ?? ''),
        'seats' => trim($_POST['seats'] ?? ''),
        'vin' => strtoupper(trim($_POST['vin'] ?? '')),
        'year' => trim($_POST['year'] ?? ''),
        'color' => trim($_POST['color'] ?? ''),
        'mileage_km' => trim($_POST['mileage_km'] ?? '0'),
        'vehicle_condition' => trim($_POST['vehicle_condition'] ?? ''),
        'price' => trim($_POST['price'] ?? ''),
        'description' => trim($_POST['description'] ?? ''),
    ];

    if (!hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'] ?? '')) {
        $error = 'Invalid form submission. Please refresh the page.';
    } elseif (
        in_array('', [
            $form['make'], $form['model'], $form['body_type'],
            $form['variant'], $form['engine'], $form['transmission'],
            $form['fuel_type'], $form['seats'], $form['vin'],
            $form['year'], $form['color'], $form['vehicle_condition'],
            $form['price']
        ], true)
    ) {
        $error = 'Please complete all required fields.';
    } elseif (!preg_match('/^[A-Z0-9]{17}$/', $form['vin'])) {
        $error = 'VIN must contain exactly 17 letters or numbers.';
    } elseif (
        !filter_var($form['year'], FILTER_VALIDATE_INT) ||
        (int)$form['year'] < 1900 ||
        (int)$form['year'] > ((int)date('Y') + 1)
    ) {
        $error = 'Please enter a valid vehicle year.';
    } elseif (
        !filter_var($form['mileage_km'], FILTER_VALIDATE_INT) ||
        (int)$form['mileage_km'] < 0
    ) {
        $error = 'Mileage must be a non-negative whole number.';
    } elseif (
        !filter_var($form['seats'], FILTER_VALIDATE_INT) ||
        (int)$form['seats'] < 1 ||
        (int)$form['seats'] > 20
    ) {
        $error = 'Please enter a valid number of seats.';
    } elseif (!is_numeric($form['price']) || (float)$form['price'] <= 0) {
        $error = 'Please enter a valid vehicle price.';
    } elseif (!in_array($form['vehicle_condition'], ['new', 'used'], true)) {
        $error = 'Please select a valid vehicle condition.';
    }

    $validPhotos = [];
    if ($error === '' && isset($_FILES['photos'])) {
        $photoCheck = validate_uploaded_photos($_FILES['photos']);
        if ($photoCheck['error'] !== '') {
            $error = $photoCheck['error'];
        } else {
            $validPhotos = $photoCheck['photos'];
        }
    }

    if ($error === '') {
        $pdo        = db();
        $savedFiles = [];

        try {
            $pdo->beginTransaction();
            $stmt = $pdo->prepare(
                "SELECT make_id FROM makes WHERE name = ? LIMIT 1"
            );
            $stmt->execute([$form['make']]);
            $makeId = $stmt->fetchColumn();

            if (!$makeId) {
                $stmt = $pdo->prepare(
                    "INSERT INTO makes (name) VALUES (?)"
                );
                $stmt->execute([$form['make']]);
                $makeId = $pdo->lastInsertId();
            }

            $stmt = $pdo->prepare(
                "SELECT model_id FROM models
                 WHERE make_id = ? AND name = ? LIMIT 1"
            );
            $stmt->execute([$makeId, $form['model']]);
            $modelId = $stmt->fetchColumn();

            if (!$modelId) {
                $stmt = $pdo->prepare(
                    "INSERT INTO models (make_id, name, body_type)
                     VALUES (?, ?, ?)"
                );
                $stmt->execute([
                    $makeId,
                    $form['model'],
                    $form['body_type']
                ]);
                $modelId = $pdo->lastInsertId();
            }

            $stmt = $pdo->prepare(
                "SELECT variant_id FROM variants
                 WHERE model_id = ? AND name = ? LIMIT 1"
            );
            $stmt->execute([$modelId, $form['variant']]);
            $variantId = $stmt->fetchColumn();

            if (!$variantId) {
                $stmt = $pdo->prepare(
                    "INSERT INTO variants
                     (model_id, name, engine, transmission, fuel_type, seats, base_price)
                     VALUES (?, ?, ?, ?, ?, ?, ?)"
                );
                $stmt->execute([
                    $modelId,
                    $form['variant'],
                    $form['engine'],
                    $form['transmission'],
                    $form['fuel_type'],
                    (int)$form['seats'],
                    (float)$form['price']
                ]);
                $variantId = $pdo->lastInsertId();
            }

            $stmt = $pdo->prepare(
                "INSERT INTO vehicles
                 (variant_id, vin, year, color, mileage_km,
                  vehicle_condition, price, description)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?)"
            );

            $stmt->execute([
                $variantId,
                $form['vin'],
                (int)$form['year'],
                $form['color'],
                (int)$form['mileage_km'],
                $form['vehicle_condition'],
                (float)$form['price'],
                $form['description'] ?: null
            ]);

            $vehicleId = (int) $pdo->lastInsertId();
            $savedFiles = save_vehicle_photos($pdo, $vehicleId, $validPhotos, 1, true);

            $pdo->commit();

            set_flash('success', 'Vehicle successfully added to inventory!');
            redirect('admin_page/inventory.php');

        } catch (Throwable $e) {

            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            foreach ($savedFiles as $file) {
                if (is_file($file)) {
                    @unlink($file);
                }
            }

            error_log($e->getMessage());
            $error = $e instanceof RuntimeException
                ? $e->getMessage()
                : 'Unable to save the vehicle. Check that the VIN is unique and your database columns match the form.';
        }
    }
}

$form = $form ?? [];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Vehicle | Bruce Wheels Admin</title>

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

        .layout { display: flex; min-height: 100vh; }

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
            background: rgba(255, 201, 20, 0.12);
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
            font-weight: 800;
            margin: 0;
        }

        .subtitle {
            color: var(--muted);
            font-size: 14px;
            margin: 8px 0 30px;
        }

        .form-card {
            max-width: 1000px;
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
            grid-template-columns: repeat(2, minmax(0, 1fr));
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

        .full { grid-column: 1 / -1; }

        .hint {
            display: block;
            color: var(--muted);
            font-size: 11px;
            margin-top: 7px;
        }

        .error {
            background: rgba(239, 68, 68, 0.12);
            color: #f87171;
            border: 1px solid rgba(239, 68, 68, 0.3);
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

        @media (max-width: 850px) {
            .sidebar { width: 190px; }
            .main { padding: 25px 18px; }
        }

        @media (max-width: 600px) {
            .layout { flex-direction: column; }
            .sidebar {
                width: 100%;
                padding: 18px;
                border-right: none;
                border-bottom: 1px solid var(--border);
            }
            .logo { margin-bottom: 15px; }
            .nav-label { display: none; }
            .nav-link {
                display: inline-block;
                margin: 0 5px 0 0;
            }
            .form-grid { grid-template-columns: 1fr; }
            .full { grid-column: auto; }
            .form-card { padding: 18px; }
        }
    </style>
</head>

<body>
<div class="layout">

    <aside class="sidebar">
        <div class="logo">BRUCE <span>WHEELS.</span></div>

        <div class="nav-label">MAIN MENU</div>
        <a href="../admin.php" class="nav-link">Users & Roles</a>
        <a href="inventory.php" class="nav-link">Inventory</a>
        <a href="vehicleadd.php" class="nav-link active">Add Vehicle</a>
        <a href="reports.php" class="nav-link">Reports</a>

        <div class="nav-label">SYSTEM</div>
        <a href="backup.php" class="nav-link">Backup & Recovery</a>
        <a href="../index.php" class="nav-link">&larr; Back to Site</a>
    </aside>

    <main class="main">

        <h1 class="page-title">Add New Vehicle</h1>
        <p class="subtitle">
            Register a vehicle and add it to the Bruce Wheels inventory.
        </p>

        <div class="form-card">

            <?php if ($error): ?>
                <div class="error"><?= e($error) ?></div>
            <?php endif; ?>

            <form method="POST" enctype="multipart/form-data">

                <input type="hidden" name="csrf_token"
                       value="<?= e($_SESSION['csrf_token']) ?>">

                <h2 class="section-title">Vehicle Identification</h2>

                <div class="form-grid">

                    <div class="field">
                        <label>Make *</label>
                        <input type="text" name="make" placeholder="e.g. Toyota"
                               value="<?= e($form['make'] ?? '') ?>" required>
                    </div>

                    <div class="field">
                        <label>Model *</label>
                        <input type="text" name="model" placeholder="e.g. Vios"
                               value="<?= e($form['model'] ?? '') ?>" required>
                    </div>

                    <div class="field">
                        <label>Body Type *</label>
                        <input type="text" name="body_type" placeholder="e.g. Sedan"
                               value="<?= e($form['body_type'] ?? '') ?>" required>
                    </div>

                    <div class="field">
                        <label>Variant *</label>
                        <input type="text" name="variant" placeholder="e.g. 1.3 XLE CVT"
                               value="<?= e($form['variant'] ?? '') ?>" required>
                    </div>

                    <div class="field">
                        <label>Engine *</label>
                        <input type="text" name="engine" placeholder="e.g. 1.3L Gasoline"
                               value="<?= e($form['engine'] ?? '') ?>" required>
                    </div>

                    <div class="field">
                        <label>Transmission *</label>
                        <select name="transmission" required>
                            <option value="">Select transmission</option>
                            <option value="Manual" <?= selected($form['transmission'] ?? '', 'Manual') ?>>Manual</option>
                            <option value="Automatic" <?= selected($form['transmission'] ?? '', 'Automatic') ?>>Automatic</option>
                            <option value="CVT" <?= selected($form['transmission'] ?? '', 'CVT') ?>>CVT</option>
                        </select>
                    </div>

                    <div class="field">
                        <label>Fuel Type *</label>
                        <select name="fuel_type" required>
                            <option value="">Select fuel type</option>
                            <option value="Gasoline" <?= selected($form['fuel_type'] ?? '', 'Gasoline') ?>>Gasoline</option>
                            <option value="Diesel" <?= selected($form['fuel_type'] ?? '', 'Diesel') ?>>Diesel</option>
                            <option value="Hybrid" <?= selected($form['fuel_type'] ?? '', 'Hybrid') ?>>Hybrid</option>
                            <option value="Electric" <?= selected($form['fuel_type'] ?? '', 'Electric') ?>>Electric</option>
                        </select>
                    </div>

                    <div class="field">
                        <label>Number of Seats *</label>
                        <input type="number" name="seats" min="1" max="20"
                               value="<?= e($form['seats'] ?? '') ?>" required>
                    </div>

                </div>

                <h2 class="section-title">Vehicle Details</h2>

                <div class="form-grid">

                    <div class="field">
                        <label>VIN *</label>
                        <input type="text" name="vin" maxlength="17"
                               placeholder="17-character VIN"
                               value="<?= e($form['vin'] ?? '') ?>" required>
                        <span class="hint">Vehicle Identification Number</span>
                    </div>

                    <div class="field">
                        <label>Year *</label>
                        <input type="number" name="year" min="1900"
                               max="<?= (int)date('Y') + 1 ?>"
                               placeholder="e.g. 2024"
                               value="<?= e($form['year'] ?? '') ?>" required>
                    </div>

                    <div class="field">
                        <label>Color *</label>
                        <input type="text" name="color" placeholder="e.g. Pearl White"
                               value="<?= e($form['color'] ?? '') ?>" required>
                    </div>

                    <div class="field">
                        <label>Mileage (km)</label>
                        <input type="number" name="mileage_km" min="0"
                               value="<?= e($form['mileage_km'] ?? '0') ?>">
                    </div>

                    <div class="field">
                        <label>Condition *</label>
                        <select name="vehicle_condition" required>
                            <option value="">Select condition</option>
                            <option value="new" <?= selected($form['vehicle_condition'] ?? '', 'new') ?>>New</option>
                            <option value="used" <?= selected($form['vehicle_condition'] ?? '', 'used') ?>>Used</option>
                        </select>
                    </div>

                    <div class="field">
                        <label>Selling Price (PHP) *</label>
                        <input type="number" name="price" min="1" step="0.01"
                               placeholder="e.g. 850000"
                               value="<?= e($form['price'] ?? '') ?>" required>
                    </div>

                    <div class="field full">
                        <label>Description</label>
                        <textarea name="description"
                                  placeholder="Enter additional vehicle information..."><?= e($form['description'] ?? '') ?></textarea>
                    </div>

                    <div class="field full">
                        <label for="photos">Vehicle Photos <span style="color: var(--muted); font-weight: normal;">(optional)</span></label>
                        <input id="photos" type="file" name="photos[]" accept=".jpg,.jpeg,.png,.webp" multiple>
                        <span class="hint">Upload up to 5 photos (JPG, JPEG, PNG, or WEBP, max 5 MB each). The first photo becomes the primary image.</span>
                    </div>

                </div>

                <div class="actions">
                    <a href="inventory.php" class="button cancel">Cancel</a>
                    <button type="submit" class="button save">
                        Save Vehicle
                    </button>
                </div>

            </form>
        </div>

    </main>
</div>
</body>
</html>