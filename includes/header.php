<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="<?= defined('META_DESC') ? META_DESC : 'Time Shop Save - Shop Smarter. Save Time. Your one-stop platform for convenient shopping and pickup.' ?>">
    <meta name="keywords" content="shopping, grocery, pickup, time shop save, online shopping">
    <meta name="author" content="Time Shop Save">
    <meta name="theme-color" content="#198754">
    
    <title><?= defined('PAGE_TITLE') ? PAGE_TITLE . ' | ' . APP_NAME : APP_NAME . ' - ' . APP_TAGLINE ?></title>
    
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    
    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    
    <!-- Custom CSS -->
    <link href="/assets/css/style.css" rel="stylesheet">
    
    <!-- Favicon -->
    <link rel="icon" type="image/svg+xml" href="/assets/icons/favicon.svg">
    <link rel="apple-touch-icon" href="/assets/icons/apple-touch-icon.png">
    
    <!-- Open Graph -->
    <meta property="og:title" content="<?= defined('OG_TITLE') ? OG_TITLE : APP_NAME ?>">
    <meta property="og:description" content="<?= defined('OG_DESC') ? OG_DESC : APP_TAGLINE ?>">
    <meta property="og:type" content="website">
    <meta property="og:url" content="<?= APP_URL ?>">
    <meta property="og:image" content="<?= APP_URL ?>/assets/images/og-image.png">
    
    <?php if (defined('APP_MAINTENANCE') && APP_MAINTENANCE): ?>
    <meta name="robots" content="noindex, nofollow">
    <?php endif; ?>
</head>
<body>
    <?php
    // Display flash messages globally
    displayFlash();
    ?>
