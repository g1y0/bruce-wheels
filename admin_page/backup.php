<?php
require_once dirname(__DIR__) . '/includes/init.php';

// Strict admin-only access guard
if (!is_admin()) {
    http_response_code(403);
    exit('Access denied. Administrator privileges required.');
}

// Generate CSRF token.
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$flash = get_flash();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Backup & Recovery | Bruce Wheels Admin</title>

    <style>
        :root {
            --bg: #0b0b0d;
            --sidebar: #111114;
            --card: #17171b;
            --card-hover: #202025;
            --yellow: #ffc914;
            --white: #f5f5f5;
            --muted: #92929b;
            --border: #29292f;
            --red: #ff5c5c;
        }

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            font-family: Arial, sans-serif;
            background: var(--bg);
            color: var(--white);
        }

        .layout {
            display: flex;
            min-height: 100vh;
        }

        /* SIDEBAR */

        .sidebar {
            width: 245px;
            background: var(--sidebar);
            border-right: 1px solid var(--border);
            padding: 30px 20px;
            flex-shrink: 0;
        }

        .logo {
            font-size: 23px;
            font-weight: 900;
            letter-spacing: 1px;
            margin-bottom: 45px;
            color: var(--white);
        }

        .logo span {
            color: var(--yellow);
        }

        .nav-label {
            color: var(--muted);
            font-size: 11px;
            font-weight: bold;
            letter-spacing: 1.5px;
            margin: 25px 12px 12px;
        }

        .nav-link {
            display: block;
            padding: 13px 15px;
            margin-bottom: 7px;
            border-radius: 7px;
            color: var(--muted);
            text-decoration: none;
            font-size: 14px;
            transition: 0.2s;
        }

        .nav-link:hover,
        .nav-link.active {
            background: rgba(255, 201, 20, 0.12);
            color: var(--yellow);
        }

        .nav-link.active {
            border-left: 3px solid var(--yellow);
        }

        /* MAIN CONTENT */

        .main {
            flex: 1;
            min-width: 0;
            padding: 35px;
        }

        .topbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 15px;
            margin-bottom: 35px;
        }

        .page-title {
            font-size: 28px;
            font-weight: 800;
            margin: 0;
        }

        .subtitle {
            color: var(--muted);
            font-size: 14px;
            margin-top: 8px;
        }

        .admin-label {
            background: var(--card);
            border: 1px solid var(--border);
            padding: 11px 16px;
            border-radius: 8px;
            font-size: 13px;
        }

        .admin-label span {
            color: var(--yellow);
            font-weight: bold;
        }

        /* FLASH MESSAGES */

        .flash {
            padding: 14px 17px;
            border-radius: 7px;
            margin-bottom: 22px;
            font-size: 13px;
        }

        .flash.success {
            background: rgba(34, 197, 94, 0.13);
            color: #4ade80;
            border: 1px solid rgba(34, 197, 94, 0.3);
        }

        .flash.error {
            background: rgba(239, 68, 68, 0.12);
            color: #f87171;
            border: 1px solid rgba(239, 68, 68, 0.3);
        }

        /* INFORMATION NOTICE */

        .notice {
            background: rgba(255, 201, 20, 0.07);
            border: 1px solid rgba(255, 201, 20, 0.25);
            border-radius: 9px;
            padding: 16px;
            margin-bottom: 25px;
            color: #e9d58a;
            font-size: 13px;
            line-height: 1.7;
        }

        /* BACKUP AND RECOVERY CARDS */

        .content-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 20px;
            margin-bottom: 22px;
        }

        .card {
            background: var(--card);
            border: 1px solid var(--border);
            border-radius: 12px;
            padding: 25px;
        }

        .card h2 {
            font-size: 19px;
            margin: 0 0 12px;
        }

        .card p {
            color: var(--muted);
            font-size: 14px;
            line-height: 1.7;
            margin: 0 0 20px;
        }

        .card-icon {
            width: 43px;
            height: 43px;
            border-radius: 10px;
            background: rgba(255, 201, 20, 0.12);
            color: var(--yellow);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 22px;
            margin-bottom: 20px;
        }

        /* BUTTONS */

        .btn {
            display: inline-block;
            border: none;
            border-radius: 7px;
            padding: 12px 18px;
            font-size: 13px;
            font-weight: bold;
            text-decoration: none;
            cursor: pointer;
            transition: 0.2s;
        }

        .btn-primary {
            background: var(--yellow);
            color: #111;
        }

        .btn-primary:hover {
            background: #e8b600;
            transform: translateY(-2px);
        }

        .btn-secondary {
            background: #29292f;
            color: var(--white);
        }

        .btn-secondary:hover {
            background: #38383f;
        }

        /* WARNING */

        .warning {
            background: rgba(255, 92, 92, 0.08);
            border: 1px solid rgba(255, 92, 92, 0.3);
            border-radius: 9px;
            padding: 16px;
            color: #ffb0b0;
            font-size: 13px;
            line-height: 1.6;
        }

        /* RESTORE FORM */

        .restore-card {
            width: 100%;
        }

        .restore-card h2 {
            margin-bottom: 12px;
        }

        .file-input {
            display: block;
            width: 100%;
            padding: 13px;
            background: #101013;
            border: 1px solid var(--border);
            border-radius: 7px;
            color: var(--muted);
            margin-top: 10px;
            margin-bottom: 18px;
        }

        .file-input:focus {
            outline: 1px solid var(--yellow);
        }

        .checkbox-row {
            display: flex;
            align-items: flex-start;
            gap: 10px;
            margin-bottom: 20px;
            color: var(--muted);
            font-size: 13px;
            line-height: 1.5;
        }

        .checkbox-row input {
            margin-top: 3px;
            accent-color: var(--yellow);
        }

        /* RESPONSIVE */

        @media (max-width: 850px) {
            .sidebar {
                width: 190px;
            }

            .main {
                padding: 25px 18px;
            }

            .content-grid {
                grid-template-columns: 1fr;
            }
        }

        @media (max-width: 600px) {
            .layout {
                flex-direction: column;
            }

            .sidebar {
                width: 100%;
                padding: 18px;
                border-right: none;
                border-bottom: 1px solid var(--border);
            }

            .logo {
                margin-bottom: 15px;
            }

            .nav-label {
                display: none;
            }

            .nav-link {
                display: inline-block;
                margin: 0 5px 0 0;
            }

            .main {
                padding: 22px 18px;
            }

            .topbar {
                align-items: flex-start;
                flex-direction: column;
            }
        }
    </style>
