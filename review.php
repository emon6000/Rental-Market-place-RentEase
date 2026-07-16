<?php
require __DIR__ . '/includes/db.php';

if (!isLoggedIn()) {
    redirect('login.php');
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('index.php');
}

if (!csrfCheck()) {
    setFlash('error', 'Invalid form submission. Please try again.');
    redirect('index.php');
}

$itemId  = (int)($_POST['item_id'] ?? 0);
$rating  = (int)($_POST['rating'] ?? 0);
$comment = trim((string)($_POST['comment'] ?? ''));
$userId  = (int)$_SESSION['user_id'];

if ($itemId <= 0) {
    redirect('index.php');
}

if ($rating < 1 || $rating > 5) {
    setFlash('error', 'Please choose a rating between 1 and 5 stars.');
    redirect('item.php?id=' . $itemId);
}

// --- Eligibility, re-checked server-side (never trust the form alone) ---

// 1. The reviewer must have at least one COMPLETED rental of this item.
$completedStmt = $pdo->prepare(
    'SELECT COUNT(*) FROM rental_requests
     WHERE item_id = ? AND requester_id = ? AND status = "completed"'
);
$completedStmt->execute([$itemId, $userId]);
$hasCompletedRental = (int)$completedStmt->fetchColumn() > 0;

if (!$hasCompletedRental) {
    setFlash('error', 'You can only review items you have actually rented and completed.');
    redirect('item.php?id=' . $itemId);
}

// 2. One review per user per item.
$existingStmt = $pdo->prepare('SELECT COUNT(*) FROM reviews WHERE item_id = ? AND reviewer_id = ?');
$existingStmt->execute([$itemId, $userId]);
if ((int)$existingStmt->fetchColumn() > 0) {
    setFlash('error', 'You have already reviewed this item.');
    redirect('item.php?id=' . $itemId);
}

$insert = $pdo->prepare(
    'INSERT INTO reviews (item_id, reviewer_id, rating, comment) VALUES (?, ?, ?, ?)'
);
$insert->execute([$itemId, $userId, $rating, $comment ?: null]);

setFlash('success', 'Thanks — your review has been posted.');
redirect('item.php?id=' . $itemId);
