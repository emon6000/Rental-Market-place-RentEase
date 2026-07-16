<?php
require __DIR__ . '/includes/db.php';
requireLogin();

$user = currentUser($pdo);
$errors = [];
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrfCheck()) {
        $errors[] = 'Invalid form submission. Please try again.';
    }

    $action = $_POST['action'] ?? '';

    if ($action === 'update_profile') {
        $phone   = trim((string)($_POST['phone'] ?? ''));
        $address = trim((string)($_POST['address'] ?? ''));

        if (!$errors) {
            $stmt = $pdo->prepare('UPDATE users SET phone = ?, address = ? WHERE id = ?');
            $stmt->execute([$phone ?: null, $address ?: null, $user['id']]);
            setFlash('success', 'Profile updated.');
            redirect('profile.php');
        }
    }

    if ($action === 'change_password') {
        $current = (string)($_POST['current_password'] ?? '');
        $new     = (string)($_POST['new_password'] ?? '');
        $confirm = (string)($_POST['confirm_new_password'] ?? '');

        if (!password_verify($current, $user['password_hash'])) {
            $errors[] = 'Current password is incorrect.';
        }
        if (strlen($new) < 8) {
            $errors[] = 'New password must be at least 8 characters long.';
        }
        if ($new !== $confirm) {
            $errors[] = 'New passwords do not match.';
        }

        if (!$errors) {
            $hash = password_hash($new, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare('UPDATE users SET password_hash = ? WHERE id = ?');
            $stmt->execute([$hash, $user['id']]);
            setFlash('success', 'Password changed successfully.');
            redirect('profile.php');
        }
    }
}

$pageTitle = 'My Profile';
require __DIR__ . '/includes/header.php';
?>

<h1>My profile</h1>

<?php if ($errors): ?>
    <div class="flash flash-error">
        <ul style="margin:0; padding-left: 18px;">
            <?php foreach ($errors as $e): ?>
                <li><?= h($e) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<div class="form-card" style="margin-bottom: 24px;">
    <h3>Account details</h3>
    <form method="post">
        <input type="hidden" name="csrf_token" value="<?= h(csrfToken()) ?>">
        <input type="hidden" name="action" value="update_profile">

        <div class="form-group">
            <label>Name</label>
            <input type="text" value="<?= h($user['name']) ?>" disabled>
        </div>
        <div class="form-group">
            <label>Email</label>
            <input type="email" value="<?= h($user['email']) ?>" disabled>
        </div>
        <div class="form-group">
            <label for="phone">Phone</label>
            <input type="text" id="phone" name="phone" value="<?= h($user['phone']) ?>">
        </div>
        <div class="form-group">
            <label for="address">Address</label>
            <input type="text" id="address" name="address" value="<?= h($user['address']) ?>">
        </div>

        <button type="submit" class="btn btn-primary">Save changes</button>
    </form>
</div>

<div class="form-card">
    <h3>Change password</h3>
    <form method="post">
        <input type="hidden" name="csrf_token" value="<?= h(csrfToken()) ?>">
        <input type="hidden" name="action" value="change_password">

        <div class="form-group">
            <label for="current_password">Current password</label>
            <input type="password" id="current_password" name="current_password" required>
        </div>
        <div class="form-group">
            <label for="new_password">New password</label>
            <input type="password" id="new_password" name="new_password" minlength="8" required>
        </div>
        <div class="form-group">
            <label for="confirm_new_password">Confirm new password</label>
            <input type="password" id="confirm_new_password" name="confirm_new_password" minlength="8" required>
        </div>

        <button type="submit" class="btn btn-primary">Update password</button>
    </form>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
