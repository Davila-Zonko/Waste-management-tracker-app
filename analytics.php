<?php
require_once __DIR__.'/includes/config.php';
requireLogin();
$pageTitle = 'Analytics';
$uid = $_SESSION['user_id'];

// Date filter
$from = $_GET['from'] ?? date('Y-m-d',strtotime('-30 days'));
$to   = $_GET['to']   ?? date('Y-m-d');

// Summary in range
$summary = $pdo->prepare("
  SELECT COALESCE(SUM(wl.weight),0) total,
    COALESCE(SUM(CASE WHEN wc.is_recyclable=1 THEN wl.weight ELSE 0 END),0) recycled,
    COUNT(*) entries
  FROM waste_logs wl JOIN waste_categories wc ON wl.category_id=wc.id
  WHERE wl.user_id=? AND wl.log_date BETWEEN ? AND ?");
$summary->execute([$uid,$from,$to]); $summary=$summary->fetch();
$totalKg    = round($summary['total'],1);
$recycledKg = round($summary['recycled'],1);
$pct        = $totalKg>0 ? round(($recycledKg/$totalKg)*100) : 0;

// Category breakdown
$catData = $pdo->prepare("
  SELECT wc.name,wc.color,wc.icon,COALESCE(SUM(wl.weight),0) total
  FROM waste_categories wc LEFT JOIN waste_logs wl ON wl.category_id=wc.id AND wl.user_id=? AND wl.log_date BETWEEN ? AND ?
  GROUP BY wc.id ORDER BY total DESC");
$catData->execute([$uid,$from,$to]); $catData=$catData->fetchAll();

// Daily trend
$daily = $pdo->prepare("
  SELECT DATE(log_date) d, COALESCE(SUM(weight),0) total,
    COALESCE(SUM(CASE WHEN wc.is_recyclable=1 THEN weight ELSE 0 END),0) recycled
  FROM waste_logs wl JOIN waste_categories wc ON wl.category_id=wc.id
  WHERE wl.user_id=? AND log_date BETWEEN ? AND ?
  GROUP BY DATE(log_date) ORDER BY d");
$daily->execute([$uid,$from,$to]); $daily=$daily->fetchAll();

// Export CSV
if(isset($_GET['export']) && $_GET['export']==='csv'){
  $rows = $pdo->prepare("
    SELECT wl.log_date,wc.name category,wl.weight,wl.volume,wl.unit,wl.notes
    FROM waste_logs wl JOIN waste_categories wc ON wl.category_id=wc.id
    WHERE wl.user_id=? AND wl.log_date BETWEEN ? AND ? ORDER BY wl.log_date DESC");
  $rows->execute([$uid,$from,$to]);
  header('Content-Type: text/csv');
  header('Content-Disposition: attachment;filename="ecotrack-report-'.$from.'-to-'.$to.'.csv"');
  $f = fopen('php://output','w');
  fputcsv($f,['Date','Category','Weight (kg)','Volume','Unit','Notes']);
  while($r=$rows->fetch()) fputcsv($f,[$r['log_date'],$r['category'],$r['weight'],$r['volume'],$r['unit'],$r['notes']]);
  fclose($f); exit;
}

include __DIR__.'/includes/header.php';
?>

<div class="page-header">
  <div class="flex justify-between items-center flex-wrap gap-12">
    <div>
      <h1 class="page-title">📊 <span>Analytics</span></h1>
      <p class="page-subtitle">Deep dive into your waste and recycling data.</p>
    </div>
    <div style="display:flex;gap:8px;flex-wrap:wrap;">
      <a href="?from=<?=$from?>&to=<?=$to?>&export=csv" class="btn btn-outline btn-sm"><i class="fa fa-download"></i> Export CSV</a>
    </div>
  </div>
</div>

<!-- Date filter -->
<div class="card reveal" style="margin-bottom:24px;">
  <form method="get" class="flex flex-wrap gap-12 items-end">
    <div style="flex:1;min-width:140px;">
      <label class="form-label">From</label>
      <input type="date" name="from" class="form-control" style="padding:10px 14px;" value="<?= $from ?>">
    </div>
    <div style="flex:1;min-width:140px;">
      <label class="form-label">To</label>
      <input type="date" name="to" class="form-control" style="padding:10px 14px;" value="<?= $to ?>">
    </div>
    <button type="submit" class="btn btn-primary btn-sm"><i class="fa fa-filter"></i> Apply</button>
    <div style="display:flex;gap:6px;">
      <a href="?from=<?=date('Y-m-d',strtotime('-7 days'))?>&to=<?=date('Y-m-d')?>" class="btn btn-outline btn-sm">7d</a>
      <a href="?from=<?=date('Y-m-d',strtotime('-30 days'))?>&to=<?=date('Y-m-d')?>" class="btn btn-outline btn-sm">30d</a>
      <a href="?from=<?=date('Y-m-01')?>&to=<?=date('Y-m-d')?>" class="btn btn-outline btn-sm">This month</a>
    </div>
  </form>
</div>

<!-- KPI cards -->
<div class="card-grid card-grid-4" style="margin-bottom:24px;">
  <div class="card stat-card">
    <div class="stat-icon green">⚖️</div>
    <div class="stat-value" id="a1">0</div>
    <div class="stat-label">Total Waste (kg)</div>
  </div>
  <div class="card stat-card">
    <div class="stat-icon blue">♻️</div>
    <div class="stat-value" id="a2">0</div>
    <div class="stat-label">Recycled (kg)</div>
  </div>
  <div class="card stat-card">
    <div class="stat-icon gold">📈</div>
    <div class="stat-value" id="a3">0<span style="font-size:1.1rem;">%</span></div>
    <div class="stat-label">Recycling Rate</div>
  </div>
  <div class="card stat-card">
    <div class="stat-icon purple">📋</div>
    <div class="stat-value" id="a4">0</div>
    <div class="stat-label">Log Entries</div>
  </div>
</div>

<!-- Charts -->
<div class="card chart-card reveal" style="margin-bottom:24px;">
  <div class="chart-header">
    <span class="chart-title">📉 Daily Waste Trend</span>
    <span style="font-size:.82rem;color:var(--text-muted);"><?= date('M j',strtotime($from)) ?> – <?= date('M j, Y',strtotime($to)) ?></span>
  </div>
  <canvas id="dailyChart" style="max-height:280px;"></canvas>
</div>

<div class="card-grid card-grid-2" style="margin-bottom:24px;">
  <div class="card chart-card reveal">
    <div class="chart-header"><span class="chart-title">🍩 Category Breakdown</span></div>
    <canvas id="catDonut" style="max-height:260px;"></canvas>
  </div>
  <div class="card reveal">
    <h3 style="margin-bottom:20px;">📋 Category Details</h3>
    <div style="display:flex;flex-direction:column;gap:10px;">
      <?php foreach($catData as $c): ?>
      <?php $share = $totalKg>0 ? round(($c['total']/$totalKg)*100) : 0; ?>
      <div>
        <div class="flex justify-between items-center mb-8" style="margin-bottom:4px;">
          <span style="font-size:.88rem;display:flex;align-items:center;gap:6px;">
            <?= $c['icon'] ?> <?= sanitize($c['name']) ?>
          </span>
          <span style="font-size:.88rem;font-weight:600;"><?= round($c['total'],1) ?>kg (<?= $share ?>%)</span>
        </div>
        <div class="progress-bar">
          <div class="progress-fill" style="width:<?= $share ?>%;background:<?= htmlspecialchars($c['color']) ?>;"></div>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</div>

<script>
window.addEventListener('load',()=>{
  animateCount(document.getElementById('a1'),<?=$totalKg?>,1200);
  animateCount(document.getElementById('a2'),<?=$recycledKg?>,1200);
  animateCount(document.getElementById('a3'),<?=$pct?>,1400);
  animateCount(document.getElementById('a4'),<?=(int)$summary['entries']?>,800);
});
const isDark=document.documentElement.dataset.theme==='dark';
const gc=isDark?'rgba(34,197,94,.07)':'rgba(34,197,94,.1)';
const tc=isDark?'#7aad8a':'#4b7a5c';
const dailyD=<?= json_encode(array_values($daily)) ?>;
new Chart(document.getElementById('dailyChart'),{
  type:'line',
  data:{
    labels:dailyD.map(r=>r.d),
    datasets:[
      {label:'Total',data:dailyD.map(r=>parseFloat(r.total)||0),borderColor:'#38bdf8',backgroundColor:'rgba(56,189,248,.08)',fill:true,tension:.4,pointRadius:3},
      {label:'Recycled',data:dailyD.map(r=>parseFloat(r.recycled)||0),borderColor:'#22c55e',backgroundColor:'rgba(34,197,94,.08)',fill:true,tension:.4,pointRadius:3}
    ]
  },
  options:{responsive:true,maintainAspectRatio:true,
    plugins:{legend:{position:'bottom'}},
    scales:{x:{grid:{color:gc},ticks:{color:tc,maxTicksLimit:12}},y:{grid:{color:gc},ticks:{color:tc},beginAtZero:true}}
  }
});
const catD=<?= json_encode(array_values(array_map(fn($c)=>['name'=>$c['name'],'total'=>round((float)$c['total'],2),'color'=>$c['color'],'icon'=>$c['icon']],$catData))) ?>;
new Chart(document.getElementById('catDonut'),{
  type:'doughnut',
  data:{
    labels:catD.map(c=>c.icon+' '+c.name),
    datasets:[{data:catD.map(c=>c.total||0.01),backgroundColor:catD.map(c=>c.color+'44'),borderColor:catD.map(c=>c.color),borderWidth:2,hoverOffset:10}]
  },
  options:{responsive:true,maintainAspectRatio:true,plugins:{legend:{position:'bottom',labels:{padding:14}}},cutout:'65%'}
});
</script>

<?php include __DIR__.'/includes/footer.php'; ?>
