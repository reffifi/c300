<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

require 'services/TelnetService.php';
$config = require 'config.php';

/* ================= INPUT ================= */
$name   = $_POST['name'] ?? '';
$sn     = $_POST['sn'] ?? '';
$onu_id = (int)($_POST['onu_id'] ?? 0);
$onu_idx= $_POST['onu_index'] ?? '';

$tcont  = $_POST['tcont'] ?? '';
$onu_vlan_profile = $_POST['onu_vlan_profile'] ?? '';
$service_vlan = (int)($_POST['service_vlan'] ?? 0);

$pppoe_user = $_POST['pppoe_user'] ?? '';
$pppoe_pass = $_POST['pppoe_pass'] ?? '';
$vlan_profile = $_POST['vlan_profile'] ?? '';

$ethuni = isset($_POST['ethuni']) ? implode(',', $_POST['ethuni']) : '1';
$ssid   = isset($_POST['ssid']) ? implode(',', $_POST['ssid']) : '1';

/* === TAMBAHAN BARU === */
$mikrotik_profile = $_POST['mikrotik_profile'] ?? '';

/* ================= VALIDASI MINIMAL ================= */
if ($name === '' || $sn === '' || $onu_id === 0 || $onu_idx === '') {
    die("Input tidak lengkap");
}

/* ================= PON ================= */
if (!preg_match('/gpon-onu_(\d+\/\d+\/\d+)/', $onu_idx, $m)) {
    die("ONU index tidak valid");
}
$pon = $m[1];

/* ================= TELNET ================= */
$telnet = new TelnetService();
$telnet->connect(
    $config['olt']['ip'],
    $config['olt']['username'],
    $config['olt']['password']
);

/* ================= COMMAND FINAL (TIDAK DIUBAH) ================= */
$cmds = [
    "configure terminal",

    "interface gpon-olt_$pon",
    "onu $onu_id type ALL sn $sn",
    "exit",

    "interface gpon-onu_$pon:$onu_id",
    "name $name",
    "tcont 1 profile $tcont",
    "gemport 1 tcont 1",
    "onu profile vlan $onu_vlan_profile",
    "service 1 vport 1 user-vlan $service_vlan vlan $service_vlan",
    "exit",

    "pon-onu-mng gpon-onu_$pon:$onu_id",
    "service 1 gemport 1 vlan $service_vlan",
    "wan-ip 1 mode pppoe username $pppoe_user password $pppoe_pass vlan-profile $vlan_profile host 1",
    "wan 1 ethuni $ethuni ssid $ssid service internet host 1",

    "exit",
    "commit"
];

/* kirim command dengan sinkronisasi prompt */
foreach ($cmds as $cmd) {
    $telnet->clearBuffer();
    $telnet->send($cmd);
    $telnet->readUntilPrompt('#');
}

$telnet->close();

/* ================= DATABASE ================= */
$db = new mysqli(
    $config['db']['host'],
    $config['db']['user'],
    $config['db']['pass'],
    $config['db']['name']
);

if ($db->connect_error) {
    die("DB ERROR: " . $db->connect_error);
}

$onuIndexFull = "gpon-onu_$pon:$onu_id";

/* SIMPAN / UPDATE ONU AKTIF */
$stmt = $db->prepare("
    INSERT INTO onu_active
    (olt_name, pon, onu_id, onu_index, name, serial_number,
     tcont_profile, onu_vlan_profile, service_vlan,
     pppoe_user, pppoe_pass, vlan_profile, ethuni, ssid,
     mikrotik_profile)
    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
    ON DUPLICATE KEY UPDATE
        name = VALUES(name),
        tcont_profile = VALUES(tcont_profile),
        onu_vlan_profile = VALUES(onu_vlan_profile),
        service_vlan = VALUES(service_vlan),
        pppoe_user = VALUES(pppoe_user),
        pppoe_pass = VALUES(pppoe_pass),
        vlan_profile = VALUES(vlan_profile),
        ethuni = VALUES(ethuni),
        ssid = VALUES(ssid),
        mikrotik_profile = VALUES(mikrotik_profile),
        updated_at = NOW()
");

$stmt->bind_param(
    "ssisssssissssss",
    $config['olt']['name'],
    $pon,
    $onu_id,
    $onuIndexFull,
    $name,
    $sn,
    $tcont,
    $onu_vlan_profile,
    $service_vlan,
    $pppoe_user,
    $pppoe_pass,
    $vlan_profile,
    $ethuni,
    $ssid,
    $mikrotik_profile
);

$stmt->execute();

/* HAPUS DARI ONU UNREGISTERED */
$del = $db->prepare("
    DELETE FROM onu_unregistered
    WHERE olt_name = ? AND serial_number = ?
");
$del->bind_param("ss", $config['olt']['name'], $sn);
$del->execute();

/* ================= OUTPUT ================= */
echo "<b>PROVISION BERHASIL</b><br>";
echo "ONU : gpon-onu_$pon:$onu_id<br>";
echo "Service VLAN : $service_vlan<br>";
echo "LAN : $ethuni<br>";
echo "SSID : $ssid<br>";
echo "PPPoE : $pppoe_user<br>";
echo "Mikrotik Profile : <b>$mikrotik_profile</b><br>";
echo "<br><small>Data tersimpan di database.</small>";
