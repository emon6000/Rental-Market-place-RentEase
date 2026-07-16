<?php
require __DIR__ . '/../includes/db.php';
requireAdmin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrfCheck()) {
        setFlash('error', 'Invalid form submission. Please try again.');
        redirect('admin/manage_users.php');
    }

    $targetId = (int)($_POST['user_id'] ?? 0);
    $action   = (string)($_POST['action'] ?? '');

    if ($targetId === (int)$_SESSION['user_id']) {
        setFlash('error', 'You cannot ban your own account.');
        redirect('admin/manage_users.php');
    }

    if ($action === 'ban') {
        $stmt = $pdo->prepare('UPDATE users SET is_banned = 1 WHERE id = ? AND role != "admin"');
        $stmt->execute([$targetId]);
        setFlash('success', 'User banned.');
    } elseif ($action === 'unban') {
        $stmt = $pdo->prepare('UPDATE users SET is_banned = 0 WHERE id = ?');
        $stmt->execute([$targetId]);
        setFlash('success', 'User unbanned.');
    } else {
        setFlash('error', 'Invalid action.');
    }

    redirect('admin/manage_users.php');
}

$countStmt = $pdo->query('SELECT COUNT(*) FROM users');
$pagination = paginationParams((int)$countStmt->fetchColumn(), 15);

$users = $pdo->query(
    'SELECT id, name, email, phone, role, is_banned, created_at
     FROM users ORDER BY created_at DESC
     LIMIT ' . $pagination['perPage'] . ' OFFSET ' . $pagination['offset']
)->fetchAll();

$pageTitle = 'Manage Users';
require __DIR__ . '/../includes/header.php';
?>

<h1>Manage users</h1>

<table class="data-table">
    <thead>
        <tr>
            <th>Name</th>
            <th>Email</th>
            <th>Role</th>
            <th>Status</th>
            <th>Actions</th>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($users as $u): ?>
            <tr>
                <td><?= h($u['name']) ?></td>
                <td><?= h($u['email']) ?></td>
                <td><?= h($u['role']) ?></td>
                <td>
                    <?php if ((bool)$u['is_banned']): ?>
                        <span class="status-pill status-rejected">Banned</span>
                    <?php else: ?>
                        <span class="status-pill status-available">Active</span>
                    <?php endif; ?>
                </td>
                <td>
                    <?php if ($u['role'] !== 'admin'): ?>
                        <form method="post">
                            <input type="hidden" name="csrf_token" value="<?= h(csrfToken()) ?>">
                            <input type="hidden" name="user_id" value="<?= (int)$u['id'] ?>">
                            <?php if ((bool)$u['is_banned']): ?>
                                <button type="submit" name="action" value="unban" class="btn btn-sm btn-secondary">Unban</button>
                            <?php else: ?>
                                <button type="submit" name="action" value="ban" class="btn btn-sm btn-danger"
                                        onclick="return confirm('Ban this user?');">Ban</button>
                            <?php endif; ?>
                        </form>
                    <?php else: ?>
                        —
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
    </tbody>
</table>

<?php renderPagination($pagination); ?>

<?php require __DIR__ . '/../includes/footer.php'; ?>
