<?php
$isAvailable   = $vehicle['status'] === 'available';
$canMarkSold   = is_staff_or_admin() && ($vehicle['status'] ?? '') !== 'sold';
$myReservation = is_customer()
    ? get_customer_active_reservation((int) $_SESSION['user_id'], (int) $vehicle['vehicle_id'])
    : null;
$inWishlist    = is_customer()
    ? is_wishlisted((int) $_SESSION['user_id'], (int) $vehicle['vehicle_id'])
    : false;

if (is_customer() && empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
?>
<?php if ($isAvailable): ?>
    <p class="text-dim mb-3">This unit is currently available at our Baguio showroom.</p>
<?php else: ?>
    <p class="text-dim mb-3">This vehicle is currently <?= e($vehicle['status']) ?>.</p>
<?php endif; ?>

<?php if ($myReservation): ?>
    <?php if ($myReservation['status'] === 'pending'): ?>
        <div class="alert alert-warning mb-3" role="alert">
            <i class="bi bi-hourglass-split me-1"></i>
            Your reservation request (#<?= (int) $myReservation['reservation_id'] ?>) is <strong>pending approval</strong>.
        </div>
    <?php else: ?>
        <div class="alert alert-success mb-3" role="alert">
            <i class="bi bi-check-circle me-1"></i>
            Your reservation (#<?= (int) $myReservation['reservation_id'] ?>) is <strong>confirmed</strong>! Visit our Baguio showroom to finalize your purchase.
        </div>
    <?php endif; ?>
<?php endif; ?>

<div class="d-grid gap-2">
    <?php if (is_customer()): ?>
        <?php if ($myReservation): ?>
            <form method="POST" action="<?= e(url('reserve.php')) ?>"
                  data-confirm="Cancel this reservation<?= $myReservation['status'] === 'confirmed' ? ' and release the vehicle back to available' : ' request' ?>?"
                  data-confirm-title="Cancel Reservation"
                  data-confirm-btn="Yes, cancel"
                  data-confirm-btn-class="btn-danger">
                <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
                <input type="hidden" name="action" value="cancel">
                <input type="hidden" name="reservation_id" value="<?= (int) $myReservation['reservation_id'] ?>">
                <input type="hidden" name="vehicle_id" value="<?= (int) $vehicle['vehicle_id'] ?>">
                <input type="hidden" name="return_to" value="vehicle">
                <button type="submit" class="btn btn-outline-danger w-100">
                    <i class="bi bi-x-circle"></i> Cancel reservation<?= $myReservation['status'] === 'pending' ? ' request' : '' ?>
                </button>
            </form>
        <?php elseif ($isAvailable): ?>
            <form method="POST" action="<?= e(url('reserve.php')) ?>">
                <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
                <input type="hidden" name="action" value="apply">
                <input type="hidden" name="vehicle_id" value="<?= (int) $vehicle['vehicle_id'] ?>">
                <button type="submit" class="btn btn-bat w-100">
                    <i class="bi bi-calendar-check"></i> Apply to reserve
                </button>
            </form>
        <?php endif; ?>

        <form method="POST" action="<?= e(url('wishlist.php')) ?>">
            <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
            <input type="hidden" name="action" value="toggle">
            <input type="hidden" name="vehicle_id" value="<?= (int) $vehicle['vehicle_id'] ?>">
            <input type="hidden" name="return_to" value="vehicle">
            <button type="submit" class="btn btn-outline-light w-100">
                <i class="bi <?= $inWishlist ? 'bi-heart-fill text-danger' : 'bi-heart' ?>"></i>
                <?= $inWishlist ? 'Remove from wishlist' : 'Add to wishlist' ?>
            </button>
        </form>
    <?php elseif (!is_logged_in() && $isAvailable): ?>
        <a href="<?= e(url('login.php')) ?>" class="btn btn-bat w-100">
            <i class="bi bi-box-arrow-in-right"></i> Log in to reserve
        </a>
    <?php endif; ?>

    <?php if ($canMarkSold): ?>
        <a href="<?= e(url('mark-sold.php?vehicle_id=' . (int) $vehicle['vehicle_id'])) ?>" class="btn btn-bat w-100">
            <i class="bi bi-check2-circle"></i> Mark as sold
        </a>
    <?php endif; ?>

    <?php if (is_staff_or_admin()): ?>
        <a href="<?= e(url('reservations.php')) ?>" class="btn btn-outline-warning w-100">
            <i class="bi bi-calendar2-check"></i> Manage reservations
        </a>
    <?php endif; ?>

    <a href="<?= e(url('catalog.php')) ?>" class="btn btn-outline-light w-100">
        <i class="bi bi-arrow-left"></i> Back to catalog
    </a>
</div>