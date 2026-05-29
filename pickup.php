<?php
require_once __DIR__.'/includes/config.php';
requireLogin();
$pageTitle = 'Pickups';
$uid = $_SESSION['user_id'];

// Cancel
if($_SERVER['REQUEST_METHOD']==='POST' && ($_POST['action']??'')==='cancel'){
  $id = (int)$_POST['id'];
  $s = $pdo->prepare("SELECT * FROM pickups WHERE id=? AND user_id=?");
  $s->execute([$id,$uid]); $p=$s->fetch();
  if($p && $p['status']!=='cancelled'){
    $hoursLeft = (strtotime($p['pickup_date'].' '.(strpos($p['time_slot'],'AM')?substr($p['time_slot'],0,2).':00:00':'12:00:00')) - time()) / 3600;
    if($hoursLeft < 24){ flash('Cannot cancel less than 24 hours before pickup.','error'); }
    else {
      $pdo->prepare("UPDATE pickups SET status='cancelled' WHERE id=?")->execute([$id]);
      flash('Pickup cancelled.','success');
    }
  }
  redirect(BASE_URL.'/pickup.php');
}

// Schedule
$errors = [];
if($_SERVER['REQUEST_METHOD']==='POST' && ($_POST['action']??'')==='schedule'){
  $date     = $_POST['pickup_date'] ?? '';
  $slot     = $_POST['time_slot']   ?? '';
  $type     = trim($_POST['waste_type'] ?? '');
  $zone     = (int)($_POST['zone_id'] ?? 0) ?: null;
  $notes    = trim($_POST['notes'] ?? '');
  if(!$date||!$slot||!$type) $errors[]='All required fields must be filled.';
  elseif(strtotime($date) < strtotime('today')) $errors[]='Please select a future date.';
  if(!$errors){
    // Check slot availability
    $chk = $pdo->prepare("SELECT COUNT(*) FROM pickups WHERE pickup_date=? AND time_slot=? AND status NOT IN ('cancelled')");
    $chk->execute([$date,$slot]);
    if($chk->fetchColumn() >= 5){ $errors[]='That time slot is full. Please choose another.'; }
  }
  if(!$errors){
    $pdo->prepare("INSERT INTO pickups(user_id,zone_id,waste_type,pickup_date,time_slot,notes) VALUES(?,?,?,?,?,?)")
        ->execute([$uid,$zone,$type,$date,$slot,$notes]);
    // Notification
    $pdo->prepare("INSERT INTO notifications(user_id,message,type) VALUES(?,?,?)")
        ->execute([$uid,"🚚 Pickup scheduled for ".date('M j, Y',strtotime($date))." at $slot.",'info']);
    flash('Pickup scheduled! 🚚 You\'ll receive a reminder 24 hours before.','success');
    redirect(BASE_URL.'/pickup.php');
  }
}

$zones    = $pdo->query("SELECT * FROM pickup_zones WHERE is_active=1")->fetchAll();
$upcoming = $pdo->prepare("SELECT p.*,z.name zone_name FROM pickups p LEFT JOIN pickup_zones z ON p.zone_id=z.id WHERE p.user_id=? AND p.pickup_date>=CURDATE() ORDER BY p.pickup_date,p.time_slot");
$upcoming->execute([$uid]); $upcoming=$upcoming->fetchAll();
$past = $pdo->prepare("SELECT p.*,z.name zone_name FROM pickups p LEFT JOIN pickup_zones z ON p.zone_id=z.id WHERE p.user_id=? AND p.pickup_date<CURDATE() ORDER BY p.pickup_date DESC LIMIT 10");
$past->execute([$uid]); $past=$past->fetchAll();

$slots = ['08:00 AM','09:00 AM','10:00 AM','11:00 AM','12:00 PM','01:00 PM','02:00 PM','03:00 PM','04:00 PM'];

// Get booked slot counts for selected date
$bookedDate = $_POST['pickup_date'] ?? date('Y-m-d',strtotime('+1 day'));
$slotCounts = [];
$sc = $pdo->prepare("SELECT time_slot,COUNT(*) cnt FROM pickups WHERE pickup_date=? AND status NOT IN ('cancelled') GROUP BY time_slot");
$sc->execute([$bookedDate]);
foreach($sc->fetchAll() as $r) $slotCounts[$r['time_slot']] = $r['cnt'];

