<?php
require __DIR__ . '/includes/functions.php';

// Zaten giriş yaptıysa doğrudan listeye git.
if (is_logged_in()) {
    header('Location: index.php');
    exit;
}

$error = '';
$username = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($username === '' || $password === '') {
        $error = 'Kullanıcı adı ve parola boş bırakılamaz.';
    } else {
        $users = read_json(USERS_FILE);
        if ($users === null) {
            $error = 'Kullanıcı dosyası okunamadı.';
        } else {
            $found = null;
            foreach ($users as $user) {
                if ($user['username'] === $username) {
                    $found = $user;
                    break;
                }
            }
            // Parolanın kendisi değil, password_hash ile üretilmiş hash saklanır.
            // password_verify girilen parolayı bu hash ile karşılaştırır.
            if ($found && password_verify($password, $found['password_hash'])) {
                session_regenerate_id(true); // oturum sabitleme saldırısına karşı
                $_SESSION['user'] = $found['username'];
                set_flash('success', 'Hoş geldiniz, ' . $found['name'] . '!');
                header('Location: index.php');
                exit;
            }
            $error = 'Kullanıcı adı veya parola hatalı.';
        }
    }
}

$pageTitle = 'Giriş';
require __DIR__ . '/includes/header.php';
?>
<section class="card login-card">
    <h1>Giriş yap</h1>
    <p class="muted">Harcamalarınızı görmek için giriş yapın.</p>
    <?php if ($error): ?>
        <div class="alert alert-error"><?= e($error) ?></div>
    <?php endif; ?>
    <form method="post" action="login.php">
        <label>Kullanıcı adı
            <input type="text" name="username" value="<?= e($username) ?>" required autofocus>
        </label>
        <label>Parola
            <input type="password" name="password" required>
        </label>
        <button type="submit" class="btn">Giriş yap</button>
    </form>
    <p class="muted small">Deneme hesabı: <b>demo</b> / <b>Demo123!</b></p>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
