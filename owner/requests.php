<?php
require __DIR__ . '/../includes/db.php';
requireLogin();

$userId = (int)$_SESSION['user_id'];
$today = date('Y-m-d');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrfCheck()) {
        setFlash('error', 'Invalid form submission. Please try again.');
        redirect('owner/requests.php');
    }

    $requestId = (int)($_POST['request_id'] ?? 0);
    $action    = (string)($_POST['action'] ?? '');

    if ($action === 'accept' || $action === 'reject') {
        $newStatus = $action === 'accept' ? 'accepted' : 'rejected';
        // Ownership enforced directly in the WHERE clause. Note: accepting no
        // longer flips the item to "rented" here — that only happens once
        // payment is made AND an admin confirms the handover.
        $stmt = $pdo->prepare(
            'UPDATE rental_requests SET status = ? WHERE id = ? AND owner_id = ? AND status = "pending"'
        );
        $stmt->execute([$newStatus, $requestId, $userId]);
        setFlash($stmt->rowCount() > 0 ? 'success' : 'error', $stmt->rowCount() > 0 ? 'Request updated.' : 'Could not update that request.');
    } elseif ($action === 'complete') {
        // Only allow marking complete once handover was actually confirmed by an admin.
        $stmt = $pdo->prepare(
            'UPDATE rental_requests SET status = "completed"
             WHERE id = ? AND owner_id = ? AND handover_confirmed = 1'
        );
        $stmt->execute([$requestId, $userId]);
        if ($stmt->rowCount() > 0) {
            $itemStmt = $pdo->prepare(
                'UPDATE items SET status = "available"
                 WHERE id = (SELECT item_id FROM rental_requests WHERE id = ?) AND owner_id = ?'
            );
            $itemStmt->execute([$requestId, $userId]);
            setFlash('success', 'Rental marked as completed. Item is available again.');
        } else {
            setFlash('error', 'Could not update that request.');
        }
    } elseif ($action === 'report_not_returned') {
        $note = trim((string)($_POST['dispute_note'] ?? ''));
        $stmt = $pdo->prepare(
            'UPDATE rental_requests SET dispute_status = "reported", dispute_note = ?
             WHERE id = ? AND owner_id = ? AND handover_confirmed = 1 AND dispute_status = "none"'
        );
        $stmt->execute([$note ?: null, $requestId, $userId]);
        setFlash(
            $stmt->rowCount() > 0 ? 'success' : 'error',
            $stmt->rowCount() > 0 ? 'Reported to admin for review.' : 'Could not report this rental.'
        );
    } else {
        setFlash('error', 'Invalid action.');
    }

    redirect('owner/requests.php');
}

// Requests where the current user is the OWNER (incoming requests to act on)
$incomingCountStmt = $pdo->prepare('SELECT COUNT(*) FROM rental_requests WHERE owner_id = ?');
$incomingCountStmt->execute([$userId]);
$incomingPagination = paginationParams((int)$incomingCountStmt->fetchColumn(), 10, 'incoming_page');

$incomingStmt = $pdo->prepare(
    'SELECT r.*, i.title AS item_title, u.name AS requester_name, u.phone AS requester_phone
     FROM rental_requests r
     JOIN items i ON i.id = r.item_id
     JOIN users u ON u.id = r.requester_id
     WHERE r.owner_id = ?
     ORDER BY r.created_at DESC
     LIMIT ' . $incomingPagination['perPage'] . ' OFFSET ' . $incomingPagination['offset']
);
$incomingStmt->execute([$userId]);
$incoming = $incomingStmt->fetchAll();

// Requests the current user has SENT as a borrower
$sentCountStmt = $pdo->prepare('SELECT COUNT(*) FROM rental_requests WHERE requester_id = ?');
$sentCountStmt->execute([$userId]);
$sentPagination = paginationParams((int)$sentCountStmt->fetchColumn(), 10, 'sent_page');

$sentStmt = $pdo->prepare(
    'SELECT r.*, i.title AS item_title, u.name AS owner_name
     FROM rental_requests r
     JOIN items i ON i.id = r.item_id
     JOIN users u ON u.id = r.owner_id
     WHERE r.requester_id = ?
     ORDER BY r.created_at DESC
     LIMIT ' . $sentPagination['perPage'] . ' OFFSET ' . $sentPagination['offset']
);
$sentStmt->execute([$userId]);
$sent = $sentStmt->fetchAll();

$pageTitle = 'Rental Requests';
require __DIR__ . '/../includes/header.php';
?>

<h1>Incoming requests</h1>

<?php if (!$incoming): ?>
    <div class="empty-state"><p>No one has requested your items yet.</p></div>
