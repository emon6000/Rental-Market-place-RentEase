<?php
require __DIR__ . '/../includes/db.php';
requireLogin();

$userId = (int)$_SESSION['user_id'];
$itemId = (int)($_GET['id'] ?? 0);

$stmt = $pdo->prepare('SELECT * FROM items WHERE id = ? AND owner_id = ? AND is_removed = 0 LIMIT 1');
$stmt->execute([$itemId, $userId]);
$item = $stmt->fetch();

if (!$item) {
    setFlash('error', 'That listing could not be found, or you do not own it.');
    redirect('owner/my_items.php');
}

$errors = [];
$old = [
    'title'               => $item['title'],
    'description'         => $item['description'],
    'category'            => $item['category'],
    'keywords'            => $item['keywords'],
    'daily_price'         => $item['daily_price'],
    'discount_percentage' => $item['discount_percentage'],
    'damage_cost'         => $item['damage_cost'],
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

    // --- Handle removal of existing gallery images ---
    $removeIds = array_map('intval', $_POST['remove_images'] ?? []);

    // --- Handle newly added images ---
    $newPaths = [];
    if (!empty($_FILES['images'])) {
        $files = normalizeMultiFileUpload($_FILES['images']);

        $existingCountStmt = $pdo->prepare('SELECT COUNT(*) FROM item_images WHERE item_id = ?');
        $existingCountStmt->execute([$itemId]);
        $existingCount = (int)$existingCountStmt->fetchColumn() - count($removeIds);

        if ($existingCount + count($files) > MAX_IMAGES_PER_ITEM) {
            $errors[] = 'A listing can have at most ' . MAX_IMAGES_PER_ITEM . ' images in total.';
        } else {
            foreach ($files as $file) {
                $path = handleImageUpload($file, $errors);
                if ($path !== null) {
                    $newPaths[] = $path;
                }
            }
        }
    }

    if (!$errors) {
        $stmt = $pdo->prepare(
            'UPDATE items SET
                title = ?, description = ?, category = ?, keywords = ?,
                daily_price = ?, discount_percentage = ?, damage_cost = ?
             WHERE id = ? AND owner_id = ?'
        );
        $stmt->execute([
            $old['title'], $old['description'], $old['category'], $old['keywords'],
            (float)$old['daily_price'], (float)$discount, (float)$damageCost,
            $itemId, $userId,
        ]);

        // Remove selected gallery images (ownership re-checked via item_id join)
        if ($removeIds) {
            $placeholders = implode(',', array_fill(0, count($removeIds), '?'));
            $delStmt = $pdo->prepare(
                "SELECT id, image_path FROM item_images WHERE item_id = ? AND id IN ($placeholders)"
            );
            $delStmt->execute(array_merge([$itemId], $removeIds));
            $toDelete = $delStmt->fetchAll();

            $delRows = $pdo->prepare("DELETE FROM item_images WHERE item_id = ? AND id IN ($placeholders)");
            $delRows->execute(array_merge([$itemId], $removeIds));

            foreach ($toDelete as $row) {
                $fullPath = __DIR__ . '/../' . $row['image_path'];
                if (is_file($fullPath)) {
                    @unlink($fullPath);
                }
            }
        }

        // Insert newly uploaded images with the next sort_order values
        if ($newPaths) {
            $maxOrderStmt = $pdo->prepare('SELECT COALESCE(MAX(sort_order), -1) FROM item_images WHERE item_id = ?');
            $maxOrderStmt->execute([$itemId]);
            $nextOrder = (int)$maxOrderStmt->fetchColumn() + 1;

            $imgStmt = $pdo->prepare('INSERT INTO item_images (item_id, image_path, sort_order) VALUES (?, ?, ?)');
            foreach ($newPaths as $path) {
                $imgStmt->execute([$itemId, $path, $nextOrder++]);
            }
        }

        // Refresh the denormalized cover photo (items.image_path) to the
        // first remaining gallery image, so the marketplace thumbnail stays correct.
        $coverStmt = $pdo->prepare(
            'SELECT image_path FROM item_images WHERE item_id = ? ORDER BY sort_order ASC LIMIT 1'
        );
        $coverStmt->execute([$itemId]);
        $newCover = $coverStmt->fetchColumn();
        $updateCover = $pdo->prepare('UPDATE items SET image_path = ? WHERE id = ?');
        $updateCover->execute([$newCover ?: null, $itemId]);

        setFlash('success', 'Listing updated.');
        redirect('owner/my_items.php');
    }
}

// Load gallery images for display (whether GET or a failed POST)
$galleryStmt = $pdo->prepare('SELECT * FROM item_images WHERE item_id = ? ORDER BY sort_order ASC');
$galleryStmt->execute([$itemId]);
$gallery = $galleryStmt->fetchAll();

$pageTitle = 'Edit Listing';
require __DIR__ . '/../includes/header.php';
?>

<h1>Edit listing</h1>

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
            <input type="text" id="category" name="category" value="<?= h($old['category']) ?>" required>
        </div>
        <div class="form-group">
            <label for="keywords">Keywords</label>
            <input type="text" id="keywords" name="keywords" value="<?= h($old['keywords']) ?>">
        </div>
    </div>

    <div class="form-row">
        <div class="form-group">
            <label for="daily_price">Daily price ($)</label>
            <input type="number" step="0.01" min="0.01" id="daily_price" name="daily_price" value="<?= h((string)$old['daily_price']) ?>" required>
        </div>
        <div class="form-group">
            <label for="discount_percentage">Discount (%)</label>
            <input type="number" step="0.1" min="0" max="100" id="discount_percentage" name="discount_percentage" value="<?= h((string)$old['discount_percentage']) ?>">
        </div>
        <div class="form-group">
            <label for="damage_cost">Damage / deposit cost ($)</label>
            <input type="number" step="0.01" min="0" id="damage_cost" name="damage_cost" value="<?= h((string)$old['damage_cost']) ?>">
        </div>
    </div>

    <div class="form-group">
        <label>Current images</label>
        <?php if (!$gallery): ?>
            <p class="form-hint">No images uploaded yet.</p>
        <?php else: ?>
            <div class="image-upload-grid">
                <?php foreach ($gallery as $g): ?>
                    <div class="existing-image">
                        <img src="<?= h(UPLOAD_URL . basename($g['image_path'])) ?>" alt="">
                        <label>
                            <input type="checkbox" name="remove_images[]" value="<?= (int)$g['id'] ?>" style="margin:0;">
                            Remove
                        </label>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <div class="form-group">
        <label for="images">Add more images</label>
        <input type="file" id="images" name="images[]" accept=".jpg,.jpeg,.png,.webp" multiple>
        <div class="form-hint">JPG, PNG, or WEBP, max 5 MB each. A listing can have at most <?= MAX_IMAGES_PER_ITEM ?> images total.</div>
    </div>

    <div style="display:flex; gap:12px;">
        <button type="submit" class="btn btn-primary">Save changes</button>
        <a href="<?= BASE_URL ?>/owner/my_items.php" class="btn btn-secondary">Cancel</a>
    </div>
</form>

<?php require __DIR__ . '/../includes/footer.php'; ?>
