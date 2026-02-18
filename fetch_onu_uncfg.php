<?php
require 'services/TelnetService.php';
$config = require 'config.php';

$db = new mysqli(
    $config['db']['host'],
    $config['db']['user'],
    $config['db']['pass'],
    $config['db']['name']
);

$db->query("TRUNCATE TABLE onu_unregistered");

$telnet = new TelnetService();
$telnet->connect(
    $config['olt']['ip'],
    $config['olt']['username'],
    $config['olt']['password']
);

$telnet->clearBuffer();
$telnet->send("show gpon onu uncfg");
$out = $telnet->readUntilPrompt('#');
$telnet->close();

$out = preg_replace('/[^\x20-\x7E\r\n]/', '', $out);

foreach (explode("\n", $out) as $l) {
    if (preg_match('/(gpon-onu_[\d\/:]+)\s+([A-Z0-9]+)\s+(\w+)/', $l, $m)) {
        $stmt = $db->prepare(
            "INSERT INTO onu_unregistered (olt_name, onu_index, serial_number, state)
             VALUES (?, ?, ?, ?)"
        );
        $stmt->bind_param(
            "ssss",
            $config['olt']['name'],
            $m[1],
            $m[2],
            $m[3]
        );
        $stmt->execute();
    }
}

echo "FETCH ONU UNCFG SELESAI";
