<?php
require_once __DIR__ . '/includes/init.php';

if (!is_logged_in()) {
    redirect('login.php');
}

if (!is_customer()) {
    $_SESSION['access_denied_popup'] = 'Wishlist is only available for customer accounts.';
    redirect('index.php');
}

$userId = (int) $_SESSION['user_id'];

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['csrf_token'], (string) ($_POST['csrf_token'] ?? ''))) {
        http_response_code(403);
        exit('Invalid request.');
    }

    $vehicleId = (int) ($_POST['vehicle_id'] ?? 0);
    $action    = (string) ($_POST['action'] ?? 'remove');
    $returnTo  = (string) ($_POST['return_to'] ?? 'wishlist');

    if ($action === 'toggle') {
        if ($vehicleId > 0 && get_vehicle($vehicleId)) {
            $result = toggle_wishlist($userId, $vehicleId);
            set_flash(
                'info',
                $result === 'added' ? 'Added to your wishlist.' : 'Removed from your wishlist.'
            );
        }

        if ($returnTo === 'vehicle' && $vehicleId > 0) {
            redirect('vehicle.php?id=' . $vehicleId);
        }
        redirect('wishlist.php');
    }

    remove_from_wishlist($userId, $vehicleId);
    set_flash('success', 'Vehicle removed from your wishlist.');
    redirect('wishlist.php');
}

$vehicles  = get_wishlist($userId);
$pageTitle = 'My Wishlist';
$extraCss  = ['assets/css/vehicle-card.css'];

include __DIR__ . '/includes/header.php';
?>

<div class="container py-5">
    <h1 class="text-uppercase mb-1">My Wishlist</h1>
    <p class="text-dim mb-4">The vehicles you saved. Prices and availability may change.</p>

    <?php if (!$vehicles): ?>
        <div class="card p-4 text-center text-dim">
            <div>Your wishlist is empty. <a href="<?= e(url('catalog.php')) ?>" class="text-bat">Browse the catalog</a>.</div>
        </div>
    <?php else: ?>
        <div class="row g-4">
            <?php foreach ($vehicles as $vehicle): ?>
                <div class="col-md-6 col-lg-4">
                    <div class="d-flex flex-column h-100 gap-2">
                        <div class="flex-grow-1">
                            <?php include __DIR__ . '/includes/components/vehicle-card.php'; ?>
                        </div>
                        <form method="post" action="<?= e(url('wishlist.php')) ?>">
                            <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
                            <input type="hidden" name="vehicle_id" value="<?= (int) $vehicle['vehicle_id'] ?>">
                            <button type="submit" class="btn btn-outline-danger btn-sm w-100">
                                <i class="bi bi-trash"></i> Remove from wishlist
                            </button>
                        </form>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
