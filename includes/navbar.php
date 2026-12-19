<?php
$pendingNavCount = is_staff_or_admin() ? get_reservation_counts()['pending'] : 0;
?>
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
                        <a class="nav-link" href="<?= e(url('reservations.php')) ?>">
                            Reservations
                            <?php if ($pendingNavCount > 0): ?>
                                <span class="badge bg-warning text-dark ms-1"><?= $pendingNavCount ?></span>
                            <?php endif; ?>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="<?= e(url('mark-sold.php')) ?>">Sold</a>
                    </li>
                <?php endif; ?>
                <?php if (is_customer()): ?>
                    <li class="nav-item">
                        <a class="nav-link" href="<?= e(url('wishlist.php')) ?>">Wishlist</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="<?= e(url('my-reservations.php')) ?>">My Reservations</a>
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

<!-- Global themed confirmation modal (replaces native browser confirm()) -->
<div class="modal fade" id="confirmActionModal" tabindex="-1" aria-labelledby="confirmActionTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border border-warning">
            <div class="modal-header border-secondary">
                <h5 class="modal-title text-bat" id="confirmActionTitle">
                    <i class="bi bi-exclamation-triangle-fill me-2"></i>Confirm Action
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <p class="mb-0" id="confirmActionMessage">Are you sure you want to continue?</p>
            </div>
            <div class="modal-footer border-secondary">
                <button type="button" class="btn btn-outline-light" data-bs-dismiss="modal">Keep it</button>
                <button type="button" class="btn btn-danger" id="confirmActionBtn">Confirm</button>
            </div>
        </div>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        const modalEl   = document.getElementById('confirmActionModal');
        const titleEl   = document.getElementById('confirmActionTitle');
        const messageEl = document.getElementById('confirmActionMessage');
        const confirmBtn = document.getElementById('confirmActionBtn');
        if (!modalEl || !titleEl || !messageEl || !confirmBtn) return;

        const useBootstrap = !!(window.bootstrap && bootstrap.Modal);
        let modalInstance  = null;
        let activeForm     = null;
        let activeSubmitter = null;

        function setTitle(text) {
            titleEl.textContent = '';
            const icon = document.createElement('i');
            icon.className = 'bi bi-exclamation-triangle-fill me-2';
            titleEl.appendChild(icon);
            titleEl.appendChild(document.createTextNode(text));
        }

        function closeFallback() {
            modalEl.classList.remove('show', 'd-block');
            modalEl.style.backgroundColor = '';
            activeForm = null;
            activeSubmitter = null;
        }

        document.addEventListener('submit', function (e) {
            const form = e.target;
            if (!form || !form.matches('form[data-confirm]')) return;
            if (form.dataset.confirmed === 'true') return;

            e.preventDefault();

            activeForm      = form;
            activeSubmitter = e.submitter || null;

            setTitle(form.dataset.confirmTitle || 'Confirm Action');
            messageEl.textContent = form.dataset.confirm;
            confirmBtn.textContent = form.dataset.confirmBtn || 'Confirm';
            confirmBtn.className = 'btn ' + (form.dataset.confirmBtnClass || 'btn-danger');

            if (useBootstrap) {
                modalInstance = bootstrap.Modal.getOrCreateInstance(modalEl);
                modalInstance.show();
            } else {
                modalEl.classList.add('show', 'd-block');
                modalEl.style.backgroundColor = 'rgba(0, 0, 0, 0.75)';
            }
        });

        confirmBtn.addEventListener('click', function () {
            const form      = activeForm;
            const submitter = activeSubmitter;
            activeForm      = null;
            activeSubmitter = null;
            if (!form) return;

            if (useBootstrap && modalInstance) {
                modalInstance.hide();
            } else {
                closeFallback();
            }

            form.dataset.confirmed = 'true';
            if (submitter && typeof form.requestSubmit === 'function') {
                form.requestSubmit(submitter);
            } else {
                form.submit();
            }
        });

        modalEl.addEventListener('hidden.bs.modal', function () {
            activeForm = null;
            activeSubmitter = null;
        });

        if (!useBootstrap) {
            modalEl.querySelectorAll('[data-bs-dismiss="modal"]').forEach(function (btn) {
                btn.addEventListener('click', closeFallback);
            });
            modalEl.addEventListener('click', function (e) {
                if (e.target === modalEl) closeFallback();
            });
        }
    });

    // Optional submit feedback spinner (skips forms waiting for modal confirmation)
    document.addEventListener('submit', function (e) {
        if (e.defaultPrevented) return;
        const btn = e.submitter;
        if (!btn || btn.disabled) return;

        btn.dataset.originalHtml = btn.innerHTML;
        const label = btn.dataset.loadingText || 'Processing...';
        btn.textContent = '';
        const spinner = document.createElement('span');
        spinner.className = 'spinner-border spinner-border-sm me-1';
        spinner.setAttribute('role', 'status');
        spinner.setAttribute('aria-hidden', 'true');
        btn.appendChild(spinner);
        btn.appendChild(document.createTextNode(label));

        setTimeout(function () {
            btn.disabled = true;
        }, 0);
    });

    window.addEventListener('pageshow', function (e) {
        if (!e.persisted) return;
        document.querySelectorAll('button[data-original-html]').forEach(function (btn) {
            btn.innerHTML = btn.dataset.originalHtml;
            btn.disabled = false;
            delete btn.dataset.originalHtml;
        });
    });
</script>