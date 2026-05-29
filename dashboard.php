<?php
require_once __DIR__.'/includes/config.php';
requireLogin();
$pageTitle = 'Dashboard';
$user = currentUser($pdo);

// Stats
$uid = $_SESSION['user_id'];
$totalWaste = $pdo->prepare("SELECT COALESCE(SUM(weight),0) FROM waste_logs WHERE user_id=?");
$totalWaste->execute([$uid]); $totalWaste = round($totalWaste->fetchColumn(),1);

$totalEntries = $pdo->prepare("SELECT COUNT(*) FROM waste_logs WHERE user_id=?");
$totalEntries->execute([$uid]); $totalEntries = $totalEntries->fetchColumn();

$recycledWaste = $pdo->prepare("SELECT COALESCE(SUM(wl.weight),0) FROM waste_logs wl JOIN waste_categories wc ON wl.category_id=wc.id WHERE wl.user_id=? AND wc.is_recyclable=1");
$recycledWaste->execute([$uid]); $recycledWaste = round($recycledWaste->fetchColumn(),1);

$recyclingPct = $totalWaste > 0 ? round(($recycledWaste/$totalWaste)*100) : 0;

$upcomingPickups = $pdo->prepare("SELECT COUNT(*) FROM pickups WHERE user_id=? AND pickup_date >= CURDATE() AND status IN ('pending','confirmed')");
$upcomingPickups->execute([$uid]); $upcomingPickups = $upcomingPickups->fetchColumn();

// Recent logs
$recentLogs = $pdo->prepare("SELECT wl.*,wc.name cat_name,wc.icon cat_icon,wc.color cat_color FROM waste_logs wl JOIN waste_categories wc ON wl.category_id=wc.id WHERE wl.user_id=? ORDER BY wl.log_date DESC,wl.id DESC LIMIT 5");
$recentLogs->execute([$uid]); $recentLogs = $recentLogs->fetchAll();

// Weekly chart data (last 7 days)
$weekly = $pdo->prepare("SELECT DATE(log_date) d, SUM(weight) total FROM waste_logs WHERE user_id=? AND log_date >= DATE_SUB(CURDATE(),INTERVAL 6 DAY) GROUP BY DATE(log_date) ORDER BY d");
$weekly->execute([$uid]); $weeklyData = $weekly->fetchAll();
$chartLabels = []; $chartValues = [];
for($i=6;$i>=0;$i--){
  $day = date('Y-m-d',strtotime("-$i days"));
  $chartLabels[] = date('D',strtotime($day));
  $found = false;
  foreach($weeklyData as $r){ if($r['d']===$day){ $chartValues[]=(float)$r['total']; $found=true; break; } }
  if(!$found) $chartValues[] = 0;
}

// Category breakdown
$catBreakdown = $pdo->prepare("SELECT wc.name,wc.color,wc.icon,COALESCE(SUM(wl.weight),0) total FROM waste_categories wc LEFT JOIN waste_logs wl ON wl.category_id=wc.id AND wl.user_id=? GROUP BY wc.id ORDER BY total DESC");
$catBreakdown->execute([$uid]); $catBreakdown = $catBreakdown->fetchAll();

// Notifications
$notifs = $pdo->prepare("SELECT * FROM notifications WHERE user_id=? AND is_read=0 ORDER BY created_at DESC LIMIT 5");
$notifs->execute([$uid]); $notifs = $notifs->fetchAll();

include __DIR__.'/includes/header.php';
?>

<div class="page-loader" id="pageLoader">
  <div class="loader-icon">🌿</div>
  <div class="loader-bar"><div class="loader-bar-fill"></div></div>
</div>

<!-- Welcome banner -->
<div class="welcome-banner">
  <div class="welcome-text">
    <h2>Good <?= (date('H')<12?'morning':(date('H')<18?'afternoon':'evening')) ?>, <?= sanitize(explode(' ',$user['name'])[0]) ?>! 👋</h2>
    <p>Here's your eco impact summary for today - <?= date('l, F j, Y') ?></p>
  </div>
  <div class="welcome-actions">
    <a href="<?= BASE_URL ?>/waste-log.php?action=add" class="btn btn-primary"><i class="fa fa-plus"></i> Log Waste</a>
    <a href="<?= BASE_URL ?>/pickup.php?action=schedule" class="btn btn-outline" style="color:#fff;border-color:rgba(255,255,255,.4);"><i class="fa fa-truck"></i> Schedule Pickup</a>
  </div>
</div>

