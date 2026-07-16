<?php
require __DIR__ . '/../includes/db.php';
requireLogin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrfCheck()) {
    redirect('owner/my_items.php');
}

$itemId = (int)($_POST['item_id'] ?? 0);
$status = (string)($_POST['status'] ?? '');
$userId = (int)$_SESSION['user_id'];

$allowed = ['available', 'rented', 'unavailable'];
if (!in_array($status, $allowed, true)) {
    setFlash('error', 'Invalid status.');
    redirect('owner/my_items.php');
}

// Ownership check baked directly into the WHERE clause — a user
// can only ever update their own listings.
$stmt = $pdo->prepare('UPDATE items SET status = ? WHERE id = ? AND owner_id = ? AND is_removed = 0');
$stmt->execute([$status, $itemId, $userId]);

if ($stmt->rowCount() > 0) {
    setFlash('success', 'Item status updated.');
} else {
    setFlash('error', 'Could not update that item.');
}

redirect('owner/my_items.php');
