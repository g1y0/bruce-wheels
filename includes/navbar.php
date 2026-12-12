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

            <ul class="navbar-nav ms-auto align-items-lg-center gap-lg-2">
                <?php if (is_logged_in()): ?>
                    <li class="nav-item">
                        <span class="nav-link text-dim">
                            Hi, <?= e($_SESSION['full_name']) ?>
                            <?php if (current_role() !== 'customer'): ?>
                                <span class="badge bg-warning text-dark ms-1"><?= e(ucfirst(current_role())) ?></span>
                            <?php endif; ?>
                        </span>
                    </li>
                    <li class="nav-item">
                        <a class="btn btn-outline-warning btn-sm" href="<?= e(url('logout.php')) ?>">Logout</a>
                    </li>
                <?php else: ?>
                    <li class="nav-item">
                        <a class="nav-link" href="<?= e(url('login.php')) ?>">Login</a>
                    </li>
                    <li class="nav-item">
                        <a class="btn btn-bat btn-sm" href="<?= e(url('register.php')) ?>">Register</a>
                    </li>
                <?php endif; ?>
            </ul>
        </div>
    </div>
</nav>

<?php if (!empty($_SESSION['access_denied_popup'])): ?>
    <?php
    $deniedMessage = $_SESSION['access_denied_popup'];
    unset($_SESSION['access_denied_popup']);
    ?>
    <div class="modal fade" id="accessDeniedModal" tabindex="-1" aria-labelledby="accessDeniedModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border border-warning">
                <div class="modal-header border-secondary">
                    <h5 class="modal-title text-bat" id="accessDeniedModalLabel">
                        <i class="bi bi-shield-lock-fill me-2"></i>Access Denied
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <p class="mb-0"><?= e($deniedMessage) ?></p>
                </div>
                <div class="modal-footer border-secondary">
                    <?php if (!is_logged_in()): ?>
                        <a href="<?= e(url('login.php')) ?>" class="btn btn-outline-warning">Log in</a>
                    <?php endif; ?>
                    <button type="button" class="btn btn-bat" data-bs-dismiss="modal">OK</button>
                </div>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const modalEl = document.getElementById('accessDeniedModal');
            if (!modalEl) return;

            if (window.bootstrap && bootstrap.Modal) {
                const modal = new bootstrap.Modal(modalEl);
                modal.show();
            } else {
                modalEl.classList.add('show', 'd-block');
                modalEl.style.backgroundColor = 'rgba(0, 0, 0, 0.75)';
                modalEl.querySelectorAll('[data-bs-dismiss="modal"]').forEach(function (btn) {
                    btn.addEventListener('click', function () {
                        modalEl.classList.remove('show', 'd-block');
                    });
                });
            }
        });
    </script>
<?php endif; ?>