<!-- Stat cards -->
<div class="card-grid card-grid-4 mb-24" style="margin-bottom:24px;">
  <div class="card stat-card">
    <div class="stat-icon green">⚖️</div>
    <div class="stat-value" id="statWaste">0</div>
    <div class="stat-label">Total Waste (kg)</div>
    <div class="stat-trend up"><i class="fa fa-arrow-up"></i> Logged</div>
  </div>
  <div class="card stat-card">
    <div class="stat-icon blue">♻️</div>
    <div class="stat-value" id="statRecycled">0</div>
    <div class="stat-label">Recycled (kg)</div>
    <div class="stat-trend up"><i class="fa fa-leaf"></i> Green</div>
  </div>
  <div class="card stat-card">
    <div class="stat-icon gold">📊</div>
    <div class="stat-value" id="statPct">0<span style="font-size:1.2rem;">%</span></div>
    <div class="stat-label">Recycling Rate</div>
    <div class="stat-trend <?= $recyclingPct>=50?'up':'down' ?>"><?= $recyclingPct>=50?'✅ On track':'⚠️ Needs work' ?></div>
  </div>
  <div class="card stat-card">
    <div class="stat-icon purple">🚚</div>
    <div class="stat-value" id="statPickup">0</div>
    <div class="stat-label">Upcoming Pickups</div>
    <div class="stat-trend up"><i class="fa fa-calendar"></i> Scheduled</div>
  </div>
</div>

<!-- Charts row -->
<div class="card-grid card-grid-2" style="margin-bottom:24px;">
  <div class="card chart-card reveal">
    <div class="chart-header">
      <span class="chart-title">📈 Weekly Waste Trend</span>
      <a href="<?= BASE_URL ?>/analytics.php" style="font-size:.8rem;color:var(--text-muted);">View all →</a>
    </div>
    <canvas id="weeklyChart"></canvas>
  </div>
  <div class="card chart-card reveal">
    <div class="chart-header">
      <span class="chart-title">🍩 Waste by Category</span>
    </div>
    <canvas id="catChart"></canvas>
  </div>
</div>

<!-- Recycling ring + Recent logs -->
<div class="card-grid card-grid-2" style="margin-bottom:24px;">
  <div class="card reveal" style="display:flex;flex-direction:column;align-items:center;gap:20px;padding:36px 28px;">
    <h3 style="font-size:1rem;font-weight:700;align-self:flex-start;">♻️ Recycling Rate</h3>
    <div class="circle-progress" style="width:160px;height:160px;">
      <svg id="recycleRingSvg" width="160" height="160" viewBox="0 0 160 160">
        <circle class="track" cx="80" cy="80" r="70" stroke-width="12"/>
        <circle class="fill" cx="80" cy="80" r="70" stroke-width="12"
          stroke-dasharray="439.82" stroke-dashoffset="439.82"/>
      </svg>
      <div class="circle-label">
        <div class="pct" id="ringPct">0%</div>
        <div class="sub">recycled</div>
      </div>
    </div>
    <div style="text-align:center;color:var(--text-muted);font-size:.88rem;">
      <?= $recycledWaste ?>kg recycled out of <?= $totalWaste ?>kg total
    </div>
    <a href="<?= BASE_URL ?>/recycling.php" class="btn btn-outline btn-sm">View Goals →</a>
  </div>

  <div class="card reveal">
    <div class="chart-header" style="margin-bottom:16px;">
      <span class="chart-title">🕐 Recent Entries</span>
      <a href="<?= BASE_URL ?>/waste-log.php" style="font-size:.8rem;color:var(--text-muted);">View all →</a>
    </div>
    <?php if(empty($recentLogs)): ?>
    <div style="text-align:center;padding:40px;color:var(--text-subtle);">
      <div style="font-size:2.5rem;margin-bottom:12px;">📋</div>
      <p>No entries yet. <a href="<?= BASE_URL ?>/waste-log.php?action=add">Log your first waste entry</a></p>
    </div>
    <?php else: ?>
    <div style="display:flex;flex-direction:column;gap:10px;">
      <?php foreach($recentLogs as $log): ?>
      <div style="display:flex;align-items:center;gap:14px;padding:12px 14px;border-radius:12px;background:var(--bg);border:1px solid var(--border);transition:all .2s;" 
           onmouseenter="this.style.borderColor='var(--border-strong)'" onmouseleave="this.style.borderColor='var(--border)'">
        <div style="width:38px;height:38px;border-radius:10px;background:<?= htmlspecialchars($log['cat_color']) ?>22;display:flex;align-items:center;justify-content:center;font-size:1.2rem;flex-shrink:0;">
          <?= $log['cat_icon'] ?>
        </div>
        <div style="flex:1;min-width:0;">
          <div style="font-weight:600;font-size:.9rem;color:var(--text);"><?= sanitize($log['cat_name']) ?></div>
          <div style="font-size:.78rem;color:var(--text-subtle);"><?= date('M j, Y',strtotime($log['log_date'])) ?></div>
        </div>
        <div style="font-weight:700;font-size:.95rem;color:var(--text);flex-shrink:0;">
          <?= $log['weight'] ? $log['weight'].'kg' : ($log['volume'].$log['unit']) ?>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>
  </div>
