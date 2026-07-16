<?php
require __DIR__ . '/includes/db.php';

$q        = trim((string)($_GET['q'] ?? ''));
$category = trim((string)($_GET['category'] ?? ''));
$sort     = trim((string)($_GET['sort'] ?? ''));

$sql = 'SELECT i.*, u.name AS owner_name
        FROM items i
        JOIN users u ON u.id = i.owner_id
        WHERE i.status = "available" AND i.is_removed = 0';
$params = [];

if ($q !== '') {
    $sql .= ' AND (i.title LIKE ? OR i.keywords LIKE ?)';
    $like = '%' . $q . '%';
    $params[] = $like;
    $params[] = $like;
}

if ($category !== '') {
    $sql .= ' AND i.category = ?';
    $params[] = $category;
}

switch ($sort) {
    case 'price_asc':
        $orderClause = ' ORDER BY i.daily_price ASC';
        break;
    case 'price_desc':
        $orderClause = ' ORDER BY i.daily_price DESC';
        break;
    default:
        $orderClause = ' ORDER BY i.created_at DESC';
}

// Count total matches first (same WHERE, no JOIN needed for the count is fine to keep simple)
$countStmt = $pdo->prepare(str_replace('SELECT i.*, u.name AS owner_name', 'SELECT COUNT(*) AS total', $sql));
$countStmt->execute($params);
$totalItems = (int)$countStmt->fetch()['total'];

$pagination = paginationParams($totalItems, 12);

$sql .= $orderClause . ' LIMIT ' . $pagination['perPage'] . ' OFFSET ' . $pagination['offset'];

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$items = $stmt->fetchAll();

// Categories for the filter dropdown
$categories = $pdo->query(
    'SELECT DISTINCT category FROM items WHERE status = "available" AND is_removed = 0 ORDER BY category'
)->fetchAll(PDO::FETCH_COLUMN);

$pageTitle = 'Marketplace';
require __DIR__ . '/includes/header.php';
?>

<div class="page-header">
    <h1>Browse rentals</h1>
</div>

<form method="get" class="filter-bar">
    <input type="hidden" name="q" value="<?= h($q) ?>">

    <select name="category" onchange="this.form.submit()">
        <option value="">All categories</option>
        <?php foreach ($categories as $c): ?>
            <option value="<?= h($c) ?>" <?= $category === $c ? 'selected' : '' ?>><?= h($c) ?></option>
        <?php endforeach; ?>
    </select>

    <select name="sort" onchange="this.form.submit()">
        <option value="">Sort: Newest</option>
        <option value="price_asc" <?= $sort === 'price_asc' ? 'selected' : '' ?>>Price: Low to High</option>
        <option value="price_desc" <?= $sort === 'price_desc' ? 'selected' : '' ?>>Price: High to Low</option>
    </select>
</form>

<?php if (!$items): ?>
    <div class="empty-state">
        <h3>No items found</h3>
        <p>Try a different search term or category.</p>
    </div>
<?php else: ?>
    <div class="product-grid">
        <?php foreach ($items as $item): ?>
            <?php
                $price = discountedPrice((float)$item['daily_price'], (float)$item['discount_percentage']);
                $hasDiscount = (float)$item['discount_percentage'] > 0;
                $img = $item['image_path'] ? UPLOAD_URL . basename($item['image_path']) : BASE_URL . '/assets/placeholder.png';
            ?>
            <a href="<?= BASE_URL ?>/item.php?id=<?= (int)$item['id'] ?>" class="product-card">
                <img src="<?= h($img) ?>" alt="<?= h($item['title']) ?>" class="thumb">
                <div class="body">
                    <?php if ((bool)$item['is_verified']): ?>
                        <span class="verified-badge">&#9733; Verified</span>
                    <?php endif; ?>
                    <p class="category"><?= h($item['category']) ?></p>
                    <h3 class="title"><?= h($item['title']) ?></h3>
                    <div class="price-row">
                        <span class="price-current">$<?= number_format($price, 2) ?>/day</span>
                        <?php if ($hasDiscount): ?>
                            <span class="price-old">$<?= number_format((float)$item['daily_price'], 2) ?></span>
                        <?php endif; ?>
                    </div>
                </div>
            </a>
        <?php endforeach; ?>
    </div>

    <?php renderPagination($pagination); ?>
<?php endif; ?>

<?php require __DIR__ . '/includes/footer.php'; ?>
