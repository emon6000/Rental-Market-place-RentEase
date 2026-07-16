<?php
require __DIR__ . '/../includes/db.php';
requireAdmin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrfCheck()) {
        setFlash('error', 'Invalid form submission. Please try again.');
        redirect('admin/review_items.php');
    }

    $itemId = (int)($_POST['item_id'] ?? 0);
    $action = (string)($_POST['action'] ?? '');

    if ($action === 'verify') {
        $stmt = $pdo->prepare('UPDATE items SET is_verified = 1 WHERE id = ?');
        $stmt->execute([$itemId]);
        setFlash('success', 'Item verified. A "Verified" badge now shows in the marketplace.');
    } elseif ($action === 'unverify') {
        $stmt = $pdo->prepare('UPDATE items SET is_verified = 0 WHERE id = ?');
        $stmt->execute([$itemId]);
        setFlash('success', 'Verification removed.');
    } elseif ($action === 'remove') {
        // Soft delete — content moderation, preserves history.
        $stmt = $pdo->prepare('UPDATE items SET is_removed = 1, status = "unavailable" WHERE id = ?');
        $stmt->execute([$itemId]);
        setFlash('success', 'Item has been removed from the marketplace.');
    } else {
        setFlash('error', 'Invalid action.');
    }

    redirect('admin/review_items.php');
}

$countStmt = $pdo->query('SELECT COUNT(*) FROM items WHERE is_removed = 0');
$pagination = paginationParams((int)$countStmt->fetchColumn(), 15);

$items = $pdo->query(
    'SELECT i.*, u.name AS owner_name, u.email AS owner_email
     FROM items i JOIN users u ON u.id = i.owner_id
     WHERE i.is_removed = 0
     ORDER BY i.is_verified ASC, i.created_at DESC
     LIMIT ' . $pagination['perPage'] . ' OFFSET ' . $pagination['offset']
)->fetchAll();

$pageTitle = 'Review Items';
require __DIR__ . '/../includes/header.php';
?>

<h1>Review &amp; verify listings</h1>

<table class="data-table">
    <thead>
        <tr>
            <th>Title</th>
            <th>Owner</th>
            <th>Category</th>
            <th>Status</th>
            <th>Verified</th>
            <th>Actions</th>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($items as $item): ?>
            <tr>
                <td><a href="<?= BASE_URL ?>/item.php?id=<?= (int)$item['id'] ?>"><?= h($item['title']) ?></a></td>
                <td><?= h($item['owner_name']) ?> <br><span class="item-meta"><?= h($item['owner_email']) ?></span></td>
                <td><?= h($item['category']) ?></td>
                <td><span class="status-pill status-<?= h($item['status']) ?>"><?= h($item['status']) ?></span></td>
                <td><?= (bool)$item['is_verified'] ? '&#9733; Yes' : 'No' ?></td>
                <td class="actions-cell">
                    <form method="post">
                        <input type="hidden" name="csrf_token" value="<?= h(csrfToken()) ?>">
                        <input type="hidden" name="item_id" value="<?= (int)$item['id'] ?>">
                        <?php if (!(bool)$item['is_verified']): ?>
                            <button type="submit" name="action" value="verify" class="btn btn-sm btn-primary">Verify</button>
                        <?php else: ?>
                            <button type="submit" name="action" value="unverify" class="btn btn-sm btn-secondary">Unverify</button>
                        <?php endif; ?>
                        <button type="submit" name="action" value="remove" class="btn btn-sm btn-danger"
                                onclick="return confirm('Remove this listing from the marketplace?');">Remove</button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
    </tbody>
</table>

<?php renderPagination($pagination); ?>

<?php require __DIR__ . '/../includes/footer.php'; ?>