$showModal = (isset($_GET['action']) && $_GET['action']==='schedule') || !empty($errors);

include __DIR__.'/includes/header.php';
?>

<div class="page-header">
  <div class="flex justify-between items-center flex-wrap gap-12">
    <div>
      <h1 class="page-title">🚚 Pickup <span>Scheduling</span></h1>
      <p class="page-subtitle">Schedule, track and manage your waste pickups.</p>
    </div>
    <button class="btn btn-primary" onclick="openSchedule()"><i class="fa fa-calendar-plus"></i> Schedule Pickup</button>
  </div>
</div>

<!-- Upcoming pickups -->
<div class="card reveal" style="margin-bottom:24px;">
  <h3 style="margin-bottom:20px;">📅 Upcoming Pickups</h3>
  <?php if(empty($upcoming)): ?>
  <div style="text-align:center;padding:48px;color:var(--text-subtle);">
    <div style="font-size:3rem;margin-bottom:12px;">🚚</div>
    <p>No upcoming pickups. <a href="#" onclick="openSchedule();return false;">Schedule one now</a></p>
  </div>
  <?php else: ?>
  <div style="display:grid;gap:12px;">
    <?php foreach($upcoming as $p): ?>
    <div style="display:flex;align-items:center;gap:16px;padding:16px 20px;background:var(--bg);border-radius:14px;border:1px solid var(--border);transition:all .2s;"
         onmouseenter="this.style.borderColor='var(--border-strong)'" onmouseleave="this.style.borderColor='var(--border)'">
      <div style="width:50px;height:50px;border-radius:14px;background:rgba(56,189,248,.12);display:flex;align-items:center;justify-content:center;font-size:1.5rem;flex-shrink:0;">
        <?= $p['waste_type']==='Organic'?'🌿':($p['waste_type']==='Plastic'?'🧴':($p['waste_type']==='Glass'?'🍾':'🗑️')) ?>
      </div>
      <div style="flex:1;">
        <div style="font-weight:600;font-size:.95rem;"><?= sanitize($p['waste_type']) ?></div>
        <div style="font-size:.82rem;color:var(--text-muted);margin-top:2px;">
          <i class="fa fa-calendar" style="color:var(--blue);"></i> <?= date('l, M j, Y',strtotime($p['pickup_date'])) ?>
          &nbsp;·&nbsp;<i class="fa fa-clock" style="color:var(--gold);"></i> <?= $p['time_slot'] ?>
          <?php if($p['zone_name']): ?>&nbsp;·&nbsp;<i class="fa fa-location-dot" style="color:var(--green);"></i> <?= sanitize($p['zone_name']) ?><?php endif; ?>
        </div>
      </div>
      <div style="display:flex;align-items:center;gap:10px;">
        <span class="badge badge-<?= $p['status']==='confirmed'?'green':($p['status']==='pending'?'gold':'gray') ?>">
          <?= ucfirst($p['status']) ?>
        </span>
        <?php if($p['status']!=='cancelled'): ?>
        <form method="post" style="display:inline;">
          <input type="hidden" name="action" value="cancel">
          <input type="hidden" name="id" value="<?= $p['id'] ?>">
          <button type="submit" class="btn btn-danger btn-sm" onclick="return confirm('Cancel this pickup?')"><i class="fa fa-times"></i></button>
        </form>
        <?php endif; ?>
      </div>
    </div>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>
</div>

<!-- Past pickups -->
<?php if($past): ?>
<div class="card reveal">
  <h3 style="margin-bottom:20px;">🕐 Past Pickups</h3>
  <div class="table-wrap">
    <table>
      <thead><tr><th>Waste Type</th><th>Date</th><th>Time</th><th>Zone</th><th>Status</th></tr></thead>
      <tbody>
        <?php foreach($past as $p): ?>
        <tr>
          <td><?= sanitize($p['waste_type']) ?></td>
          <td><?= date('M j, Y',strtotime($p['pickup_date'])) ?></td>
          <td><?= $p['time_slot'] ?></td>
          <td><?= $p['zone_name'] ? sanitize($p['zone_name']) : '—' ?></td>
          <td><span class="badge badge-<?= $p['status']==='completed'?'green':($p['status']==='cancelled'?'gray':'blue') ?>"><?= ucfirst($p['status']) ?></span></td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
<?php endif; ?>

