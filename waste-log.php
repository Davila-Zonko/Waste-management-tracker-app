<?php
require_once __DIR__.'/includes/config.php';
requireLogin();
$pageTitle = 'Waste Log';
$uid = $_SESSION['user_id'];

// Handle delete
if($_SERVER['REQUEST_METHOD']==='POST' && ($_POST['action']??'')==='delete'){
  $id = (int)$_POST['id'];
  $chk = $pdo->prepare("SELECT id FROM waste_logs WHERE id=? AND user_id=?");
  $chk->execute([$id,$uid]);
  if($chk->fetch()){
    $pdo->prepare("DELETE FROM waste_logs WHERE id=?")->execute([$id]);
    flash('Entry deleted.','success');
  }
  redirect(BASE_URL.'/waste-log.php');
}

// Handle add/edit
if($_SERVER['REQUEST_METHOD']==='POST' && in_array($_POST['action']??'',['add','edit'])){
  $action = $_POST['action'];
  $cat    = (int)$_POST['category_id'];
  $weight = $_POST['weight'] !== '' ? (float)$_POST['weight'] : null;
  $volume = $_POST['volume'] !== '' ? (float)$_POST['volume'] : null;
  $unit   = $_POST['unit'] ?? 'kg';
  $date   = $_POST['log_date'];
  $notes  = trim($_POST['notes'] ?? '');
  $errors = [];
  if(!$cat)   $errors[] = 'Category is required.';
  if(!$date)  $errors[] = 'Date is required.';
  if($weight !== null && $weight <= 0) $errors[] = 'Weight must be greater than 0.';
  if($volume !== null && $volume <= 0) $errors[] = 'Volume must be greater than 0.';
  if(!$weight && !$volume) $errors[] = 'Enter weight or volume.';

  if(!$errors){
    if($action==='add'){
      $pdo->prepare("INSERT INTO waste_logs(user_id,category_id,weight,volume,unit,log_date,notes) VALUES(?,?,?,?,?,?,?)")
          ->execute([$uid,$cat,$weight,$volume,$unit,$date,$notes]);
      flash('Waste entry added! ♻️','success');
    } else {
      $id = (int)$_POST['id'];
      $chk = $pdo->prepare("SELECT id FROM waste_logs WHERE id=? AND user_id=?");
      $chk->execute([$id,$uid]);
      if($chk->fetch()){
        $pdo->prepare("UPDATE waste_logs SET category_id=?,weight=?,volume=?,unit=?,log_date=?,notes=? WHERE id=?")
            ->execute([$cat,$weight,$volume,$unit,$date,$notes,$id]);
        flash('Entry updated.','success');
      }
    }
    redirect(BASE_URL.'/waste-log.php');
  }
}

// Filters
$filterCat   = (int)($_GET['cat'] ?? 0);
$filterFrom  = $_GET['from'] ?? '';
$filterTo    = $_GET['to']   ?? '';
$q = "SELECT wl.*,wc.name cat_name,wc.icon cat_icon,wc.color cat_color FROM waste_logs wl JOIN waste_categories wc ON wl.category_id=wc.id WHERE wl.user_id=?";
$params = [$uid];
if($filterCat){ $q .= " AND wl.category_id=?"; $params[]=$filterCat; }
if($filterFrom){ $q .= " AND wl.log_date>=?"; $params[]=$filterFrom; }
if($filterTo)  { $q .= " AND wl.log_date<=?"; $params[]=$filterTo; }
$q .= " ORDER BY wl.log_date DESC, wl.id DESC";
$logs = $pdo->prepare($q); $logs->execute($params); $logs = $logs->fetchAll();

$categories = $pdo->query("SELECT * FROM waste_categories ORDER BY name")->fetchAll();
$editEntry = null;
if(isset($_GET['edit'])){
  $s=$pdo->prepare("SELECT * FROM waste_logs WHERE id=? AND user_id=?");
  $s->execute([(int)$_GET['edit'],$uid]); $editEntry=$s->fetch();
}
$showModal = isset($_GET['action']) && $_GET['action']==='add' || $editEntry || !empty($errors);

