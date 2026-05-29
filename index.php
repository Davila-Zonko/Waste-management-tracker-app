<?php
require_once __DIR__.'/includes/config.php';
if(isLoggedIn()) redirect(BASE_URL.'/dashboard.php');

$errors = []; $success = '';
$tab = $_GET['tab'] ?? 'login';

/* ── LOGIN ── */
if(isset($_POST['action']) && $_POST['action'] === 'login'){
  $email    = trim($_POST['email'] ?? '');
  $password = $_POST['password'] ?? '';
  if(!$email || !$password){ $errors[] = 'All fields are required.'; }
  else {
    $s = $pdo->prepare("SELECT * FROM users WHERE email=? AND is_active=1");
    $s->execute([$email]);
    $user = $s->fetch();
    if($user && password_verify($password, $user['password'])){
      $_SESSION['user_id'] = $user['id'];
      $_SESSION['role']    = $user['role'];
      flash('Welcome back, '.$user['name'].'! 🌿');
      redirect(BASE_URL.'/dashboard.php');
    } else { $errors[] = 'Invalid email or password.'; }
  }
}

/* ── REGISTER ── */
if(isset($_POST['action']) && $_POST['action'] === 'register'){
  $tab      = 'register';
  $name     = trim($_POST['name'] ?? '');
  $email    = trim($_POST['email'] ?? '');
  $password = $_POST['password'] ?? '';
  $confirm  = $_POST['confirm'] ?? '';
  if(!$name||!$email||!$password||!$confirm){ $errors[] = 'All fields are required.'; }
  elseif(!filter_var($email,FILTER_VALIDATE_EMAIL)){ $errors[] = 'Invalid email address.'; }
  elseif(strlen($password)<8||!preg_match('/[a-zA-Z]/',$password)||!preg_match('/[0-9]/',$password)){ $errors[] = 'Password must be 8+ alphanumeric characters.'; }
  elseif($password !== $confirm){ $errors[] = 'Passwords do not match.'; }
  else {
    $chk = $pdo->prepare("SELECT id FROM users WHERE email=?");
    $chk->execute([$email]);
    if($chk->fetch()){ $errors[] = 'That email is already registered.'; }
    else {
      $hash = password_hash($password, PASSWORD_DEFAULT);
      $ins  = $pdo->prepare("INSERT INTO users(name,email,password) VALUES(?,?,?)");
      $ins->execute([$name,$email,$hash]);
      $uid = $pdo->lastInsertId();
      $_SESSION['user_id'] = $uid;
      $_SESSION['role']    = 'user';
      flash('Welcome to EcoTrack, '.$name.'! 🌱 Let\'s start tracking.');
      redirect(BASE_URL.'/dashboard.php');
    }
  }
}
?>
<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>EcoTrack - Login</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Syne:wght@400;600;700;800&family=DM+Sans:ital,wght@0,300;0,400;0,500;1,300&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/main.css">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>
<body class="theme-light">

<!-- Page loader -->
<div class="page-loader" id="pageLoader">
  <div class="loader-icon">🌿</div>
  <div class="loader-bar"><div class="loader-bar-fill"></div></div>
</div>

<!-- Floating particles -->
<div id="particles"></div>

