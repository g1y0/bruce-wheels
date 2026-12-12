<?php
$isAvailable = $vehicle['status'] === 'available';
$canMarkSold = is_staff_or_admin() && ($vehicle['status'] ?? '') !== 'sold';
?>
<?php if ($isAvailable): ?>
    <p class="text-dim mb-3">This unit is currently available at our Baguio showroom.</p>
<?php else: ?>
    <p class="text-dim mb-3">This vehicle is currently <?= e($vehicle['status']) ?>.</p>
<?php endif; ?>

<div class="d-grid gap-2">
    <?php if ($canMarkSold): ?>
        <a href="<?= e(url('mark-sold.php?vehicle_id=' . (int) $vehicle['vehicle_id'])) ?>" class="btn btn-bat w-100">
            <i class="bi bi-check2-circle"></i> Mark as sold
        </a>
    <?php endif; ?>

    <a href="<?= e(url('catalog.php')) ?>" class="btn btn-outline-light w-100">
        <i class="bi bi-arrow-left"></i> Back to catalog
    </a>
</div>

<?php
// TODO: reserve and wishlist actions
?>
