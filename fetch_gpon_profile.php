<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

require 'services/TelnetService.php';
$config = require 'config.php';

/* ================= DB ================= */
$db = new mysqli(
    $config['db']['host'],
    $config['db']['user'],
    $config['db']['pass'],
    $config['db']['name']
);
if ($db->connect_error) {
    die("DB ERROR: ".$db->connect_error);
}

/* ================= TELNET ================= */
$telnet = new TelnetService();
$telnet->connect(
    $config['olt']['ip'],
    $config['olt']['username'],
    $config['olt']['password']
);

/* ================= FETCH TCONT ================= */
$db->query("TRUNCATE gpon_tcont_profile");

$telnet->clearBuffer();
$telnet->send("show running-config | include profile tcont");
usleep(800000);
$out = preg_replace('/[^\x20-\x7E\r\n]/', '', $telnet->readUntil('#'));

foreach (explode("\n", $out) as $l) {
    if (preg_match('/profile\s+tcont\s+(\S+)/i', $l, $m)) {
        $stmt = $db->prepare(
            "INSERT IGNORE INTO gpon_tcont_profile (profile_name) VALUES (?)"
        );
        $stmt->bind_param("s", $m[1]);
        $stmt->execute();
    }
}

/* ================= FETCH ONU VLAN PROFILE ================= */
$db->query("TRUNCATE gpon_vlan_profile");

$telnet->clearBuffer();
$telnet->send("show running-config | include onu profile vlan");
usleep(800000);
$out = preg_replace('/[^\x20-\x7E\r\n]/', '', $telnet->readUntil('#'));

foreach (explode("\n", $out) as $l) {
    if (preg_match('/^\s*onu\s+profile\s+vlan\s+(\S+)/i', $l, $m)) {
        $stmt = $db->prepare(
            "INSERT IGNORE INTO gpon_vlan_profile (profile_name) VALUES (?)"
        );
        $stmt->bind_param("s", $m[1]);
        $stmt->execute();
    }
}

$telnet->close();

echo "✅ FETCH PROFILE SELESAI<br>";
echo "• TCONT Profile: OK<br>";
echo "• ONU VLAN Profile: OK<br>";
echo "<pre>";
echo htmlspecialchars($out);
echo "</pre>";
exit;
