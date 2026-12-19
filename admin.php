<?php
require_once __DIR__ . '/includes/init.php';

// Strict admin-only access guard
if (!is_admin()) {
    $_SESSION['access_denied_popup'] = 'Access denied. Administrator privileges required.';
    $referer = $_SERVER['HTTP_REFERER'] ?? '';

    if ($referer === '' || str_contains($referer, 'admin.php')) {
        redirect('index.php');
    }

    header('Location: ' . $referer);
    exit;
}

$pdo           = db();
$currentUserId = (int) $_SESSION['user_id'];
$allowedRoles  = ['customer', 'staff', 'admin'];

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Handle role change submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (
        empty($_SESSION['csrf_token']) ||
        !hash_equals($_SESSION['csrf_token'], (string) ($_POST['csrf_token'] ?? ''))
    ) {
        http_response_code(403);
        exit('Invalid request.');
    }

    $targetUserId = (int) ($_POST['user_id'] ?? 0);
    $newRole      = (string) ($_POST['role'] ?? '');

    if ($targetUserId <= 0 || !in_array($newRole, $allowedRoles, true)) {
        set_flash('danger', 'Invalid user or role selection.');
        redirect('admin.php');
    }

    if ($targetUserId === $currentUserId) {
        set_flash('danger', 'You cannot change your own account role.');
        redirect('admin.php');
    }

    $targetStmt = $pdo->prepare(
        'SELECT user_id, full_name, role FROM users WHERE user_id = ? LIMIT 1'
    );
    $targetStmt->execute([$targetUserId]);
    $targetUser = $targetStmt->fetch();

    if (!$targetUser) {
        set_flash('danger', 'User account not found.');
        redirect('admin.php');
    }

    if ($targetUser['role'] === $newRole) {
        set_flash(
            'info',
            $targetUser['full_name'] . ' already has the ' . ucfirst($newRole) . ' role.'
        );
        redirect('admin.php');
    }

    // Prevent removing the last remaining admin account
    if ($targetUser['role'] === 'admin' && $newRole !== 'admin') {
        $adminCount = (int) $pdo->query(
            "SELECT COUNT(*) FROM users WHERE role = 'admin'"
        )->fetchColumn();

        if ($adminCount <= 1) {
            set_flash(
                'danger',
                'Cannot demote the only remaining administrator account.'
            );
            redirect('admin.php');
        }
    }

    $updStmt = $pdo->prepare('UPDATE users SET role = ? WHERE user_id = ?');
    $updStmt->execute([$newRole, $targetUserId]);

    set_flash(
        'success',
        'Updated ' . $targetUser['full_name'] . ' to ' . ucfirst($newRole) . '.'
    );
    redirect('admin.php');
}

// Dashboard summary metrics
$inventoryStats      = get_inventory_stats();
$reservationCounts   = get_reservation_counts();
$pendingReservations = get_reservations('pending');
$salesRevenue        = (float) $pdo->query(
    'SELECT COALESCE(SUM(sale_price), 0) FROM sales'
)->fetchColumn();

$roleCounts = ['customer' => 0, 'staff' => 0, 'admin' => 0];

foreach (
    $pdo->query('SELECT role, COUNT(*) AS cnt FROM users GROUP BY role')->fetchAll()
    as $rc
) {
    $roleCounts[$rc['role']] = (int) $rc['cnt'];
}

$totalUsers = array_sum($roleCounts);

// Filter & search users
$search     = trim((string) ($_GET['q'] ?? ''));
$roleFilter = in_array($_GET['role'] ?? '', $allowedRoles, true)
    ? (string) $_GET['role']
    : '';

$where  = [];
$params = [];

if ($search !== '') {
    $where[] = '(full_name LIKE :search OR email LIKE :search)';
    $params[':search'] = '%' . $search . '%';
}

if ($roleFilter !== '') {
    $where[] = 'role = :role';
    $params[':role'] = $roleFilter;
}

$sql = 'SELECT user_id, full_name, email, phone, role, created_at FROM users';

if (!empty($where)) {
    $sql .= ' WHERE ' . implode(' AND ', $where);
}

$sql .= " ORDER BY FIELD(role, 'admin', 'staff', 'customer'), created_at DESC";

$usersStmt = $pdo->prepare($sql);
$usersStmt->execute($params);
$users = $usersStmt->fetchAll();

$pageTitle = 'Admin Dashboard';
include __DIR__ . '/includes/header.php';
?>

