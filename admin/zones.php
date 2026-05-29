<?php
require_once __DIR__.'/../includes/config.php';
requireAdmin();
$pageTitle = 'Pickup Zones';

if($_SERVER['REQUEST_METHOD']==='POST'){
  $action = $_POST['action']??'';
  if($action==='add'){
    $name = trim($_POST['name']??'');
    $desc = trim($_POST['description']??'');
    if($name){
      $pdo->prepare("INSERT INTO pickup_zones(name,description) VALUES(?,?)")->execute([$name,$desc]);
      flash('Zone added!');
    }
    redirect(BASE_URL.'/admin/zones.php');
  }
  if($action==='toggle'){
    $id=(int)$_POST['id'];
    $cur=$pdo->prepare("SELECT is_active FROM pickup_zones WHERE id=?");$cur->execute([$id]);$cur=$cur->fetchColumn();
    $pdo->prepare("UPDATE pickup_zones SET is_active=? WHERE id=?")->execute([$cur?0:1,$id]);
    flash('Zone status updated.');
    redirect(BASE_URL.'/admin/zones.php');
  }
}

$zones=$pdo->query("SELECT pz.*,(SELECT COUNT(*) FROM pickups WHERE zone_id=pz.id) pickup_count FROM pickup_zones pz ORDER BY pz.name")->fetchAll();

include __DIR__.'/../includes/header.php';
?>
<div class="page-header">
  <div class="flex justify-between items-center flex-wrap gap-12">
    <div>
      <h1 class="page-title">🗺️ Pickup <span>Zones</span></h1>
      <p class="page-subtitle">Define geographic zones for waste pickup coverage.</p>
    </div>
    <button class="btn btn-primary" onclick="document.getElementById('zoneModal').classList.add('open')"><i class="fa fa-plus"></i> Add Zone</button>
  </div>
</div>

<div class="card-grid card-grid-2 reveal">
  <?php foreach($zones as $z): ?>
  <div class="card" style="display:flex;flex-direction:column;gap:14px;">
    <div class="flex justify-between items-center">
      <h3 style="font-size:1rem;"><?=sanitize($z['name'])?></h3>
      <span class="badge badge-<?=$z['is_active']?'green':'gray'?>"><?=$z['is_active']?'Active':'Inactive'?></span>
    </div>
    <?php if($z['description']): ?><p style="font-size:.88rem;color:var(--text-muted);"><?=sanitize($z['description'])?></p><?php endif; ?>
    <div class="flex justify-between items-center" style="margin-top:auto;">
      <span style="font-size:.82rem;color:var(--text-subtle);"><i class="fa fa-truck"></i> <?=$z['pickup_count']?> pickups</span>
      <form method="post">
        <input type="hidden" name="action" value="toggle">
        <input type="hidden" name="id" value="<?=$z['id']?>">
        <button type="submit" class="btn btn-outline btn-sm"><?=$z['is_active']?'Deactivate':'Activate'?></button>
      </form>
    </div>
  </div>
  <?php endforeach; ?>
</div>

<!-- Add Zone Modal -->
<div class="modal-overlay" id="zoneModal">
  <div class="modal" style="max-width:440px;">
    <div class="modal-header">
      <h3>➕ Add Pickup Zone</h3>
      <button class="modal-close" onclick="document.getElementById('zoneModal').classList.remove('open')">×</button>
    </div>
    <form method="post">
      <input type="hidden" name="action" value="add">
      <div class="form-group">
        <label class="form-label">Zone Name *</label>
        <input type="text" name="name" class="form-control" required placeholder="e.g. Zone D - East Side">
      </div>
      <div class="form-group">
        <label class="form-label">Description</label>
        <textarea name="description" class="form-control" rows="2" placeholder="Coverage area details…"></textarea>
      </div>
      <div style="display:flex;gap:10px;">
        <button type="submit" class="btn btn-primary" style="flex:1;">Add Zone</button>
        <button type="button" class="btn btn-outline" onclick="document.getElementById('zoneModal').classList.remove('open')">Cancel</button>
      </div>
    </form>
  </div>
</div>

<?php include __DIR__.'/../includes/footer.php'; ?>
