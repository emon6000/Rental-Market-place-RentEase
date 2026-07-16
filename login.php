<?php
require __DIR__ . '/includes/db.php';

if (isLoggedIn()) {
    $pageTitle = 'Log In';
    require __DIR__ . '/includes/header.php';
    echo '<div class="flash flash-info">You are already signed in. <a href="' . BASE_URL . '/logout.php">Log out</a> to switch accounts.</div>';
    echo '<p><a href="' . BASE_URL . '/index.php" class="btn btn-primary">Go to Marketplace</a></p>';
    require __DIR__ . '/includes/footer.php';
    exit;
}

$errors = [];
$emailOld = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrfCheck()) {
        $errors[] = 'Invalid form submission. Please try again.';
    }

    $emailOld = trim((string)($_POST['email'] ?? ''));
    $password = (string)($_POST['password'] ?? '');

    if (!$errors) {
        $stmt = $pdo->prepare('SELECT * FROM users WHERE email = ? LIMIT 1');
        $stmt->execute([$emailOld]);
        $user = $stmt->fetch();

        if (!$user || !password_verify($password, $user['password_hash'])) {
            $errors[] = 'Invalid email or password.';
        } elseif ((bool)$user['is_banned']) {
            $errors[] = 'This account has been banned. Please contact support.';
        } else {
            session_regenerate_id(true);
            $_SESSION['user_id'] = (int)$user['id'];
            $_SESSION['role']    = $user['role'];
            setFlash('success', 'Welcome back, ' . $user['name'] . '!');
            redirect('index.php');
        }
    }
}

$pageTitle = 'Log In';
require __DIR__ . '/includes/header.php';
?>

<div class="page-header">
    <h1>Log in</h1>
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
        <label for="email">Email</label>
        <input type="email" id="email" name="email" value="<?= h($emailOld) ?>" required autofocus>
    </div>

    <div class="form-group">
        <label for="password">Password</label>
        <input type="password" id="password" name="password" required>
    </div>

    <button type="submit" class="btn btn-primary btn-block">Log in</button>

    <p style="margin-top:16px; font-size:0.9rem;">
        Don't have an account? <a href="<?= BASE_URL ?>/register.php">Register</a>
    </p>
</form>

<?php require __DIR__ . '/includes/footer.php'; ?>
