<?php
// Aylık bütçe limitini kaydeder (data/settings.json).
require __DIR__ . '/includes/functions.php';
require_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}
check_csrf();

$budget = str_replace(',', '.', trim($_POST['budget'] ?? ''));

if ($budget === '' || !is_numeric($budget)) {
    set_flash('error', 'Bütçe bir sayı olmalıdır.');
} elseif ((float)$budget < 0) {
    set_flash('error', 'Bütçe negatif olamaz.');
} elseif ((float)$budget > 10000000) {
    set_flash('error', 'Bütçe çok büyük.');
} else {
    $settings = read_json(SETTINGS_FILE);
    if ($settings === null) {
        set_flash('error', 'Ayar dosyası okunamadı. Bütçe kaydedilmedi.');
    } else {
        $settings['monthly_budget'] = round((float)$budget, 2);
        if (write_json(SETTINGS_FILE, $settings)) {
            set_flash('success', 'Aylık bütçe kaydedildi.');
        } else {
            set_flash('error', 'Ayar dosyasına yazılamadı.');
        }
    }
}

header('Location: index.php');
exit;
