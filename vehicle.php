<?php
require_once __DIR__ . '/includes/init.php';

$id      = (int) ($_GET['id'] ?? 0);
$vehicle = $id > 0 ? get_vehicle($id) : null;

if (!$vehicle) {
    http_response_code(404);
}

$pageTitle = $vehicle ? $vehicle['make'] . ' ' . $vehicle['model'] : 'Vehicle not found';
$extraCss  = ['assets/css/vehicle.css'];

include __DIR__ . '/includes/header.php';

if (!$vehicle): ?>
    <div class="container py-5 text-center">
        <h1 class="h3 mb-3">Vehicle not found</h1>
        <p class="text-dim mb-4">This vehicle may have been removed.</p>
        <a href="<?= e(url('catalog.php')) ?>" class="btn btn-bat">Back to the catalog</a>
    </div>
<?php else:
    $photos = get_vehicle_photos($id);
?>
    <div class="container py-5">
        <nav aria-label="breadcrumb" class="mb-4">
            <ol class="breadcrumb mb-0">
                <li class="breadcrumb-item"><a href="<?= e(url('catalog.php')) ?>" class="text-bat text-decoration-none">Catalog</a></li>
                <li class="breadcrumb-item active"><?= e($vehicle['make'] . ' ' . $vehicle['model']) ?></li>
            </ol>
        </nav>

        <div class="row g-5">
            <div class="col-lg-7">
                <?php include __DIR__ . '/includes/components/vehicle/gallery.php'; ?>
            </div>

            <div class="col-lg-5">
                <span class="badge badge-<?= e($vehicle['status']) ?> mb-2"><?= e(ucfirst($vehicle['status'])) ?></span>
                <h1 class="h2 mb-1"><?= e($vehicle['make'] . ' ' . $vehicle['model']) ?></h1>
                <p class="text-dim mb-3"><?= e($vehicle['variant']) ?>, <?= (int) $vehicle['year'] ?></p>
                <p class="vehicle-price display-6 mb-4"><?= peso($vehicle['price']) ?></p>

                <?php include __DIR__ . '/includes/components/vehicle/actions.php'; ?>
            </div>
        </div>

        <div class="row g-5 mt-1">
            <div class="col-lg-7">
                <h2 class="h5 mb-3">Specifications</h2>
                <?php include __DIR__ . '/includes/components/vehicle/specs.php'; ?>
            </div>

            <?php if (!empty($vehicle['description'])): ?>
                <div class="col-lg-5">
                    <h2 class="h5 mb-3">About this unit</h2>
                    <p class="text-dim"><?= e($vehicle['description']) ?></p>
                </div>
            <?php endif; ?>
        </div>
    </div>
<?php endif; ?>

<?php include __DIR__ . '/includes/footer.php'; ?>
