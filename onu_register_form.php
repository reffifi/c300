<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

$config = require 'config.php';

/* ================= FIX DATA ONU ================= */
$onu_index = $_POST['onu_index'] ?? $_GET['onu_index'] ?? '';
$sn        = $_POST['sn'] ?? $_GET['sn'] ?? '';

if ($onu_index === '' || $sn === '') {
    die("Data ONU tidak lengkap");
}

/* ================= AMBIL PON ================= */
if (!preg_match('/gpon-onu_(\d+\/\d+\/\d+)/', $onu_index, $m)) {
    die("Format ONU index tidak valid");
}
$pon = $m[1];

/* ================= DB ================= */
$db = new mysqli(
    $config['db']['host'],
    $config['db']['user'],
    $config['db']['pass'],
    $config['db']['name']
);

/* ================= AUTO ONU ID ================= */
$onu_id = 1;
$likePon = "gpon-onu_$pon:%";
$q = $db->prepare("
    SELECT onu_index
    FROM onu_active
    WHERE onu_index LIKE ?
    ORDER BY onu_index DESC
    LIMIT 1
");
$q->bind_param("s", $likePon);
$q->execute();
$r = $q->get_result()->fetch_assoc();

if (!empty($r['onu_index']) && preg_match('/:(\d+)$/', $r['onu_index'], $m2)) {
    $onu_id = (int)$m2[1] + 1;
}

/* ================= PROFILE ================= */
$tcontProfiles    = $db->query("SELECT profile_name FROM gpon_tcont_profile");
$onuVlanProfiles  = $db->query("SELECT profile_name FROM gpon_vlan_profile");
$wanVlanProfiles  = $db->query("SELECT profile_name FROM gpon_vlan_profile");
?>

<!DOCTYPE html>
<html>
<head>
    <title>ONU Provisioning</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <style>
        body {
            background:#f4f6f8;
            font-family: "Segoe UI", Arial, sans-serif;
            margin:0;
            padding:30px;
        }
        .container {
            max-width: 900px;
            background:#fff;
            margin:auto;
            padding:30px;
            border-radius:12px;
            box-shadow:0 10px 25px rgba(0,0,0,.08);
        }
        h3 {margin-top:0;color:#1f2937;}
        h4 {
            margin-top:30px;
            color:#2563eb;
            border-left:5px solid #2563eb;
            padding-left:10px;
        }
        label {font-weight:600;color:#374151;}
        input[type=text],input[type=number],select {
            width:100%;
            padding:10px;
            margin-top:6px;
            margin-bottom:15px;
            border:1px solid #d1d5db;
            border-radius:6px;
            font-size:14px;
        }
        input[readonly] {background:#f9fafb;}
        .info {
            background:#eef2ff;
            padding:12px;
            border-radius:8px;
            font-size:14px;
            color:#1e3a8a;
            margin-bottom:20px;
        }
        .grid {
            display:grid;
            grid-template-columns: repeat(auto-fill,minmax(120px,1fr));
            gap:10px;
        }
        .check {
            background:#f9fafb;
            padding:10px;
            border-radius:6px;
            border:1px solid #e5e7eb;
        }
        button {
            width:100%;
            background:#2563eb;
            color:#fff;
            border:none;
            padding:14px;
            font-size:16px;
            border-radius:8px;
            cursor:pointer;
            margin-top:30px;
        }
        button:hover {background:#1d4ed8;}

        .spinner{
            border:6px solid #eee;
            border-top:6px solid #2563eb;
            border-radius:50%;
            width:60px;height:60px;
            animation:spin 1s linear infinite;
        }
        @keyframes spin{100%{transform:rotate(360deg)}}
    </style>
</head>

<body>
<div class="container">

<h3>ONU Provisioning</h3>

<div class="info">
<b>ONU Index:</b> <?= htmlspecialchars($onu_index) ?><br>
<b>Serial Number:</b> <?= htmlspecialchars($sn) ?><br>
<b>PON:</b> <?= htmlspecialchars($pon) ?>
</div>

<form id="onuForm">

<input type="hidden" name="onu_index" value="<?= htmlspecialchars($onu_index) ?>">
<input type="hidden" name="sn" value="<?= htmlspecialchars($sn) ?>">

<h4>Data Pelanggan</h4>
<label>Nama Pelanggan</label>
<input type="text" name="name" required>

<label>ONU ID (Auto)</label>
<input type="number" name="onu_id" value="<?= $onu_id ?>" readonly>

<h4>Profile ONU</h4>
<label>TCONT Profile</label>
<select name="tcont" required>
<option value="">-- pilih TCONT --</option>
<?php while ($t = $tcontProfiles->fetch_assoc()): ?>
<option value="<?= $t['profile_name'] ?>"><?= $t['profile_name'] ?></option>
<?php endwhile; ?>
</select>

<label>ONU VLAN Profile</label>
<select name="onu_vlan_profile" required>
<option value="">-- pilih ONU VLAN --</option>
<?php while ($v = $onuVlanProfiles->fetch_assoc()): ?>
<option value="<?= $v['profile_name'] ?>"><?= $v['profile_name'] ?></option>
<?php endwhile; ?>
</select>

<h4>Profile Mikrotik</h4>
<select name="mikrotik_profile" required>
<option value="">-- pilih speed --</option>
<option value="7M">7 Mbps</option>
<option value="10M">10 Mbps</option>
<option value="20M">20 Mbps</option>
<option value="30M">30 Mbps</option>
<option value="50M">50 Mbps</option>
<option value="100M">100 Mbps</option>
</select>

<h4>Service & WAN</h4>
<label>Service VLAN</label>
<input type="number" name="service_vlan" required>

<label>PPPoE Username</label>
<input type="text" name="pppoe_user" required>

<label>PPPoE Password</label>
<input type="text" name="pppoe_pass" required>

<label>VLAN Profile (WAN)</label>
<select name="vlan_profile" required>
<?php while ($v = $wanVlanProfiles->fetch_assoc()): ?>
<option value="<?= $v['profile_name'] ?>"><?= $v['profile_name'] ?></option>
<?php endwhile; ?>
</select>

<h4>LAN Binding</h4>
<div class="grid">
<?php for ($i=1;$i<=4;$i++): ?>
<div class="check">
<label><input type="checkbox" name="ethuni[]" value="<?= $i ?>"> LAN <?= $i ?></label>
</div>
<?php endfor; ?>
</div>

<h4>SSID Binding</h4>
<div class="grid">
<?php for ($i=1;$i<=4;$i++): ?>
<div class="check">
<label><input type="checkbox" name="ssid[]" value="<?= $i ?>"> SSID <?= $i ?></label>
</div>
<?php endfor; ?>
</div>

<button type="submit">PROVISION ONU</button>
</form>
</div>

<!-- LOADING -->
<div id="loadingModal" style="display:none;position:fixed;z-index:9999;top:0;left:0;width:100%;height:100%;background:rgba(0,0,0,.6);align-items:center;justify-content:center;flex-direction:column;color:#fff">
<div class="spinner"></div>
<div style="margin-top:15px">Provisioning ONU & Sinkron Mikrotik...</div>
</div>

<!-- RESULT -->
<div id="resultModal" style="display:none;position:fixed;z-index:9999;top:0;left:0;width:100%;height:100%;background:rgba(0,0,0,.6);align-items:center;justify-content:center">
<div style="background:#fff;padding:30px;border-radius:10px;max-width:650px;width:90%">
<div id="resultContent" style="max-height:450px;overflow:auto"></div>
<button onclick="window.location='onu_unregistered.php'" style="margin-top:20px">OK</button>
</div>
</div>

<script>
document.getElementById("onuForm").addEventListener("submit", function(e){
e.preventDefault();

let formData=new FormData(this);
document.getElementById("loadingModal").style.display="flex";

/* PROVISION */
fetch("onu_register_process.php",{method:"POST",body:formData})
.then(r=>r.text())
.then(provResult=>{

/* MIKROTIK */
return fetch("fetch_pppoe_mikrotik.php")
.then(r=>r.text())
.then(mk=>{

/* ONU ACTIVE */
return fetch("fetch_onu_active.php")
.then(r=>r.text())
.then(active=>{
return provResult
+"<hr>"+mk
+"<hr>"+active;
});
});

})
.then(finalResult=>{
document.getElementById("loadingModal").style.display="none";
document.getElementById("resultModal").style.display="flex";
document.getElementById("resultContent").innerHTML=finalResult;
})
.catch(err=>{
document.getElementById("loadingModal").style.display="none";
alert("ERROR: "+err);
});
});
</script>

</body>
</html>
