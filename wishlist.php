<?php
require_once __DIR__ . '/includes/init.php';

// vehicles saved by a customer, most recently added first.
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

function remove_from_wishlist($userId, $vehicleId)
{
    $stmt = db()->prepare("DELETE FROM wishlists WHERE user_id = ? AND vehicle_id = ?");
    $stmt->execute([(int) $userId, (int) $vehicleId]);
}

// only logged-in users have a wishlist
if (empty($_SESSION['user_id'])) {
    redirect('login.php');
}
$userId = (int) $_SESSION['user_id'];

// security token for the remove form
if (empty($_SESSION['csrf'])) {
    $_SESSION['csrf'] = bin2hex(random_bytes(32));
}

// remove a vehicle
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['csrf'], (string) ($_POST['csrf'] ?? ''))) {
        http_response_code(403);
        exit('Invalid request.');
    }

    remove_from_wishlist($userId, $_POST['vehicle_id'] ?? 0);
    set_flash('success', 'Vehicle removed from your wishlist.');
    redirect('wishlist.php');
}

$vehicles  = get_wishlist($userId);
$pageTitle = 'My Wishlist';

include __DIR__ . '/includes/header.php';
?>

<div class="container py-5">
    <h1 class="text-uppercase mb-1">My Wishlist</h1>
    <p class="text-dim mb-4">The vehicles you saved. Prices and availability may change.</p>

    <?php if (!$vehicles): ?>
        <div class="card p-4 text-center text-dim">
            <div>Your wishlist is empty. <a href="<?= e(url('catalog.php')) ?>">Browse the catalog</a>.</div>
        </div>
    <?php else: ?>
        <div class="row g-4">
            <?php foreach ($vehicles as $v): ?>
                <?php $name = $v['year'] . ' ' . $v['make'] . ' ' . $v['model'] . ' ' . $v['variant']; ?>
                <div class="col-md-6 col-lg-4">
                    <div class="card h-100">
                        <?php if (photo_exists($v['photo'])): ?>
                            <img src="<?= e(url($v['photo'])) ?>" class="card-img-top" alt="<?= e($name) ?>"
                                style="height: 180px; object-fit: cover;">
                        <?php else: ?>
                            <div class="d-flex align-items-center justify-content-center" style="height: 180px;">
                                <i class="bi bi-car-front fs-1 text-dim"></i>
                            </div>
                        <?php endif; ?>

                        <div class="card-body d-flex flex-column">
                            <div class="mb-2">
                                <span class="badge bg-secondary"><?= e(ucfirst($v['vehicle_condition'])) ?></span>
                                <span class="badge <?= $v['status'] === 'available' ? 'bg-success' : 'bg-danger' ?>">
                                    <?= e(ucfirst($v['status'])) ?>
                                </span>
                            </div>
                            <h2 class="h5"><?= e($name) ?></h2>
                            <div class="fs-5 fw-bold text-warning mb-3"><?= peso($v['price']) ?></div>

                            <div class="d-flex gap-2 mt-auto">
                                <a class="btn btn-bat flex-grow-1"
                                    href="<?= e(url('vehicle.php?id=' . $v['vehicle_id'])) ?>">View details</a>
                                <form method="post">
                                    <input type="hidden" name="csrf" value="<?= e($_SESSION['csrf']) ?>">
                                    <input type="hidden" name="vehicle_id" value="<?= (int) $v['vehicle_id'] ?>">
                                    <button class="btn btn-outline-light" aria-label="Remove <?= e($name) ?>">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
