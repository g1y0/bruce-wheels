<?php
require_once __DIR__ . '/includes/init.php';

// Role guard: redirect back and trigger the Access Denied popup
if (!is_staff_or_admin()) {
    $_SESSION['access_denied_popup'] = 'Access denied. Staff or admin privileges required.';
    $referer = $_SERVER['HTTP_REFERER'] ?? '';

    if ($referer === '' || str_contains($referer, 'mark-sold.php')) {
        redirect('index.php');
    }

    header('Location: ' . $referer);
    exit;
}

$pdo               = db();
$selectedVehicleId = (int) ($_GET['vehicle_id'] ?? $_POST['vehicle_id'] ?? 0);

// Fetch all unsold, active vehicles for the dropdown
$vehStmt = $pdo->query("
    SELECT v.vehicle_id, v.vin, v.year, v.color, v.price, v.status,
           va.name AS variant, m.name AS model, mk.name AS make
    FROM vehicles v
    JOIN variants va ON v.variant_id = va.variant_id
    JOIN models m ON va.model_id = m.model_id
    JOIN makes mk ON m.make_id = mk.make_id
    WHERE v.is_deleted = 0 AND v.status != 'sold'
    ORDER BY mk.name ASC, m.name ASC, v.year DESC
");
$unsoldVehicles = $vehStmt->fetchAll();

// Map active reservations (pending/confirmed) by vehicle_id
$resStmt = $pdo->query("
    SELECT r.reservation_id, r.vehicle_id, r.user_id, r.status, u.full_name
    FROM reservations r
    JOIN users u ON r.user_id = u.user_id
    WHERE r.status IN ('pending', 'confirmed')
    ORDER BY r.reserved_at DESC
");
$reservationsByVehicle = [];
foreach ($resStmt->fetchAll() as $row) {
    $vid = (int) $row['vehicle_id'];
    if (!isset($reservationsByVehicle[$vid])) {
        $reservationsByVehicle[$vid] = $row;
    }
}

// Fetch registered customers for buyer selection
$custStmt  = $pdo->query("SELECT user_id, full_name, email FROM users WHERE role = 'customer' ORDER BY full_name ASC");
$customers = $custStmt->fetchAll();

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $vehicleId     = (int) ($_POST['vehicle_id'] ?? 0);
    $customerId    = (int) ($_POST['customer_id'] ?? 0);
    $reservationId = (int) ($_POST['reservation_id'] ?? 0);
    $salePrice     = (float) ($_POST['sale_price'] ?? 0);

    if ($vehicleId <= 0) {
        $error = 'Please select a vehicle to mark as sold.';
    } elseif ($customerId <= 0) {
        $error = 'Please select the buyer (customer account).';
    } elseif ($salePrice <= 0) {
        $error = 'Please enter a valid sale price greater than 0.';
    } else {
        try {
            $pdo->beginTransaction();

            $lockStmt = $pdo->prepare("SELECT status FROM vehicles WHERE vehicle_id = ? AND is_deleted = 0 FOR UPDATE");
            $lockStmt->execute([$vehicleId]);
            $lockedVehicle = $lockStmt->fetch();

            if (!$lockedVehicle || $lockedVehicle['status'] === 'sold') {
                throw new RuntimeException('This vehicle is already sold or unavailable.');
            }

            $validReservationId = null;
            if ($reservationId > 0) {
                $checkRes = $pdo->prepare("
                    SELECT reservation_id FROM reservations
                    WHERE reservation_id = ? AND vehicle_id = ? AND user_id = ? AND status IN ('pending', 'confirmed')
                    LIMIT 1
                ");
                $checkRes->execute([$reservationId, $vehicleId, $customerId]);
                if ($checkRes->fetch()) {
                    $validReservationId = $reservationId;

                    $updRes = $pdo->prepare("UPDATE reservations SET status = 'sold', handled_by = ? WHERE reservation_id = ?");
                    $updRes->execute([$_SESSION['user_id'], $validReservationId]);
                }
            }

            $cancelOthers = $pdo->prepare("
                UPDATE reservations
                SET status = 'cancelled', handled_by = ?
                WHERE vehicle_id = ? AND status = 'pending' AND (? IS NULL OR reservation_id != ?)
            ");
            $cancelOthers->execute([$_SESSION['user_id'], $vehicleId, $validReservationId, $validReservationId]);

            $insertSale = $pdo->prepare("
                INSERT INTO sales (vehicle_id, customer_id, sold_by, reservation_id, sale_price)
                VALUES (?, ?, ?, ?, ?)
            ");
            $insertSale->execute([
                $vehicleId,
                $customerId,
                $_SESSION['user_id'],
                $validReservationId,
                $salePrice
            ]);

            $updVehicle = $pdo->prepare("UPDATE vehicles SET status = 'sold' WHERE vehicle_id = ?");
            $updVehicle->execute([$vehicleId]);

            $pdo->commit();

            set_flash('success', 'Vehicle successfully marked as sold and recorded in sales.');
            redirect('vehicle.php?id=' . $vehicleId);
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $error = $e instanceof RuntimeException ? $e->getMessage() : 'Failed to complete sale. Please try again.';
        }
    }
}

$initialReservation = $reservationsByVehicle[$selectedVehicleId] ?? null;

$pageTitle = 'Mark as Sold';
include __DIR__ . '/includes/header.php';
?>

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-8 col-lg-6">
            <div class="card p-4 p-md-5">
                <p class="text-bat text-uppercase small fw-bold mb-1">Sales Processing</p>
                <h1 class="h3 mb-4">Sold Vehicles</h1>

                <?php if ($error !== ''): ?>
                    <div class="alert alert-danger" role="alert"><?= e($error) ?></div>
                <?php endif; ?>

                <div id="reservationAlert" class="alert alert-info <?= $initialReservation ? '' : 'd-none' ?>" role="alert">
                    <?php if ($initialReservation): ?>
                        Active <strong><?= e($initialReservation['status']) ?></strong> reservation (#<?= (int) $initialReservation['reservation_id'] ?>)
                        found for <strong><?= e($initialReservation['full_name']) ?></strong>.
                    <?php endif; ?>
                </div>

                <?php if (empty($unsoldVehicles)): ?>
                    <div class="alert alert-warning mb-3" role="alert">
                        There are currently no available or reserved vehicles to mark as sold.
                    </div>
                    <a href="<?= e(url('catalog.php')) ?>" class="btn btn-outline-light">Back to catalog</a>
                <?php else: ?>
                    <form method="POST" action="<?= e(url('mark-sold.php')) ?>">
                        <input type="hidden" id="reservation_id" name="reservation_id"
                               value="<?= $initialReservation ? (int) $initialReservation['reservation_id'] : 0 ?>">

                        <div class="mb-3">
                            <label for="vehicle_id" class="form-label">Vehicle unit</label>
                            <select id="vehicle_id" name="vehicle_id" class="form-select" required>
                                <option value="">-- Select vehicle --</option>
                                <?php foreach ($unsoldVehicles as $v): ?>
                                    <?php $vid = (int) $v['vehicle_id']; ?>
                                    <option value="<?= $vid ?>"
                                            data-price="<?= e($v['price']) ?>"<?= selected($selectedVehicleId, $vid) ?>>
                                        <?= e($v['make'] . ' ' . $v['model'] . ' ' . $v['variant']) ?>
                                        (<?= (int) $v['year'] ?> • <?= e($v['vin']) ?> • <?= e(ucfirst($v['status'])) ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="mb-3">
                            <label for="customer_id" class="form-label">Buyer (Customer account)</label>
                            <select id="customer_id" name="customer_id" class="form-select" required>
                                <option value="">-- Select customer --</option>
                                <?php foreach ($customers as $cust): ?>
                                    <?php
                                    $targetCustId = $initialReservation
                                        ? (int) $initialReservation['user_id']
                                        : (int) ($_POST['customer_id'] ?? 0);
                                    ?>
                                    <option value="<?= (int) $cust['user_id'] ?>"<?= selected($targetCustId, $cust['user_id']) ?>>
                                        <?= e($cust['full_name']) ?> (<?= e($cust['email']) ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="mb-3">
                            <label for="sale_price" class="form-label">Final sale price (PHP)</label>
                            <?php
                            $initialPrice = $_POST['sale_price'] ?? '';
                            if ($initialPrice === '' && $selectedVehicleId > 0) {
                                foreach ($unsoldVehicles as $v) {
                                    if ((int) $v['vehicle_id'] === $selectedVehicleId) {
                                        $initialPrice = $v['price'];
                                        break;
                                    }
                                }
                            }
                            ?>
                            <input type="number" step="0.01" min="1" id="sale_price" name="sale_price"
                                   class="form-control" value="<?= e($initialPrice) ?>" required>
                        </div>

                        <div class="mb-4">
                            <label class="form-label">Processed by</label>
                            <input type="text" class="form-control"
                                   value="<?= e($_SESSION['full_name'] . ' (' . ucfirst($_SESSION['role']) . ')') ?>" disabled>
                        </div>

                        <div class="d-flex gap-2">
                            <button type="submit" class="btn btn-bat flex-grow-1">Confirm & Mark as Sold</button>
                            <a href="<?= e(url('catalog.php')) ?>" class="btn btn-outline-secondary">Cancel</a>
                        </div>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<script>
    const activeReservations = <?= json_encode($reservationsByVehicle, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>;
    const vehicleSelect = document.getElementById('vehicle_id');
    const customerSelect = document.getElementById('customer_id');
    const reservationInput = document.getElementById('reservation_id');
    const reservationAlert = document.getElementById('reservationAlert');
    const priceInput = document.getElementById('sale_price');

    if (vehicleSelect) {
        vehicleSelect.addEventListener('change', function () {
            const vid = this.value;
            const selectedOption = this.options[this.selectedIndex];

            if (selectedOption && selectedOption.dataset.price) {
                priceInput.value = selectedOption.dataset.price;
            }

            if (vid && activeReservations[vid]) {
                const res = activeReservations[vid];
                reservationInput.value = res.reservation_id;
                customerSelect.value = res.user_id;
                reservationAlert.innerHTML = 'Active <strong>' + res.status + '</strong> reservation (#' + res.reservation_id + ') found for <strong>' + res.full_name + '</strong>.';
                reservationAlert.classList.remove('d-none');
            } else {
                reservationInput.value = 0;
                reservationAlert.classList.add('d-none');
                reservationAlert.textContent = '';
            }
        });
    }
</script>

<?php include __DIR__ . '/includes/footer.php'; ?>
