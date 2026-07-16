<?php
require __DIR__ . '/includes/db.php';
requireLogin();

$userId = (int)$_SESSION['user_id'];
$requestId = (int)($_GET['id'] ?? 0);

$stmt = $pdo->prepare(
    'SELECT r.*, i.title AS item_title
     FROM rental_requests r JOIN items i ON i.id = r.item_id
     WHERE r.id = ? AND r.requester_id = ? LIMIT 1'
);
$stmt->execute([$requestId, $userId]);
$request = $stmt->fetch();

if (!$request) {
    setFlash('error', 'Rental request not found.');
    redirect('owner/requests.php');
}

if ($request['status'] !== 'accepted') {
    setFlash('error', 'This request is not ready for payment yet.');
    redirect('owner/requests.php');
}

if ($request['payment_status'] === 'paid') {
    setFlash('info', 'This rental has already been paid for.');
    redirect('owner/requests.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrfCheck()) {
        setFlash('error', 'Invalid form submission. Please try again.');
        redirect('checkout.php?id=' . $requestId);
    }

    // ------------------------------------------------------------
    // NOTE: This is a DUMMY / simulated payment for demo purposes.
    // No real payment gateway is involved — clicking "Pay Now" just
    // marks the request as paid and records the platform's commission.
    // ------------------------------------------------------------
    $stmt = $pdo->prepare(
        'UPDATE rental_requests SET payment_status = "paid" WHERE id = ? AND requester_id = ? AND status = "accepted"'
    );
    $stmt->execute([$requestId, $userId]);

    setFlash('success', 'Payment confirmed. The owner and admin will be notified to arrange handover.');
    redirect('owner/requests.php');
}

$pageTitle = 'Checkout';
require __DIR__ . '/includes/header.php';
?>

<h1>Checkout</h1>

<div class="form-card" style="max-width:480px;">
    <h3 style="margin-top:0;"><?= h($request['item_title']) ?></h3>
    <p class="item-meta"><?= h($request['start_date']) ?> &rarr; <?= h($request['end_date']) ?></p>

    <table class="data-table" style="margin: 16px 0;">
        <tbody>
            <tr>
                <td>Rental amount</td>
                <td style="text-align:right; font-weight:700;">$<?= number_format((float)$request['rental_amount'], 2) ?></td>
            </tr>
        </tbody>
    </table>

    <div class="flash flash-info" style="font-size:0.85rem;">
        This is a demo checkout — no real payment is processed. Clicking "Pay Now" simply
        marks this rental as paid so the workflow can continue.
    </div>

    <form method="post" style="margin-top:16px;">
        <input type="hidden" name="csrf_token" value="<?= h(csrfToken()) ?>">
        <button type="submit" class="btn btn-primary btn-block">Pay Now (Simulate Payment)</button>
    </form>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
