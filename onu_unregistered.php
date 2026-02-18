<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

$config = require 'config.php';
$db = new mysqli(
    $config['db']['host'],
    $config['db']['user'],
    $config['db']['pass'],
    $config['db']['name']
);

$res = $db->query("SELECT * FROM onu_unregistered ORDER BY id DESC");
?>

<!DOCTYPE html>
<html>
<head>
<title>ONU Unregistered</title>
<meta name="viewport" content="width=device-width, initial-scale=1">

<style>
*{box-sizing:border-box}
body{
    background:linear-gradient(135deg,#eef2ff,#f8fafc);
    font-family:"Segoe UI",Arial,sans-serif;
    margin:0;
    padding:20px;
}

/* container */
.container{
    max-width:1100px;
    margin:auto;
    background:#fff;
    padding:25px;
    border-radius:18px;
    box-shadow:0 15px 40px rgba(0,0,0,.08);
    animation:fade .4s ease
}

@keyframes fade{
from{opacity:0;transform:translateY(10px)}
to{opacity:1;transform:translateY(0)}
}

h3{margin:0;color:#111827}

/* header */
.header-top{
    display:flex;
    flex-wrap:wrap;
    align-items:center;
    justify-content:space-between;
    gap:10px;
    margin-bottom:10px
}

/* search */
.search-box{
    margin:15px 0 20px 0;
}
.search-box input{
    padding:12px 14px;
    border-radius:12px;
    border:1px solid #d1d5db;
    width:100%;
    max-width:350px;
    font-size:14px;
    outline:none;
    transition:.2s;
    background:#f9fafb;
}
.search-box input:focus{
    border:1px solid #2563eb;
    background:#fff;
    box-shadow:0 0 0 3px rgba(37,99,235,.15)
}

/* table */
.table-wrap{
    overflow:auto;
    border-radius:14px;
}
table{
    width:100%;
    border-collapse:collapse;
    min-width:500px;
}
thead{
    background:#2563eb;
    color:#fff;
}
th,td{
    padding:13px 12px;
    text-align:left;
    font-size:14px;
}
th{font-weight:600}
tr:nth-child(even){background:#f8fafc}
tr:hover{
    background:#eef2ff;
    transition:.2s;
}

/* badge */
.state{
    padding:5px 12px;
    border-radius:999px;
    font-size:12px;
    font-weight:600;
    display:inline-block;
}
.state.unknown{
    background:#fde68a;
    color:#92400e;
}

/* button */
.btn{
    background:linear-gradient(135deg,#2563eb,#1d4ed8);
    color:#fff;
    border:none;
    padding:9px 16px;
    border-radius:10px;
    cursor:pointer;
    font-size:13px;
    font-weight:600;
    transition:.2s;
    box-shadow:0 4px 10px rgba(37,99,235,.25)
}
.btn:hover{
    transform:translateY(-1px);
    box-shadow:0 8px 18px rgba(37,99,235,.35)
}

.empty{
    text-align:center;
    color:#6b7280;
    padding:40px;
    font-size:15px;
}

/* mobile */
@media(max-width:700px){
body{padding:10px}
.container{padding:18px;border-radius:14px}
.header-top{flex-direction:column;align-items:flex-start}
th,td{padding:11px 10px;font-size:13px}
.btn{padding:8px 12px;font-size:12px}
}
</style>
</head>

<body>
<div class="container">

<div class="header-top">
    <h3>🛰️ ONU Unregistered (UNCFG)</h3>

    <button class="btn btn-enable" onclick="refreshOnu()">
        🔄 Refresh ONU
    </button>
</div>

<?php if ($res->num_rows == 0): ?>
<div class="empty">
Tidak ada ONU unregistered
</div>
<?php else: ?>

<div class="search-box">
<input type="text" id="globalSearch" placeholder="Search ONU Index / Serial Number...">
</div>

<div class="table-wrap">
<table id="onuTable">
<thead>
<tr>
<th>ONU Index</th>
<th>Serial Number</th>
<th>Status</th>
<th width="120">Action</th>
</tr>
</thead>
<tbody>

<?php while ($r = $res->fetch_assoc()): ?>
<tr>
<td><?= htmlspecialchars($r['onu_index']) ?></td>
<td><?= htmlspecialchars($r['serial_number']) ?></td>
<td>
<span class="state <?= strtolower($r['state']) ?>">
<?= htmlspecialchars($r['state']) ?>
</span>
</td>
<td>
<form method="POST" action="onu_register_form.php" style="margin:0">
<input type="hidden" name="onu_index" value="<?= htmlspecialchars($r['onu_index']) ?>">
<input type="hidden" name="sn" value="<?= htmlspecialchars($r['serial_number']) ?>">
<button class="btn">Register</button>
</form>
</td>
</tr>
<?php endwhile; ?>

</tbody>
</table>
</div>

<?php endif; ?>
</div>

<script>
// search realtime
document.getElementById("globalSearch")?.addEventListener("keyup", function(){
let value = this.value.toLowerCase();
let rows = document.querySelectorAll("#onuTable tbody tr");

rows.forEach(row=>{
row.style.display = row.innerText.toLowerCase().includes(value) ? "" : "none";
});
});

// refresh fetch ke OLT
function refreshOnu(){
let btn=document.querySelector('.btn-enable');
btn.innerHTML="⏳ Fetching OLT...";
btn.disabled=true;

fetch('fetch_onu_uncfg.php')
.then(res=>res.text())
.then(()=>{
location.reload();
})
.catch(()=>{
alert("Gagal fetch ONU dari OLT");
btn.innerHTML="🔄 Refresh ONU";
btn.disabled=false;
});
}
</script>

</body>
</html>
