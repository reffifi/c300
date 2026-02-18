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

$res = $db->query("
    SELECT
        name,
        onu_index,
        serial_number,
        state,
        phase_state,
        rx_power,
        tx_power,
        distance_km,
        uptime,
        vlan_profile,
        mikrotik_profile,
        last_down_time,
        last_down_reason,
        last_monitor
    FROM onu_active
    ORDER BY onu_index
");
?>
<!DOCTYPE html>
<html>
<head>
<title>ONU Active Monitoring</title>
<meta name="viewport" content="width=device-width, initial-scale=1">

<style>
*{box-sizing:border-box}

body{
    background:#eef1f5;
    font-family:Segoe UI,Arial,sans-serif;
    padding:15px;
    margin:0;
    color:#1f2937
}

.container{
    width:100%;
    max-width:1700px;
    background:#fff;
    margin:auto;
    padding:22px;
    border-radius:14px;
    box-shadow:0 10px 35px rgba(0,0,0,.08);
    overflow:hidden
}

h3{
    margin-top:0;
    font-weight:600;
    font-size:20px
}

/* HEADER FLEX */
h3{
    display:flex;
    flex-wrap:wrap;
    gap:10px;
    align-items:center;
    justify-content:space-between
}

/* TABLE WRAPPER RESPONSIVE */
.table-wrap{
    width:100%;
    overflow:auto;
    border-radius:10px;
}

/* TABLE */
table{
    width:100%;
    border-collapse:collapse;
    font-size:13px;
    min-width:1200px
}

thead{
    background:linear-gradient(90deg,#2563eb,#1d4ed8);
    color:#fff;
    position:sticky;
    top:0;
    z-index:2
}

th,td{
    padding:9px 8px;
    text-align:center;
    white-space:nowrap
}

th{
    cursor:pointer;
    user-select:none;
    font-weight:600;
    font-size:12px;
    letter-spacing:.3px
}
th:hover{background:#1e40af}

tr:nth-child(even){background:#f8fafc}
tr:hover{
    background:#eef2ff;
    transition:.2s
}

/* BADGE */
.badge{
    padding:5px 12px;
    border-radius:999px;
    font-size:11px;
    font-weight:600;
    display:inline-block;
    letter-spacing:.4px
}
.badge.work{background:#dcfce7;color:#166534}
.badge.down{background:#fee2e2;color:#991b1b}

.badge.online{background:#e0f2fe;color:#075985}
.badge.los{background:#ffedd5;color:#9a3412}
.badge.dying{background:#fee2e2;color:#991b1b}
.badge.unknown{background:#e5e7eb;color:#374151}

/* RX POWER */
.rx-good{color:#059669;font-weight:700}
.rx-bad{color:#dc2626;font-weight:700}

/* BUTTON */
.controls{
    display:flex;
    gap:6px;
    justify-content:center;
    flex-wrap:wrap
}

.btn{
    border:none;
    padding:6px 11px;
    border-radius:7px;
    font-size:11px;
    cursor:pointer;
    font-weight:600;
    transition:.2s;
    box-shadow:0 2px 4px rgba(0,0,0,.08)
}
.btn:hover{
    transform:translateY(-1px);
    box-shadow:0 6px 12px rgba(0,0,0,.12)
}

.btn-reboot{background:#f59e0b;color:#fff}
.btn-disable{background:#ef4444;color:#fff}
.btn-enable{background:#16a34a;color:#fff}

/* SEARCH */
.search-box{
    margin:15px 0 18px 0;
    display:flex;
    flex-wrap:wrap;
    gap:10px;
    align-items:center;
    justify-content:space-between
}

.search-box input{
    padding:10px 12px;
    border-radius:10px;
    border:1px solid #d1d5db;
    width:100%;
    max-width:350px;
    font-size:13px;
    outline:none;
    transition:.2s
}
.search-box input:focus{
    border:1px solid #2563eb;
    box-shadow:0 0 0 3px rgba(37,99,235,.15)
}

/* MODAL */
.modal{
    display:none;
    position:fixed;
    inset:0;
    background:rgba(0,0,0,.45);
    align-items:center;
    justify-content:center;
    z-index:9999;
    padding:15px
}
.modal-box{
    background:#fff;
    padding:28px 35px;
    border-radius:14px;
    min-width:280px;
    text-align:center;
    box-shadow:0 20px 50px rgba(0,0,0,.25);
    animation:pop .25s ease
}
@keyframes pop{
    from{transform:scale(.8);opacity:.3}
    to{transform:scale(1);opacity:1}
}

.spinner{
    width:42px;
    height:42px;
    border:4px solid #e5e7eb;
    border-top:4px solid #2563eb;
    border-radius:50%;
    animation:spin 1s linear infinite;
    margin:0 auto 15px
}
@keyframes spin{to{transform:rotate(360deg)}}

.modal.success h4{color:#16a34a}
.modal.error h4{color:#dc2626}

.modal button{
    margin-top:18px;
    padding:7px 16px;
    border:none;
    border-radius:8px;
    cursor:pointer;
    background:#2563eb;
    color:#fff;
    font-weight:600
}

/* MOBILE */
@media(max-width:900px){

.container{
    padding:15px
}

h3{
    font-size:17px
}

.search-box{
    flex-direction:column;
    align-items:stretch
}

.btn{
    font-size:10px;
    padding:6px 8px
}

table{
    font-size:12px
}
}

/* EXTRA SMALL */
@media(max-width:500px){

body{padding:10px}

.container{
    border-radius:10px;
    padding:12px
}

h3{
    flex-direction:column;
    align-items:flex-start;
    gap:10px
}

.search-box input{
    width:100%
}
}
/* CENTER TABLE DI DALAM CONTAINER */
.table-wrap{
    width:100%;
    display:flex;
    justify-content:center;
}

#onuTable{
    margin:auto;
}
/* SCROLL HORIZONTAL BIAR TIDAK KEPOTONG */
.table-scroll{
    width:100%;
    overflow-x:auto;
    overflow-y:hidden;
}

/* bikin scroll halus */
.table-scroll::-webkit-scrollbar{
    height:8px;
}
.table-scroll::-webkit-scrollbar-track{
    background:#f1f5f9;
    border-radius:10px;
}
.table-scroll::-webkit-scrollbar-thumb{
    background:#94a3b8;
    border-radius:10px;
}

/* tabel min width agar tidak gepeng */
#onuTable{
    min-width:1400px;
}
.input{
width:100%;
padding:8px;
margin:4px 0 12px 0;
border:1px solid #ccc;
border-radius:8px;
}

.detail-grid{
display:grid;
grid-template-columns:1fr 1fr;
gap:25px;
margin-top:10px;
}

.detail-grid h4{
margin-bottom:10px;
color:#2563eb;
}

.input-edit{
width:100%;
padding:9px;
margin-bottom:12px;
border:1px solid #d1d5db;
border-radius:8px;
font-size:13px;
}

.input-edit:focus{
border:1px solid #2563eb;
outline:none;
box-shadow:0 0 0 2px rgba(37,99,235,.15);
}

.info-row{
display:flex;
justify-content:space-between;
padding:8px 0;
border-bottom:1px solid #eee;
font-size:13px;
}

.rx-badge{
font-weight:700;
}

.detail-btn{
margin-top:20px;
display:flex;
gap:8px;
flex-wrap:wrap;
justify-content:center;
}

.detail-grid{
display:grid;
grid-template-columns:1fr 1fr;
gap:25px;
}

.input-edit{
width:100%;
padding:9px;
margin-bottom:12px;
border:1px solid #d1d5db;
border-radius:8px;
}

.info-row{
display:flex;
justify-content:space-between;
padding:8px 0;
border-bottom:1px solid #eee;
}

.detail-btn{
margin-top:18px;
display:flex;
gap:8px;
flex-wrap:wrap;
justify-content:center;
}


</style>

</head>

<body>
<div class="container">

<h3 style="display:flex;align-items:center;gap:10px">
    ONU Active Monitoring
    <button class="btn btn-enable" onclick="refreshOnu()">
        🔄 Refresh
    </button>
</h3>


<div class="search-box">
<input type="text" id="globalSearch" placeholder="Search ONU / Nama / SN / VLAN / Profile ...">
</div>

<div class="table-scroll">
<table id="onuTable">
<thead>
<tr>
<th onclick="sortTable(0)">Nama</th>
<th onclick="sortTable(1)">ONU</th>
<th onclick="sortTable(2)">SN</th>
<th onclick="sortTable(3)">Status</th>
<th onclick="sortTable(4)">ONU State</th>
<th onclick="sortTable(5,true)">RX</th>
<th onclick="sortTable(6,true)">TX</th>
<th onclick="sortTable(7,true)">Distance (KM)</th>
<th onclick="sortTable(8)">Uptime</th>
<th onclick="sortTable(9)">VLAN</th>
<th onclick="sortTable(10)">Mikrotik</th>
<th onclick="sortTable(11)">Last Down</th>
<th onclick="sortTable(12)">Last Down Reason</th>
<th>Action</th>
</tr>
</thead>

<tbody>
<?php while ($r = $res->fetch_assoc()): ?>
<?php
/* STATUS */
$isUp = ($r['state'] === 'working');
$statusLabel = $isUp ? 'WORKING' : 'DOWN';
$statusClass = $isUp ? 'work' : 'down';

/* ONU STATE */
$phase = strtolower($r['phase_state'] ?? '');
switch ($phase) {
    case 'working':
        $onuLabel = 'ONLINE';
        $onuClass = 'online';
        break;
    case 'los':
        $onuLabel = 'LOS';
        $onuClass = 'los';
        break;
    case 'dyinggasp':
        $onuLabel = 'DYING GASP';
        $onuClass = 'dying';
        break;
    default:
        $onuLabel = strtoupper($phase ?: 'UNKNOWN');
        $onuClass = 'unknown';
}
?>
<tr>
<td><?= htmlspecialchars($r['name'] ?? '-') ?></td>
<td><?= $r['onu_index'] ?></td>
<td><?= $r['serial_number'] ?? '-' ?></td>

<td><span class="badge <?= $statusClass ?>"><?= $statusLabel ?></span></td>
<td><span class="badge <?= $onuClass ?>"><?= $onuLabel ?></span></td>

<td onclick="updateSingle('<?= $r['onu_index'] ?>')" 
style="cursor:pointer"
class="<?= ($r['rx_power']!==null && $r['rx_power']>-28)?'rx-good':'rx-bad' ?>">
    <?= $r['rx_power'] ?? '-' ?>
</td>

<td><?= $r['tx_power'] ?? '-' ?></td>
<td><?= $r['distance_km'] ?? '-' ?></td>
<td><?= $r['uptime'] ?? '-' ?></td>

<td><?= $r['vlan_profile'] ?? '-' ?></td>
<td><?= $r['mikrotik_profile'] ?? '-' ?></td>
<td><?= $r['last_down_time'] ?? '-' ?></td>
<td><?= $r['last_down_reason'] ?? '-' ?></td>

<td>
<div class="controls">
 <button class="btn" style="background:#6366f1;color:#fff"
onclick="openDetail('<?= $r['onu_index'] ?>')">
Detail
</button>   
<button class="btn btn-reboot" onclick="doAction('reboot','<?= $r['onu_index'] ?>')">Reboot</button>
<?php if ($isUp): ?>
<button class="btn btn-disable" onclick="doAction('disable','<?= $r['onu_index'] ?>')">Disable</button>
<?php else: ?>
<button class="btn btn-enable" onclick="doAction('enable','<?= $r['onu_index'] ?>')">Enable</button>
<?php endif; ?>
</div>
</td>
</tr>
<?php endwhile; ?>
</tbody>
</table>

</div>

<!-- MODAL -->
<div id="modal" class="modal">
  <div class="modal-box">
    <div id="spinner" class="spinner"></div>
    <h4 id="modalTitle">Processing...</h4>
    <p id="modalText"></p>
    <button onclick="closeModal()">OK</button>
  </div>
</div>


<!-- POPUP DETAIL ONU -->
<!-- DETAIL POPUP FULL -->
<div id="detailModal" class="modal">
<div class="modal-box" style="max-width:900px;text-align:left">

<h3>Detail ONU <span id="d_status_badge" class="badge work">ONLINE</span></h3>
<input type="hidden" id="d_onu">

<div class="detail-grid">

<!-- KIRI EDIT -->
<div>
<h4>Data Pelanggan</h4>

<label>Nama</label>
<input id="d_name" class="input-edit">

<label>Serial Number</label>
<input id="d_sn" class="input-edit">

<label>VLAN Profile</label>
<input id="d_vlan" class="input-edit">

<label>Mikrotik Profile</label>
<input id="d_mikrotik" class="input-edit">

<label>PPPoE User</label>
<div class="info-row"><span id="d_pppoe_user">-</span></div>

<label>PPPoE Pass</label>
<div class="info-row"><span id="d_pppoe_pass">-</span></div>
</div>

<!-- KANAN MONITOR -->
<div>
<h4>Monitoring ONU</h4>

<div class="info-row"><span>PON</span><span id="d_pon">-</span></div>
<div class="info-row"><span>ONU ID</span><span id="d_onuid">-</span></div>
<div class="info-row"><span>TCONT</span><span id="d_tcont">-</span></div>
<div class="info-row"><span>Service VLAN</span><span id="d_service_vlan">-</span></div>
<div class="info-row"><span>ETH UNI</span><span id="d_eth">-</span></div>
<div class="info-row"><span>SSID</span><span id="d_ssid">-</span></div>

<div class="info-row"><span>RX</span><span id="d_rx">-</span></div>
<div class="info-row"><span>TX</span><span id="d_tx">-</span></div>
<div class="info-row"><span>Distance</span><span id="d_dist">-</span></div>
<div class="info-row"><span>Uptime</span><span id="d_uptime">-</span></div>

<div class="info-row"><span>Admin State</span><span id="d_admin">-</span></div>
<div class="info-row"><span>Last Down</span><span id="d_lastdown">-</span></div>
<div class="info-row"><span>Reason</span><span id="d_reason">-</span></div>
<div class="info-row"><span>Last Monitor</span><span id="d_lastmon">-</span></div>

</div>
</div>

<div class="detail-btn">
<button class="btn btn-enable" onclick="saveDetail()">💾 Simpan</button>
<button class="btn" style="background:#0ea5e9;color:#fff" onclick="refreshSignal()">🔄 Refresh Signal</button>
<button class="btn btn-reboot" onclick="actionOnu('reboot')">Reboot</button>
<button class="btn btn-disable" onclick="actionOnu('disable')">Disable</button>
<button class="btn btn-enable" onclick="actionOnu('enable')">Enable</button>
<button class="btn" onclick="closeDetail()">Tutup</button>
</div>

</div>
</div>




<script>
let sortDir = [];

/* SEARCH */
document.getElementById('globalSearch').addEventListener('keyup',function(){
    let v=this.value.toLowerCase();
    document.querySelectorAll('#onuTable tbody tr').forEach(tr=>{
        tr.style.display = tr.innerText.toLowerCase().includes(v)?'':'none';
    });
});

/* SORT */
function sortTable(col,numeric=false){
    const tbody=document.querySelector('#onuTable tbody');
    const rows=[...tbody.rows];
    sortDir[col]=!sortDir[col];
    const dir=sortDir[col]?1:-1;

    rows.sort((a,b)=>{
        let A=a.cells[col].innerText.trim();
        let B=b.cells[col].innerText.trim();
        if(numeric){A=parseFloat(A)||0;B=parseFloat(B)||0}
        else{A=A.toUpperCase();B=B.toUpperCase()}
        return A>B?dir:A<B?-dir:0;
    });
    rows.forEach(r=>tbody.appendChild(r));
}

/* MODAL */
function showModal(title,text,type){
    const m=document.getElementById('modal');
    m.className='modal '+type;
    document.getElementById('modalTitle').innerText=title;
    document.getElementById('modalText').innerText=text;
    document.getElementById('spinner').style.display=(type==='process')?'block':'none';
    m.style.display='flex';
}
function closeModal(){
    document.getElementById('modal').style.display='none';
}

/* ACTION */
function doAction(action,onu){
    if(!confirm(action.toUpperCase()+' ONU '+onu+' ?')) return;
    showModal('Processing','Please wait...','process');
    fetch(`onu_action.php?action=${action}&onu=${onu}`)
        .then(r=>r.text())
        .then(t=>showModal('Success',t,'success'))
        .catch(e=>showModal('Error',e,'error'));
}
/* REFRESH ONU ACTIVE */
function refreshOnu(){
    showModal('Refreshing ONU','Fetching data from OLT...','process');

    fetch('fetch_onu_active.php')
        .then(r => r.text())
        .then(t => {
            showModal('Success','ONU Active berhasil di-update','success');
            setTimeout(()=>location.reload(),1200);
        })
        .catch(e=>{
            showModal('Error','Gagal fetch ONU Active','error');
        });
}
function updateSingle(onu){

    showModal('Update ONU '+onu,'Fetching latest data...','process');

    fetch('fetch_onu_single.php?onu='+onu)
    .then(r=>r.text())
    .then(t=>{
        showModal('Success',t,'success');
        setTimeout(()=>location.reload(),800);
    })
    .catch(e=>{
        showModal('Error','Gagal update ONU','error');
    });
}

// popup detail
/* buka popup detail */
/* ================= AMBIL ELEMENT AMAN ================= */
function el(id){
return document.getElementById(id);
}
function val(v){
return (v===null||v===undefined||v==="")?"-":v;
}

/* ================= OPEN DETAIL ================= */
function openDetail(onu){

showModal('Loading','Ambil detail ONU...','process');

fetch('onu_detail_api.php?onu='+encodeURIComponent(onu))
.then(r=>r.json())
.then(d=>{

closeModal();
el('detailModal').style.display='flex';

/* editable */
el('d_onu').value=val(d.onu_index);
el('d_name').value=val(d.name);
el('d_sn').value=val(d.serial_number);
el('d_vlan').value=val(d.vlan_profile);
el('d_mikrotik').value=val(d.mikrotik_profile);

/* monitoring */
el('d_pon').innerText=val(d.pon);
el('d_onuid').innerText=val(d.onu_id);
el('d_tcont').innerText=val(d.tcont_profile);
el('d_service_vlan').innerText=val(d.service_vlan);
el('d_pppoe_user').innerText=val(d.pppoe_user);
el('d_pppoe_pass').innerText=val(d.pppoe_pass);
el('d_eth').innerText=val(d.ethuni);
el('d_ssid').innerText=val(d.ssid);

el('d_rx').innerText=val(d.rx_power);
el('d_tx').innerText=val(d.tx_power);
el('d_dist').innerText=d.distance_km?d.distance_km+" KM":"-";
el('d_uptime').innerText=val(d.uptime);

el('d_admin').innerText=val(d.admin_state);
el('d_lastdown').innerText=val(d.last_down_time);
el('d_reason').innerText=val(d.last_down_reason);
el('d_lastmon').innerText=val(d.last_monitor);

/* badge */
let badge=el("d_status_badge");
badge.className="badge "+(d.state=="working"?"work":"down");
badge.innerText=d.state=="working"?"ONLINE":"DOWN";

})
.catch(e=>{
showModal('Error','Gagal load detail','error');
});
}

/* ================= TUTUP ================= */
function closeDetail(){
el('detailModal').style.display='none';
}

/* ================= SIMPAN ================= */
function saveDetail(){

showModal('Menyimpan','Proses simpan...','process');

let fd=new FormData();
fd.append('onu',el('d_onu').value);
fd.append('name',el('d_name').value);
fd.append('sn',el('d_sn').value);
fd.append('vlan',el('d_vlan').value);
fd.append('mikrotik',el('d_mikrotik').value);

fetch('onu_update_api.php',{
method:'POST',
body:fd
})
.then(r=>r.text())
.then(t=>{
showModal('Success',t,'success');
setTimeout(()=>location.reload(),1000);
})
.catch(()=>{
showModal('Error','Gagal simpan','error');
});
}

/* ================= REFRESH SIGNAL ================= */
function refreshSignal(){

let onu=el('d_onu').value;
showModal('Refresh','Ambil signal terbaru...','process');

fetch('fetch_onu_single.php?onu='+onu)
.then(()=>fetch('onu_detail_api.php?onu='+onu))
.then(r=>r.json())
.then(d=>{

closeModal();

el('d_rx').innerText=val(d.rx_power);
el('d_tx').innerText=val(d.tx_power);
el('d_uptime').innerText=val(d.uptime);

showModal('Success','Signal updated','success');
});
}

/* ================= ACTION ONU ================= */
function actionOnu(act){

let onu=el('d_onu').value;
if(!confirm(act+" ONU ?")) return;

showModal('Processing','Kirim perintah ke OLT...','process');

fetch(`onu_action.php?action=${act}&onu=${onu}`)
.then(r=>r.text())
.then(t=>showModal('Success',t,'success'))
.catch(()=>showModal('Error','Gagal kirim perintah','error'));
}


</script>

</body>
</html>
