<?php
require_once __DIR__ . '/includes/init.php';

// compile all filters that user selects
$filters = [
    'make'              => (int) ($_GET['make'] ?? 0),
    'model'             => (int) ($_GET['model'] ?? 0),
    'variant'           => (int) ($_GET['variant'] ?? 0),
    'year'              => (int) ($_GET['year'] ?? 0),
    'min_price'         => (int) ($_GET['min_price'] ?? 0),
    'max_price'         => (int) ($_GET['max_price'] ?? 0),
    'vehicle_condition' => in_array($_GET['vehicle_condition'] ?? '', ['new', 'used'], true) ? $_GET['vehicle_condition'] : '',
    'status'            => in_array($_GET['status'] ?? '', ['available', 'reserved', 'sold'], true) ? $_GET['status'] : '',
];
$sort = $_GET['sort'] ?? 'newest';

$options  = get_filter_options();
$vehicles = search_vehicles($filters, $sort);

$pageTitle = 'Catalog';
$extraCss  = ['assets/css/vehicle-card.css'];
$extraJs   = ['assets/js/catalog.js'];

include __DIR__ . '/includes/header.php';
?>

<div class="container py-5">
    <h1 class="h3 mb-4">Vehicle catalog</h1>

    <div class="row g-4">
        <aside class="col-lg-3">
            <?php include __DIR__ . '/includes/components/catalog/filter-form.php'; ?>
        </aside>

        <div class="col-lg-9">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <p class="text-dim mb-0">
                    <?= count($vehicles) ?> <?= count($vehicles) === 1 ? 'vehicle' : 'vehicles' ?> found
                </p>

                <select id="sort" name="sort" form="filter-form" class="form-select w-auto" aria-label="Sort vehicles">
                    <option value="newest" <?= selected($sort, 'newest') ?>>Newest first</option>
                    <option value="price_asc" <?= selected($sort, 'price_asc') ?>>Price: low to high</option>
                    <option value="price_desc" <?= selected($sort, 'price_desc') ?>>Price: high to low</option>
                </select>
            </div>

            <?php if (empty($vehicles)): ?>
                <div class="card p-4 text-center">
                    <p class="mb-2">No vehicles match these filters.</p>
                    <a href="<?= e(url('catalog.php')) ?>" class="text-bat">Clear all filters</a>
                </div>
            <?php else: ?>
                <div class="row g-4">
                    <?php foreach ($vehicles as $vehicle): ?>
                        <div class="col-md-6 col-xl-4">
                            <?php include __DIR__ . '/includes/components/vehicle-card.php'; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