</head>

<body>

<div class="layout">

    <!-- SIDEBAR -->
    <aside class="sidebar">

        <div class="logo">BRUCE <span>WHEELS.</span></div>

        <div class="nav-label">MAIN MENU</div>

        <a href="<?= e(url('admin.php')) ?>" class="nav-link">
            Users & Roles
        </a>

        <a href="inventory.php" class="nav-link">
            Inventory
        </a>

        <a href="vehicleadd.php" class="nav-link">
            Add Vehicle
        </a>

        <a href="reports.php" class="nav-link">
            Reports
        </a>

        <div class="nav-label">SYSTEM</div>

        <a href="backup.php" class="nav-link active">
            Backup & Recovery
        </a>

        <a href="../index.php" class="nav-link">
            &larr; Back to Site
        </a>

    </aside>


    <!-- MAIN CONTENT -->
    <main class="main">

        <div class="topbar">

            <div>
                <h1 class="page-title">Backup & Recovery</h1>

                <p class="subtitle">
                    Manage and restore your dealership's database records.
                </p>
            </div>

            <div class="admin-label">
                <span>ADMIN</span> &nbsp; Management Panel
            </div>

        </div>


        <!-- FLASH MESSAGE -->
        <?php if ($flash): ?>

            <div class="flash <?= e($flash['type']) ?>">
                <?= e($flash['message']) ?>
            </div>

        <?php endif; ?>


        <!-- INFORMATION NOTICE -->
        <div class="notice">
            <strong>Important:</strong>
            Database backups contain records from users, makes, models,
            variants, vehicles, vehicle photos, reservations, wishlists,
            and sales. They do not include uploaded image files or
            database table structures.
        </div>


        <!-- BACKUP AND RECOVERY OPTIONS -->
        <div class="content-grid">

            <!-- BACKUP CARD -->
            <section class="card">

                <div class="card-icon">↓</div>

                <h2>Create Database Backup</h2>

                <p>
                    Download a copy of your current database records.
                    Keep the backup file somewhere safe so you can
                    use it if your database needs to be recovered.
                </p>

                <a href="backup-download.php" class="btn btn-primary">
                    Download Backup
                </a>

            </section>


            <!-- RECOVERY CARD -->
            <section class="card">

                <div class="card-icon">↻</div>

                <h2>Restore Database</h2>

                <p>
                    Recover your database records using a previously
                    downloaded Bruce Wheels JSON backup file.
                    Restoring will replace the current records.
                </p>

                <div class="warning">
                    <strong>Warning:</strong>
                    Restoring a backup may permanently replace
                    newer records. Make sure you have downloaded
                    a backup of your current database first.
                </div>

            </section>

        </div>


        <!-- RESTORE FORM -->
        <section class="card restore-card">

            <h2>Upload Backup File</h2>

            <p>
                Select a valid Bruce Wheels JSON backup file
                to restore your database records.
            </p>

            <form
                action="backup-restore.php"
                method="POST"
                enctype="multipart/form-data"
            >

                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?= e($_SESSION['csrf_token']) ?>"
                >

                <label for="backup_file">
                    Select backup file
                </label>

                <input
                    type="file"
                    name="backup_file"
                    id="backup_file"
                    class="file-input"
                    accept=".json,application/json"
                    required
                >

                <label class="checkbox-row">

                    <input
                        type="checkbox"
                        name="backup_confirmed"
                        value="1"
                        required
                    >

                    <span>
                        I have downloaded a backup of the current
                        database and understand that restoring will
                        replace the existing database records.
                    </span>

                </label>

                <button
                    type="submit"
                    class="btn btn-secondary"
                >
                    Restore Database
                </button>

            </form>

        </section>

    </main>

</div>

</body>
</html>
