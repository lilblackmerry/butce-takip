// Tarayıcı tarafı: localStorage ile kullanıcı tercihleri.
// Saklananlar: tema, para birimi, son kullanılan filtre.
// Parola, hash veya giriş bilgisi localStorage'a YAZILMAZ; giriş PHP session ile yönetilir.

/* ---------- 1) Tema (açık / koyu) ---------- */
const themeButton = document.getElementById('theme-toggle');

function applyTheme(theme) {
    document.documentElement.dataset.theme = theme;
    themeButton.textContent = theme === 'dark' ? '☀️ Açık tema' : '🌙 Koyu tema';
}

applyTheme(localStorage.getItem('theme') || 'light');

themeButton.addEventListener('click', () => {
    const next = document.documentElement.dataset.theme === 'dark' ? 'light' : 'dark';
    localStorage.setItem('theme', next);
    applyTheme(next);
});

/* ---------- 2) Para birimi ---------- */
// Tutarlar sunucudan data-amount ile gelir; seçilen para birimi biçiminde yazılır.
// (Kur çevirisi yapılmaz, yalnızca gösterim tercihidir.)
const currencySelect = document.getElementById('currency-select');

function applyCurrency(currency) {
    currencySelect.value = currency;
    const formatter = new Intl.NumberFormat('tr-TR', { style: 'currency', currency: currency });
    document.querySelectorAll('.money[data-amount]').forEach((el) => {
        el.textContent = formatter.format(Number(el.dataset.amount));
    });
}

applyCurrency(localStorage.getItem('currency') || 'TRY');

currencySelect.addEventListener('change', () => {
    localStorage.setItem('currency', currencySelect.value);
    applyCurrency(currencySelect.value);
});

/* ---------- 3) Son kullanılan filtre ---------- */
const filterForm = document.getElementById('filter-form');

if (filterForm) {
    const params = new URLSearchParams(location.search);
    const saved = JSON.parse(localStorage.getItem('lastFilter') || 'null');

    // Sayfa filtresiz açıldıysa ve kayıtlı filtre varsa, onu uygula.
    if (location.search === '' && saved && (saved.month || saved.category)) {
        const query = new URLSearchParams(saved).toString();
        location.replace('index.php?' + query);
    }

    // Filtrele'ye basılınca seçimi sakla.
    filterForm.addEventListener('submit', () => {
        const data = {
            month: filterForm.month.value,
            category: filterForm.category.value,
        };
        localStorage.setItem('lastFilter', JSON.stringify(data));
    });

    // Temizle'ye basılınca kayıtlı filtreyi sil.
    document.getElementById('clear-filter').addEventListener('click', () => {
        localStorage.removeItem('lastFilter');
    });
}

/* ---------- 4) Silmeden önce onay ---------- */
document.querySelectorAll('.delete-form').forEach((form) => {
    form.addEventListener('submit', (event) => {
        if (!confirm('Bu harcamayı silmek istediğinize emin misiniz?')) {
            event.preventDefault();
        }
    });
});
