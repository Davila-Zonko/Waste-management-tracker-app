<?php
require_once __DIR__.'/../includes/config.php';
requireAdmin();
$pageTitle = 'Manage Categories';

$errors = [];

// Add
if($_SERVER['REQUEST_METHOD']==='POST' && ($_POST['action']??'')==='add'){
  $name = trim($_POST['name']??'');
  $icon = trim($_POST['icon']??'♻️');
  $color= trim($_POST['color']??'#22c55e');
  $rec  = isset($_POST['is_recyclable'])?1:0;
  if(!$name){ $errors[]='Category name required.'; }
  else {
    $pdo->prepare("INSERT INTO waste_categories(name,icon,color,is_recyclable) VALUES(?,?,?,?)")
        ->execute([$name,$icon,$color,$rec]);
    flash('Category added!'); redirect(BASE_URL.'/admin/categories.php');
  }
}

// Edit
if($_SERVER['REQUEST_METHOD']==='POST' && ($_POST['action']??'')==='edit'){
  $id   = (int)$_POST['id'];
  $name = trim($_POST['name']??'');
  $icon = trim($_POST['icon']??'♻️');
  $color= trim($_POST['color']??'#22c55e');
  $rec  = isset($_POST['is_recyclable'])?1:0;
  if(!$name){ $errors[]='Name required.'; }
  else {
    $pdo->prepare("UPDATE waste_categories SET name=?,icon=?,color=?,is_recyclable=? WHERE id=?")
        ->execute([$name,$icon,$color,$rec,$id]);
    flash('Category updated!'); redirect(BASE_URL.'/admin/categories.php');
  }
}

// Delete
if($_SERVER['REQUEST_METHOD']==='POST' && ($_POST['action']??'')==='delete'){
  $id = (int)$_POST['id'];
  $inUse = $pdo->prepare("SELECT COUNT(*) FROM waste_logs WHERE category_id=?");
  $inUse->execute([$id]);
  if($inUse->fetchColumn()>0){
    flash('Cannot delete: category has existing log entries.','error');
  } else {
    $pdo->prepare("DELETE FROM waste_categories WHERE id=?")->execute([$id]);
    flash('Category deleted.');
  }
  redirect(BASE_URL.'/admin/categories.php');
}

$cats = $pdo->query("SELECT wc.*,(SELECT COUNT(*) FROM waste_logs WHERE category_id=wc.id) usage_count FROM waste_categories wc ORDER BY wc.name")->fetchAll();
$editCat = null;
if(isset($_GET['edit'])){
  foreach($cats as $c){ if($c['id']==(int)$_GET['edit']){ $editCat=$c; break; } }
}
$showModal = isset($_GET['add']) || $editCat || !empty($errors);

include __DIR__.'/../includes/header.php';
?>

<div class="page-header">
  <div class="flex justify-between items-center flex-wrap gap-12">
    <div>
      <h1 class="page-title">🗂️ Waste <span>Categories</span></h1>
      <p class="page-subtitle">Add, edit, or remove waste categories used across the platform.</p>
    </div>
    <a href="?add=1" class="btn btn-primary"><i class="fa fa-plus"></i> Add Category</a>
  </div>
</div>

<div class="card reveal">
  <div class="table-wrap">
    <table>
      <thead><tr><th>Icon</th><th>Name</th><th>Color</th><th>Recyclable</th><th>Usage</th><th>Actions</th></tr></thead>
      <tbody>
        <?php foreach($cats as $c): ?>
        <tr>
          <td style="font-size:1.4rem;"><?=htmlspecialchars($c['icon'])?></td>
          <td><strong><?=sanitize($c['name'])?></strong></td>
          <td>
            <div style="display:flex;align-items:center;gap:8px;">
              <div style="width:20px;height:20px;border-radius:6px;background:<?=htmlspecialchars($c['color'])?>"></div>
              <code style="font-size:.78rem;color:var(--text-muted);"><?=htmlspecialchars($c['color'])?></code>
            </div>
          </td>
          <td><?=$c['is_recyclable']?'<span class="badge badge-green">Yes</span>':'<span class="badge badge-gray">No</span>'?></td>
          <td><span class="badge badge-blue"><?=$c['usage_count']?> entries</span></td>
          <td>
            <div style="display:flex;gap:6px;">
              <a href="?edit=<?=$c['id']?>" class="btn btn-outline btn-sm"><i class="fa fa-pencil"></i></a>
              <?php if($c['usage_count']==0): ?>
              <form method="post" style="display:inline;">
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="id" value="<?=$c['id']?>">
                <button type="submit" class="btn btn-danger btn-sm" onclick="return confirm('Delete this category?')"><i class="fa fa-trash"></i></button>
              </form>
              <?php else: ?>
              <button class="btn btn-outline btn-sm" disabled title="In use" style="opacity:.4;cursor:not-allowed;"><i class="fa fa-trash"></i></button>
              <?php endif; ?>
            </div>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<!-- Add/Edit Modal -->
<div class="modal-overlay <?=$showModal?'open':''?>" id="catModal">
  <div class="modal" style="max-width:460px;">
    <div class="modal-header">
      <h3><?=$editCat?'✏️ Edit Category':'➕ New Category'?></h3>
      <button class="modal-close" onclick="document.getElementById('catModal').classList.remove('open');history.replaceState(null,'','/ecotrack/admin/categories.php')">×</button>
    </div>
    <?php if($errors): ?><div class="flash flash-error" style="position:static;animation:none;margin-bottom:16px;max-width:none;"><?=implode('<br>',array_map('sanitize',$errors))?></div><?php endif; ?>
    <form method="post">
      <input type="hidden" name="action" value="<?=$editCat?'edit':'add'?>">
      <?php if($editCat): ?><input type="hidden" name="id" value="<?=$editCat['id']?>"><?php endif; ?>
      <div class="form-group">
        <label class="form-label">Category Name *</label>
        <input type="text" name="name" class="form-control" value="<?=sanitize($editCat['name']??'')?>" required placeholder="e.g. E-Waste">
      </div>
      <div style="display:grid;grid-template-columns:1fr 1fr;gap:14px;">
        <div class="form-group">
          <label class="form-label">Icon (emoji)</label>
          <input type="text" name="icon" class="form-control" value="<?=htmlspecialchars($editCat['icon']??'♻️')?>" placeholder="♻️" maxlength="5">
        </div>
        <div class="form-group">
          <label class="form-label">Color</label>
          <input type="color" name="color" class="form-control" value="<?=htmlspecialchars($editCat['color']??'#22c55e')?>" style="padding:6px;height:46px;cursor:pointer;">
        </div>
      </div>
      <div class="form-group">
        <label style="display:flex;align-items:center;gap:10px;cursor:pointer;padding:14px;border-radius:12px;border:1px solid var(--border);">
          <input type="checkbox" name="is_recyclable" value="1" <?=($editCat['is_recyclable']??1)?'checked':''?> style="width:18px;height:18px;accent-color:var(--green);">
          <div>
            <div style="font-weight:500;">Is Recyclable</div>
            <div style="font-size:.78rem;color:var(--text-muted);">Counted towards recycling rate</div>
          </div>
        </label>
      </div>
      <div style="display:flex;gap:10px;">
        <button type="submit" class="btn btn-primary" style="flex:1;"><?=$editCat?'Update Category':'Add Category'?></button>
        <button type="button" class="btn btn-outline" onclick="document.getElementById('catModal').classList.remove('open');history.replaceState(null,'','/ecotrack/admin/categories.php')">Cancel</button>
      </div>
    </form>
  </div>
</div>

<?php include __DIR__.'/../includes/footer.php'; ?>
