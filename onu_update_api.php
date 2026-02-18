<?php
error_reporting(E_ALL);
ini_set('display_errors',1);

/* WAJIB pakai return config */
$config = require 'config.php';
require 'services/TelnetService.php';

if(!isset($_POST['onu'])) die("ONU kosong");

$onu = $_POST['onu'];
$name = $_POST['name'];
$sn   = $_POST['sn'];
$vlan = $_POST['vlan'];
$mikrotik = $_POST['mikrotik'];
$state = $_POST['state'];

/* ================= DB ================= */
$db = new mysqli(
    $config['db']['host'],
    $config['db']['user'],
    $config['db']['pass'],
    $config['db']['name']
);

if($db->connect_error){
    die("DB gagal: ".$db->connect_error);
}

/* ================= UPDATE DATABASE ================= */
$stmt=$db->prepare("
UPDATE onu_active SET
name=?,
serial_number=?,
vlan_profile=?,
mikrotik_profile=?,
state=?
WHERE onu_index=? AND olt_name=?
");

$stmt->bind_param(
"sssssss",
$name,
$sn,
$vlan,
$mikrotik,
$state,
$onu,
$config['olt']['name']
);

$stmt->execute();

/* ================= UPDATE KE OLT ================= */
/* optional rename saja biar aman */

try{

$telnet = new TelnetService();
$telnet->connect(
$config['olt']['ip'],
$config['olt']['username'],
$config['olt']['password']
);

/* contoh update nama ONU */
$telnet->send("conf t");
$telnet->send("interface $onu");
$telnet->send("name $name");
$telnet->send("end");

$telnet->close();

}catch(Exception $e){
    echo "DB tersimpan, tapi OLT gagal update";
    exit;
}

echo "Sukses disimpan & sync OLT";
