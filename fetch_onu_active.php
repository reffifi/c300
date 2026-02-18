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
    die("DB ERROR: " . $db->connect_error);
}

/* ================= TELNET ================= */
$telnet = new TelnetService();
$telnet->connect(
    $config['olt']['ip'],
    $config['olt']['username'],
    $config['olt']['password']
);

/* ================= AMBIL ONU STATE ================= */
$telnet->clearBuffer();
$telnet->send("show gpon onu state");
$stateRaw = preg_replace('/[^\x20-\x7E\r\n]/', '', $telnet->readUntil('#'));

$onuList = [];
foreach (explode("\n", $stateRaw) as $line) {
    if (preg_match('/(\d+\/\d+\/\d+:\d+)\s+(\w+)\s+\w+\s+(\w+)/', $line, $m)) {
        $onuList[$m[1]] = [
            'admin' => strtolower($m[2]),
            'phase' => strtolower($m[3])
        ];
    }
}

$updated = 0;
$onuFromOLT = [];

/* ================= LOOP ONU ================= */
foreach ($onuList as $idx => $state) {

    $onuFull = "gpon-onu_$idx";
    $onuFromOLT[] = $onuFull;

    /* ================= AMBIL DATA LAMA DB ================= */
    $old = $db->query("SELECT vlan_profile,mikrotik_profile 
    FROM onu_active 
    WHERE onu_index='$onuFull' 
    AND olt_name='".$config['olt']['name']."'");

    $oldData = $old ? $old->fetch_assoc() : null;
    $mikrotik = $oldData['mikrotik_profile'] ?? null;
    $vlanDB   = $oldData['vlan_profile'] ?? null;

    /* ================= DETAIL INFO ================= */
    $telnet->clearBuffer();
    $telnet->send("show gpon onu detail-info $onuFull");
    usleep(600000);
    $detailRaw = preg_replace('/[^\x20-\x7E\r\n]/', '', $telnet->readUntil('#'));

    $name = $sn = $uptime = $lastDown = $lastReason = null;
    $distance = null;
    $vlan = null;

    foreach (explode("\n", $detailRaw) as $l) {

        if (preg_match('/^\s*Name:\s+(.+)$/i', $l, $m)) {
            $name = trim($m[1]);
        }

        if (preg_match('/^\s*Serial number:\s+(.+)$/i', $l, $m)) {
            $sn = trim($m[1]);
        }

        if (preg_match('/^\s*Online Duration:\s+(.+)$/i', $l, $m)) {
            $uptime = trim($m[1]);
        }

        if (preg_match('/^\s*ONU Distance:\s+([\d\.]+)m/i', $l, $m)) {
            $distance = round(((float)$m[1]) / 1000, 3);
        }

        /* ===== VLAN dari OLT ===== */
        if (preg_match('/^\s*Vlan:\s+(\d+)/i', $l, $m)) {
            $vlan = $m[1];
        }
        if (preg_match('/Service\s+port.*?(\d+)/i', $l, $m)) {
            $vlan = $m[1];
        }

        /* ===== LAST DOWN ===== */
        if (preg_match('/(\d{4}-\d{2}-\d{2}\s+\d{2}:\d{2}:\d{2}).*(LOS|DyingGasp|poweroff|los)/i', $l, $m)) {
            $lastDown   = $m[1];
            $lastReason = strtoupper($m[2]);
        }

        /* fallback parsing lama */
        if (preg_match(
            '/^\s*\d+\s+(\d{4}-\d{2}-\d{2}\s+\d{2}:\d{2}:\d{2})\s+(\d{4}-\d{2}-\d{2}\s+\d{2}:\d{2}:\d{2})\s+(\S+)/',
            $l,
            $m
        )) {
            if ($m[2] !== '0000-00-00 00:00:00') {
                $lastDown   = $m[2];
                $lastReason = $m[3];
            }
        }
    }

    /* jika vlan olt kosong pakai db */
    if(!$vlan) $vlan = $vlanDB;

    /* ================= RX / TX ================= */
    $telnet->clearBuffer();
    $telnet->send("show pon power attenuation $onuFull");
    usleep(600000);
    $powerRaw = preg_replace('/[^\x20-\x7E\r\n]/', '', $telnet->readUntil('#'));

    $rx = $tx = null;

    if (preg_match('/ONT RX power.*?:\s*(-?[\d\.]+)/i', $powerRaw, $m))
        $rx = round((float)$m[1], 3);
    elseif (preg_match('/Rx optical power.*?:\s*(-?[\d\.]+)/i', $powerRaw, $m))
        $rx = round((float)$m[1], 3);
    elseif (preg_match('/down\s+.*?rx\s*:\s*(-?[\d\.]+)/i', $powerRaw, $m))
        $rx = round((float)$m[1], 3);

    if (preg_match('/ONT TX power.*?:\s*(-?[\d\.]+)/i', $powerRaw, $m))
        $tx = round((float)$m[1], 3);
    elseif (preg_match('/up\s+.*?tx\s*:\s*(-?[\d\.]+)/i', $powerRaw, $m))
        $tx = round((float)$m[1], 3);

    /* ================= STATE ================= */
    $newState = ($state['phase'] === 'working') ? 'working' : 'down';

    /* ================= INSERT / UPDATE ================= */
    $stmt = $db->prepare("
        INSERT INTO onu_active
        (olt_name, onu_index, name, serial_number,
         admin_state, phase_state, state,
         rx_power, tx_power,
         distance_km, uptime,
         vlan_profile, mikrotik_profile,
         last_down_reason, last_down_time,
         last_monitor)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())
        ON DUPLICATE KEY UPDATE
            name = VALUES(name),
            serial_number = VALUES(serial_number),
            admin_state = VALUES(admin_state),
            phase_state = VALUES(phase_state),
            state = VALUES(state),
            rx_power = VALUES(rx_power),
            tx_power = VALUES(tx_power),
            distance_km = VALUES(distance_km),
            uptime = VALUES(uptime),
            vlan_profile = VALUES(vlan_profile),
            mikrotik_profile = VALUES(mikrotik_profile),
            last_down_reason = VALUES(last_down_reason),
            last_down_time = VALUES(last_down_time),
            last_monitor = NOW()
    ");

    $stmt->bind_param(
        "sssssssdddsssss",
        $config['olt']['name'],
        $onuFull,
        $name,
        $sn,
        $state['admin'],
        $state['phase'],
        $newState,
        $rx,
        $tx,
        $distance,
        $uptime,
        $vlan,
        $mikrotik,
        $lastReason,
        $lastDown
    );

    $stmt->execute();
    $updated++;
}

/* ================= SINKRON OLT ================= */
$deleted = 0;

if (!empty($onuFromOLT)) {

    $placeholders = implode(',', array_fill(0, count($onuFromOLT), '?'));
    $types = str_repeat('s', count($onuFromOLT) + 1);

    $sql = "
        DELETE FROM onu_active
        WHERE olt_name = ?
        AND onu_index NOT IN ($placeholders)
    ";

    $stmt = $db->prepare($sql);
    $params = array_merge([$config['olt']['name']], $onuFromOLT);
    $stmt->bind_param($types, ...$params);
    $stmt->execute();

    $deleted = $stmt->affected_rows;
}

$telnet->close();

/* ================= OUTPUT ================= */
echo "FETCH ONU ACTIVE SELESAI<br>";
echo "ONU TERUPDATE: $updated<br>";
echo "ONU TERHAPUS DARI DATABASE: $deleted";
