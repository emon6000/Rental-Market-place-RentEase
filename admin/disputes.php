<?php
require __DIR__ . '/../includes/db.php';
requireAdmin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrfCheck()) {
        setFlash('error', 'Invalid form submission. Please try again.');
        redirect('admin/disputes.php');
    }

    $requestId = (int)($_POST['request_id'] ?? 0);
    $action    = (string)($_POST['action'] ?? '');

    if ($action === 'resolve') {
        $stmt = $pdo->prepare(
            'UPDATE rental_requests SET dispute_status = "resolved" WHERE id = ? AND dispute_status = "reported"'
        );
        $stmt->execute([$requestId]);
        setFlash($stmt->rowCount() > 0 ? 'success' : 'error', $stmt->rowCount() > 0 ? 'Dispute marked resolved.' : 'Could not update that dispute.');
    } elseif ($action === 'resolve_and_ban') {
        $stmt = $pdo->prepare(
            'UPDATE rental_requests SET dispute_status = "resolved" WHERE id = ? AND dispute_status = "reported"'
        );
        $stmt->execute([$requestId]);

        if ($stmt->rowCount() > 0) {
            $banStmt = $pdo->prepare(
                'UPDATE users SET is_banned = 1
                 WHERE id = (SELECT requester_id FROM rental_requests WHERE id = ?) AND role != "admin"'
            );
            $banStmt->execute([$requestId]);
            setFlash('success', 'Dispute resolved and the renter has been banned.');
        } else {
            setFlash('error', 'Could not update that dispute.');
        }
    } else {
        setFlash('error', 'Invalid action.');
    }

    redirect('admin/disputes.php');
}

$disputes = $pdo->query(
    'SELECT r.*, i.title AS item_title,
            ru.name AS requester_name, ru.email AS requester_email, ru.is_banned AS requester_banned,
            ou.name AS owner_name
     FROM rental_requests r
     JOIN items i ON i.id = r.item_id
     JOIN users ru ON ru.id = r.requester_id
     JOIN users ou ON ou.id = r.owner_id
     WHERE r.dispute_status = "reported"
     ORDER BY r.created_at ASC'
)->fetchAll();

$pageTitle = 'Disputes';
require __DIR__ . '/../includes/header.php';
?>

<div class="page-header">
    <div>
        <h1>Reported disputes</h1>
        <p class="item-meta">Review overdue or unreturned rentals that owners have escalated for admin action.</p>
    </div>
</div>

<div class="form-card" style="max-width:none; margin-bottom:24px; background:linear-gradient(135deg, rgba(239,68,68,0.08), rgba(245,158,11,0.06));">
    <h3 style="margin-bottom:8px;">Resolution tools</h3>
    <p class="item-meta" style="margin-bottom:0;">Resolve a dispute when the issue is settled, or resolve and ban the renter when the situation warrants stronger action.</p>
</div>

<?php if (!$disputes): ?>
    <div class="empty-state"><p>No open disputes right now.</p></div>
<?php else: ?>
    <table class="data-table">
        <thead>
            <tr>
                <th>Item</th>
                <th>Owner</th>
                <th>Renter</th>
                <th>Due date</th>
                <th>Note</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($disputes as $d): ?>
                <tr>
                    <td><?= h($d['item_title']) ?></td>
                    <td><?= h($d['owner_name']) ?></td>
                    <td><?= h($d['requester_name']) ?><br><span class="item-meta"><?= h($d['requester_email']) ?></span></td>
                    <td><?= h($d['end_date']) ?></td>
                    <td><?= h($d['dispute_note'] ?? '') ?></td>
                    <td class="actions-cell">
                        <form method="post">
                            <input type="hidden" name="csrf_token" value="<?= h(csrfToken()) ?>">
                            <input type="hidden" name="request_id" value="<?= (int)$d['id'] ?>">
                            <button type="submit" name="action" value="resolve" class="btn btn-sm btn-secondary">Mark Resolved</button>
                            <?php if (!(bool)$d['requester_banned']): ?>
                                <button type="submit" name="action" value="resolve_and_ban" class="btn btn-sm btn-danger"
                                        onclick="return confirm('Resolve this dispute and ban the renter?');">Resolve &amp; Ban Renter</button>
                            <?php endif; ?>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
<?php endif; ?>

<?php require __DIR__ . '/../includes/footer.php'; ?>
