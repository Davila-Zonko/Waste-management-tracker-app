<?php
require_once __DIR__.'/includes/config.php';
requireLogin();
$pageTitle = 'Recycling Tracker';
$uid = $_SESSION['user_id'];

// Save goal
if($_SERVER['REQUEST_METHOD']==='POST' && ($_POST['action']??'')==='set_goal'){
  $target = min(100,max(1,(int)$_POST['target']));
  $month  = date('n'); $year = date('Y');
  $pdo->prepare("INSERT INTO recycling_goals(user_id,target_percent,month,year) VALUES(?,?,?,?) ON DUPLICATE KEY UPDATE target_percent=?,month=?,year=?")
      ->execute([$uid,$target,$month,$year,$target,$month,$year]);
  flash('Recycling goal updated! 🎯');
  redirect(BASE_URL.'/recycling.php');
}

// Goal
$goal = $pdo->prepare("SELECT * FROM recycling_goals WHERE user_id=?");
$goal->execute([$uid]); $goal = $goal->fetch();
$targetPct = $goal['target_percent'] ?? 70;

// Overall stats
$totals = $pdo->prepare("
  SELECT COALESCE(SUM(wl.weight),0) total,
    COALESCE(SUM(CASE WHEN wc.is_recyclable=1 THEN wl.weight ELSE 0 END),0) recycled
  FROM waste_logs wl JOIN waste_categories wc ON wl.category_id=wc.id WHERE wl.user_id=?");
$totals->execute([$uid]); $totals=$totals->fetch();
$totalKg   = round($totals['total'],1);
$recycledKg= round($totals['recycled'],1);
$currentPct= $totalKg>0 ? round(($recycledKg/$totalKg)*100) : 0;

// Monthly breakdown (last 6 months)
$monthly = $pdo->prepare("
  SELECT DATE_FORMAT(log_date,'%Y-%m') ym,
    COALESCE(SUM(weight),0) total,
    COALESCE(SUM(CASE WHEN wc.is_recyclable=1 THEN weight ELSE 0 END),0) recycled
  FROM waste_logs wl JOIN waste_categories wc ON wl.category_id=wc.id
  WHERE wl.user_id=? AND log_date>=DATE_SUB(CURDATE(),INTERVAL 6 MONTH)
  GROUP BY ym ORDER BY ym");
$monthly->execute([$uid]); $monthly=$monthly->fetchAll();

// Weekly breakdown (last 8 weeks)
$weekly = $pdo->prepare("
  SELECT YEARWEEK(log_date,1) wk, MIN(log_date) week_start,
    COALESCE(SUM(weight),0) total,
    COALESCE(SUM(CASE WHEN wc.is_recyclable=1 THEN weight ELSE 0 END),0) recycled
  FROM waste_logs wl JOIN waste_categories wc ON wl.category_id=wc.id
  WHERE wl.user_id=? AND log_date>=DATE_SUB(CURDATE(),INTERVAL 8 WEEK)
  GROUP BY wk ORDER BY wk");
$weekly->execute([$uid]); $weekly=$weekly->fetchAll();

// Badges
$badges = $pdo->prepare("SELECT badge_type FROM badges WHERE user_id=?");
$badges->execute([$uid]); $earnedBadges = array_column($badges->fetchAll(),'badge_type');

// Award badges
$badgeDefs = [
  '50pct'  => ['name'=>'Half Way!',   'icon'=>'🥉','threshold'=>50],
  '75pct'  => ['name'=>'Eco Star',    'icon'=>'🥈','threshold'=>75],
  '100pct' => ['name'=>'Green Hero',  'icon'=>'🥇','threshold'=>100],
];
foreach($badgeDefs as $key=>$b){
  if($currentPct>=$b['threshold'] && !in_array($key,$earnedBadges)){
    $pdo->prepare("INSERT IGNORE INTO badges(user_id,badge_type) VALUES(?,?)")->execute([$uid,$key]);
    $pdo->prepare("INSERT INTO notifications(user_id,message,type) VALUES(?,?,?)")
        ->execute([$uid,"🏅 Badge earned: ".$b['name']."! You reached ".$b['threshold']."% recycling.",'success']);
    $earnedBadges[] = $key;
  }
}

include __DIR__.'/includes/header.php';
?>

<div class="page-header">
  <h1 class="page-title">🌿 Recycling <span>Tracker</span></h1>
  <p class="page-subtitle">Monitor your recycling performance and celebrate milestones.</p>
</div>

<!-- Hero stats -->
<div class="recycling-hero reveal">
  <div class="circle-progress" style="width:180px;height:180px;flex-shrink:0;">
    <svg id="bigRing" width="180" height="180" viewBox="0 0 180 180">
      <circle class="track" cx="90" cy="90" r="78" stroke-width="14"/>
      <circle class="fill" cx="90" cy="90" r="78" stroke-width="14"
        stroke-dasharray="490.09" stroke-dashoffset="490.09"/>
    </svg>
    <div class="circle-label">
      <div class="pct" id="bigPct" style="font-size:2rem;">0%</div>
      <div class="sub">recycled</div>
    </div>
  </div>
  <div style="flex:1;">
    <h2 style="font-size:1.5rem;font-weight:800;margin-bottom:12px;">
      <?php
        if($currentPct>=75) echo '🌟 Excellent recycler!';
        elseif($currentPct>=50) echo '👍 Good progress!';
        elseif($currentPct>0) echo '🌱 Keep going!';
        else echo '🗑️ Start tracking to see your impact';
      ?>
    </h2>
    <div style="display:grid;grid-template-columns:repeat(3,1fr);gap:16px;margin-bottom:20px;">
      <div style="text-align:center;padding:14px;background:var(--bg);border-radius:12px;border:1px solid var(--border);">
        <div style="font-family:var(--font-head);font-size:1.4rem;font-weight:800;color:var(--green);"><?= $totalKg ?>kg</div>
        <div style="font-size:.75rem;color:var(--text-muted);">Total Waste</div>
      </div>
      <div style="text-align:center;padding:14px;background:var(--bg);border-radius:12px;border:1px solid var(--border);">
        <div style="font-family:var(--font-head);font-size:1.4rem;font-weight:800;color:var(--blue);"><?= $recycledKg ?>kg</div>
        <div style="font-size:.75rem;color:var(--text-muted);">Recycled</div>
      </div>
      <div style="text-align:center;padding:14px;background:var(--bg);border-radius:12px;border:1px solid var(--border);">
        <div style="font-family:var(--font-head);font-size:1.4rem;font-weight:800;color:var(--gold);"><?= round($totalKg-$recycledKg,1) ?>kg</div>
        <div style="font-size:.75rem;color:var(--text-muted);">Non-recycled</div>
      </div>
    </div>
    <!-- Goal progress -->
    <div style="margin-bottom:10px;">
      <div class="flex justify-between items-center mb-8" style="margin-bottom:8px;">
        <span style="font-size:.88rem;color:var(--text-muted);">Monthly Goal: <strong style="color:var(--text);"><?= $targetPct ?>%</strong></span>
        <span style="font-size:.88rem;font-weight:700;color:<?= $currentPct>=$targetPct?'var(--green)':'var(--gold)' ?>">
          <?= $currentPct ?>% / <?= $targetPct ?>%
        </span>
      </div>
      <div class="progress-bar progress-lg">
        <div class="progress-fill" id="goalFill" style="width:0%;background:<?= $currentPct>=$targetPct?'linear-gradient(90deg,var(--green-dark),var(--green))':'linear-gradient(90deg,var(--gold),#fcd34d)' ?>"></div>
      </div>
      <?php if($currentPct>=$targetPct): ?>
      <div style="margin-top:8px;font-size:.83rem;color:var(--green);">🎉 Goal achieved! Congratulations!</div>
      <?php endif; ?>
    </div>
  </div>
</div>

<!-- Set goal form -->
<div class="card reveal" style="margin-bottom:24px;">
  <h3 style="margin-bottom:16px;">🎯 Set Monthly Recycling Goal</h3>
  <form method="post" class="goal-form">
    <input type="hidden" name="action" value="set_goal">
    <div style="flex:1;min-width:200px;">
      <label class="form-label">Target Recycling %</label>
      <div style="display:flex;align-items:center;gap:12px;">
        <input type="range" name="target" id="goalRange" min="10" max="100" step="5" value="<?= $targetPct ?>"
          style="flex:1;accent-color:var(--green);"
          oninput="document.getElementById('goalVal').textContent=this.value+'%'">
        <span id="goalVal" style="font-family:var(--font-head);font-size:1.4rem;font-weight:800;color:var(--green);min-width:52px;"><?= $targetPct ?>%</span>
      </div>
    </div>
    <button type="submit" class="btn btn-primary"><i class="fa fa-check"></i> Save Goal</button>
  </form>
</div>

<!-- Charts -->
<div class="card-grid card-grid-2" style="margin-bottom:24px;">
  <div class="card chart-card reveal">
    <div class="chart-header">
      <span class="chart-title">📅 Monthly Recycling</span>
      <div style="display:flex;gap:8px;">
        <button onclick="switchView('monthly')" id="btnMonthly" class="btn btn-primary btn-sm">Monthly</button>
        <button onclick="switchView('weekly')" id="btnWeekly" class="btn btn-outline btn-sm">Weekly</button>
      </div>
    </div>
    <canvas id="trendChart" style="max-height:260px;"></canvas>
  </div>
  <div class="card reveal">
    <h3 style="margin-bottom:20px;">🏅 Badges & Milestones</h3>
    <div class="badge-grid">
      <?php foreach($badgeDefs as $key=>$b): ?>
      <div class="badge-item <?= in_array($key,$earnedBadges)?'earned':'' ?>" style="position:relative;">
        <?php if(!in_array($key,$earnedBadges)): ?><div style="position:absolute;inset:0;border-radius:inherit;background:rgba(var(--bg-card),.6);backdrop-filter:blur(2px);z-index:1;display:flex;align-items:center;justify-content:center;font-size:.7rem;color:var(--text-subtle);">🔒 <?= $b['threshold'] ?>%</div><?php endif; ?>
        <div class="badge-icon"><?= $b['icon'] ?></div>
        <div class="badge-name"><?= $b['name'] ?></div>
        <div style="font-size:.7rem;color:var(--text-subtle);"><?= $b['threshold'] ?>% goal</div>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</div>

<script>
window.addEventListener('load', () => {
  // Big ring
  drawCircleProgress('bigRing', <?= $currentPct ?>, <?= $currentPct>=75?"'#22c55e'":($currentPct>=50?"'#f59e0b'":"'#ef4444'") ?>);
  animateCount(document.getElementById('bigPct'), <?= $currentPct ?>, 1600, '%');
  // Goal bar
  setTimeout(() => {
    const pct = Math.min(<?= $currentPct ?>, <?= $targetPct ?>) / <?= $targetPct ?> * 100;
    document.getElementById('goalFill').style.width = Math.min(pct, 100) + '%';
  }, 400);
});

const monthlyData = <?= json_encode(array_values($monthly)) ?>;
const weeklyData  = <?= json_encode(array_values($weekly)) ?>;

let trendChart;
function buildChart(data, labelKey, isWeekly){
  const labels  = data.map(r => isWeekly ? 'W'+r[labelKey].toString().slice(4) : r[labelKey]);
  const totals  = data.map(r => parseFloat(r.total)||0);
  const recycled= data.map(r => parseFloat(r.recycled)||0);
  const isDark  = document.documentElement.dataset.theme==='dark';
  if(trendChart) trendChart.destroy();
  trendChart = new Chart(document.getElementById('trendChart'), {
    type: 'bar',
    data: {
      labels,
      datasets: [
        { label:'Total (kg)', data:totals, backgroundColor:'rgba(56,189,248,.25)', borderColor:'#38bdf8', borderWidth:2, borderRadius:6, borderSkipped:false },
        { label:'Recycled (kg)', data:recycled, backgroundColor:'rgba(34,197,94,.35)', borderColor:'#22c55e', borderWidth:2, borderRadius:6, borderSkipped:false }
      ]
    },
    options: {
      responsive:true, maintainAspectRatio:true,
      plugins: { legend:{ position:'bottom', labels:{ padding:14 } } },
      scales: {
        x:{ stacked:false, grid:{ color:isDark?'rgba(34,197,94,.06)':'rgba(34,197,94,.1)' }, ticks:{ color:isDark?'#7aad8a':'#4b7a5c' } },
        y:{ grid:{ color:isDark?'rgba(34,197,94,.06)':'rgba(34,197,94,.1)' }, ticks:{ color:isDark?'#7aad8a':'#4b7a5c' }, beginAtZero:true }
      }
    }
  });
}
buildChart(monthlyData, 'ym', false);
function switchView(v){
  if(v==='monthly'){
    buildChart(monthlyData,'ym',false);
    document.getElementById('btnMonthly').className='btn btn-primary btn-sm';
    document.getElementById('btnWeekly').className='btn btn-outline btn-sm';
  } else {
    buildChart(weeklyData,'wk',true);
    document.getElementById('btnMonthly').className='btn btn-outline btn-sm';
    document.getElementById('btnWeekly').className='btn btn-primary btn-sm';
  }
}
</script>

<?php include __DIR__.'/includes/footer.php'; ?>
