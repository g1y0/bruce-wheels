<?php
require_once __DIR__ . '/includes/init.php';

// Strict staff or admin access guard
if (!is_staff_or_admin()) {
    $_SESSION['access_denied_popup'] = 'Access denied. Staff or admin privileges required.';
    $referer = $_SERVER['HTTP_REFERER'] ?? '';

    if ($referer === '' || str_contains($referer, 'reservations.php')) {
        redirect('index.php');
    }

    header('Location: ' . $referer);
    exit;
}

$pdo          = db();
$handlerId    = (int) $_SESSION['user_id'];
$allowedStats = ['pending', 'confirmed', 'cancelled', 'sold'];

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (
        empty($_SESSION['csrf_token']) ||
        !hash_equals($_SESSION['csrf_token'], (string) ($_POST['csrf_token'] ?? ''))
    ) {
        http_response_code(403);
        exit('Invalid request.');
    }

    $reservationId = (int) ($_POST['reservation_id'] ?? 0);
    $action        = (string) ($_POST['action'] ?? '');
    $returnTo      = (string) ($_POST['return_to'] ?? 'reservations');
    $postFilter    = in_array($_POST['status_filter'] ?? '', $allowedStats, true)
        ? (string) $_POST['status_filter']
        : '';

    $redirectTarget = ($returnTo === 'admin' && is_admin())
        ? 'admin.php'
        : 'reservations.php' . ($postFilter !== '' ? '?status=' . urlencode($postFilter) : '');

    if ($reservationId <= 0 || !in_array($action, ['approve', 'reject', 'cancel'], true)) {
        set_flash('danger', 'Invalid reservation action.');
        redirect($redirectTarget);
    }

    try {
        $pdo->beginTransaction();

        $resStmt = $pdo->prepare("
            SELECT r.reservation_id, r.vehicle_id, r.status, u.full_name
            FROM reservations r
            JOIN users u ON u.user_id = r.user_id
            WHERE r.reservation_id = ?
            FOR UPDATE
        ");
        $resStmt->execute([$reservationId]);
        $reservation = $resStmt->fetch();

        if (!$reservation) {
            throw new RuntimeException('Reservation not found.');
        }

        $vehicleId = (int) $reservation['vehicle_id'];

        if ($action === 'approve') {
            if ($reservation['status'] !== 'pending') {
                throw new RuntimeException('Only pending requests can be approved.');
            }

            $vehStmt = $pdo->prepare("
                SELECT status
                FROM vehicles
                WHERE vehicle_id = ? AND is_deleted = 0
                FOR UPDATE
            ");
            $vehStmt->execute([$vehicleId]);
            $vehicle = $vehStmt->fetch();

            if (!$vehicle || $vehicle['status'] !== 'available') {
                throw new RuntimeException('This vehicle is no longer available for reservation.');
            }

            $approveStmt = $pdo->prepare("
                UPDATE reservations
                SET status = 'confirmed', handled_by = ?
                WHERE reservation_id = ?
            ");
            $approveStmt->execute([$handlerId, $reservationId]);

            $cancelOthersStmt = $pdo->prepare("
                UPDATE reservations
                SET status = 'cancelled', handled_by = ?
                WHERE vehicle_id = ? AND status = 'pending' AND reservation_id != ?
            ");
            $cancelOthersStmt->execute([$handlerId, $vehicleId, $reservationId]);
            $cancelledOthers = $cancelOthersStmt->rowCount();

            $reserveVehStmt = $pdo->prepare("UPDATE vehicles SET status = 'reserved' WHERE vehicle_id = ?");
            $reserveVehStmt->execute([$vehicleId]);

            $pdo->commit();

            $msg = 'Approved reservation #' . $reservationId . ' for ' . $reservation['full_name'] . ' and marked vehicle as reserved.';
            if ($cancelledOthers > 0) {
                $msg .= ' ' . $cancelledOthers . ' competing pending ' . ($cancelledOthers === 1 ? 'request was' : 'requests were') . ' automatically cancelled.';
            }
            set_flash('success', $msg);
        } elseif ($action === 'reject') {
            if ($reservation['status'] !== 'pending') {
                throw new RuntimeException('Only pending requests can be rejected.');
            }

            $rejectStmt = $pdo->prepare("
                UPDATE reservations
                SET status = 'cancelled', handled_by = ?
                WHERE reservation_id = ?
            ");
            $rejectStmt->execute([$handlerId, $reservationId]);

            $pdo->commit();
            set_flash('success', 'Rejected reservation #' . $reservationId . ' for ' . $reservation['full_name'] . '.');
        } else {
            // Cancel a confirmed reservation and release the vehicle back to available
            if ($reservation['status'] !== 'confirmed') {
                throw new RuntimeException('Only confirmed reservations can be cancelled here.');
            }

            $cancelStmt = $pdo->prepare("
                UPDATE reservations
                SET status = 'cancelled', handled_by = ?
                WHERE reservation_id = ?
            ");
            $cancelStmt->execute([$handlerId, $reservationId]);

            $releaseStmt = $pdo->prepare("
                UPDATE vehicles
                SET status = 'available'
                WHERE vehicle_id = ? AND status = 'reserved'
            ");
            $releaseStmt->execute([$vehicleId]);

            $pdo->commit();
            set_flash('success', 'Cancelled reservation #' . $reservationId . ' and returned the vehicle to available.');
        }
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        if (!$e instanceof RuntimeException) {
            error_log($e->getMessage());
        }
        set_flash('danger', $e instanceof RuntimeException ? $e->getMessage() : 'Failed to process reservation. Please try again.');
    }

    redirect($redirectTarget);
}

$statusFilter = in_array($_GET['status'] ?? '', $allowedStats, true) ? (string) $_GET['status'] : '';
$counts       = get_reservation_counts();
$reservations = get_reservations($statusFilter);

$pageTitle = 'Manage Reservations';
include __DIR__ . '/includes/header.php';
?>

<div class="container py-5">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
            <p class="text-bat text-uppercase small fw-bold mb-1">Reservation Management</p>
            <h1 class="h3 mb-0">Customer Reservations</h1>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <?php if (is_admin()): ?>
                <a href="<?= e(url('admin.php')) ?>" class="btn btn-outline-light btn-sm">
                    <i class="bi bi-shield-check me-1"></i> Admin Panel
                </a>
            <?php endif; ?>
            <a href="<?= e(url('mark-sold.php')) ?>" class="btn btn-bat btn-sm">
                <i class="bi bi-check2-circle me-1"></i> Mark as Sold
            </a>
        </div>
    </div>

    <!-- Summary Cards -->
    <div class="row g-3 mb-4">
        <div class="col-6 col-lg-3">
            <div class="card p-3 h-100">
                <span class="text-dim small text-uppercase">Pending Approval</span>
                <span class="fs-3 fw-bold text-warning mt-1"><?= $counts['pending'] ?></span>
                <span class="text-dim small mt-1">Awaiting review</span>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="card p-3 h-100">
                <span class="text-dim small text-uppercase">Confirmed</span>
                <span class="fs-3 fw-bold text-success mt-1"><?= $counts['confirmed'] ?></span>
                <span class="text-dim small mt-1">Units held for buyers</span>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="card p-3 h-100">
                <span class="text-dim small text-uppercase">Completed Sales</span>
                <span class="fs-3 fw-bold text-bat mt-1"><?= $counts['sold'] ?></span>
                <span class="text-dim small mt-1">Converted from reservation</span>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="card p-3 h-100">
                <span class="text-dim small text-uppercase">Cancelled</span>
                <span class="fs-3 fw-bold text-dim mt-1"><?= $counts['cancelled'] ?></span>
                <span class="text-dim small mt-1">Rejected or withdrawn</span>
            </div>
        </div>
    </div>

    <!-- Filter Tabs -->
    <ul class="nav nav-pills gap-2 mb-4">
        <li class="nav-item">
            <a class="nav-link <?= $statusFilter === '' ? 'active bg-warning text-dark fw-semibold' : 'text-light border border-secondary' ?>"
               href="<?= e(url('reservations.php')) ?>">
                All (<?= $counts['total'] ?>)
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link <?= $statusFilter === 'pending' ? 'active bg-warning text-dark fw-semibold' : 'text-light border border-secondary' ?>"
               href="<?= e(url('reservations.php?status=pending')) ?>">
                Pending (<?= $counts['pending'] ?>)
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link <?= $statusFilter === 'confirmed' ? 'active bg-warning text-dark fw-semibold' : 'text-light border border-secondary' ?>"
               href="<?= e(url('reservations.php?status=confirmed')) ?>">
                Confirmed (<?= $counts['confirmed'] ?>)
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link <?= $statusFilter === 'sold' ? 'active bg-warning text-dark fw-semibold' : 'text-light border border-secondary' ?>"
               href="<?= e(url('reservations.php?status=sold')) ?>">
                Sold (<?= $counts['sold'] ?>)
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link <?= $statusFilter === 'cancelled' ? 'active bg-warning text-dark fw-semibold' : 'text-light border border-secondary' ?>"
               href="<?= e(url('reservations.php?status=cancelled')) ?>">
                Cancelled (<?= $counts['cancelled'] ?>)
            </a>
        </li>
    </ul>

    <!-- Reservations Table -->
    <div class="card p-4">
        <?php if (empty($reservations)): ?>
            <p class="text-dim text-center py-4 mb-0">
                No <?= $statusFilter !== '' ? e($statusFilter) . ' ' : '' ?>reservations found.
            </p>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-dark table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Customer</th>
                            <th>Vehicle</th>
                            <th>Price</th>
                            <th>Status</th>
                            <th>Requested</th>
                            <th>Handled By</th>
                            <th style="min-width: 220px;">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($reservations as $r): ?>
                            <?php
                            $rid        = (int) $r['reservation_id'];
                            $vid        = (int) $r['vehicle_id'];
                            $badgeClass = match ($r['status']) {
                                'pending'   => 'bg-warning text-dark',
                                'confirmed' => 'bg-success',
                                'sold'      => 'bg-info text-dark',
                                default     => 'bg-secondary',
                            };
                            ?>
                            <tr>
                                <td class="text-dim">#<?= $rid ?></td>
                                <td>
                                    <div class="fw-semibold"><?= e($r['customer_name']) ?></div>
                                    <div class="text-dim small"><?= e($r['customer_email']) ?></div>
                                    <?php if (!empty($r['customer_phone'])): ?>
                                        <div class="text-dim small"><?= e($r['customer_phone']) ?></div>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <a href="<?= e(url('vehicle.php?id=' . $vid)) ?>" class="text-bat text-decoration-none fw-semibold">
                                        <?= e($r['year'] . ' ' . $r['make'] . ' ' . $r['model']) ?>
                                    </a>
                                    <div class="text-dim small">
                                        <?= e($r['variant']) ?> • <?= e($r['vin']) ?>
                                    </div>
                                    <span class="badge bg-secondary mt-1">Unit: <?= e(ucfirst($r['vehicle_status'])) ?></span>
                                </td>
                                <td class="fw-semibold"><?= peso($r['price']) ?></td>
                                <td>
                                    <span class="badge <?= $badgeClass ?>"><?= e(ucfirst($r['status'])) ?></span>
                                </td>
                                <td class="text-dim small">
                                    <?= e(date('M j, Y g:i A', strtotime($r['reserved_at']))) ?>
                                </td>
                                <td class="text-dim small">
                                    <?= e($r['handler_name'] ?: '—') ?>
                                </td>
                                <td>
                                    <?php if ($r['status'] === 'pending'): ?>
                                        <div class="d-flex gap-2">
                                            <form method="POST" action="<?= e(url('reservations.php')) ?>">
                                                <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
                                                <input type="hidden" name="reservation_id" value="<?= $rid ?>">
                                                <input type="hidden" name="action" value="approve">
                                                <input type="hidden" name="status_filter" value="<?= e($statusFilter) ?>">
                                                <button type="submit" class="btn btn-success btn-sm"
                                                    <?= $r['vehicle_status'] !== 'available' ? 'disabled title="Vehicle is no longer available"' : '' ?>>
                                                    <i class="bi bi-check-lg"></i> Approve
                                                </button>
                                            </form>
                                            <form method="POST" action="<?= e(url('reservations.php')) ?>"
                                                  data-confirm="Reject this reservation request?"
                                                  data-confirm-title="Reject Reservation"
                                                  data-confirm-btn="Yes, reject"
                                                  data-confirm-btn-class="btn-danger">
                                                <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
                                                <input type="hidden" name="reservation_id" value="<?= $rid ?>">
                                                <input type="hidden" name="action" value="reject">
                                                <input type="hidden" name="status_filter" value="<?= e($statusFilter) ?>">
                                                <button type="submit" class="btn btn-outline-danger btn-sm">
                                                    <i class="bi bi-x-lg"></i> Reject
                                                </button>
                                            </form>
                                        </div>
                                    <?php elseif ($r['status'] === 'confirmed'): ?>
                                        <div class="d-flex gap-2">
                                            <a href="<?= e(url('mark-sold.php?vehicle_id=' . $vid)) ?>" class="btn btn-bat btn-sm">
                                                Mark Sold
                                            </a>
                                            <form method="POST" action="<?= e(url('reservations.php')) ?>"
                                                  data-confirm="Cancel this confirmed reservation and make the vehicle available again?"
                                                  data-confirm-title="Cancel Confirmed Reservation"
                                                  data-confirm-btn="Yes, cancel"
                                                  data-confirm-btn-class="btn-danger">
                                                <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
                                                <input type="hidden" name="reservation_id" value="<?= $rid ?>">
                                                <input type="hidden" name="action" value="cancel">
                                                <input type="hidden" name="status_filter" value="<?= e($statusFilter) ?>">
                                                <button type="submit" class="btn btn-outline-danger btn-sm">
                                                    Cancel
                                                </button>
                                            </form>
                                        </div>
                                    <?php else: ?>
                                        <span class="text-dim small">No actions available</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>