<?php
require_once __DIR__.'/includes/config.php';
requireLogin();
$pageTitle = 'Settings';
$uid = $_SESSION['user_id'];
$user = currentUser($pdo);
$errors=[]; $tab=$_GET['tab']??'profile';

if($_SERVER['REQUEST_METHOD']==='POST'){
  $action=$_POST['action']??'';
  // Profile update
  if($action==='profile'){
    $name     = trim($_POST['name']??'');
    $location = trim($_POST['location']??'');
    if(!$name){ $errors[]='Name cannot be empty.'; }
    else {
      // Avatar upload
      $avatar = $user['avatar'];
      if(!empty($_FILES['avatar']['name'])){
        $ext = strtolower(pathinfo($_FILES['avatar']['name'],PATHINFO_EXTENSION));
        if(!in_array($ext,['jpg','jpeg','png','gif','webp'])){ $errors[]='Avatar must be an image.'; }
        else {
          $fname = 'u'.$uid.'_'.time().'.'.$ext;
          move_uploaded_file($_FILES['avatar']['tmp_name'], __DIR__.'/uploads/avatars/'.$fname);
          $avatar = $fname;
        }
      }
      if(!$errors){
        $pdo->prepare("UPDATE users SET name=?,location=?,avatar=? WHERE id=?")
            ->execute([$name,$location,$avatar,$uid]);
        flash('Profile updated! ✅');
        redirect(BASE_URL.'/settings.php?tab=profile');
      }
    }
  }
  // Password change
  if($action==='password'){
    $tab='password';
    $current = $_POST['current']??'';
    $new     = $_POST['new_password']??'';
    $confirm = $_POST['confirm']??'';
    if(!password_verify($current,$user['password'])){ $errors[]='Current password is incorrect.'; }
    elseif(strlen($new)<8||!preg_match('/[a-zA-Z]/',$new)||!preg_match('/[0-9]/',$new)){ $errors[]='New password: 8+ chars, letters & numbers.'; }
    elseif($new!==$confirm){ $errors[]='Passwords do not match.'; }
    else {
      $pdo->prepare("UPDATE users SET password=? WHERE id=?")->execute([password_hash($new,PASSWORD_DEFAULT),$uid]);
      flash('Password changed! 🔐');
      redirect(BASE_URL.'/settings.php?tab=password');
    }
  }
  // Preferences
  if($action==='prefs'){
    $unit  = in_array($_POST['unit']??'',['kg','liters'])?$_POST['unit']:'kg';
    $email_n = isset($_POST['email_notifications'])?1:0;
    $app_n   = isset($_POST['app_notifications'])?1:0;
    $pdo->prepare("UPDATE users SET preferred_unit=?,email_notifications=?,app_notifications=? WHERE id=?")
        ->execute([$unit,$email_n,$app_n,$uid]);
    flash('Preferences saved! ⚙️');
    redirect(BASE_URL.'/settings.php?tab=prefs');
  }
}
$user = currentUser($pdo); // Reload
include __DIR__.'/includes/header.php';
?>

<div class="page-header">
  <h1 class="page-title">⚙️ <span>Settings</span></h1>
  <p class="page-subtitle">Manage your profile, security and preferences.</p>
</div>

