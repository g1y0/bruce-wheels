<?php
/** @var array $makes Associative array of make_id => name. */
?>
<section class="hero">
    <div class="container">
        <div class="row align-items-center g-4">
            <div class="col-lg-7">
                <p class="text-bat text-uppercase small fw-semibold mb-2">Baguio City Dealership</p>
                <h1 class="display-4 fw-bold mb-3">Find your next ride without the guesswork.</h1>
                <p class="text-dim lead mb-4">
                    Browse inspected brand-new and pre-owned vehicles, compare specs side by side, and explore transparent pricing online.
                </p>
                <div class="d-flex flex-wrap gap-2">
                    <a href="<?= e(url('catalog.php?status=available')) ?>" class="btn btn-bat btn-lg">Browse available units</a>
                    <a href="<?= e(url('catalog.php')) ?>" class="btn btn-outline-light btn-lg">Full catalog</a>
                </div>
            </div>

            <div class="col-lg-5">
                <form action="<?= e(url('catalog.php')) ?>" method="get" class="card hero-search p-4">
                    <h2 class="h5 mb-3">Quick vehicle search</h2>

                    <label for="hero-make" class="form-label small">Make</label>
                    <select id="hero-make" name="make" class="form-select mb-3">
                        <option value="">Any make</option>
                        <?php foreach ($makes as $makeId => $makeName): ?>
                            <option value="<?= (int) $makeId ?>"><?= e($makeName) ?></option>
                        <?php endforeach; ?>
                    </select>

                    <label for="hero-condition" class="form-label small">Condition</label>
                    <select id="hero-condition" name="vehicle_condition" class="form-select mb-3">
                        <option value="">New or used</option>
                        <option value="new">Brand new</option>
                        <option value="used">Pre-owned</option>
                    </select>

                    <label for="hero-max-price" class="form-label small">Max budget (&#8369;)</label>
                    <input id="hero-max-price" type="number" name="max_price" class="form-control mb-4" min="0" step="50000" placeholder="e.g. 1500000">

                    <input type="hidden" name="status" value="available">
                    <button type="submit" class="btn btn-bat w-100">Search vehicles</button>
                </form>
            </div>
        </div>
    </div>
</section>