<?php else: ?>
    <table class="data-table" style="margin-bottom:40px;">
        <thead>
            <tr>
                <th>Item</th>
                <th>Requester</th>
                <th>Dates</th>
                <th>Amount</th>
                <th>Status</th>
                <th>Payment</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($incoming as $r): ?>
                <?php
                    $isOverdue = $r['status'] === 'accepted' && (bool)($r['handover_confirmed'] ?? 0) && $r['end_date'] < $today;
                ?>
                <tr>
                    <td><?= h($r['item_title']) ?></td>
                    <td><?= h($r['requester_name']) ?><?= $r['requester_phone'] ? ' · ' . h($r['requester_phone']) : '' ?></td>
                    <td><?= h($r['start_date']) ?> &rarr; <?= h($r['end_date']) ?></td>
                    <td>$<?= number_format((float)$r['rental_amount'], 2) ?></td>
                    <td>
                        <span class="status-pill status-<?= h($r['status']) ?>"><?= h($r['status']) ?></span>
                        <?php if ($isOverdue && $r['dispute_status'] === 'none'): ?>
                            <br><span class="status-pill status-rejected">Overdue</span>
                        <?php elseif ($r['dispute_status'] === 'reported'): ?>
                            <br><span class="status-pill status-rejected">Disputed</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <?php if (($r['payment_status'] ?? 'unpaid') === 'paid'): ?>
                            <span class="status-pill status-available">Paid</span>
                        <?php else: ?>
                            <span class="status-pill status-pending">Unpaid</span>
                        <?php endif; ?>
                        <?php if ((bool)($r['handover_confirmed'] ?? 0)): ?>
                            <br><span class="item-meta">Handover confirmed</span>
                        <?php endif; ?>
                    </td>
                    <td class="actions-cell">
                        <?php if ($r['status'] === 'pending'): ?>
                            <form method="post">
                                <input type="hidden" name="csrf_token" value="<?= h(csrfToken()) ?>">
                                <input type="hidden" name="request_id" value="<?= (int)$r['id'] ?>">
                                <button type="submit" name="action" value="accept" class="btn btn-sm btn-primary">Accept</button>
                                <button type="submit" name="action" value="reject" class="btn btn-sm btn-secondary">Reject</button>
                            </form>
                        <?php elseif ($r['status'] === 'accepted' && (bool)($r['handover_confirmed'] ?? 0) && ($r['dispute_status'] ?? 'none') === 'none'): ?>
                            <form method="post" style="margin-bottom:6px;">
                                <input type="hidden" name="csrf_token" value="<?= h(csrfToken()) ?>">
                                <input type="hidden" name="request_id" value="<?= (int)$r['id'] ?>">
                                <button type="submit" name="action" value="complete" class="btn btn-sm btn-secondary">Mark Returned</button>
                            </form>
                            <?php if ($isOverdue): ?>
                                <form method="post" onsubmit="return confirm('Report this item as not returned? This will be sent to admin.');">
                                    <input type="hidden" name="csrf_token" value="<?= h(csrfToken()) ?>">
                                    <input type="hidden" name="request_id" value="<?= (int)$r['id'] ?>">
                                    <input type="hidden" name="dispute_note" value="Item not returned by due date.">
                                    <button type="submit" name="action" value="report_not_returned" class="btn btn-sm btn-danger">Report Not Returned</button>
                                </form>
                            <?php endif; ?>
                        <?php elseif ($r['status'] === 'accepted' && !(bool)($r['handover_confirmed'] ?? 0)): ?>
                            <span class="item-meta"><?= ($r['payment_status'] ?? 'unpaid') === 'paid' ? 'Awaiting admin handover confirmation' : 'Awaiting renter payment' ?></span>
                        <?php elseif (($r['dispute_status'] ?? 'none') === 'reported'): ?>
                            <span class="item-meta">Reported — awaiting admin review</span>
                        <?php else: ?>
                            —
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    <?php renderPagination($incomingPagination, 'incoming_page'); ?>
<?php endif; ?>

<h1>My sent requests</h1>
<?php if (!$sent): ?>
    <div class="empty-state"><p>You haven't requested anything yet.</p></div>
<?php else: ?>
    <table class="data-table">
        <thead>
            <tr>
                <th>Item</th>
                <th>Owner</th>
                <th>Dates</th>
                <th>Amount</th>
                <th>Status</th>
                <th>Payment</th>
                <th>Action</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($sent as $r): ?>
                <tr>
                    <td><a href="<?= BASE_URL ?>/item.php?id=<?= (int)$r['item_id'] ?>"><?= h($r['item_title']) ?></a></td>
                    <td><?= h($r['owner_name']) ?></td>
                    <td><?= h($r['start_date']) ?> &rarr; <?= h($r['end_date']) ?></td>
                    <td>$<?= number_format((float)$r['rental_amount'], 2) ?></td>
                    <td>
                        <span class="status-pill status-<?= h($r['status']) ?>"><?= h($r['status']) ?></span>
                        <?php if (($r['dispute_status'] ?? 'none') === 'reported'): ?>
                            <br><span class="status-pill status-rejected">Disputed</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <?php if (($r['payment_status'] ?? 'unpaid') === 'paid'): ?>
                            <span class="status-pill status-available">Paid</span>
                        <?php else: ?>
                            <span class="status-pill status-pending">Unpaid</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <?php if ($r['status'] === 'accepted' && ($r['payment_status'] ?? 'unpaid') === 'unpaid'): ?>
                            <a href="<?= BASE_URL ?>/checkout.php?id=<?= (int)$r['id'] ?>" class="btn btn-sm btn-primary">Pay Now</a>
                        <?php elseif ($r['status'] === 'accepted' && !(bool)$r['handover_confirmed']): ?>
                            <span class="item-meta">Awaiting handover</span>
                        <?php else: ?>
                            —
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    <?php renderPagination($sentPagination, 'sent_page'); ?>
<?php endif; ?>

<?php require __DIR__ . '/../includes/footer.php'; ?>
