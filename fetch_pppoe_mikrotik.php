<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

$config = require 'config.php';
require 'services/routeros_api.class.php';

/* ================= DB ================= */
$db = new mysqli(
    $config['db']['host'],
    $config['db']['user'],
    $config['db']['pass'],
    $config['db']['name']
);

if ($db->connect_error) {
    die("❌ KONEK DB GAGAL: " . $db->connect_error);
}

/* ================= MIKROTIK ================= */
$mt_ip   = '192.168.22.1';
$mt_user = 'Refaldi';
$mt_pass = 'Refi#6669';

/* ================= VLAN → PREFIX ================= */
$vlanPrefixMap = [
    1200 => 'SEKAPUK',
    1220 => 'BOLO',
    1210 => 'GOSARI'
];

/* ================= CONNECT ================= */
$API = new RouterosAPI();
$API->debug = false;

if (!$API->connect($mt_ip, $mt_user, $mt_pass)) {
    die("❌ GAGAL KONEK KE MIKROTIK");
}

/* ================= AMBIL DATA ONU ================= */
$res = $db->query("
    SELECT onu_index, pppoe_user, pppoe_pass, service_vlan, mikrotik_profile
    FROM onu_active
    WHERE pppoe_user IS NOT NULL AND pppoe_user != ''
");

$add = 0;
$update = 0;
$skip = 0;

while ($row = $res->fetch_assoc()) {

    $pppoe_user   = trim($row['pppoe_user']);
    $pppoe_pass   = $row['pppoe_pass'];
    $service_vlan = (int)$row['service_vlan'];

    /* speed 7mb -> 7M */
    $speed = strtoupper(str_replace('MB', 'M', $row['mikrotik_profile']));

    /* prefix area */
    $prefix = $vlanPrefixMap[$service_vlan] ?? 'DEFAULT';

    $profile = $prefix . $speed;

    /* ================= CEK PPPoE SUDAH ADA ================= */
    $check = $API->comm('/ppp/secret/print', [
        '?name' => $pppoe_user
    ]);

    if (!empty($check) && isset($check[0]['.id'])) {

        $mt_id      = $check[0]['.id'];
        $mt_pass_db = $check[0]['password'] ?? '';
        $mt_profile = $check[0]['profile'] ?? '';

        /* ================= CEK APAKAH SAMA ================= */
        if ($mt_pass_db === $pppoe_pass && $mt_profile === $profile) {

            echo "SKIP (SAMA): {$pppoe_user}<br>";
            $skip++;
            continue;

        } else {

            /* ================= UPDATE ================= */
            $API->comm('/ppp/secret/set', [
                '.id'      => $mt_id,
                'password' => $pppoe_pass,
                'profile'  => $profile
            ]);

            echo "UPDATE PPPoE: {$pppoe_user} → {$profile}<br>";
            $update++;
        }

    } else {

        /* ================= ADD ================= */
        $API->comm('/ppp/secret/add', [
            'name'     => $pppoe_user,
            'password' => $pppoe_pass,
            'service'  => 'pppoe',
            'profile'  => $profile
        ]);

        echo "ADD PPPoE: {$pppoe_user} → {$profile}<br>";
        $add++;
    }
}

$API->disconnect();

/* ================= OUTPUT ================= */
echo "<hr>";
echo "PPPoE ADD: {$add}<br>";
echo "PPPoE UPDATE: {$update}<br>";
echo "PPPoE SKIP (SAMA): {$skip}<br>";
echo "SELESAI";
?>