<div style="display:grid;grid-template-columns:240px 1fr;gap:24px;align-items:start;">
  <!-- Sidebar -->
  <div class="card" style="padding:16px;">
    <?php $tabs=[
      ['id'=>'profile','icon'=>'fa-user','label'=>'Profile'],
      ['id'=>'password','icon'=>'fa-lock','label'=>'Password'],
      ['id'=>'prefs','icon'=>'fa-gear','label'=>'Preferences'],
    ]; ?>
    <?php foreach($tabs as $t): ?>
    <a href="?tab=<?=$t['id']?>" style="display:flex;align-items:center;gap:10px;padding:12px 14px;border-radius:10px;font-size:.9rem;font-weight:500;color:<?=$tab===$t['id']?'var(--green)':'var(--text-muted)'?>;background:<?=$tab===$t['id']?'rgba(34,197,94,.1)':'transparent'?>;margin-bottom:4px;transition:all .2s;">
      <i class="fa <?=$t['icon']?>"></i> <?=$t['label']?>
    </a>
    <?php endforeach; ?>
  </div>

  <!-- Content -->
  <div class="card reveal">
    <?php if($errors): ?>
    <div class="flash flash-error" style="position:static;animation:none;margin-bottom:20px;max-width:none;">
      <?= implode('<br>',array_map('sanitize',$errors)) ?>
    </div>
    <?php endif; ?>

    <?php if($tab==='profile'): ?>
    <h3 style="margin-bottom:24px;">👤 Profile Information</h3>
    <div style="display:flex;align-items:center;gap:20px;margin-bottom:28px;padding-bottom:28px;border-bottom:1px solid var(--border);">
      <div style="width:80px;height:80px;border-radius:50%;border:3px solid var(--green);overflow:hidden;background:linear-gradient(135deg,var(--green-deep),var(--green-dark));display:flex;align-items:center;justify-content:center;color:#fff;font-size:2rem;font-weight:700;flex-shrink:0;">
        <?php if($user['avatar']): ?>
          <img src="<?=BASE_URL?>/uploads/avatars/<?=htmlspecialchars($user['avatar'])?>" style="width:100%;height:100%;object-fit:cover;" alt="avatar">
        <?php else: echo strtoupper(substr($user['name'],0,1)); endif; ?>
      </div>
      <div>
        <div style="font-weight:700;font-size:1.1rem;"><?=sanitize($user['name'])?></div>
        <div style="color:var(--text-muted);font-size:.88rem;"><?=sanitize($user['email'])?></div>
        <div style="margin-top:6px;"><span class="badge badge-<?=$user['role']==='admin'?'gold':'green'?>"><?=ucfirst($user['role'])?></span></div>
      </div>
    </div>
    <form method="post" enctype="multipart/form-data">
      <input type="hidden" name="action" value="profile">
      <div class="form-group">
        <label class="form-label">Profile Photo</label>
        <input type="file" name="avatar" class="form-control" accept="image/*" style="padding:10px;">
      </div>
      <div class="form-group">
        <label class="form-label">Full Name *</label>
        <div class="input-icon"><i class="icon fa fa-user"></i>
          <input type="text" name="name" class="form-control" value="<?=sanitize($user['name'])?>" required>
        </div>
      </div>
      <div class="form-group">
        <label class="form-label">Location</label>
        <div class="input-icon"><i class="icon fa fa-location-dot"></i>
          <input type="text" name="location" class="form-control" value="<?=sanitize($user['location']??'')?>" placeholder="City, Country">
        </div>
      </div>
      <button type="submit" class="btn btn-primary"><i class="fa fa-check"></i> Save Changes</button>
    </form>

    <?php elseif($tab==='password'): ?>
    <h3 style="margin-bottom:24px;">🔐 Change Password</h3>
    <form method="post">
      <input type="hidden" name="action" value="password">
      <div class="form-group">
        <label class="form-label">Current Password</label>
        <div class="input-icon"><i class="icon fa fa-lock"></i>
          <input type="password" name="current" class="form-control" required>
          <button type="button" class="toggle-pass"><i class="fa fa-eye"></i></button>
        </div>
      </div>
      <div class="form-group">
        <label class="form-label">New Password</label>
        <div class="input-icon"><i class="icon fa fa-lock"></i>
          <input type="password" name="new_password" class="form-control" required>
          <button type="button" class="toggle-pass"><i class="fa fa-eye"></i></button>
        </div>
      </div>
      <div class="form-group">
        <label class="form-label">Confirm New Password</label>
        <div class="input-icon"><i class="icon fa fa-lock"></i>
          <input type="password" name="confirm" class="form-control" required>
          <button type="button" class="toggle-pass"><i class="fa fa-eye"></i></button>
        </div>
      </div>
      <button type="submit" class="btn btn-primary"><i class="fa fa-shield-halved"></i> Update Password</button>
    </form>

    <?php elseif($tab==='prefs'): ?>
    <h3 style="margin-bottom:24px;">⚙️ Preferences</h3>
    <form method="post">
      <input type="hidden" name="action" value="prefs">
      <div class="form-group">
        <label class="form-label">Preferred Unit</label>
        <div style="display:flex;gap:12px;margin-top:4px;">
          <?php foreach(['kg'=>'Kilograms (kg)','liters'=>'Liters (L)'] as $v=>$l): ?>
          <label style="display:flex;align-items:center;gap:8px;cursor:pointer;padding:12px 18px;border-radius:10px;border:1.5px solid <?=$user['preferred_unit']===$v?'var(--green)':'var(--border)'?>;flex:1;transition:all .2s;"
                 onclick="this.style.borderColor='var(--green)';this.parentElement.querySelectorAll('label').forEach(l=>l!==this&&(l.style.borderColor='var(--border)'))">
            <input type="radio" name="unit" value="<?=$v?>" <?=$user['preferred_unit']===$v?'checked':''?> style="accent-color:var(--green);">
            <?=$l?>
          </label>
          <?php endforeach; ?>
        </div>
      </div>
      <div class="form-group">
        <label class="form-label">Notifications</label>
        <div style="display:flex;flex-direction:column;gap:12px;margin-top:8px;">
          <label style="display:flex;align-items:center;justify-content:space-between;padding:14px 16px;border-radius:12px;border:1px solid var(--border);cursor:pointer;">
            <div>
              <div style="font-weight:500;">📧 Email Notifications</div>
              <div style="font-size:.8rem;color:var(--text-muted);">Pickup reminders, badge alerts</div>
            </div>
            <input type="checkbox" name="email_notifications" value="1" <?=$user['email_notifications']?'checked':''?> style="width:20px;height:20px;accent-color:var(--green);cursor:pointer;">
          </label>
          <label style="display:flex;align-items:center;justify-content:space-between;padding:14px 16px;border-radius:12px;border:1px solid var(--border);cursor:pointer;">
            <div>
              <div style="font-weight:500;">🔔 In-App Notifications</div>
              <div style="font-size:.8rem;color:var(--text-muted);">Shown in the dashboard panel</div>
            </div>
            <input type="checkbox" name="app_notifications" value="1" <?=$user['app_notifications']?'checked':''?> style="width:20px;height:20px;accent-color:var(--green);cursor:pointer;">
          </label>
        </div>
      </div>
      <button type="submit" class="btn btn-primary"><i class="fa fa-floppy-disk"></i> Save Preferences</button>
    </form>
    <?php endif; ?>
  </div>
</div>

<?php include __DIR__.'/includes/footer.php'; ?>
