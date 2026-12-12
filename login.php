<?php
require_once __DIR__ . '/includes/init.php';

if (!empty($_SESSION['user_id'])) {
    header('Location: ' . url('index.php'));
    exit;
}

$pdo   = db();
$error = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    $stmt = $pdo->prepare('SELECT user_id, full_name, password_hash, role FROM users WHERE email = ? LIMIT 1');
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if ($user && password_verify($password, $user['password_hash'])) {
        session_regenerate_id(true);
        $_SESSION['user_id']   = $user['user_id'];
        $_SESSION['full_name'] = $user['full_name'];
        $_SESSION['role']      = $user['role'];

        header('Location: ' . url('index.php'));
        exit;
    }

    $error = 'Invalid email or password.';
}

$pageTitle = 'Login';
include __DIR__ . '/includes/header.php';
?>

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-6 col-lg-5">
            <div class="card p-4 p-md-5">
                <p class="text-bat text-uppercase small fw-bold mb-1">Welcome Back</p>
                <h1 class="h3 mb-4">Sign in</h1>

                <?php if (isset($_GET['registered'])): ?>
                    <div class="alert alert-success" role="alert">Account created! You can now log in.</div>
                <?php endif; ?>

                <?php if ($error !== ''): ?>
                    <div class="alert alert-danger" role="alert"><?= e($error) ?></div>
                <?php endif; ?>

                <form method="POST" action="<?= e(url('login.php')) ?>">
                    <div class="mb-3">
                        <label for="email" class="form-label">Email address</label>
                        <input type="email" id="email" name="email" class="form-control"
                               value="<?= e($email) ?>" required>
                    </div>

                    <div class="mb-4">
                        <label for="password" class="form-label">Password</label>
                        <input type="password" id="password" name="password" class="form-control" required>
                    </div>

                    <button type="submit" class="btn btn-bat w-100">Log in</button>
                </form>

                <p class="text-dim text-center mt-4 mb-0">
                    Don't have an account? <a href="<?= e(url('register.php')) ?>" class="text-bat text-decoration-none">Register</a>
                </p>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
