<?php
require __DIR__ . '/includes/functions.php';

// Oturumdaki bütün bilgileri sil ve oturumu kapat.
$_SESSION = [];
session_destroy();

// Mesajı gösterebilmek için yeni, boş bir oturum aç.
session_start();
set_flash('success', 'Çıkış yaptınız.');
header('Location: login.php');
exit;
