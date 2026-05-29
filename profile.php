<?php
require_once __DIR__.'/includes/config.php';
requireLogin();
$pageTitle = 'My Profile';
$uid = $_SESSION['user_id'];
$user = currentUser($pdo);

$totalWaste = $pdo->prepare("SELECT COALESCE(SUM(weight),0) FROM waste_logs WHERE user_id=?");
$totalWaste->execute([$uid]); $totalWaste=round($totalWaste->fetchColumn(),1);

$totalEntries = $pdo->prepare("SELECT COUNT(*) FROM waste_logs WHERE user_id=?");
$totalEntries->execute([$uid]); $totalEntries=$totalEntries->fetchColumn();

$recycledKg = $pdo->prepare("SELECT COALESCE(SUM(wl.weight),0) FROM waste_logs wl JOIN waste_categories wc ON wl.category_id=wc.id WHERE wl.user_id=? AND wc.is_recyclable=1");
$recycledKg->execute([$uid]); $recycledKg=round($recycledKg->fetchColumn(),1);
$pct = $totalWaste>0 ? round(($recycledKg/$totalWaste)*100) : 0;

$badges = $pdo->prepare("SELECT badge_type,earned_at FROM badges WHERE user_id=? ORDER BY earned_at");
$badges->execute([$uid]); $badges=$badges->fetchAll();

$badgeDefs=['50pct'=>['icon'=>'🥉','name'=>'Half Way!'],'75pct'=>['icon'=>'🥈','name'=>'Eco Star'],'100pct'=>['icon'=>'🥇','name'=>'Green Hero']];

include __DIR__.'/includes/header.php';
?>
<div style="max-width:720px;margin:0 auto;">
  <div class="card reveal" style="text-align:center;padding:48px;margin-bottom:24px;">
    <div style="width:100px;height:100px;border-radius:50%;border:4px solid var(--green);overflow:hidden;background:linear-gradient(135deg,var(--green-deep),var(--green-dark));display:flex;align-items:center;justify-content:center;color:#fff;font-size:2.5rem;font-weight:700;margin:0 auto 20px;box-shadow:0 0 0 8px rgba(34,197,94,.12);">
      <?php if($user['avatar']): ?><img src="<?=BASE_URL?>/uploads/avatars/<?=htmlspecialchars($user['avatar'])?>" style="width:100%;height:100%;object-fit:cover;" alt="avatar"><?php else: echo strtoupper(substr($user['name'],0,1)); endif; ?>
    </div>
    <h2 style="font-size:1.8rem;font-weight:800;"><?=sanitize($user['name'])?></h2>
    <p style="color:var(--text-muted);margin-top:4px;"><?=sanitize($user['email'])?></p>
    <?php if($user['location']): ?><p style="color:var(--text-subtle);font-size:.88rem;margin-top:4px;"><i class="fa fa-location-dot"></i> <?=sanitize($user['location'])?></p><?php endif; ?>
    <div style="display:flex;justify-content:center;gap:32px;margin-top:28px;padding-top:24px;border-top:1px solid var(--border);">
      <div><div style="font-family:var(--font-head);font-size:1.6rem;font-weight:800;color:var(--green);"><?=$totalWaste?>kg</div><div style="font-size:.78rem;color:var(--text-muted);">Total Waste</div></div>
      <div><div style="font-family:var(--font-head);font-size:1.6rem;font-weight:800;color:var(--blue);"><?=$pct?>%</div><div style="font-size:.78rem;color:var(--text-muted);">Recycling Rate</div></div>
      <div><div style="font-family:var(--font-head);font-size:1.6rem;font-weight:800;color:var(--gold);"><?=$totalEntries?></div><div style="font-size:.78rem;color:var(--text-muted);">Log Entries</div></div>
    </div>
    <div style="margin-top:20px;"><a href="<?=BASE_URL?>/settings.php" class="btn btn-outline btn-sm"><i class="fa fa-pencil"></i> Edit Profile</a></div>
  </div>
  <?php if($badges): ?>
  <div class="card reveal">
    <h3 style="margin-bottom:20px;">🏅 My Badges</h3>
    <div style="display:flex;gap:16px;flex-wrap:wrap;">
      <?php foreach($badges as $b): ?>
      <?php $def=$badgeDefs[$b['badge_type']]??['icon'=>'🏅','name'=>$b['badge_type']]; ?>
      <div class="badge-item earned">
        <div class="badge-icon"><?=$def['icon']?></div>
        <div class="badge-name"><?=$def['name']?></div>
        <div style="font-size:.68rem;color:var(--text-subtle);"><?=date('M Y',strtotime($b['earned_at']))?></div>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
  <?php endif; ?>
</div>
<?php include __DIR__.'/includes/footer.php'; ?>
