<?php
// includes/config.php
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'ecotrack');
define('BASE_URL', 'http://localhost/ecotrack');
define('SITE_NAME', 'EcoTrack');

// Email config — update with real SMTP
define('SMTP_HOST', 'smtp.gmail.com');
define('SMTP_PORT', 587);
define('SMTP_USER', 'your@gmail.com');        // ← change
define('SMTP_PASS', 'your_app_password');      // ← change (Gmail App Password)
define('SMTP_FROM', 'your@gmail.com');
define('SMTP_FROM_NAME', 'EcoTrack');

session_start();

$pdo = new PDO(
    "mysql:host=".DB_HOST.";dbname=".DB_NAME.";charset=utf8mb4",
    DB_USER, DB_PASS,
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
     PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]
);

function redirect($url){ header("Location: $url"); exit; }

function isLoggedIn(){ return isset($_SESSION['user_id']); }

function requireLogin(){
    if(!isLoggedIn()) redirect(BASE_URL.'/index.php');
}

function requireAdmin(){
    requireLogin();
    if($_SESSION['role'] !== 'admin') redirect(BASE_URL.'/dashboard.php');
}

function flash($msg, $type='success'){
    $_SESSION['flash'] = ['msg'=>$msg,'type'=>$type];
}

function getFlash(){
    if(isset($_SESSION['flash'])){
        $f = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $f;
    }
    return null;
}

function currentUser(PDO $pdo){
    if(!isLoggedIn()) return null;
    $s = $pdo->prepare("SELECT * FROM users WHERE id=?");
    $s->execute([$_SESSION['user_id']]);
    return $s->fetch();
}

function sanitize($v){ return htmlspecialchars(trim($v), ENT_QUOTES, 'UTF-8'); }