<div class="container py-5">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
            <p class="text-bat text-uppercase small fw-bold mb-1">System Administration</p>
            <h1 class="h3 mb-0">Admin Control Panel</h1>
        </div>

        <div class="d-flex flex-wrap gap-2">
            <a href="<?= e(url('admin_page/inventory.php')) ?>"
               class="btn btn-outline-light btn-sm">
                <i class="bi bi-car-front me-1"></i> Manage Inventory
            </a>

            <a href="<?= e(url('admin_page/vehicleadd.php')) ?>"
               class="btn btn-outline-warning btn-sm">
                <i class="bi bi-plus-lg me-1"></i> Add Vehicle
            </a>

            <a href="<?= e(url('reservations.php')) ?>"
               class="btn btn-outline-warning btn-sm">
                <i class="bi bi-calendar2-check me-1"></i> Reservations
                <?php if ($reservationCounts['pending'] > 0): ?>
                    <span class="badge bg-warning text-dark ms-1"><?= $reservationCounts['pending'] ?></span>
                <?php endif; ?>
            </a>

            <a href="<?= e(url('mark-sold.php')) ?>"
               class="btn btn-bat btn-sm">
                <i class="bi bi-check2-circle me-1"></i> Record Sale
            </a>

            <a href="<?= e(url('admin_page/backup.php')) ?>"
               class="btn btn-outline-warning btn-sm">
                <i class="bi bi-database me-1"></i> Backup & Recovery
            </a>

            <a href="<?= e(url('admin_page/reports.php')) ?>"
               class="btn btn-outline-light btn-sm">
                <i class="bi bi-bar-chart-line me-1"></i> Reports
            </a>
        </div>
    </div>

    <!-- Summary Cards -->
    <div class="row g-3 mb-5">
        <div class="col-6 col-lg-3">
            <div class="card p-3 h-100">
                <span class="text-dim small text-uppercase">Registered Users</span>
                <span class="fs-3 fw-bold mt-1"><?= $totalUsers ?></span>
                <span class="text-dim small mt-1">
                    <?= $roleCounts['admin'] ?> Admin •
                    <?= $roleCounts['staff'] ?> Staff •
                    <?= $roleCounts['customer'] ?> Customer
                </span>
            </div>
        </div>

        <div class="col-6 col-lg-3">
            <div class="card p-3 h-100">
                <span class="text-dim small text-uppercase">Available Units</span>
                <span class="fs-3 fw-bold text-success mt-1">
                    <?= $inventoryStats['available'] ?>
                </span>
                <span class="text-dim small mt-1">
                    <?= $inventoryStats['makes'] ?> active brands
                </span>
            </div>
        </div>

        <div class="col-6 col-lg-3">
            <div class="card p-3 h-100">
                <span class="text-dim small text-uppercase">Vehicles Sold</span>
                <span class="fs-3 fw-bold text-warning mt-1">
                    <?= $inventoryStats['sold'] ?>
                </span>
                <span class="text-dim small mt-1">Completed transactions</span>
            </div>
        </div>

        <div class="col-6 col-lg-3">
            <div class="card p-3 h-100">
                <span class="text-dim small text-uppercase">Total Sales Revenue</span>
                <span class="fs-3 fw-bold text-bat mt-1">
                    <?= peso($salesRevenue) ?>
                </span>
                <span class="text-dim small mt-1">Recorded in sales</span>
            </div>
        </div>
    </div>

    <!-- Pending Reservation Requests -->
    <div class="card p-4 mb-5">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
            <div>
                <h2 class="h5 mb-1">
                    Pending Reservation Requests
                    <?php if ($reservationCounts['pending'] > 0): ?>
                        <span class="badge bg-warning text-dark ms-2"><?= $reservationCounts['pending'] ?></span>
                    <?php endif; ?>
                </h2>
                <p class="text-dim small mb-0">
                    <?= $reservationCounts['confirmed'] ?> confirmed •
                    <?= $reservationCounts['pending'] ?> awaiting approval. Approving marks the vehicle as reserved.
                </p>
            </div>

            <a href="<?= e(url('reservations.php')) ?>" class="btn btn-outline-light btn-sm">
                View All Reservations
            </a>
        </div>

        <?php if (empty($pendingReservations)): ?>
            <p class="text-dim text-center py-3 mb-0">No pending reservation requests right now.</p>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-dark table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Customer</th>
                            <th>Vehicle</th>
                            <th>Price</th>
                            <th>Requested</th>
                            <th style="min-width: 190px;">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($pendingReservations as $r): ?>
                            <?php $rid = (int) $r['reservation_id']; ?>
                            <tr>
                                <td class="text-dim">#<?= $rid ?></td>
                                <td>
                                    <div class="fw-semibold"><?= e($r['customer_name']) ?></div>
                                    <div class="text-dim small"><?= e($r['customer_email']) ?></div>
                                </td>
                                <td>
                                    <a href="<?= e(url('vehicle.php?id=' . (int) $r['vehicle_id'])) ?>"
                                       class="text-bat text-decoration-none fw-semibold">
                                        <?= e($r['year'] . ' ' . $r['make'] . ' ' . $r['model']) ?>
                                    </a>
                                    <div class="text-dim small"><?= e($r['variant']) ?> • <?= e($r['vin']) ?></div>
                                </td>
                                <td class="fw-semibold"><?= peso($r['price']) ?></td>
                                <td class="text-dim small">
                                    <?= e(date('M j, Y g:i A', strtotime($r['reserved_at']))) ?>
                                </td>
                                <td>
                                    <div class="d-flex gap-2">
                                        <form method="POST" action="<?= e(url('reservations.php')) ?>">
                                            <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
                                            <input type="hidden" name="reservation_id" value="<?= $rid ?>">
                                            <input type="hidden" name="action" value="approve">
                                            <input type="hidden" name="return_to" value="admin">
                                            <button type="submit" class="btn btn-success btn-sm"
                                                <?= $r['vehicle_status'] !== 'available' ? 'disabled title="Vehicle is no longer available"' : '' ?>>
                                                <i class="bi bi-check-lg"></i> Approve
                                            </button>
                                        </form>
                                        <form method="POST" action="<?= e(url('reservations.php')) ?>"
                                              data-confirm="Reject this reservation request?"
                                              data-confirm-title="Reject Reservation"
                                              data-confirm-btn="Yes, reject"
                                              data-confirm-btn-class="btn-danger">
                                            <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
                                            <input type="hidden" name="reservation_id" value="<?= $rid ?>">
                                            <input type="hidden" name="action" value="reject">
                                            <input type="hidden" name="return_to" value="admin">
                                            <button type="submit" class="btn btn-outline-danger btn-sm">
                                                <i class="bi bi-x-lg"></i> Reject
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>

    <!-- User Role Management -->
    <div class="card p-4">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
            <div>
                <h2 class="h5 mb-1">User Account Roles</h2>
                <p class="text-dim small mb-0">
                    Promote or reassign user access levels across Customer, Staff, and Admin roles.
                </p>
            </div>

            <form method="GET" action="<?= e(url('admin.php')) ?>"
                  class="d-flex flex-wrap gap-2">
                <input type="text" name="q" class="form-control form-control-sm"
                       style="width: 220px;"
                       placeholder="Search name or email..."
                       value="<?= e($search) ?>">

                <select name="role" class="form-select form-select-sm"
                        style="width: 140px;" aria-label="Filter by role">
                    <option value="">All roles</option>
                    <option value="admin"<?= selected($roleFilter, 'admin') ?>>Admin</option>
                    <option value="staff"<?= selected($roleFilter, 'staff') ?>>Staff</option>
                    <option value="customer"<?= selected($roleFilter, 'customer') ?>>Customer</option>
                </select>

                <button type="submit" class="btn btn-bat btn-sm">Filter</button>

                <?php if ($search !== '' || $roleFilter !== ''): ?>
                    <a href="<?= e(url('admin.php')) ?>"
                       class="btn btn-outline-secondary btn-sm">Reset</a>
                <?php endif; ?>
            </form>
        </div>

        <?php if (empty($users)): ?>
            <p class="text-dim text-center py-4 mb-0">
                No user accounts match your filter.
            </p>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-dark table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Name</th>
                            <th>Email</th>
                            <th>Phone</th>
                            <th>Current Role</th>
                            <th>Joined</th>
                            <th style="min-width: 220px;">Change Account Type</th>
                        </tr>
                    </thead>

                    <tbody>
                        <?php foreach ($users as $u): ?>
                            <?php
                            $uid        = (int) $u['user_id'];
                            $isSelf     = ($uid === $currentUserId);
                            $badgeClass = match ($u['role']) {
                                'admin' => 'bg-warning text-dark',
                                'staff' => 'bg-info text-dark',
                                default => 'bg-secondary',
                            };
                            ?>

                            <tr>
                                <td class="fw-semibold">
                                    <?= e($u['full_name']) ?>

                                    <?php if ($isSelf): ?>
                                        <span class="badge border border-warning text-bat ms-1">
                                            You
                                        </span>
                                    <?php endif; ?>
                                </td>

                                <td class="text-dim"><?= e($u['email']) ?></td>
                                <td class="text-dim"><?= e($u['phone'] ?: '—') ?></td>

                                <td>
                                    <span class="badge <?= $badgeClass ?>">
                                        <?= e(ucfirst($u['role'])) ?>
                                    </span>
                                </td>

                                <td class="text-dim small">
                                    <?= e(date('M j, Y', strtotime($u['created_at']))) ?>
                                </td>

                                <td>
                                    <?php if ($isSelf): ?>
                                        <span class="text-dim small">
                                            <i class="bi bi-lock-fill me-1"></i>
                                            Current session locked
                                        </span>
                                    <?php else: ?>
                                        <form method="POST" action="<?= e(url('admin.php')) ?>"
                                              class="d-flex gap-2">
                                            <input type="hidden" name="csrf_token"
                                                   value="<?= e($_SESSION['csrf_token']) ?>">
                                            <input type="hidden" name="user_id"
                                                   value="<?= $uid ?>">

                                            <select name="role" class="form-select form-select-sm"
                                                    aria-label="Role for <?= e($u['full_name']) ?>">
                                                <option value="customer"<?= selected($u['role'], 'customer') ?>>Customer</option>
                                                <option value="staff"<?= selected($u['role'], 'staff') ?>>Staff</option>
                                                <option value="admin"<?= selected($u['role'], 'admin') ?>>Admin</option>
                                            </select>

                                            <button type="submit"
                                                    class="btn btn-outline-warning btn-sm">
                                                Update
                                            </button>
                                        </form>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>