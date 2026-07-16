<?php
require __DIR__ . '/../includes/db.php';
requireAdmin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrfCheck()) {
        setFlash('error', 'Invalid form submission. Please try again.');
        redirect('admin/handovers.php');
    }

    $requestId = (int)($_POST['request_id'] ?? 0);

    // Only confirm handover for requests that are accepted + already paid.
    $stmt = $pdo->prepare(
        'UPDATE rental_requests
         SET handover_confirmed = 1
         WHERE id = ? AND status = "accepted" AND payment_status = "paid" AND handover_confirmed = 0'
    );
    $stmt->execute([$requestId]);

    if ($stmt->rowCount() > 0) {
        // Now that payment + handover are both confirmed, the item is
        // actually out with the renter — reflect that in its status.
        $itemStmt = $pdo->prepare(
            'UPDATE items SET status = "rented"
             WHERE id = (SELECT item_id FROM rental_requests WHERE id = ?)'
        );
        $itemStmt->execute([$requestId]);

        setFlash('success', 'Handover confirmed. The platform commission for this rental is now recorded.');
    } else {
        setFlash('error', 'Could not confirm that request (it may already be confirmed, or payment is still pending).');
    }

    redirect('admin/handovers.php');
}

// Requests that are accepted + paid, but not yet handover-confirmed.
$pending = $pdo->query(
    'SELECT r.*, i.title AS item_title,
            ru.name AS requester_name, ru.email AS requester_email,
            ou.name AS owner_name, ou.email AS owner_email
     FROM rental_requests r
     JOIN items i ON i.id = r.item_id
     JOIN users ru ON ru.id = r.requester_id
     JOIN users ou ON ou.id = r.owner_id
     WHERE r.status = "accepted" AND r.payment_status = "paid" AND r.handover_confirmed = 0
     ORDER BY r.created_at ASC'
)->fetchAll();

$pageTitle = 'Confirm Handovers';
require __DIR__ . '/../includes/header.php';
?>

<div class="page-header">
    <div>
        <h1>Confirm handover &amp; payment</h1>
        <p class="item-meta">Review each paid rental, verify the handover, and confirm the commission before the item is marked as rented.</p>
    </div>
</div>

<div class="form-card" style="max-width:none; margin-bottom:24px; background:linear-gradient(135deg, rgba(16,185,129,0.06), rgba(59,130,246,0.05));">
    <h3 style="margin-bottom:8px;">What happens here</h3>
    <p class="item-meta" style="margin-bottom:0;">Once the item is physically handed over and the payment is genuine, confirm it here. The platform commission is recorded and the item becomes rented.</p>
</div>

<?php if (!$pending): ?>
    <div class="empty-state"><p>Nothing waiting on handover confirmation right now.</p></div>
<?php else: ?>
    <table class="data-table">
        <thead>
            <tr>
                <th>Item</th>
                <th>Renter</th>
                <th>Owner</th>
                <th>Dates</th>
                <th>Rental amount</th>
                <th>Commission (<?= h(rtrim(rtrim(number_format(COMMISSION_PERCENT, 2), '0'), '.')) ?>%)</th>
                <th>Action</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($pending as $r): ?>
                <tr>
                    <td><?= h($r['item_title']) ?></td>
                    <td><?= h($r['requester_name']) ?><br><span class="item-meta"><?= h($r['requester_email']) ?></span></td>
                    <td><?= h($r['owner_name']) ?><br><span class="item-meta"><?= h($r['owner_email']) ?></span></td>
                    <td><?= h($r['start_date']) ?> &rarr; <?= h($r['end_date']) ?></td>
                    <td>$<?= number_format((float)$r['rental_amount'], 2) ?></td>
                    <td>$<?= number_format((float)$r['commission_amount'], 2) ?></td>
                    <td>
                        <form method="post" onsubmit="return confirm('Confirm that the item was handed over and payment is genuine?');">
                            <input type="hidden" name="csrf_token" value="<?= h(csrfToken()) ?>">
                            <input type="hidden" name="request_id" value="<?= (int)$r['id'] ?>">
                            <button type="submit" class="btn btn-sm btn-primary">Confirm</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
<?php endif; ?>

<?php require __DIR__ . '/../includes/footer.php'; ?>
