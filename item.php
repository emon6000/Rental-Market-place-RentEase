<?php
require __DIR__ . '/includes/db.php';

$itemId = (int)($_GET['id'] ?? 0);
if ($itemId <= 0) {
    redirect('index.php');
}

$stmt = $pdo->prepare(
    'SELECT i.*, u.name AS owner_name, u.phone AS owner_phone, u.address AS owner_address
     FROM items i JOIN users u ON u.id = i.owner_id
     WHERE i.id = ? AND i.is_removed = 0 LIMIT 1'
);
$stmt->execute([$itemId]);
$item = $stmt->fetch();

if (!$item) {
    setFlash('error', 'That item could not be found.');
    redirect('index.php');
}

// Average rating
$ratingStmt = $pdo->prepare('SELECT AVG(rating) AS avg_rating, COUNT(*) AS total FROM reviews WHERE item_id = ?');
$ratingStmt->execute([$itemId]);
$ratingRow = $ratingStmt->fetch();

$reviewsStmt = $pdo->prepare(
    'SELECT r.*, u.name AS reviewer_name FROM reviews r JOIN users u ON u.id = r.reviewer_id
     WHERE r.item_id = ? ORDER BY r.created_at DESC LIMIT 10'
);
$reviewsStmt->execute([$itemId]);
$reviews = $reviewsStmt->fetchAll();

$galleryStmt = $pdo->prepare('SELECT * FROM item_images WHERE item_id = ? ORDER BY sort_order ASC');
$galleryStmt->execute([$itemId]);
$gallery = $galleryStmt->fetchAll();

$price = discountedPrice((float)$item['daily_price'], (float)$item['discount_percentage']);
$hasDiscount = (float)$item['discount_percentage'] > 0;
// Can the current user leave a review? Only if they have at least one
// COMPLETED rental of this specific item, and haven't already reviewed it.
$canReview = false;
if (isLoggedIn()) {
    $completedStmt = $pdo->prepare(
        'SELECT COUNT(*) FROM rental_requests
         WHERE item_id = ? AND requester_id = ? AND status = "completed"'
    );
    $completedStmt->execute([$itemId, $_SESSION['user_id']]);
    $hasCompletedRental = (int)$completedStmt->fetchColumn() > 0;

    $alreadyReviewedStmt = $pdo->prepare(
        'SELECT COUNT(*) FROM reviews WHERE item_id = ? AND reviewer_id = ?'
    );
    $alreadyReviewedStmt->execute([$itemId, $_SESSION['user_id']]);
    $alreadyReviewed = (int)$alreadyReviewedStmt->fetchColumn() > 0;

    $canReview = $hasCompletedRental && !$alreadyReviewed;
}

$pageTitle = $item['title'];
require __DIR__ . '/includes/header.php';
?>

