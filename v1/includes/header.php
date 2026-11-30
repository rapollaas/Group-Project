<?php
$pageDirectory = realpath(dirname($_SERVER['SCRIPT_FILENAME']));
$appPrefix = '';
if (in_array($pageDirectory, [realpath(__DIR__ . '/../admin'), realpath(__DIR__ . '/../designer')], true)) {
    $appPrefix = '../';
}
$page_title = $page_title ?? 'Interior Studio';
$user = current_user();
$notice = get_flash();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($page_title) ?> | Interior Studio</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Playfair+Display:wght@500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= $appPrefix ?>assets/css/style.css">
</head>
<body>
<header class="site-header">
    <a class="brand" href="<?= $appPrefix ?>index.php"><span class="brand-mark">IS</span><span>INTERIOR <b>STUDIO</b></span></a>
    <button class="menu-toggle" aria-label="Toggle navigation" aria-expanded="false">☰</button>
    <nav class="main-nav">
        <a href="<?= $appPrefix ?>index.php">Home</a>
        <a href="<?= $appPrefix ?>about.php">About Us</a>
        <a href="<?= $appPrefix ?>services.php">Services</a>
        <a href="<?= $appPrefix ?>portfolio.php">Portfolio</a>
        <a href="<?= $appPrefix ?>contact.php">Contact</a>
        <?php if ($user): ?>
            <a href="<?= $appPrefix ?>dashboard.php">Dashboard</a>
            <a href="<?= $appPrefix ?>logout.php" class="nav-cta">Logout</a>
        <?php else: ?>
            <a href="<?= $appPrefix ?>login.php">Login</a>
            <a href="<?= $appPrefix ?>register.php" class="nav-cta">Get Started</a>
        <?php endif; ?>
    </nav>
</header>
<?php if ($notice): ?>
    <div class="flash flash-<?= e($notice['type']) ?>"><?= e($notice['message']) ?></div>
<?php endif; ?>
<main>
