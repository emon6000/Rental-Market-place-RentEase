<?php
require __DIR__ . '/../includes/db.php';
requireAdmin();

$counts = $pdo->query(
    'SELECT
        (SELECT COUNT(*) FROM users WHERE role = "user") AS total_users,
        (SELECT COUNT(*) FROM users WHERE is_banned = 1) AS banned_users,
        (SELECT COUNT(*) FROM items WHERE is_removed = 0) AS total_items,
        (SELECT COUNT(*) FROM items WHERE is_verified = 0 AND is_removed = 0) AS pending_review,
        (SELECT COUNT(*) FROM rental_requests WHERE status = "pending") AS pending_requests,
        (SELECT COUNT(*) FROM rental_requests WHERE status = "accepted" AND payment_status = "paid" AND handover_confirmed = 0) AS pending_handovers,
        (SELECT COUNT(*) FROM rental_requests WHERE dispute_status = "reported") AS open_disputes,
        (SELECT COALESCE(SUM(commission_amount), 0) FROM rental_requests WHERE payment_status = "paid") AS total_commission'
)->fetch();

$pageTitle = 'Admin Dashboard';
require __DIR__ . '/../includes/header.php';
?>

<h1>Admin dashboard</h1>

<div class="product-grid" style="grid-template-columns: repeat(auto-fill, minmax(200px,1fr)); margin-bottom: 32px;">
    <div class="form-card" style="max-width:none;">
        <p class="item-meta">Total users</p>
        <h2 style="margin:0;"><?= (int)$counts['total_users'] ?></h2>
    </div>
    <div class="form-card" style="max-width:none;">
        <p class="item-meta">Banned users</p>
        <h2 style="margin:0;"><?= (int)$counts['banned_users'] ?></h2>
    </div>
    <div class="form-card" style="max-width:none;">
        <p class="item-meta">Total listings</p>
        <h2 style="margin:0;"><?= (int)$counts['total_items'] ?></h2>
    </div>
    <div class="form-card" style="max-width:none;">
        <p class="item-meta">Pending verification</p>
        <h2 style="margin:0;"><?= (int)$counts['pending_review'] ?></h2>
    </div>
    <div class="form-card" style="max-width:none;">
        <p class="item-meta">Pending rental requests</p>
        <h2 style="margin:0;"><?= (int)$counts['pending_requests'] ?></h2>
    </div>
    <div class="form-card" style="max-width:none;">
        <p class="item-meta">Awaiting handover confirmation</p>
        <h2 style="margin:0;"><?= (int)$counts['pending_handovers'] ?></h2>
    </div>
    <div class="form-card" style="max-width:none;">
        <p class="item-meta">Open disputes</p>
        <h2 style="margin:0;"><?= (int)$counts['open_disputes'] ?></h2>
    </div>
    <div class="form-card" style="max-width:none; border-color: var(--color-gold);">
        <p class="item-meta">Total commission earned</p>
        <h2 style="margin:0; color: var(--color-emerald-dark);">$<?= number_format((float)$counts['total_commission'], 2) ?></h2>
    </div>
</div>

<div class="nav-links" style="gap: 20px; font-size: 1rem;">
    <a href="<?= BASE_URL ?>/admin/review_items.php" class="btn btn-secondary">Review &amp; Verify Items</a>
    <a href="<?= BASE_URL ?>/admin/manage_users.php" class="btn btn-secondary">Manage Users</a>
    <a href="<?= BASE_URL ?>/admin/handovers.php" class="btn btn-secondary">Confirm Handovers</a>
    <a href="<?= BASE_URL ?>/admin/disputes.php" class="btn btn-secondary">Review Disputes</a>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