include __DIR__.'/includes/header.php';
?>

<div class="page-header">
  <div class="flex justify-between items-center flex-wrap gap-12">
    <div>
      <h1 class="page-title">♻️ Waste <span>Log</span></h1>
      <p class="page-subtitle">Track every entry - every kilogram counts.</p>
    </div>
    <button class="btn btn-primary" onclick="openModal()"><i class="fa fa-plus"></i> Add Entry</button>
  </div>
</div>

<!-- Filters -->
<div class="card reveal" style="margin-bottom:24px;">
  <form method="get" class="flex flex-wrap gap-12 items-center">
    <div style="flex:1;min-width:160px;">
      <label class="form-label">Category</label>
      <select name="cat" class="form-control" style="padding:10px 14px;">
        <option value="">All Categories</option>
        <?php foreach($categories as $c): ?>
        <option value="<?=$c['id']?>" <?= $filterCat==$c['id']?'selected':'' ?>><?= $c['icon'].' '.sanitize($c['name']) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div style="flex:1;min-width:140px;">
      <label class="form-label">From</label>
      <input type="date" name="from" class="form-control" style="padding:10px 14px;" value="<?= $filterFrom ?>">
    </div>
    <div style="flex:1;min-width:140px;">
      <label class="form-label">To</label>
      <input type="date" name="to" class="form-control" style="padding:10px 14px;" value="<?= $filterTo ?>">
    </div>
    <div style="display:flex;gap:8px;align-self:flex-end;">
      <button type="submit" class="btn btn-primary btn-sm"><i class="fa fa-filter"></i> Filter</button>
      <a href="<?= BASE_URL ?>/waste-log.php" class="btn btn-outline btn-sm">Clear</a>
    </div>
  </form>
</div>

<!-- Log table -->
<div class="card reveal">
  <?php if(empty($logs)): ?>
  <div style="text-align:center;padding:60px 20px;color:var(--text-subtle);">
    <div style="font-size:3.5rem;margin-bottom:16px;">📋</div>
    <h3 style="color:var(--text-muted);margin-bottom:8px;">No entries found</h3>
    <p style="margin-bottom:24px;">Start logging your waste to track your recycling impact.</p>
    <button class="btn btn-primary" onclick="openModal()"><i class="fa fa-plus"></i> Add First Entry</button>
  </div>
  <?php else: ?>
  <div class="flex justify-between items-center mb-16" style="margin-bottom:16px;">
    <span style="font-size:.9rem;color:var(--text-muted);"><?= count($logs) ?> entr<?= count($logs)===1?'y':'ies' ?> found</span>
    <input type="text" id="searchInput" placeholder="🔍 Search entries…" class="form-control" style="width:220px;padding:8px 14px;" oninput="filterTable('searchInput','logTable')">
  </div>
  <div class="table-wrap">
    <table id="logTable">
      <thead>
        <tr>
          <th>Category</th><th>Weight/Volume</th><th>Date</th><th>Notes</th><th>Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach($logs as $log): ?>
        <tr>
          <td>
            <div style="display:flex;align-items:center;gap:10px;">
              <div style="width:32px;height:32px;border-radius:8px;background:<?= htmlspecialchars($log['cat_color']) ?>22;display:flex;align-items:center;justify-content:center;">
                <?= $log['cat_icon'] ?>
              </div>
              <span style="font-weight:500;"><?= sanitize($log['cat_name']) ?></span>
            </div>
          </td>
          <td>
            <strong><?= $log['weight'] ? $log['weight'].'&nbsp;kg' : ($log['volume'].'&nbsp;'.$log['unit']) ?></strong>
          </td>
          <td><?= date('M j, Y',strtotime($log['log_date'])) ?></td>
          <td style="color:var(--text-muted);font-size:.85rem;max-width:200px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;">
            <?= $log['notes'] ? sanitize($log['notes']) : '—' ?>
          </td>
          <td>
            <div style="display:flex;gap:6px;">
              <a href="?edit=<?= $log['id'] ?>" class="btn btn-outline btn-sm"><i class="fa fa-pencil"></i></a>
              <button onclick="deleteEntry(<?= $log['id'] ?>)" class="btn btn-danger btn-sm"><i class="fa fa-trash"></i></button>
            </div>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php endif; ?>
