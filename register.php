<?php
require_once __DIR__ . '/includes/init.php';

if (!empty($_SESSION['user_id'])) {
    header('Location: ' . url('index.php'));
    exit;
}

$pdo       = db();
$error     = '';
$full_name = '';
$email     = '';
$phone     = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $full_name = trim($_POST['full_name'] ?? '');
    $email     = trim($_POST['email'] ?? '');
    $phone     = trim($_POST['phone'] ?? '');
    $password  = $_POST['password'] ?? '';
    $confirm   = $_POST['confirm_password'] ?? '';

    if ($full_name === '' || $email === '' || $password === '') {
        $error = 'Full name, email, and password are required.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } elseif (strlen($phone) > 20) {
        $error = 'Phone number must be 20 characters or fewer.';
    } elseif ($password !== $confirm) {
        $error = 'Passwords do not match.';
    } else {
        $stmt = $pdo->prepare('SELECT user_id FROM users WHERE email = ? LIMIT 1');
        $stmt->execute([$email]);

        if ($stmt->fetch()) {
            $error = 'An account with that email already exists.';
        } else {
            $hashed   = password_hash($password, PASSWORD_DEFAULT);
            $phoneVal = $phone !== '' ? $phone : null;

            $insert = $pdo->prepare(
                'INSERT INTO users (full_name, email, password_hash, phone, role) VALUES (?, ?, ?, ?, ?)'
            );
            $insert->execute([$full_name, $email, $hashed, $phoneVal, 'customer']);

            header('Location: ' . url('login.php?registered=1'));
            exit;
        }
    }
}

$pageTitle = 'Register';
include __DIR__ . '/includes/header.php';
?>

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-6 col-lg-5">
            <div class="card p-4 p-md-5">
                <p class="text-bat text-uppercase small fw-bold mb-1">Member Access</p>
                <h1 class="h3 mb-4">Create an account</h1>

                <?php if ($error !== ''): ?>
                    <div class="alert alert-danger" role="alert"><?= e($error) ?></div>
                <?php endif; ?>

                <form method="POST" action="<?= e(url('register.php')) ?>">
                    <div class="mb-3">
                        <label for="full_name" class="form-label">Full name</label>
                        <input type="text" id="full_name" name="full_name" class="form-control"
                               maxlength="100" value="<?= e($full_name) ?>" required>
                    </div>

                    <div class="mb-3">
                        <label for="email" class="form-label">Email address</label>
                        <input type="email" id="email" name="email" class="form-control"
                               maxlength="150" value="<?= e($email) ?>" required>
                    </div>

                    <div class="mb-3">
                        <label for="phone" class="form-label">Phone number <span class="text-dim">(optional)</span></label>
                        <input type="tel" id="phone" name="phone" class="form-control"
                               maxlength="20" placeholder="e.g. 09171234567" value="<?= e($phone) ?>">
                    </div>

                    <div class="mb-3">
                        <label for="password" class="form-label">Password</label>
                        <input type="password" id="password" name="password" class="form-control" required>
                    </div>

                    <div class="mb-4">
                        <label for="confirm_password" class="form-label">Confirm password</label>
                        <input type="password" id="confirm_password" name="confirm_password" class="form-control" required>
                    </div>

                    <button type="submit" class="btn btn-bat w-100">Register</button>
                </form>

                <p class="text-dim text-center mt-4 mb-0">
                    Already have an account? <a href="<?= e(url('login.php')) ?>" class="text-bat text-decoration-none">Log in</a>
                </p>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
