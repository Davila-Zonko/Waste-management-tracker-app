<?php
require_once __DIR__.'/includes/config.php';
if(isLoggedIn()) redirect(BASE_URL.'/dashboard.php');

$token  = trim($_GET['token'] ?? '');
$error  = '';
$done   = false;
$user   = null;

if(!$token){ redirect(BASE_URL.'/index.php'); }

// Validate token
$s = $pdo->prepare("SELECT * FROM users WHERE reset_token=? AND reset_expires > NOW() AND is_active=1");
$s->execute([$token]);
$user = $s->fetch();
if(!$user){ $error = 'This reset link is invalid or has expired. Please request a new one.'; }

if($_SERVER['REQUEST_METHOD']==='POST' && $user){
  $password = $_POST['password'] ?? '';
  $confirm  = $_POST['confirm']  ?? '';
  if(strlen($password)<8||!preg_match('/[a-zA-Z]/',$password)||!preg_match('/[0-9]/',$password)){
    $error = 'Password must be at least 8 characters with letters and numbers.';
  } elseif($password !== $confirm){
    $error = 'Passwords do not match.';
  } else {
    $hash = password_hash($password, PASSWORD_DEFAULT);
    $pdo->prepare("UPDATE users SET password=?,reset_token=NULL,reset_expires=NULL WHERE id=?")
        ->execute([$hash,$user['id']]);
    $done = true;
  }
}
?>
<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Reset Password | EcoTrack</title>
  <link href="https://fonts.googleapis.com/css2?family=Syne:wght@400;600;700;800&family=DM+Sans:wght@300;400;500&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/main.css">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>
<body class="theme-light">
<div class="page-loader" id="pageLoader">
  <div class="loader-icon">🌿</div>
  <div class="loader-bar"><div class="loader-bar-fill"></div></div>
</div>
<div class="auth-page">
  <div class="auth-visual">
    <div class="auth-orbs">
      <div class="orb orb1"></div><div class="orb orb2"></div><div class="orb orb3"></div>
    </div>
    <div class="auth-visual-content">
      <div class="auth-logo">
        <span class="auth-logo-icon">🌿</span>
        <span class="auth-logo-text">EcoTrack</span>
      </div>
      <h1 class="auth-tagline">New start.<br><span>Fresh</span><br>password.</h1>
    </div>
  </div>

  <div class="auth-panel" style="justify-content:center;">
    <div style="max-width:400px;width:100%;">
      <?php if($done): ?>
      <div style="text-align:center;">
        <div style="font-size:4rem;margin-bottom:16px;animation:float 2s ease-in-out infinite;">🎉</div>
        <h2 style="font-family:var(--font-head);font-size:1.8rem;font-weight:800;color:var(--text);margin-bottom:12px;">Password Updated!</h2>
        <p style="color:var(--text-muted);margin-bottom:28px;">Your password has been changed. You can now sign in with your new credentials.</p>
        <a href="<?= BASE_URL ?>/index.php" class="btn btn-primary btn-block btn-lg" style="border-radius:14px;">
          <i class="fa fa-right-to-bracket"></i> Sign In Now
        </a>
      </div>
      <?php elseif($error && !$user): ?>
      <div style="text-align:center;">
        <div style="font-size:3.5rem;margin-bottom:16px;">⏰</div>
        <h2 style="font-family:var(--font-head);font-size:1.6rem;font-weight:800;color:var(--text);margin-bottom:12px;">Link Expired</h2>
        <p style="color:var(--text-muted);margin-bottom:24px;"><?= sanitize($error) ?></p>
        <a href="<?= BASE_URL ?>/forgot-password.php" class="btn btn-primary btn-block" style="border-radius:14px;">
          Request New Link
        </a>
      </div>
      <?php else: ?>
      <div style="text-align:center;margin-bottom:32px;">
        <div style="font-size:3rem;margin-bottom:12px;animation:float 3s ease-in-out infinite;">🔐</div>
        <h2 style="font-family:var(--font-head);font-size:1.8rem;font-weight:800;color:var(--text);">New Password</h2>
        <p style="color:var(--text-muted);margin-top:8px;font-size:.9rem;">Hi <?= sanitize($user['name']) ?>, set your new password below.</p>
      </div>
      <?php if($error): ?>
      <div class="flash flash-error" style="position:static;animation:none;margin-bottom:20px;max-width:none;">
        <i class="fa fa-exclamation-circle"></i> <?= sanitize($error) ?>
      </div>
      <?php endif; ?>
      <form method="post">
        <div class="form-group">
          <label class="form-label">New Password</label>
          <div class="input-icon">
            <i class="icon fa fa-lock"></i>
            <input type="password" name="password" id="np" class="form-control" placeholder="At least 8 chars, letters & numbers" required>
            <button type="button" class="toggle-pass"><i class="fa fa-eye"></i></button>
          </div>
          <div id="sBar" style="margin-top:8px;height:4px;border-radius:99px;background:var(--border);overflow:hidden;">
            <div id="sFill" style="height:100%;width:0;border-radius:99px;transition:all .3s;"></div>
          </div>
        </div>
        <div class="form-group">
          <label class="form-label">Confirm New Password</label>
          <div class="input-icon">
            <i class="icon fa fa-lock"></i>
            <input type="password" name="confirm" class="form-control" placeholder="Repeat new password" required>
            <button type="button" class="toggle-pass"><i class="fa fa-eye"></i></button>
          </div>
        </div>
        <button type="submit" class="btn btn-primary btn-block btn-lg" style="border-radius:14px;">
          <i class="fa fa-check"></i> Update Password
        </button>
      </form>
      <?php endif; ?>
    </div>
  </div>
</div>
<script src="<?= BASE_URL ?>/assets/js/main.js"></script>
<script>
initPageLoader();
const np=document.getElementById('np');
if(np){
  np.addEventListener('input',function(){
    const v=this.value;let s=0;
    if(v.length>=8)s++;if(/[A-Z]/.test(v))s++;if(/[0-9]/.test(v))s++;if(/[^A-Za-z0-9]/.test(v))s++;
    const levels=[{w:'0%',c:'transparent'},{w:'25%',c:'#ef4444'},{w:'50%',c:'#f59e0b'},{w:'75%',c:'#22c55e'},{w:'100%',c:'#16a34a'}];
    document.getElementById('sFill').style.width=levels[s].w;
    document.getElementById('sFill').style.background=levels[s].c;
  });
}
</script>
</body>
</html>