<div class="auth-page">
  <!-- Visual panel -->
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
      <h1 class="auth-tagline">Track waste.<br><span>Save the</span><br>planet.</h1>
      <p class="auth-tagline-sub mt-16">A smarter way to manage your waste, track recycling goals and schedule eco-friendly pickups.</p>
    </div>
    <div class="auth-stats">
      <div>
        <div class="auth-stat-val">12K+</div>
        <div class="auth-stat-lbl">Active Users</div>
      </div>
      <div>
        <div class="auth-stat-val">840T</div>
        <div class="auth-stat-lbl">Waste Tracked</div>
      </div>
      <div>
        <div class="auth-stat-val">73%</div>
        <div class="auth-stat-lbl">Avg Recycling</div>
      </div>
    </div>
  </div>

  <!-- Form panel -->
  <div class="auth-panel">
    <div class="auth-panel-header">
      <div class="auth-logo" style="margin-bottom:28px;">
        <span class="auth-logo-icon" style="font-size:1.5rem;">🌿</span>
        <span class="auth-logo-text" style="font-size:1.2rem;color:var(--text);">Eco<span style="color:var(--green);">Track</span></span>
      </div>

      <!-- Tabs -->
      <div class="flex gap-8 mb-16" style="border-bottom:1px solid var(--border);margin-bottom:28px;">
        <button class="tab-btn <?= $tab==='login'?'active':'' ?>" onclick="switchTab('login')" id="tabLogin"
          style="background:none;border:none;font-family:var(--font-head);font-size:1rem;font-weight:700;padding:0 0 14px;cursor:pointer;color:<?= $tab==='login'?'var(--green)':'var(--text-muted)' ?>;border-bottom:2px solid <?= $tab==='login'?'var(--green)':'transparent' ?>;transition:all .25s;margin-right:24px;">
          Sign In
        </button>
        <button class="tab-btn <?= $tab==='register'?'active':'' ?>" onclick="switchTab('register')" id="tabRegister"
          style="background:none;border:none;font-family:var(--font-head);font-size:1rem;font-weight:700;padding:0 0 14px;cursor:pointer;color:<?= $tab==='register'?'var(--green)':'var(--text-muted)' ?>;border-bottom:2px solid <?= $tab==='register'?'var(--green)':'transparent' ?>;transition:all .25s;">
          Create Account
        </button>
      </div>
    </div>

    <?php if($errors): ?>
    <div class="flash flash-error" style="position:static;animation:none;margin-bottom:20px;max-width:none;">
      <i class="fa fa-exclamation-circle"></i>
      <?= implode('<br>', array_map('sanitize',$errors)) ?>
    </div>
    <?php endif; ?>

    <!-- LOGIN FORM -->
    <div id="formLogin" style="<?= $tab==='register'?'display:none':'' ?>">
      <form method="post" autocomplete="on">
        <input type="hidden" name="action" value="login">
        <div class="form-group">
          <label class="form-label">Email Address</label>
          <div class="input-icon">
            <i class="icon fa fa-envelope"></i>
            <input type="email" name="email" class="form-control" placeholder="you@example.com" required>
          </div>
        </div>
        <div class="form-group">
          <div class="flex justify-between items-center mb-8" style="margin-bottom:6px;">
            <label class="form-label" style="margin:0;">Password</label>
            <a href="<?= BASE_URL ?>/forgot-password.php" style="font-size:.8rem;color:var(--text-muted);">Forgot password?</a>
          </div>
          <div class="input-icon">
            <i class="icon fa fa-lock"></i>
            <input type="password" name="password" class="form-control" placeholder="••••••••" required>
            <button type="button" class="toggle-pass"><i class="fa fa-eye"></i></button>
          </div>
        </div>
        <button type="submit" class="btn btn-primary btn-block btn-lg mt-8" style="border-radius:14px;">
          <i class="fa fa-right-to-bracket"></i> Sign In
        </button>
      </form>
    </div>

    <!-- REGISTER FORM -->
    <div id="formRegister" style="<?= $tab==='login'?'display:none':'' ?>">
      <form method="post" autocomplete="on" id="regForm">
        <input type="hidden" name="action" value="register">
        <div class="form-group">
          <label class="form-label">Full Name</label>
          <div class="input-icon">
            <i class="icon fa fa-user"></i>
            <input type="text" name="name" class="form-control" placeholder="Jane Smith" required>
          </div>
        </div>
        <div class="form-group">
          <label class="form-label">Email Address</label>
          <div class="input-icon">
            <i class="icon fa fa-envelope"></i>
            <input type="email" name="email" class="form-control" placeholder="you@example.com" required>
          </div>
        </div>
        <div class="form-group">
          <label class="form-label">Password <small style="color:var(--text-subtle);">(8+ chars, letters & numbers)</small></label>
          <div class="input-icon">
            <i class="icon fa fa-lock"></i>
            <input type="password" name="password" id="reg_password" class="form-control" placeholder="Create a strong password" required>
            <button type="button" class="toggle-pass"><i class="fa fa-eye"></i></button>
          </div>
          <div id="strengthBar" style="margin-top:8px;height:4px;border-radius:99px;background:var(--border);overflow:hidden;">
            <div id="strengthFill" style="height:100%;width:0;border-radius:99px;transition:all .3s;"></div>
          </div>
          <div id="strengthLabel" style="font-size:.75rem;color:var(--text-subtle);margin-top:4px;"></div>
        </div>
        <div class="form-group">
          <label class="form-label">Confirm Password</label>
          <div class="input-icon">
            <i class="icon fa fa-lock"></i>
            <input type="password" name="confirm" class="form-control" placeholder="Repeat password" required>
            <button type="button" class="toggle-pass"><i class="fa fa-eye"></i></button>
          </div>
        </div>
        <button type="submit" class="btn btn-primary btn-block btn-lg mt-8" style="border-radius:14px;">
          <i class="fa fa-leaf"></i> Join EcoTrack
        </button>
      </form>
    </div>

    <div class="auth-switch">
      <span id="switchText">
        <?= $tab==='login' ? "Don't have an account? <a href='#' onclick='switchTab(\"register\");return false;'>Sign up free</a>" : "Already have an account? <a href='#' onclick='switchTab(\"login\");return false;'>Sign in</a>" ?>
      </span>
    </div>
  </div>