</div>

<?php if($notifs): ?>
<div class="card reveal" style="margin-bottom:24px;">
  <div class="chart-header">
    <span class="chart-title">🔔 Notifications</span>
    <button onclick="markAllRead()" style="font-size:.8rem;color:var(--text-muted);background:none;border:none;cursor:pointer;">Mark all read</button>
  </div>
  <div style="display:flex;flex-direction:column;gap:8px;" id="notifList">
    <?php foreach($notifs as $n): ?>
    <div class="notif-item" data-id="<?= $n['id'] ?>" style="display:flex;align-items:flex-start;gap:12px;padding:12px 14px;border-radius:12px;background:var(--bg);border:1px solid var(--border);">
      <span style="font-size:1.2rem;"><?= $n['type']==='success'?'✅':($n['type']==='warning'?'⚠️':'ℹ️') ?></span>
      <div style="flex:1;">
        <div style="font-size:.88rem;color:var(--text);"><?= sanitize($n['message']) ?></div>
        <div style="font-size:.75rem;color:var(--text-subtle);margin-top:2px;"><?= date('M j, g:ia',strtotime($n['created_at'])) ?></div>
      </div>
    </div>
    <?php endforeach; ?>
  </div>
</div>
<?php endif; ?>

<script>
// Animate stats on load
const statsData = {
  waste: <?= $totalWaste ?>,
  recycled: <?= $recycledWaste ?>,
  pct: <?= $recyclingPct ?>,
  pickups: <?= $upcomingPickups ?>
};
window.addEventListener('load', () => {
  animateCount(document.getElementById('statWaste'), statsData.waste, 1200);
  animateCount(document.getElementById('statRecycled'), statsData.recycled, 1200);
  animateCount(document.getElementById('statPct'), statsData.pct, 1400);
  animateCount(document.getElementById('statPickup'), statsData.pickups, 800);
  // Ring
  drawCircleProgress('recycleRingSvg', <?= $recyclingPct ?>);
  setTimeout(() => animateCount(document.getElementById('ringPct'), <?= $recyclingPct ?>, 1500, '%'), 300);
});

// Charts
const isDark = document.documentElement.dataset.theme === 'dark';
const gridColor = isDark ? 'rgba(34,197,94,.08)' : 'rgba(34,197,94,.1)';
const textColor = isDark ? '#7aad8a' : '#4b7a5c';

new Chart(document.getElementById('weeklyChart'), {
  type: 'bar',
  data: {
    labels: <?= json_encode($chartLabels) ?>,
    datasets: [{
      label: 'Waste (kg)',
      data: <?= json_encode($chartValues) ?>,
      backgroundColor: 'rgba(34,197,94,.2)',
      borderColor: '#22c55e',
      borderWidth: 2,
      borderRadius: 8,
      borderSkipped: false
    }]
  },
  options: {
    responsive: true, maintainAspectRatio: true,
    plugins: { legend: { display: false } },
    scales: {
      x: { grid: { color: gridColor }, ticks: { color: textColor } },
      y: { grid: { color: gridColor }, ticks: { color: textColor }, beginAtZero: true }
    }
  }
});

const catData = <?= json_encode(array_values(array_map(fn($r)=>['name'=>$r['name'],'total'=>(float)$r['total'],'color'=>$r['color']], $catBreakdown))) ?>;
new Chart(document.getElementById('catChart'), {
  type: 'doughnut',
  data: {
    labels: catData.map(c => c.name),
    datasets: [{
      data: catData.map(c => c.total || 0.01),
      backgroundColor: catData.map(c => c.color+'55'),
      borderColor: catData.map(c => c.color),
      borderWidth: 2,
      hoverOffset: 8
    }]
  },
  options: {
    responsive: true, maintainAspectRatio: true,
    plugins: { legend: { position: 'bottom', labels: { padding: 14 } } },
    cutout: '65%'
  }
});

function markAllRead(){
  fetch('<?= BASE_URL ?>/api/mark-notifs.php', {method:'POST'})
    .then(()=>{ document.getElementById('notifList').innerHTML='<p style="color:var(--text-subtle);padding:12px;">All caught up! ✅</p>'; });
}
</script>

<?php include __DIR__.'/includes/footer.php'; ?>
