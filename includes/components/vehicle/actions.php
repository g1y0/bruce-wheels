<?php
$isAvailable = $vehicle['status'] === 'available';
?>
<?php if ($isAvailable): ?>
    <p class="text-dim mb-3">This unit is currently available at our Baguio showroom.</p>
<?php else: ?>
    <p class="text-dim mb-3">This vehicle is currently <?= e($vehicle['status']) ?>.</p>
<?php endif; ?>

<a href="<?= e(url('catalog.php')) ?>" class="btn btn-outline-light w-100">
    <i class="bi bi-arrow-left"></i> Back to catalog
</a>

<?php
// TODO: reserve and wishlist actions
?>
