<?php
require_once __DIR__.'/../includes/config.php';
requireAdmin();
$pageTitle = 'Admin Panel';

// Stats
$totalUsers    = $pdo->query("SELECT COUNT(*) FROM users WHERE role='user'")->fetchColumn();
$totalWaste    = $pdo->query("SELECT COALESCE(SUM(weight),0) FROM waste_logs")->fetchColumn();
$totalPickups  = $pdo->query("SELECT COUNT(*) FROM pickups")->fetchColumn();
$pendingPickups= $pdo->query("SELECT COUNT(*) FROM pickups WHERE status='pending'")->fetchColumn();

// User list
$users = $pdo->query("SELECT u.*,(SELECT COUNT(*) FROM waste_logs WHERE user_id=u.id) log_count FROM users u ORDER BY u.created_at DESC")->fetchAll();

// Pickup management
if($_SERVER['REQUEST_METHOD']==='POST'){
  $pid    = (int)$_POST['pickup_id'];
  $status = $_POST['status']??'';
  if(in_array($status,['confirmed','cancelled','completed'])){
    $pdo->prepare("UPDATE pickups SET status=? WHERE id=?")->execute([$status,$pid]);
    // Notify user
    $pu = $pdo->prepare("SELECT p.*,u.id uid FROM pickups p JOIN users u ON p.user_id=u.id WHERE p.id=?");
    $pu->execute([$pid]); $pu=$pu->fetch();
    if($pu){
      $pdo->prepare("INSERT INTO notifications(user_id,message,type) VALUES(?,?,?)")
          ->execute([$pu['uid'],"📢 Your pickup on ".date('M j',strtotime($pu['pickup_date']))." has been ".ucfirst($status)." by admin.",'info']);
    }
    flash('Pickup status updated.'); redirect(BASE_URL.'/admin/index.php');
  }
  // Deactivate/reactivate user
  if(($_POST['action']??'')==='toggle_user'){
    $uid2=(int)$_POST['user_id'];
    if($uid2!==$_SESSION['user_id']){
      $cur=$pdo->prepare("SELECT is_active FROM users WHERE id=?"); $cur->execute([$uid2]); $cur=$cur->fetchColumn();
      $pdo->prepare("UPDATE users SET is_active=? WHERE id=?")->execute([$cur?0:1,$uid2]);
      flash('User status updated.'); redirect(BASE_URL.'/admin/index.php');
    }
  }
}

// All pickups pending
$pendingList = $pdo->query("SELECT p.*,u.name uname,u.email uemail FROM pickups p JOIN users u ON p.user_id=u.id WHERE p.status='pending' ORDER BY p.pickup_date,p.time_slot")->fetchAll();

// System-wide waste by category
$sysCats = $pdo->query("SELECT wc.name,wc.icon,wc.color,COALESCE(SUM(wl.weight),0) total FROM waste_categories wc LEFT JOIN waste_logs wl ON wl.category_id=wc.id GROUP BY wc.id ORDER BY total DESC")->fetchAll();

include __DIR__.'/../includes/header.php';
?>

<div class="page-header">
  <h1 class="page-title"><span>Admin</span> Panel</h1>
  <p class="page-subtitle">System overview, user management, and pickup control.</p>
</div>

<!-- System stats -->
<div class="card-grid card-grid-4" style="margin-bottom:24px;">
  <div class="card stat-card"><div class="stat-icon green">👥</div><div class="stat-value"><?=$totalUsers?></div><div class="stat-label">Total Users</div></div>
  <div class="card stat-card"><div class="stat-icon blue">⚖️</div><div class="stat-value"><?=round($totalWaste,1)?></div><div class="stat-label">Total Waste (kg)</div></div>
  <div class="card stat-card"><div class="stat-icon gold">🚚</div><div class="stat-value"><?=$totalPickups?></div><div class="stat-label">Total Pickups</div></div>
  <div class="card stat-card"><div class="stat-icon purple">⏳</div><div class="stat-value"><?=$pendingPickups?></div><div class="stat-label">Pending Pickups</div></div>
</div>

