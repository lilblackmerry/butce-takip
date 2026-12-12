<?php
require __DIR__ . '/includes/functions.php';
require_login();

$expenses = read_json(EXPENSES_FILE);
$settings = read_json(SETTINGS_FILE);
$dataError = ($expenses === null || $settings === null);
$expenses = $expenses ?? [];
$budget = (float)($settings['monthly_budget'] ?? 0);

// ---- Filtre: ay (YYYY-AA) ve kategori, adres çubuğundan (GET) gelir ----
$filterMonth = $_GET['month'] ?? '';
$filterCategory = $_GET['category'] ?? '';
if (!preg_match('/^\d{4}-\d{2}$/', $filterMonth)) {
    $filterMonth = '';
}
if (!array_key_exists($filterCategory, CATEGORIES)) {
    $filterCategory = '';
}

$filtered = array_filter($expenses, function ($expense) use ($filterMonth, $filterCategory) {
    if ($filterMonth !== '' && substr($expense['date'], 0, 7) !== $filterMonth) {
        return false;
    }
    if ($filterCategory !== '' && $expense['category'] !== $filterCategory) {
        return false;
    }
    return true;
});

// En yeni harcama en üstte.
usort($filtered, fn($a, $b) => strcmp($b['date'], $a['date']));
$filteredTotal = array_sum(array_column($filtered, 'amount'));

// ---- Aylık özet: filtrede ay seçildiyse o ay, yoksa bu ay ----
$summaryMonth = $filterMonth !== '' ? $filterMonth : date('Y-m');
$monthTotal = 0;
$byCategory = [];
foreach ($expenses as $expense) {
    if (substr($expense['date'], 0, 7) === $summaryMonth) {
        $monthTotal += $expense['amount'];
        $byCategory[$expense['category']] = ($byCategory[$expense['category']] ?? 0) + $expense['amount'];
    }
}
arsort($byCategory);
$remaining = $budget - $monthTotal;
$usedPercent = $budget > 0 ? $monthTotal / $budget * 100 : 0;

$pageTitle = 'Harcamalarım';
require __DIR__ . '/includes/header.php';
?>

<?php if ($dataError): ?>
    <div class="alert alert-error">Veri dosyası okunamadı veya bozuk. Mevcut veriyi korumak için değişiklik yapılmayacak.</div>
<?php endif; ?>

<!-- ======= AYLIK ÖZET ======= -->
<section class="card">
    <div class="card-head">
        <h2>Aylık özet: <?= e(month_name($summaryMonth)) ?></h2>
        <form method="post" action="budget.php" class="inline-form">
            <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
            <label>Aylık bütçe
                <input type="number" name="budget" step="0.01" min="0" value="<?= e((string)$budget) ?>" required>
            </label>
            <button class="btn btn-light">Kaydet</button>
        </form>
    </div>

    <div class="stats">
        <div class="stat"><span>Bütçe</span><b class="money" data-amount="<?= $budget ?>"><?= money($budget) ?> ₺</b></div>
        <div class="stat"><span>Harcanan</span><b class="money" data-amount="<?= $monthTotal ?>"><?= money($monthTotal) ?> ₺</b></div>
        <div class="stat <?= $remaining < 0 ? 'neg' : 'pos' ?>"><span>Kalan</span><b class="money" data-amount="<?= $remaining ?>"><?= money($remaining) ?> ₺</b></div>
    </div>

    <?php if ($budget <= 0): ?>
        <div class="alert alert-info">Henüz aylık bütçe belirlemediniz. Yukarıdan bütçe girerek kalan tutarı takip edebilirsiniz.</div>
    <?php elseif ($remaining < 0): ?>
        <div class="alert alert-error">⚠️ Bütçe aşıldı! Bu ay bütçenizi <b class="money" data-amount="<?= -$remaining ?>"><?= money(-$remaining) ?> ₺</b> aştınız.</div>
    <?php elseif ($usedPercent >= 80): ?>
        <div class="alert alert-warning">⚠️ Dikkat: Bütçenizin %<?= round($usedPercent) ?> kadarını kullandınız.</div>
    <?php endif; ?>

    <?php if ($budget > 0): ?>
        <div class="progress"><div class="bar <?= $usedPercent >= 100 ? 'over' : ($usedPercent >= 80 ? 'warn' : '') ?>" style="width: <?= min(100, round($usedPercent)) ?>%"></div></div>
    <?php endif; ?>

    <h3>Kategorilere göre dağılım</h3>
    <?php if (empty($byCategory)): ?>
        <p class="muted">Bu ay için harcama yok.</p>
    <?php else: ?>
        <ul class="cat-list">
            <?php foreach ($byCategory as $cat => $sum): ?>
                <li>
                    <span class="cat-name"><?= e(CATEGORIES[$cat] ?? $cat) ?></span>
                    <span class="cat-bar"><span style="width: <?= round($sum / $monthTotal * 100) ?>%"></span></span>
                    <span class="money" data-amount="<?= $sum ?>"><?= money($sum) ?> ₺</span>
                    <span class="muted">%<?= round($sum / $monthTotal * 100) ?></span>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
</section>

<!-- ======= LİSTE ve FİLTRE ======= -->
<section class="card">
    <div class="card-head">
        <h2>Harcamalar</h2>
        <a class="btn" href="form.php">+ Yeni harcama</a>
    </div>

    <form method="get" action="index.php" id="filter-form" class="filter">
        <label>Ay
            <input type="month" name="month" value="<?= e($filterMonth) ?>">
        </label>
        <label>Kategori
            <select name="category">
                <option value="">Tümü</option>
                <?php foreach (CATEGORIES as $key => $label): ?>
                    <option value="<?= e($key) ?>" <?= $filterCategory === $key ? 'selected' : '' ?>><?= e($label) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <button class="btn btn-light">Filtrele</button>
        <a class="btn btn-light" href="index.php?clear=1" id="clear-filter">Temizle</a>
    </form>

    <?php if (empty($expenses)): ?>
        <p class="empty">Henüz kayıt eklenmedi. “+ Yeni harcama” ile ilk harcamanızı ekleyin.</p>
    <?php elseif (empty($filtered)): ?>
        <p class="empty">Uygun kayıt bulunamadı. Filtreyi değiştirmeyi deneyin.</p>
    <?php else: ?>
        <table>
            <thead>
            <tr><th>Tarih</th><th>Kategori</th><th>Açıklama</th><th class="right">Tutar</th><th></th></tr>
            </thead>
            <tbody>
            <?php foreach ($filtered as $expense): ?>
                <tr>
                    <td><?= e(date('d.m.Y', strtotime($expense['date']))) ?></td>
                    <td><span class="tag"><?= e(CATEGORIES[$expense['category']] ?? $expense['category']) ?></span></td>
                    <td><?= e($expense['description']) ?></td>
                    <td class="right money" data-amount="<?= $expense['amount'] ?>"><?= money($expense['amount']) ?> ₺</td>
                    <td class="actions">
                        <a class="btn btn-light btn-sm" href="form.php?id=<?= e($expense['id']) ?>">Düzenle</a>
                        <form method="post" action="delete.php" class="delete-form">
                            <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                            <input type="hidden" name="id" value="<?= e($expense['id']) ?>">
                            <button class="btn btn-danger btn-sm">Sil</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
            <tfoot>
            <tr><td colspan="3"><?= count($filtered) ?> kayıt</td><td class="right money" data-amount="<?= $filteredTotal ?>"><?= money($filteredTotal) ?> ₺</td><td></td></tr>
            </tfoot>
        </table>
    <?php endif; ?>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
