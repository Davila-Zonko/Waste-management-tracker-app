<?php
require_once __DIR__.'/includes/config.php';
require_once __DIR__.'/includes/mailer.php';
if(isLoggedIn()) redirect(BASE_URL.'/dashboard.php');

$error = ''; $success = '';

if($_SERVER['REQUEST_METHOD']==='POST'){
  $email = trim($_POST['email'] ?? '');
  if(!filter_var($email, FILTER_VALIDATE_EMAIL)){
    $error = 'Please enter a valid email address.';
  } else {
    $s = $pdo->prepare("SELECT id,name FROM users WHERE email=? AND is_active=1");
    $s->execute([$email]);
    $user = $s->fetch();
    // Always show success (security: don't reveal if email exists)
    if($user){
      $token   = bin2hex(random_bytes(32));
      $expires = date('Y-m-d H:i:s', strtotime('+1 hour'));
      $pdo->prepare("UPDATE users SET reset_token=?,reset_expires=? WHERE id=?")
          ->execute([$token,$expires,$user['id']]);
      $link = BASE_URL.'/reset-password.php?token='.$token;
      sendResetEmail($email, $user['name'], $link);
    }
    $success = 'If that email exists in our system, a reset link has been sent. Check your inbox (and spam folder).';
  }
}
?>
<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Forgot Password | EcoTrack</title>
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
      <div class="orb orb1"></div>
      <div class="orb orb2"></div>
      <div class="orb orb3"></div>
    </div>
    <div class="auth-visual-content">
      <div class="auth-logo">
        <span class="auth-logo-icon">🌿</span>
        <span class="auth-logo-text">EcoTrack</span>
      </div>
      <h1 class="auth-tagline">No worries.<br><span>We've got</span><br>you covered.</h1>
      <p class="auth-tagline-sub mt-16">Enter your email and we'll send a secure reset link straight to your inbox.</p>
    </div>
  </div>

  <div class="auth-panel" style="justify-content:center;">
    <div style="max-width:400px;width:100%;">
      <div style="text-align:center;margin-bottom:32px;">
        <div style="font-size:3rem;margin-bottom:12px;animation:float 3s ease-in-out infinite;">🔑</div>
        <h2 style="font-family:var(--font-head);font-size:1.8rem;font-weight:800;color:var(--text);">Reset Password</h2>
        <p style="color:var(--text-muted);margin-top:8px;font-size:.9rem;">Enter your email to receive a reset link.</p>
      </div>

      <?php if($error): ?>
      <div class="flash flash-error" style="position:static;animation:none;margin-bottom:20px;max-width:none;">
        <i class="fa fa-exclamation-circle"></i> <?= sanitize($error) ?>
      </div>
      <?php endif; ?>

      <?php if($success): ?>
      <div class="flash flash-success" style="position:static;animation:none;margin-bottom:20px;max-width:none;flex-direction:column;align-items:flex-start;gap:6px;">
        <div style="display:flex;align-items:center;gap:10px;">
          <i class="fa fa-check-circle"></i> <?= sanitize($success) ?>
        </div>
        <a href="<?= BASE_URL ?>/index.php" style="font-size:.85rem;color:var(--green);margin-top:4px;">← Back to Sign In</a>
      </div>
      <?php else: ?>
      <form method="post">
        <div class="form-group">
          <label class="form-label">Email Address</label>
          <div class="input-icon">
            <i class="icon fa fa-envelope"></i>
            <input type="email" name="email" class="form-control" placeholder="you@example.com"
              value="<?= sanitize($_POST['email']??'') ?>" required autofocus>
          </div>
        </div>
        <button type="submit" class="btn btn-primary btn-block btn-lg" style="border-radius:14px;">
          <i class="fa fa-paper-plane"></i> Send Reset Link
        </button>
      </form>
      <div class="auth-switch mt-24">
        <a href="<?= BASE_URL ?>/index.php"><i class="fa fa-arrow-left"></i> Back to Sign In</a>
      </div>
      <?php endif; ?>
    </div>
  </div>
</div>
<script src="<?= BASE_URL ?>/assets/js/main.js"></script>
<script>initPageLoader();</script>
</body>
</html>
