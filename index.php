<?php
$config = require 'config.php';

$db = new mysqli(
    $config['db']['host'],
    $config['db']['user'],
    $config['db']['pass'],
    $config['db']['name']
);

$oltName = $config['olt']['name'];
$oltIp   = $config['olt']['ip'];
$oltType = 'ZTE ZXA10 C300';

/* ===== STAT ONU DARI onu_active ===== */
$stat = [
    'online'   => 0,
    'offline'  => 0,
    'dying'    => 0,
    'shutdown' => 0
];

$q = $db->query("
    SELECT phase_state, last_down_reason
    FROM onu_active
");

while ($r = $q->fetch_assoc()) {
    if ($r['phase_state'] === 'working') {
        $stat['online']++;
    } else {
        $stat['offline']++;
        if (stripos($r['last_down_reason'], 'dying') !== false) {
            $stat['dying']++;
        }
        if (stripos($r['last_down_reason'], 'shutdown') !== false) {
            $stat['shutdown']++;
        }
    }
}
?>
<!DOCTYPE html>
<html>
<head>
<title>RD Olt C</title>
<meta name="viewport" content="width=device-width, initial-scale=1">

<style>
body{
    margin:0;
    font-family:Segoe UI,Arial;
    background:#0f172a;
}

/* HEADER */
.header{
    height:64px;
    background:#020617;
    color:#e5e7eb;
    display:flex;
    align-items:center;
    justify-content:space-between;
    padding:0 20px;
}
.header h2{margin:0;font-size:18px}
.header .olt{font-size:13px;color:#cbd5f5}

/* LAYOUT */
.container{display:flex;min-height:calc(100vh - 64px)}

/* SIDEBAR */
.sidebar{
    width:220px;
    background:#020617;
    padding-top:10px;
}
.sidebar button{
    width:100%;
    padding:14px 18px;
    background:none;
    border:none;
    color:#cbd5f5;
    font-size:14px;
    text-align:left;
    cursor:pointer;
}
.sidebar button.active,
.sidebar button:hover{
    background:#1e293b;
    color:#fff;
}

/* CONTENT */
.content{
    flex:1;
    background:#f4f6f8;
    padding:20px;
    overflow:auto;
}

/* CARD */
.card{
    background:#fff;
    border-radius:14px;
    padding:20px;
    box-shadow:0 10px 30px rgba(0,0,0,.08);
    margin-bottom:20px;
}

/* GRID */
.grid{
    display:grid;
    grid-template-columns:repeat(auto-fit,minmax(320px,1fr));
    gap:20px;
}

/* BADGE */
.badge{
    display:inline-block;
    padding:6px 12px;
    border-radius:999px;
    font-size:12px;
    font-weight:600;
}
.ok{background:#dcfce7;color:#166534}
.info{background:#e0f2fe;color:#075985}

/* BUTTON */
.btn{
    border:none;
    padding:10px 16px;
    border-radius:10px;
    font-size:13px;
    cursor:pointer;
}
.btn-primary{background:#2563eb;color:#fff}

/* IFRAME */
iframe{
    width:100%;
    height:calc(100vh - 180px);
    border:none;
    border-radius:14px;
    background:#fff;
}

/* RESPONSIVE */
@media(max-width:768px){
    .sidebar{display:none}
}
</style>
</head>

<body>

<!-- HEADER -->
<div class="header">
    <h2>RD Olt C</h2>
    <div class="olt"><?= $oltName ?> • <?= $oltIp ?></div>
</div>

<div class="container">

<!-- SIDEBAR -->
<div class="sidebar">
    <button class="active" onclick="openTab('dashboard',this)">🏠 Dashboard</button>
    <button onclick="openTab('uncfg',this)">📦 ONU Unregistered</button>
    <button onclick="openTab('active',this)">📡 ONU Active</button>
    <button onclick="openTab('about',this)">ℹ️ About</button>
</div>

<!-- CONTENT -->
<div class="content">

<!-- DASHBOARD -->
<div id="dashboard" class="tab">

<div class="grid">

    <!-- OLT INFO -->
    <div class="card">
        <h3>OLT Status</h3>

        <p><b><?= $oltName ?></b></p>
        <p><?= $oltIp ?></p>

        <p>
            <span class="badge ok">PING OK</span>
            <span class="badge ok">TELNET READY</span>
        </p>

        <hr>

        <p><b>OLT Type</b></p>
        <span class="badge info"><?= $oltType ?></span>

        <div style="margin-top:5px;text-align:left">
            <img
                src="assets/olt.png"
                alt="OLT C300"
                style="max-width:100%;border-radius:10px"
            >
        </div>

        <br>
        <button class="btn btn-primary" onclick="refreshAll()">🔄 Refresh All</button>
    </div>

    <!-- ONU SUMMARY -->
    <div class="card">
        <h3>ONU Summary</h3>

        <div style="display:flex;gap:20px;align-items:center;flex-wrap:wrap">

            <!-- CHART -->
            <div style="width:180px;height:180px">
                <canvas id="onuChart"></canvas>
            </div>

            <!-- LEGEND -->
            <div style="font-size:14px">
                <p>🟢 <b>Online</b><br><span style="font-size:20px"><?= $stat['online'] ?></span></p>
                <p>🔴 <b>Offline</b><br><span style="font-size:20px"><?= $stat['offline'] ?></span></p>
                <p>🟠 <b>Dying Gasp</b><br><span style="font-size:20px"><?= $stat['dying'] ?></span></p>
                <p>⚫ <b>Shutdown</b><br><span style="font-size:20px"><?= $stat['shutdown'] ?></span></p>
            </div>

        </div>
    </div>

</div>
</div>

<!-- UNCFG -->
<div id="uncfg" class="tab" style="display:none">
    <iframe id="uncfgFrame"></iframe>
</div>

<!-- ACTIVE -->
<div id="active" class="tab" style="display:none">
    <iframe id="activeFrame"></iframe>
</div>

<!-- ABOUT -->
<div id="about" class="tab" style="display:none">
    <div class="card">
        <h3>About RD Olt C</h3>
        <p>Sistem monitoring & provisioning OLT ZTE C300.</p>
        <p>© <?= date('Y') ?> RD Network</p>
    </div>
</div>

</div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
function openTab(id,btn){
    document.querySelectorAll('.tab').forEach(t=>t.style.display='none');
    document.querySelectorAll('.sidebar button').forEach(b=>b.classList.remove('active'));
    document.getElementById(id).style.display='block';
    btn.classList.add('active');

    if(id==='uncfg'){
        fetch('fetch_onu_uncfg.php').finally(()=>{
            document.getElementById('uncfgFrame').src='onu_unregistered.php';
        });
    }
    if(id==='active'){
        fetch('fetch_onu_active.php').finally(()=>{
            document.getElementById('activeFrame').src='onu_active.php';
        });
    }
}

function refreshAll(){
    fetch('fetch_onu_uncfg.php');
    fetch('fetch_onu_active.php');
    setTimeout(()=>location.reload(),1200);
}

/* CHART */
new Chart(document.getElementById('onuChart'),{
    type:'doughnut',
    data:{
        labels:['Online','Offline','Dying','Shutdown'],
        datasets:[{
            data:[
                <?= $stat['online'] ?>,
                <?= $stat['offline'] ?>,
                <?= $stat['dying'] ?>,
                <?= $stat['shutdown'] ?>
            ],
            backgroundColor:['#22c55e','#ef4444','#f59e0b','#64748b']
        }]
    },
    options:{
        cutout:'65%',
        plugins:{legend:{display:false}}
    }
});
</script>

</body>
</html>