</div>

<!-- Add/Edit Modal -->
<div class="modal-overlay <?= $showModal?'open':'' ?>" id="entryModal">
  <div class="modal">
    <div class="modal-header">
      <h3><?= $editEntry ? '✏️ Edit Entry' : '➕ New Waste Entry' ?></h3>
      <button class="modal-close" onclick="closeModal()">×</button>
    </div>
    <?php if(!empty($errors)): ?>
    <div class="flash flash-error" style="position:static;animation:none;margin-bottom:16px;max-width:none;">
      <?= implode('<br>',array_map('sanitize',$errors)) ?>
    </div>
    <?php endif; ?>
    <form method="post">
      <input type="hidden" name="action" value="<?= $editEntry?'edit':'add' ?>">
      <?php if($editEntry): ?><input type="hidden" name="id" value="<?= $editEntry['id'] ?>"><?php endif; ?>
      <div class="form-group">
        <label class="form-label">Category *</label>
        <select name="category_id" class="form-control" required>
          <option value="">Select category…</option>
          <?php foreach($categories as $c): ?>
          <option value="<?=$c['id']?>" <?= ($editEntry && $editEntry['category_id']==$c['id'])||(!$editEntry && isset($_POST['category_id']) && $_POST['category_id']==$c['id'])?'selected':'' ?>>
            <?= $c['icon'].' '.sanitize($c['name']) ?>
          </option>
          <?php endforeach; ?>
        </select>
      </div>
      <div style="display:grid;grid-template-columns:1fr 1fr;gap:14px;">
        <div class="form-group">
          <label class="form-label">Weight (kg)</label>
          <input type="number" name="weight" step="0.01" min="0.01" class="form-control"
            placeholder="e.g. 2.5"
            value="<?= $editEntry ? $editEntry['weight'] : ($_POST['weight']??'') ?>">
        </div>
        <div class="form-group">
          <label class="form-label">Volume (liters)</label>
          <input type="number" name="volume" step="0.01" min="0.01" class="form-control"
            placeholder="e.g. 1.5"
            value="<?= $editEntry ? $editEntry['volume'] : ($_POST['volume']??'') ?>">
        </div>
      </div>
      <div class="form-group">
        <label class="form-label">Date *</label>
        <input type="date" name="log_date" class="form-control" required
          value="<?= $editEntry ? $editEntry['log_date'] : ($_POST['log_date'] ?? date('Y-m-d')) ?>">
      </div>
      <div class="form-group">
        <label class="form-label">Notes (optional)</label>
        <textarea name="notes" class="form-control" rows="2" placeholder="Any details…"><?= $editEntry ? sanitize($editEntry['notes']) : sanitize($_POST['notes']??'') ?></textarea>
      </div>
      <div style="display:flex;gap:10px;">
        <button type="submit" class="btn btn-primary" style="flex:1;"><?= $editEntry ? '<i class="fa fa-check"></i> Update' : '<i class="fa fa-plus"></i> Add Entry' ?></button>
        <button type="button" class="btn btn-outline" onclick="closeModal()">Cancel</button>
      </div>
    </form>
  </div>
</div>

<!-- Delete form -->
<form id="deleteForm" method="post" style="display:none;">
  <input type="hidden" name="action" value="delete">
  <input type="hidden" name="id" id="deleteId">
</form>

<script>
function openModal(){ document.getElementById('entryModal').classList.add('open'); }
function closeModal(){
  document.getElementById('entryModal').classList.remove('open');
  if(window.location.search.includes('edit')) history.replaceState(null,'','/ecotrack/waste-log.php');
}
function deleteEntry(id){
  confirmAction('Delete this waste entry? This cannot be undone.', () => {
    document.getElementById('deleteId').value = id;
    document.getElementById('deleteForm').submit();
  });
}
</script>

<?php include __DIR__.'/includes/footer.php'; ?>
