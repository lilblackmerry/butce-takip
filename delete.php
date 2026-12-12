<?php
// Seçilen harcamayı id ile siler. Yalnızca POST kabul eder.
require __DIR__ . '/includes/functions.php';
require_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}
check_csrf();

$id = $_POST['id'] ?? '';
$expenses = read_json(EXPENSES_FILE);

if ($expenses === null) {
    set_flash('error', 'Veri dosyası okunamadı. Silme yapılmadı.');
} else {
    $index = find_index($expenses, $id);
    if ($index === -1) {
        set_flash('error', 'Silinmek istenen kayıt bulunamadı. Değişiklik yapılmadı.');
    } else {
        $description = $expenses[$index]['description'];
        array_splice($expenses, $index, 1); // yalnızca o kaydı çıkar, diğerleri korunur
        if (write_json(EXPENSES_FILE, $expenses)) {
            set_flash('success', '“' . $description . '” silindi.');
        } else {
            set_flash('error', 'Veri dosyasına yazılamadı.');
        }
    }
}
header('Location: index.php');
exit;