<!-- Pending pickups -->
<?php if($pendingList): ?>
<div class="card reveal" style="margin-bottom:24px;">
  <h3 style="margin-bottom:20px;">⏳ Pending Pickup Requests</h3>
  <div class="table-wrap">
    <table>
      <thead><tr><th>User</th><th>Type</th><th>Date</th><th>Slot</th><th>Actions</th></tr></thead>
      <tbody>
        <?php foreach($pendingList as $p): ?>
        <tr>
          <td><strong><?=sanitize($p['uname'])?></strong><br><small style="color:var(--text-muted);"><?=sanitize($p['uemail'])?></small></td>
          <td><?=sanitize($p['waste_type'])?></td>
          <td><?=date('M j, Y',strtotime($p['pickup_date']))?></td>
          <td><?=$p['time_slot']?></td>
          <td>
            <form method="post" style="display:flex;gap:6px;">
              <input type="hidden" name="pickup_id" value="<?=$p['id']?>">
              <button name="status" value="confirmed" class="btn btn-primary btn-sm"><i class="fa fa-check"></i> Confirm</button>
              <button name="status" value="cancelled" class="btn btn-danger btn-sm"><i class="fa fa-times"></i> Cancel</button>
            </form>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
<?php endif; ?>

<!-- Users table -->
<div class="card reveal" style="margin-bottom:24px;">
  <div class="flex justify-between items-center" style="margin-bottom:16px;">
    <h3>👥 User Management</h3>
    <input type="text" id="userSearch" placeholder="🔍 Search users…" class="form-control" style="width:220px;padding:8px 14px;" oninput="filterTable('userSearch','usersTable')">
  </div>
  <div class="table-wrap">
    <table id="usersTable">
      <thead><tr><th>Name</th><th>Email</th><th>Role</th><th>Entries</th><th>Joined</th><th>Status</th><th>Action</th></tr></thead>
      <tbody>
        <?php foreach($users as $u): ?>
        <tr>
          <td><strong><?=sanitize($u['name'])?></strong></td>
          <td style="color:var(--text-muted);font-size:.85rem;"><?=sanitize($u['email'])?></td>
          <td><span class="badge badge-<?=$u['role']==='admin'?'gold':'green'?>"><?=ucfirst($u['role'])?></span></td>
          <td><?=$u['log_count']?></td>
          <td style="font-size:.85rem;"><?=date('M j, Y',strtotime($u['created_at']))?></td>
          <td><span class="badge badge-<?=$u['is_active']?'green':'red'?>"><?=$u['is_active']?'Active':'Inactive'?></span></td>
          <td>
            <?php if($u['id']!==$_SESSION['user_id']): ?>
            <form method="post" style="display:inline;">
              <input type="hidden" name="action" value="toggle_user">
              <input type="hidden" name="user_id" value="<?=$u['id']?>">
              <button type="submit" class="btn btn-outline btn-sm"><?=$u['is_active']?'Deactivate':'Activate'?></button>
            </form>
            <?php else: ?><span style="font-size:.8rem;color:var(--text-subtle);">You</span><?php endif; ?>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<!-- System waste breakdown chart -->
<div class="card-grid card-grid-2 reveal">
  <div class="card chart-card">
    <div class="chart-header"><span class="chart-title">🌍 System-wide Waste by Category</span></div>
    <canvas id="sysChart" style="max-height:260px;"></canvas>
  </div>
  <div class="card">
    <h3 style="margin-bottom:16px;">📊 Category Totals</h3>
    <div style="display:flex;flex-direction:column;gap:10px;">
      <?php $sysTotal=array_sum(array_column($sysCats,'total')); ?>
      <?php foreach($sysCats as $c): ?>
      <?php $s=$sysTotal>0?round(($c['total']/$sysTotal)*100):0; ?>
      <div>
        <div class="flex justify-between" style="margin-bottom:4px;font-size:.87rem;">
          <span><?=$c['icon']?> <?=sanitize($c['name'])?></span>
          <span style="font-weight:600;"><?=round($c['total'],1)?>kg</span>
        </div>
        <div class="progress-bar"><div class="progress-fill" style="width:<?=$s?>%;background:<?=htmlspecialchars($c['color'])?>"></div></div>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</div>

<script>
const sysCatD=<?=json_encode(array_values(array_map(fn($c)=>['name'=>$c['name'],'total'=>round((float)$c['total'],2),'color'=>$c['color'],'icon'=>$c['icon']],$sysCats)))?>;
new Chart(document.getElementById('sysChart'),{
  type:'pie',
  data:{
    labels:sysCatD.map(c=>c.icon+' '+c.name),
    datasets:[{data:sysCatD.map(c=>c.total||0.01),backgroundColor:sysCatD.map(c=>c.color+'55'),borderColor:sysCatD.map(c=>c.color),borderWidth:2,hoverOffset:10}]
  },
  options:{responsive:true,maintainAspectRatio:true,plugins:{legend:{position:'bottom',labels:{padding:12}}}}
});
</script>

<?php include __DIR__.'/../includes/footer.php'; ?>
