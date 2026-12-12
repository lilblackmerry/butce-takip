<?php
// Bütün sayfaların üst kısmı. $pageTitle sayfada tanımlanır.
$flash = get_flash();
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($pageTitle ?? 'Bütçe Takip') ?> · Bütçe Takip</title>
    <script>
        // Tema tercihini sayfa çizilmeden önce uygula (beyaz yanıp sönmeyi önler).
        document.documentElement.dataset.theme = localStorage.getItem('theme') || 'light';
    </script>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>
<header class="topbar">
    <a class="brand" href="index.php">💰 Bütçe Takip</a>
    <div class="topbar-right">
        <label class="pref">Para birimi
            <select id="currency-select">
                <option value="TRY">₺ TL</option>
                <option value="USD">$ USD</option>
                <option value="EUR">€ EUR</option>
            </select>
        </label>
        <button type="button" id="theme-toggle" class="btn btn-light">🌙 Koyu tema</button>
        <?php if (is_logged_in()): ?>
            <span class="user">👤 <?= e($_SESSION['user']) ?></span>
            <a class="btn btn-light" href="logout.php">Çıkış</a>
        <?php endif; ?>
    </div>
</header>
<main class="container">
<?php if ($flash): ?>
    <div class="alert alert-<?= e($flash['type']) ?>"><?= e($flash['text']) ?></div>
<?php endif; ?>