<div class="item-detail">
    <div>
        <?php if ($gallery): ?>
            <img id="gallery-main" src="<?= h(UPLOAD_URL . basename($gallery[0]['image_path'])) ?>" alt="<?= h($item['title']) ?>" class="gallery-main">
            <?php if (count($gallery) > 1): ?>
                <div class="gallery-thumbs">
                    <?php foreach ($gallery as $i => $g): ?>
                        <img
                            src="<?= h(UPLOAD_URL . basename($g['image_path'])) ?>"
                            alt="<?= h($item['title']) ?> photo <?= $i + 1 ?>"
                            class="<?= $i === 0 ? 'active' : '' ?>"
                            onclick="document.getElementById('gallery-main').src = this.src;
                                     document.querySelectorAll('.gallery-thumbs img').forEach(el => el.classList.remove('active'));
                                     this.classList.add('active');"
                        >
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        <?php else: ?>
            <img src="<?= BASE_URL ?>/assets/placeholder.png" alt="<?= h($item['title']) ?>" class="gallery-main">
        <?php endif; ?>
    </div>
    <div>
        <?php if ((bool)$item['is_verified']): ?>
            <span class="verified-badge">&#9733; Verified</span>
        <?php endif; ?>
        <p class="item-meta"><?= h($item['category']) ?> &middot; Listed by <?= h($item['owner_name']) ?></p>
        <h1><?= h($item['title']) ?></h1>

        <div class="price-row" style="margin-bottom:16px;">
            <span class="price-current" style="font-size:1.4rem;">$<?= number_format($price, 2) ?>/day</span>
            <?php if ($hasDiscount): ?>
                <span class="price-old">$<?= number_format((float)$item['daily_price'], 2) ?></span>
                <span class="verified-badge" style="background:var(--color-gold-tint); color:#8A6A12; border-color:var(--color-gold);">
                    <?= h(rtrim(rtrim(number_format((float)$item['discount_percentage'], 1), '0'), '.')) ?>% off
                </span>
            <?php endif; ?>
        </div>

        <p><?= nl2br(h($item['description'])) ?></p>

        <p class="item-meta">Estimated damage / security cost: $<?= number_format((float)$item['damage_cost'], 2) ?></p>

        <?php if ($ratingRow['total'] > 0): ?>
            <p class="item-meta">&#9733; <?= number_format((float)$ratingRow['avg_rating'], 1) ?> average (<?= (int)$ratingRow['total'] ?> reviews)</p>
        <?php endif; ?>

        <hr style="border:none; border-top:1px solid var(--color-border); margin: 20px 0;">

        <?php if (!isLoggedIn()): ?>
            <a href="<?= BASE_URL ?>/login.php?next=item.php?id=<?= (int)$item['id'] ?>" class="btn btn-primary">Log in to Request Rental</a>
        <?php elseif ($_SESSION['user_id'] === (int)$item['owner_id']): ?>
            <p class="item-meta">This is your own listing.</p>
        <?php elseif ($item['status'] !== 'available'): ?>
            <p class="item-meta">This item is currently not available for rent.</p>
        <?php else: ?>
            <h3>Request to rent</h3>
            <form method="post" action="<?= BASE_URL ?>/request.php">
                <input type="hidden" name="csrf_token" value="<?= h(csrfToken()) ?>">
                <input type="hidden" name="item_id" value="<?= (int)$item['id'] ?>">

                <div class="form-row">
                    <div class="form-group">
                        <label for="start_date">Start date</label>
                        <input type="date" id="start_date" name="start_date" required min="<?= date('Y-m-d') ?>">
                    </div>
                    <div class="form-group">
                        <label for="end_date">End date</label>
                        <input type="date" id="end_date" name="end_date" required min="<?= date('Y-m-d') ?>">
                    </div>
                </div>

                <button type="submit" class="btn btn-primary">Request to Rent</button>
            </form>
        <?php endif; ?>
    </div>
</div>

<h3 style="margin-top:40px;">Reviews</h3>

<?php if ($canReview): ?>
    <div class="form-card" style="max-width:560px; margin-bottom:24px;">
        <h3 style="margin-top:0;">Rate this item</h3>
        <p class="item-meta">You completed a rental of this item — let others know how it went.</p>
        <form method="post" action="<?= BASE_URL ?>/review.php">
            <input type="hidden" name="csrf_token" value="<?= h(csrfToken()) ?>">
            <input type="hidden" name="item_id" value="<?= (int)$item['id'] ?>">

            <div class="form-group">
                <label for="rating">Rating</label>
                <select id="rating" name="rating" required>
                    <option value="">Select a rating</option>
                    <option value="5">&#9733;&#9733;&#9733;&#9733;&#9733; — Excellent</option>
                    <option value="4">&#9733;&#9733;&#9733;&#9733; — Good</option>
                    <option value="3">&#9733;&#9733;&#9733; — Average</option>
                    <option value="2">&#9733;&#9733; — Poor</option>
                    <option value="1">&#9733; — Bad</option>
                </select>
            </div>

            <div class="form-group">
                <label for="comment">Comment</label>
                <textarea id="comment" name="comment" placeholder="How was the item and the rental experience?"></textarea>
            </div>

            <button type="submit" class="btn btn-primary">Submit review</button>
        </form>
    </div>
<?php elseif (isLoggedIn() && $alreadyReviewed): ?>
    <p class="item-meta">You've already reviewed this item. Thanks for the feedback!</p>
<?php endif; ?>

<?php if (!$reviews): ?>
    <p class="item-meta">No reviews yet for this item.</p>
<?php else: ?>
    <?php foreach ($reviews as $r): ?>
        <div class="form-card" style="margin-bottom:12px; max-width:none;">
            <strong><?= h($r['reviewer_name']) ?></strong> &middot; <?= str_repeat('&#9733;', (int)$r['rating']) ?>
            <p style="margin:6px 0 0;"><?= nl2br(h($r['comment'])) ?></p>
        </div>
    <?php endforeach; ?>
<?php endif; ?>

<?php require __DIR__ . '/includes/footer.php'; ?>
