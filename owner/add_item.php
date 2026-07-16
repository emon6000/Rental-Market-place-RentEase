<?php
require __DIR__ . '/../includes/db.php';
requireLogin();

$errors = [];
$old = [
    'title' => '', 'description' => '', 'category' => '', 'keywords' => '',
    'daily_price' => '', 'discount_percentage' => '', 'damage_cost' => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrfCheck()) {
        $errors[] = 'Invalid form submission. Please try again.';
    }

    foreach ($old as $key => $_) {
        $old[$key] = trim((string)($_POST[$key] ?? ''));
    }

    if ($old['title'] === '') {
        $errors[] = 'Title is required.';
    }
    if ($old['category'] === '') {
        $errors[] = 'Category is required.';
    }
    if (!is_numeric($old['daily_price']) || (float)$old['daily_price'] <= 0) {
        $errors[] = 'Please enter a valid daily price.';
    }
    $discount = $old['discount_percentage'] === '' ? 0 : $old['discount_percentage'];
    if (!is_numeric($discount) || (float)$discount < 0 || (float)$discount > 100) {
        $errors[] = 'Discount must be a number between 0 and 100.';
    }
    $damageCost = $old['damage_cost'] === '' ? 0 : $old['damage_cost'];
    if (!is_numeric($damageCost) || (float)$damageCost < 0) {
        $errors[] = 'Damage cost must be a valid non-negative number.';
    }

    // ------------------------------------------------------------
    // Secure image upload handling (gallery of up to MAX_IMAGES_PER_ITEM)
    // ------------------------------------------------------------
    $uploadedPaths = [];
    if (!empty($_FILES['images'])) {
        $files = normalizeMultiFileUpload($_FILES['images']);

        if (count($files) > MAX_IMAGES_PER_ITEM) {
            $errors[] = 'You can upload a maximum of ' . MAX_IMAGES_PER_ITEM . ' images.';
        } else {
            foreach ($files as $file) {
                $path = handleImageUpload($file, $errors);
                if ($path !== null) {
                    $uploadedPaths[] = $path;
                }
            }
        }
    }

    if (!$errors) {
        $coverImage = $uploadedPaths[0] ?? null;

        $stmt = $pdo->prepare(
            'INSERT INTO items
                (owner_id, title, description, category, keywords, daily_price, discount_percentage, damage_cost, image_path, status, is_verified)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, "available", 0)'
        );
        $stmt->execute([
            $_SESSION['user_id'],
            $old['title'],
            $old['description'],
            $old['category'],
            $old['keywords'],
            (float)$old['daily_price'],
            (float)$discount,
            (float)$damageCost,
            $coverImage,
        ]);

        $newItemId = (int)$pdo->lastInsertId();

        if ($uploadedPaths) {
            $imgStmt = $pdo->prepare(
                'INSERT INTO item_images (item_id, image_path, sort_order) VALUES (?, ?, ?)'
            );
            foreach ($uploadedPaths as $index => $path) {
                $imgStmt->execute([$newItemId, $path, $index]);
            }
        }

        setFlash('success', 'Item listed successfully. It will show as "Verified" once an admin reviews it.');
        redirect('owner/my_items.php');
    }
}

$pageTitle = 'Add New Item';
require __DIR__ . '/../includes/header.php';
?>

<h1>List a new item</h1>

<?php if ($errors): ?>
    <div class="flash flash-error">
        <ul style="margin:0; padding-left: 18px;">
            <?php foreach ($errors as $e): ?>
                <li><?= h($e) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<form method="post" class="form-card" enctype="multipart/form-data" style="max-width:640px;">
    <input type="hidden" name="csrf_token" value="<?= h(csrfToken()) ?>">

    <div class="form-group">
        <label for="title">Title</label>
        <input type="text" id="title" name="title" value="<?= h($old['title']) ?>" required>
    </div>

    <div class="form-group">
        <label for="description">Description</label>
        <textarea id="description" name="description"><?= h($old['description']) ?></textarea>
    </div>

    <div class="form-row">
        <div class="form-group">
            <label for="category">Category</label>
            <input type="text" id="category" name="category" value="<?= h($old['category']) ?>" required placeholder="e.g. Cameras, Tools, Electronics">
        </div>
        <div class="form-group">
            <label for="keywords">Keywords</label>
            <input type="text" id="keywords" name="keywords" value="<?= h($old['keywords']) ?>" placeholder="comma, separated, tags">
        </div>
    </div>

    <div class="form-row">
        <div class="form-group">
            <label for="daily_price">Daily price ($)</label>
            <input type="number" step="0.01" min="0.01" id="daily_price" name="daily_price" value="<?= h($old['daily_price']) ?>" required>
        </div>
        <div class="form-group">
            <label for="discount_percentage">Discount (%)</label>
            <input type="number" step="0.1" min="0" max="100" id="discount_percentage" name="discount_percentage" value="<?= h($old['discount_percentage']) ?>">
        </div>
        <div class="form-group">
            <label for="damage_cost">Damage / deposit cost ($)</label>
            <input type="number" step="0.01" min="0" id="damage_cost" name="damage_cost" value="<?= h($old['damage_cost']) ?>">
        </div>
    </div>

    <div class="form-group">
        <label for="images">Product images</label>
        <input type="file" id="images" name="images[]" accept=".jpg,.jpeg,.png,.webp" multiple>
        <div class="form-hint">JPG, PNG, or WEBP, max 5 MB each, up to <?= MAX_IMAGES_PER_ITEM ?> images. The first image becomes the cover photo.</div>
    </div>

    <button type="submit" class="btn btn-primary btn-block">List item</button>
</form>

<?php require __DIR__ . '/../includes/footer.php'; ?>