</div>

<script src="<?= BASE_URL ?>/assets/js/main.js"></script>
<script>
function switchTab(tab){
  const loginDiv  = document.getElementById('formLogin');
  const regDiv    = document.getElementById('formRegister');
  const tabLogin  = document.getElementById('tabLogin');
  const tabReg    = document.getElementById('tabRegister');
  const switchTxt = document.getElementById('switchText');
  if(tab==='login'){
    loginDiv.style.display='';
    regDiv.style.display='none';
    tabLogin.style.color='var(--green)';
    tabLogin.style.borderBottom='2px solid var(--green)';
    tabReg.style.color='var(--text-muted)';
    tabReg.style.borderBottom='2px solid transparent';
    switchTxt.innerHTML="Don't have an account? <a href='#' onclick='switchTab(\"register\");return false;'>Sign up free</a>";
  } else {
    loginDiv.style.display='none';
    regDiv.style.display='';
    tabLogin.style.color='var(--text-muted)';
    tabLogin.style.borderBottom='2px solid transparent';
    tabReg.style.color='var(--green)';
    tabReg.style.borderBottom='2px solid var(--green)';
    switchTxt.innerHTML="Already have an account? <a href='#' onclick='switchTab(\"login\");return false;'>Sign in</a>";
  }
}

// Password strength
const pwInput = document.getElementById('reg_password');
if(pwInput){
  pwInput.addEventListener('input',function(){
    const v=this.value;
    let s=0;
    if(v.length>=8)s++;
    if(/[A-Z]/.test(v))s++;
    if(/[0-9]/.test(v))s++;
    if(/[^A-Za-z0-9]/.test(v))s++;
    const fill=document.getElementById('strengthFill');
    const label=document.getElementById('strengthLabel');
    const levels=[{w:'0%',c:'transparent',t:''},{w:'25%',c:'#ef4444',t:'Weak'},{w:'50%',c:'#f59e0b',t:'Fair'},{w:'75%',c:'#22c55e',t:'Good'},{w:'100%',c:'#16a34a',t:'Strong'}];
    fill.style.width=levels[s].w;
    fill.style.background=levels[s].c;
    label.textContent=levels[s].t;
    label.style.color=levels[s].c;
  });
}
// Init loader
initPageLoader();
</script>
</body>
</html>
