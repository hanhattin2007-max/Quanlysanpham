<?php
require_once 'ham_dung_chung.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !kiemTraCsrf($_POST['csrf_token'] ?? null)) {
    http_response_code(400);
    exit('Yêu cầu đăng xuất không hợp lệ.');
}

$_SESSION = [];
session_regenerate_id(true);
header('Location: banhang.php');
exit;
