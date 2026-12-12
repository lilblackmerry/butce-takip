<?php
// Ekleme ve düzenleme için aynı form kullanılır.
// Adreste ?id=... varsa düzenleme, yoksa yeni kayıt.
require __DIR__ . '/includes/functions.php';
require_login();

$id = $_GET['id'] ?? '';
$isEdit = $id !== '';
$errors = [];

// Varsayılan değerler (yeni kayıt için)
$values = ['amount' => '', 'category' => '', 'date' => date('Y-m-d'), 'description' => ''];

if ($isEdit) {
    $expenses = read_json(EXPENSES_FILE) ?? [];
    $index = find_index($expenses, $id);
    if ($index === -1) {
        set_flash('error', 'Düzenlenmek istenen kayıt bulunamadı.');
        header('Location: index.php');
        exit;
    }
    $values = $expenses[$index];
}

// save.php hata bulduysa, hataları ve girilen değerleri oturuma koyup buraya döner.
if (isset($_SESSION['form_errors'])) {
    $errors = $_SESSION['form_errors'];
    $values = array_merge($values, $_SESSION['form_values']);
    unset($_SESSION['form_errors'], $_SESSION['form_values']);
}

$pageTitle = $isEdit ? 'Harcamayı düzenle' : 'Yeni harcama';
require __DIR__ . '/includes/header.php';
?>
<section class="card form-card">
    <h1><?= e($pageTitle) ?></h1>

    <?php if ($errors): ?>
        <div class="alert alert-error">Lütfen işaretli alanları düzeltin.</div>
    <?php endif; ?>

    <form method="post" action="save.php">
        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="id" value="<?= e($id) ?>">

        <label>Tutar (₺)
            <input type="number" name="amount" step="0.01" min="0.01" value="<?= e((string)$values['amount']) ?>" required
                   class="<?= isset($errors['amount']) ? 'invalid' : '' ?>">
            <?php if (isset($errors['amount'])): ?><small class="field-error"><?= e($errors['amount']) ?></small><?php endif; ?>
        </label>

        <label>Kategori
            <select name="category" required class="<?= isset($errors['category']) ? 'invalid' : '' ?>">
                <option value="">Seçiniz</option>
                <?php foreach (CATEGORIES as $key => $label): ?>
                    <option value="<?= e($key) ?>" <?= $values['category'] === $key ? 'selected' : '' ?>><?= e($label) ?></option>
                <?php endforeach; ?>
            </select>
            <?php if (isset($errors['category'])): ?><small class="field-error"><?= e($errors['category']) ?></small><?php endif; ?>
        </label>

        <label>Tarih
            <input type="date" name="date" value="<?= e($values['date']) ?>" required
                   class="<?= isset($errors['date']) ? 'invalid' : '' ?>">
            <?php if (isset($errors['date'])): ?><small class="field-error"><?= e($errors['date']) ?></small><?php endif; ?>
        </label>

        <label>Açıklama
            <input type="text" name="description" value="<?= e($values['description']) ?>" required
                   class="<?= isset($errors['description']) ? 'invalid' : '' ?>">
            <?php if (isset($errors['description'])): ?><small class="field-error"><?= e($errors['description']) ?></small><?php endif; ?>
        </label>

        <div class="form-actions">
            <button type="submit" class="btn"><?= $isEdit ? 'Güncelle' : 'Kaydet' ?></button>
            <a href="index.php" class="btn btn-light">Vazgeç</a>
        </div>
    </form>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
