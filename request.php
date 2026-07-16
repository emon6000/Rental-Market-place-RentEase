<?php
require __DIR__ . '/includes/db.php';
requireLogin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('index.php');
}

if (!csrfCheck()) {
    setFlash('error', 'Invalid form submission. Please try again.');
    redirect('index.php');
}

$itemId    = (int)($_POST['item_id'] ?? 0);
$startDate = (string)($_POST['start_date'] ?? '');
$endDate   = (string)($_POST['end_date'] ?? '');
$userId    = (int)$_SESSION['user_id'];

$stmt = $pdo->prepare('SELECT * FROM items WHERE id = ? AND is_removed = 0 LIMIT 1');
$stmt->execute([$itemId]);
$item = $stmt->fetch();

if (!$item) {
    setFlash('error', 'Item not found.');
    redirect('index.php');
}

if ((int)$item['owner_id'] === $userId) {
    setFlash('error', 'You cannot request to rent your own item.');
    redirect('item.php?id=' . $itemId);
}

if ($item['status'] !== 'available') {
    setFlash('error', 'This item is no longer available.');
    redirect('item.php?id=' . $itemId);
}

$startTs = strtotime($startDate);
$endTs   = strtotime($endDate);
$today   = strtotime(date('Y-m-d'));

if (!$startTs || !$endTs || $startTs < $today || $endTs < $startTs) {
    setFlash('error', 'Please choose a valid date range.');
    redirect('item.php?id=' . $itemId);
}

$days = rentalDayCount($startDate, $endDate);
$dailyPrice = discountedPrice((float)$item['daily_price'], (float)$item['discount_percentage']);
$rentalAmount = round($dailyPrice * $days, 2);
$commissionAmount = round($rentalAmount * (COMMISSION_PERCENT / 100), 2);

$insert = $pdo->prepare(
    'INSERT INTO rental_requests (item_id, requester_id, owner_id, start_date, end_date, status, rental_amount, commission_amount)
     VALUES (?, ?, ?, ?, ?, "pending", ?, ?)'
);
$insert->execute([$itemId, $userId, $item['owner_id'], $startDate, $endDate, $rentalAmount, $commissionAmount]);

setFlash('success', 'Your rental request has been sent to the owner.');
redirect('item.php?id=' . $itemId);
