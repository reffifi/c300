<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

require 'services/TelnetService.php';
$config = require 'config.php';

if(!isset($_GET['onu'])) die("ONU kosong");

$onu = $_GET['onu'];

/* ================= DB ================= */
$db = new mysqli(
    $config['db']['host'],
    $config['db']['user'],
    $config['db']['pass'],
    $config['db']['name']
);

/* ================= TELNET ================= */
$telnet = new TelnetService();
$telnet->connect(
    $config['olt']['ip'],
    $config['olt']['username'],
    $config['olt']['password']
);

/* ================= DETAIL ONU ================= */
$telnet->clearBuffer();
$telnet->send("show gpon onu detail-info $onu");
usleep(500000);
$detailRaw = preg_replace('/[^\x20-\x7E\r\n]/','',$telnet->readUntil('#'));

$phase = "down";
$uptime = null;

/* ================= PARSE DETAIL ================= */
foreach(explode("\n",$detailRaw) as $l){

    /* ===== PHASE STATE LENGKAP ===== */
    if(stripos($l,'Phase state') !== false){

        if(stripos($l,'working') !== false){
            $phase = "working";
        }
        elseif(stripos($l,'los') !== false){
            $phase = "los";
        }
        elseif(stripos($l,'dying') !== false){
            $phase = "dyinggasp";
        }
        elseif(stripos($l,'poweroff') !== false){
            $phase = "poweroff";
        }
        elseif(stripos($l,'offline') !== false){
            $phase = "offline";
        }
        else{
            $phase = "down";
        }
    }

    /* ===== UPTIME ===== */
    if(preg_match('/Online Duration:\s+(.+)/i',$l,$m)){
        $uptime = trim($m[1]);
    }
}

/* ================= RX / TX ================= */
$telnet->clearBuffer();
$telnet->send("show pon power attenuation $onu");
usleep(500000);
$powerRaw = preg_replace('/[^\x20-\x7E\r\n]/','',$telnet->readUntil('#'));

$rx = null;
$tx = null;

/* ===== RX PALING AKURAT ===== */
if(preg_match('/ONT RX power.*?:\s*(-?[\d\.]+)/i',$powerRaw,$m)){
    $rx = round($m[1],2);
}
elseif(preg_match('/Rx optical power.*?:\s*(-?[\d\.]+)/i',$powerRaw,$m)){
    $rx = round($m[1],2);
}
elseif(preg_match('/down.*?rx\s*:\s*(-?[\d\.]+)/i',$powerRaw,$m)){
    $rx = round($m[1],2);
}

/* ===== TX ===== */
if(preg_match('/ONT TX power.*?:\s*(-?[\d\.]+)/i',$powerRaw,$m)){
    $tx = round($m[1],2);
}
elseif(preg_match('/up.*?tx\s*:\s*(-?[\d\.]+)/i',$powerRaw,$m)){
    $tx = round($m[1],2);
}
elseif(preg_match('/tx\s*:\s*(-?[\d\.]+)/i',$powerRaw,$m)){
    $tx = round($m[1],2);
}

/* ================= STATE ================= */
$stateFix = ($phase=="working") ? "working" : "down";

/* ================= UPDATE DB ================= */
$stmt = $db->prepare("
UPDATE onu_active SET
phase_state=?,
state=?,
rx_power=?,
tx_power=?,
uptime=?,
last_monitor=NOW()
WHERE onu_index=? AND olt_name=?
");

$stmt->bind_param(
"ssddsss",
$phase,
$stateFix,
$rx,
$tx,
$uptime,
$onu,
$config['olt']['name']
);

$stmt->execute();

$telnet->close();

echo "ONU $onu updated | RX:$rx dBm";
