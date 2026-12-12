<?php
$status = $vehicle['status'];
?>
<div class="card vehicle-card h-100">
    <div class="vehicle-photo">
        <?php if (photo_exists($vehicle['photo'] ?? '')): ?>
            <img src="<?= e(url($vehicle['photo'])) ?>" alt="<?= e($vehicle['make'] . ' ' . $vehicle['model']) ?>">
        <?php else: ?>
            <i class="bi bi-car-front-fill"></i>
        <?php endif; ?>
        <span class="badge badge-<?= e($status) ?> position-absolute top-0 start-0 m-2">
            <?= e(ucfirst($status)) ?>
        </span>
    </div>

    <div class="card-body d-flex flex-column">
        <h3 class="h6 mb-1"><?= e($vehicle['make'] . ' ' . $vehicle['model']) ?></h3>
        <p class="text-dim small mb-2">
            <?= e($vehicle['variant']) ?>, <?= (int) $vehicle['year'] ?>, <?= e(ucfirst($vehicle['vehicle_condition'])) ?>
        </p>
        <p class="vehicle-price mt-auto mb-3"><?= peso($vehicle['price']) ?></p>
        <a href="<?= e(url('vehicle.php?id=' . (int) $vehicle['vehicle_id'])) ?>"
            class="btn btn-outline-light btn-sm">View vehicle</a>
    </div>
</div>
