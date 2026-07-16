<?php
require __DIR__ . '/../includes/db.php';
requireLogin();

$userId = (int)$_SESSION['user_id'];

$countStmt = $pdo->prepare('SELECT COUNT(*) FROM items WHERE owner_id = ? AND is_removed = 0');
$countStmt->execute([$userId]);
$totalItems = (int)$countStmt->fetchColumn();

$pagination = paginationParams($totalItems, 10);

$stmt = $pdo->prepare(
    'SELECT * FROM items WHERE owner_id = ? AND is_removed = 0
     ORDER BY created_at DESC LIMIT ' . $pagination['perPage'] . ' OFFSET ' . $pagination['offset']
);
$stmt->execute([$userId]);
$items = $stmt->fetchAll();

$pageTitle = 'My Items';
require __DIR__ . '/../includes/header.php';
?>

<div class="page-header">
    <h1>My items</h1>
    <a href="<?= BASE_URL ?>/owner/add_item.php" class="btn btn-primary">+ Add new item</a>
</div>

<?php if (!$items): ?>
    <div class="empty-state">
        <h3>You haven't listed anything yet</h3>
        <p>Add your first item to start renting it out.</p>
    </div>
<?php else: ?>
    <table class="data-table">
        <thead>
            <tr>
                <th>Title</th>
                <th>Category</th>
                <th>Price/day</th>
                <th>Status</th>
                <th>Verified</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($items as $item): ?>
                <tr>
                    <td><a href="<?= BASE_URL ?>/item.php?id=<?= (int)$item['id'] ?>"><?= h($item['title']) ?></a></td>
                    <td><?= h($item['category']) ?></td>
                    <td>$<?= number_format((float)$item['daily_price'], 2) ?></td>
                    <td><span class="status-pill status-<?= h($item['status']) ?>"><?= h($item['status']) ?></span></td>
                    <td><?= (bool)$item['is_verified'] ? '&#9733; Yes' : '—' ?></td>
                    <td>
                        <div class="actions-cell" style="margin-bottom:6px;">
                            <a href="<?= BASE_URL ?>/owner/edit_item.php?id=<?= (int)$item['id'] ?>" class="btn btn-sm btn-secondary">Edit</a>
                        </div>
                        <form method="post" action="<?= BASE_URL ?>/owner/update_status.php" class="actions-cell">
                            <input type="hidden" name="csrf_token" value="<?= h(csrfToken()) ?>">
                            <input type="hidden" name="item_id" value="<?= (int)$item['id'] ?>">

                            <?php if ($item['status'] === 'available'): ?>
                                <button type="submit" name="status" value="rented" class="btn btn-sm btn-secondary">Mark Rented</button>
                                <button type="submit" name="status" value="unavailable" class="btn btn-sm btn-secondary">Mark Unavailable</button>
                            <?php elseif ($item['status'] === 'rented'): ?>
                                <button type="submit" name="status" value="available" class="btn btn-sm btn-secondary">Mark Returned / Available</button>
                            <?php else: ?>
                                <button type="submit" name="status" value="available" class="btn btn-sm btn-secondary">Reactivate</button>
                            <?php endif; ?>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

    <?php renderPagination($pagination); ?>
<?php endif; ?>

<?php require __DIR__ . '/../includes/footer.php'; ?>
