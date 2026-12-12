<?php
// Ekleme (id boş) ve güncelleme (id dolu) işlemini yapar. Yalnızca POST kabul eder.
require __DIR__ . '/includes/functions.php';
require_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}
check_csrf();

$id = $_POST['id'] ?? '';
$backUrl = 'form.php' . ($id !== '' ? '?id=' . urlencode($id) : '');

// 1) Sunucu tarafı doğrulama
$errors = validate_expense($_POST);
if ($errors) {
    $_SESSION['form_errors'] = $errors;
    $_SESSION['form_values'] = [
        'amount'      => $_POST['amount'] ?? '',
        'category'    => $_POST['category'] ?? '',
        'date'        => $_POST['date'] ?? '',
        'description' => $_POST['description'] ?? '',
    ];
    header('Location: ' . $backUrl);
    exit;
}

// 2) Mevcut veriyi oku. Dosya bozuksa hiçbir şey yazma.
$expenses = read_json(EXPENSES_FILE);
if ($expenses === null) {
    set_flash('error', 'Veri dosyası okunamadı. Mevcut veriyi korumak için kayıt yapılmadı.');
    header('Location: index.php');
    exit;
}

$record = [
    'amount'      => round((float)str_replace(',', '.', $_POST['amount']), 2),
    'category'    => $_POST['category'],
    'date'        => $_POST['date'],
    'description' => trim($_POST['description']),
];

if ($id === '') {
    // 3a) EKLEME: değişmeyen, benzersiz bir kimlik üret.
    $record = ['id' => 'e_' . bin2hex(random_bytes(6))] + $record;
    $expenses[] = $record;
    $message = 'Harcama eklendi.';
} else {
    // 3b) GÜNCELLEME: kaydı sırasına göre değil, id ile bul.
    $index = find_index($expenses, $id);
    if ($index === -1) {
        set_flash('error', 'Güncellenmek istenen kayıt bulunamadı. Değişiklik yapılmadı.');
        header('Location: index.php');
        exit;
    }
    $expenses[$index] = ['id' => $id] + $record; // aynı id korunur, kopya oluşmaz
    $message = 'Harcama güncellendi.';
}

// 4) Dosyaya yaz
if (!write_json(EXPENSES_FILE, $expenses)) {
    set_flash('error', 'Veri dosyasına yazılamadı. Klasör izinlerini kontrol edin.');
} else {
    set_flash('success', $message);
}
header('Location: index.php');
exit;
