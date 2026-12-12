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

                <?php
                // TODO: customer and role-based nav links
                ?>
            </ul>

            <?php
            // TODO: auth buttons
            ?>
        </div>
    </div>
</nav>