<!-- Schedule Modal -->
<div class="modal-overlay <?= $showModal?'open':'' ?>" id="scheduleModal">
  <div class="modal" style="max-width:560px;">
    <div class="modal-header">
      <h3>🗓️ Schedule a Pickup</h3>
      <button class="modal-close" onclick="closeSchedule()">×</button>
    </div>
    <?php if($errors): ?>
    <div class="flash flash-error" style="position:static;animation:none;margin-bottom:16px;max-width:none;">
      <?= implode('<br>',array_map('sanitize',$errors)) ?>
    </div>
    <?php endif; ?>
    <form method="post" id="scheduleForm">
      <input type="hidden" name="action" value="schedule">
      <div style="display:grid;grid-template-columns:1fr 1fr;gap:14px;">
        <div class="form-group">
          <label class="form-label">Waste Type *</label>
          <select name="waste_type" class="form-control" required>
            <option value="">Select type…</option>
            <?php foreach(['Plastic','Glass','Organic','Metal','Paper','Mixed/General'] as $wt): ?>
            <option value="<?=$wt?>"><?=$wt?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-group">
          <label class="form-label">Zone</label>
          <select name="zone_id" class="form-control">
            <option value="">No preference</option>
            <?php foreach($zones as $z): ?>
            <option value="<?=$z['id']?>"><?= sanitize($z['name']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>
      <div class="form-group">
        <label class="form-label">Pickup Date *</label>
        <input type="date" name="pickup_date" id="pickupDate" class="form-control" required
          min="<?= date('Y-m-d',strtotime('+1 day')) ?>"
          value="<?= date('Y-m-d',strtotime('+1 day')) ?>"
          onchange="updateSlots(this.value)">
      </div>
      <div class="form-group">
        <label class="form-label">Time Slot *</label>
        <input type="hidden" name="time_slot" id="selectedSlot" required>
        <div class="time-slot-grid" id="slotGrid">
          <?php foreach($slots as $s): ?>
          <?php $cnt=$slotCounts[$s]??0; $full=$cnt>=5; ?>
          <div class="time-slot <?= $full?'disabled':'' ?>" data-slot="<?= $s ?>" onclick="<?= $full?'':'selectSlot(this)' ?>">
            <?= $s ?><?= $full?' <small style="display:block;font-size:.68rem;color:#ef4444;">Full</small>':'' ?>
          </div>
          <?php endforeach; ?>
        </div>
      </div>
      <div class="form-group">
        <label class="form-label">Notes</label>
        <textarea name="notes" class="form-control" rows="2" placeholder="Access instructions, special requests…"></textarea>
      </div>
      <div style="display:flex;gap:10px;">
        <button type="submit" class="btn btn-primary" style="flex:1;" id="scheduleBtn" disabled>
          <i class="fa fa-calendar-plus"></i> Confirm Pickup
        </button>
        <button type="button" class="btn btn-outline" onclick="closeSchedule()">Cancel</button>
      </div>
    </form>
  </div>
</div>

<script>
function openSchedule(){ document.getElementById('scheduleModal').classList.add('open'); }
function closeSchedule(){ document.getElementById('scheduleModal').classList.remove('open'); }
function selectSlot(el){
  document.querySelectorAll('.time-slot').forEach(s=>s.classList.remove('selected'));
  el.classList.add('selected');
  document.getElementById('selectedSlot').value = el.dataset.slot;
  document.getElementById('scheduleBtn').disabled = false;
}
function updateSlots(date){
  fetch('<?= BASE_URL ?>/api/slot-availability.php?date='+date)
    .then(r=>r.json()).then(data=>{
      const grid = document.getElementById('slotGrid');
      const slots = <?= json_encode($slots) ?>;
      grid.innerHTML = '';
      document.getElementById('selectedSlot').value = '';
      document.getElementById('scheduleBtn').disabled = true;
      slots.forEach(s=>{
        const cnt = data[s]||0; const full = cnt>=5;
        const div = document.createElement('div');
        div.className = 'time-slot'+(full?' disabled':'');
        div.dataset.slot = s;
        div.innerHTML = s+(full?'<small style="display:block;font-size:.68rem;color:#ef4444;">Full</small>':'');
        if(!full) div.onclick = ()=>selectSlot(div);
        grid.appendChild(div);
      });
    });
}
</script>

<?php include __DIR__.'/includes/footer.php'; ?>
