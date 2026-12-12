<?php
?>
<form id="filter-form" action="<?= e(url('catalog.php')) ?>" method="get" class="card p-3">
    <h2 class="h6 mb-3">Filters</h2>

    <label for="filter-make" class="form-label small">Make</label>
    <select id="filter-make" name="make" class="form-select mb-3">
        <option value="">Any make</option>
        <?php foreach ($options['makes'] as $id => $name): ?>
            <option value="<?= (int) $id ?>" <?= selected($filters['make'], $id) ?>><?= e($name) ?></option>
        <?php endforeach; ?>
    </select>

    <label for="filter-model" class="form-label small">Model</label>
    <select id="filter-model" name="model" class="form-select mb-3">
        <option value="">Any model</option>
        <?php foreach ($options['models'] as $model): ?>
            <option value="<?= (int) $model['model_id'] ?>" data-make="<?= (int) $model['make_id'] ?>"
                <?= selected($filters['model'], $model['model_id']) ?>>
                <?= e($model['name']) ?>
            </option>
        <?php endforeach; ?>
    </select>

    <label for="filter-variant" class="form-label small">Variant</label>
    <select id="filter-variant" name="variant" class="form-select mb-3">
        <option value="">Any variant</option>
        <?php foreach ($options['variants'] as $variant): ?>
            <option value="<?= (int) $variant['variant_id'] ?>" data-make="<?= (int) $variant['make_id'] ?>"
                data-model="<?= (int) $variant['model_id'] ?>" <?= selected($filters['variant'], $variant['variant_id']) ?>>
                <?= e($variant['name']) ?>
            </option>
        <?php endforeach; ?>
    </select>

    <label for="filter-year" class="form-label small">Year</label>
    <select id="filter-year" name="year" class="form-select mb-3">
        <option value="">Any year</option>
        <?php foreach ($options['years'] as $year): ?>
            <option value="<?= (int) $year ?>" <?= selected($filters['year'], $year) ?>><?= (int) $year ?></option>
        <?php endforeach; ?>
    </select>

    <label class="form-label small">Price range (&#8369;)</label>
    <div class="row g-2 mb-3">
        <div class="col">
            <input type="number" name="min_price" class="form-control" min="0" step="10000" placeholder="Min"
                value="<?= $filters['min_price'] ?: '' ?>">
        </div>
        <div class="col">
            <input type="number" name="max_price" class="form-control" min="0" step="10000" placeholder="Max"
                value="<?= $filters['max_price'] ?: '' ?>">
        </div>
    </div>

    <label for="filter-condition" class="form-label small">Condition</label>
    <select id="filter-condition" name="vehicle_condition" class="form-select mb-3">
        <option value="">New or used</option>
        <option value="new" <?= selected($filters['vehicle_condition'], 'new') ?>>New</option>
        <option value="used" <?= selected($filters['vehicle_condition'], 'used') ?>>Used</option>
    </select>

    <label for="filter-status" class="form-label small">Availability</label>
    <select id="filter-status" name="status" class="form-select mb-4">
        <option value="">All vehicles</option>
        <option value="available" <?= selected($filters['status'], 'available') ?>>Available</option>
        <option value="reserved" <?= selected($filters['status'], 'reserved') ?>>Reserved</option>
        <option value="sold" <?= selected($filters['status'], 'sold') ?>>Sold</option>
    </select>

    <button type="submit" class="btn btn-bat w-100 mb-2">Apply filters</button>
    <a href="<?= e(url('catalog.php')) ?>" class="btn btn-outline-light w-100">Clear</a>
</form>
