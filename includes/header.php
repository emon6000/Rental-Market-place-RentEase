<?php
/**
 * header.php
 * Shared page header: <head>, opens <body>, navbar, flash messages.
 * Assumes includes/db.php has ALREADY been required by the calling page.
 * Calling page may set $pageTitle before requiring this file.
 */
$pageTitle = $pageTitle ?? SITE_NAME;
$flash = getFlash();
$user = isLoggedIn() ? currentUser($pdo) : null;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= h($pageTitle) ?> · <?= h(SITE_NAME) ?></title>
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/style.css">
</head>
<body>

<header class="site-header">
    <div class="container nav-wrap">
        <a href="<?= BASE_URL ?>/index.php" class="logo"><?= h(SITE_NAME) ?></a>

        <form action="<?= BASE_URL ?>/index.php" method="get" class="search-form">
            <input
                type="text"
                name="q"
                placeholder="Search items or keywords..."
                value="<?= h($_GET['q'] ?? '') ?>"
            >
            <button type="submit">Search</button>
        </form>

        <nav class="nav-links">
            <a href="<?= BASE_URL ?>/index.php">Marketplace</a>
            <?php if ($user): ?>
                <a href="<?= BASE_URL ?>/owner/my_items.php">My Items</a>
                <a href="<?= BASE_URL ?>/owner/requests.php">Requests</a>
                <a href="<?= BASE_URL ?>/profile.php">Profile</a>
                <?php if ($user['role'] === 'admin'): ?>
                    <a href="<?= BASE_URL ?>/admin/dashboard.php" class="badge-link">Admin</a>
                <?php endif; ?>
                <a href="<?= BASE_URL ?>/logout.php">Logout</a>
            <?php else: ?>
                <a href="<?= BASE_URL ?>/login.php">Login</a>
                <a href="<?= BASE_URL ?>/register.php" class="btn-inline">Register</a>
            <?php endif; ?>
        </nav>
    </div>
</header>

<main class="container page-main">
    <?php if ($flash): ?>
        <div class="flash flash-<?= h($flash['type']) ?>"><?= h($flash['message']) ?></div>
    <?php endif; ?>
