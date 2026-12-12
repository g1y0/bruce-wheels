<nav class="navbar navbar-expand-lg navbar-dark">
    <div class="container">
        <a class="navbar-brand" href="<?= e(url('index.php')) ?>">
            <i class="bi bi-car-front-fill"></i> Bruce Wheels
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav"
            aria-controls="mainNav" aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="mainNav">
            <ul class="navbar-nav me-auto">
                <li class="nav-item">
                    <a class="nav-link" href="<?= e(url('catalog.php')) ?>">Catalog</a>
                </li>
                <?php if (is_staff_or_admin()): ?>
                    <li class="nav-item">
                        <a class="nav-link" href="<?= e(url('mark-sold.php')) ?>">Sold</a>
                    </li>
                <?php endif; ?>
                <?php if (is_customer()): ?>
                    <li class="nav-item">
                        <a class="nav-link" href="<?= e(url('wishlist.php')) ?>">Wishlist</a>
                    </li>
                <?php endif; ?>
                <?php if (is_admin()): ?>
                    <li class="nav-item">
                        <a class="nav-link" href="<?= e(url('admin_page/inventory.php')) ?>">Admin</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="<?= e(url('admin_page/reports.php')) ?>">Reports</a>
                    </li>
                <?php endif; ?>
            </ul>

            <?php
            // TODO: auth buttons
            ?>
        </div>
    </div>
</nav>
