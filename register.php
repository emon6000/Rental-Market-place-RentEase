<?php
require __DIR__ . '/includes/db.php';

if (isLoggedIn()) {
    $pageTitle = 'Create an Account';
    require __DIR__ . '/includes/header.php';
    echo '<div class="flash flash-info">You are already signed in. <a href="' . BASE_URL . '/logout.php">Log out</a> to create another account.</div>';
    echo '<p><a href="' . BASE_URL . '/index.php" class="btn btn-primary">Go to Marketplace</a></p>';
    require __DIR__ . '/includes/footer.php';
    exit;
}

$errors = [];
$old = ['name' => '', 'email' => '', 'phone' => '', 'address' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrfCheck()) {
        $errors[] = 'Invalid form submission. Please try again.';
    }

    $old['name']    = trim((string)($_POST['name'] ?? ''));
    $old['email']   = trim((string)($_POST['email'] ?? ''));
    $old['phone']   = trim((string)($_POST['phone'] ?? ''));
    $old['address'] = trim((string)($_POST['address'] ?? ''));
    $password       = (string)($_POST['password'] ?? '');
    $confirm        = (string)($_POST['confirm_password'] ?? '');

    if ($old['name'] === '') {
        $errors[] = 'Name is required.';
    }
    if (!filter_var($old['email'], FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Please provide a valid email address.';
    }
    if (strlen($password) < 8) {
        $errors[] = 'Password must be at least 8 characters long.';
    }
    if ($password !== $confirm) {
        $errors[] = 'Passwords do not match.';
    }

    if (!$errors) {
        $check = $pdo->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
        $check->execute([$old['email']]);
        if ($check->fetch()) {
            $errors[] = 'An account with that email already exists.';
        }
    }

    if (!$errors) {
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $pdo->prepare(
            'INSERT INTO users (email, password_hash, name, phone, address, role) VALUES (?, ?, ?, ?, ?, "user")'
        );
        $stmt->execute([$old['email'], $hash, $old['name'], $old['phone'] ?: null, $old['address'] ?: null]);

        $_SESSION['user_id'] = (int)$pdo->lastInsertId();
        $_SESSION['role']    = 'user';
        setFlash('success', 'Welcome to ' . SITE_NAME . '! Your account has been created.');
        redirect('index.php');
    }
}

$pageTitle = 'Create an Account';
require __DIR__ . '/includes/header.php';
?>

<div class="page-header">
    <h1>Create your account</h1>
</div>

<?php if ($errors): ?>
    <div class="flash flash-error">
        <ul style="margin:0; padding-left: 18px;">
            <?php foreach ($errors as $e): ?>
                <li><?= h($e) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<form method="post" class="form-card" novalidate>
    <input type="hidden" name="csrf_token" value="<?= h(csrfToken()) ?>">

    <div class="form-group">
        <label for="name">Full name</label>
        <input type="text" id="name" name="name" value="<?= h($old['name']) ?>" required>
    </div>

    <div class="form-group">
        <label for="email">Email</label>
        <input type="email" id="email" name="email" value="<?= h($old['email']) ?>" required>
    </div>

    <div class="form-row">
        <div class="form-group">
            <label for="phone">Phone (optional)</label>
            <input type="text" id="phone" name="phone" value="<?= h($old['phone']) ?>">
        </div>
        <div class="form-group">
            <label for="address">Address (optional)</label>
            <input type="text" id="address" name="address" value="<?= h($old['address']) ?>">
        </div>
    </div>

    <div class="form-group">
        <label for="password">Password</label>
        <input type="password" id="password" name="password" minlength="8" required>
        <div class="form-hint">At least 8 characters.</div>
    </div>

    <div class="form-group">
        <label for="confirm_password">Confirm password</label>
        <input type="password" id="confirm_password" name="confirm_password" minlength="8" required>
    </div>

    <button type="submit" class="btn btn-primary btn-block">Create account</button>

    <p style="margin-top:16px; font-size:0.9rem;">
        Already have an account? <a href="<?= BASE_URL ?>/login.php">Log in</a>
    </p>
</form>

<?php require __DIR__ . '/includes/footer.php'; ?>
