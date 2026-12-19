<?php
require_once __DIR__ . '/includes/init.php';

if (!is_logged_in()) {
    redirect('login.php');
}

if (!is_customer()) {
    $_SESSION['access_denied_popup'] = 'Only customer accounts have personal reservations.';
    redirect('index.php');
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$reservations = get_customer_reservations((int) $_SESSION['user_id']);
$pageTitle    = 'My Reservations';

include __DIR__ . '/includes/header.php';
?>

<div class="container py-5">
    <h1 class="text-uppercase mb-1">My Reservations</h1>
    <p class="text-dim mb-4">Track your vehicle reservation requests and approval status.</p>

    <?php if (empty($reservations)): ?>
        <div class="card p-4 text-center text-dim">
            <div>You have not applied to reserve any vehicles yet. <a href="<?= e(url('catalog.php')) ?>" class="text-bat">Browse the catalog</a>.</div>
        </div>
    <?php else: ?>
        <div class="row g-4">
            <?php foreach ($reservations as $r): ?>
                <?php
                $name       = $r['year'] . ' ' . $r['make'] . ' ' . $r['model'] . ' ' . $r['variant'];
                $badgeClass = match ($r['status']) {
                    'pending'   => 'bg-warning text-dark',
                    'confirmed' => 'bg-success',
                    'sold'      => 'bg-info text-dark',
                    default     => 'bg-secondary',
                };
                $statusNote = match ($r['status']) {
                    'pending'   => 'Awaiting staff or admin approval.',
                    'confirmed' => 'Approved! Visit our Baguio showroom to finalize.',
                    'sold'      => 'Purchase completed.',
                    default     => 'Cancelled or declined.',
                };
                ?>
                <div class="col-md-6 col-lg-4">
                    <div class="card h-100">
                        <?php if (photo_exists($r['photo'])): ?>
                            <img src="<?= e(url($r['photo'])) ?>" class="card-img-top" alt="<?= e($name) ?>"
                                style="height: 180px; object-fit: cover;">
                        <?php else: ?>
                            <div class="d-flex align-items-center justify-content-center" style="height: 180px;">
                                <i class="bi bi-car-front fs-1 text-dim"></i>
                            </div>
                        <?php endif; ?>

                        <div class="card-body d-flex flex-column">
                            <div class="mb-2 d-flex justify-content-between align-items-center">
                                <span class="badge <?= $badgeClass ?>"><?= e(ucfirst($r['status'])) ?></span>
                                <span class="text-dim small">#<?= (int) $r['reservation_id'] ?></span>
                            </div>
                            <h2 class="h5 mb-1"><?= e($name) ?></h2>
                            <div class="fs-5 fw-bold text-warning mb-2"><?= peso($r['price']) ?></div>
                            <p class="text-dim small mb-1"><?= e($statusNote) ?></p>
                            <p class="text-dim small mb-3">Requested <?= e(date('M j, Y', strtotime($r['reserved_at']))) ?></p>

                            <div class="d-flex gap-2 mt-auto">
                                <a class="btn btn-bat flex-grow-1"
                                    href="<?= e(url('vehicle.php?id=' . (int) $r['vehicle_id'])) ?>">View details</a>
                                <?php if (in_array($r['status'], ['pending', 'confirmed'], true)): ?>
                                    <form method="POST" action="<?= e(url('reserve.php')) ?>"
                                          data-confirm="Cancel this reservation<?= $r['status'] === 'confirmed' ? ' and release the vehicle back to available' : '' ?>?"
                                          data-confirm-title="Cancel Reservation"
                                          data-confirm-btn="Yes, cancel"
                                          data-confirm-btn-class="btn-danger">
                                        <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
                                        <input type="hidden" name="action" value="cancel">
                                        <input type="hidden" name="reservation_id" value="<?= (int) $r['reservation_id'] ?>">
                                        <input type="hidden" name="vehicle_id" value="<?= (int) $r['vehicle_id'] ?>">
                                        <input type="hidden" name="return_to" value="my-reservations">
                                        <button type="submit" class="btn btn-outline-danger">Cancel</button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>