<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

require 'services/TelnetService.php';
$config = require 'config.php';

$action = $_GET['action'] ?? '';
$onu    = $_GET['onu'] ?? '';

if ($action === '' || $onu === '') {
    die('Parameter tidak lengkap');
}

/* VALIDASI ONU */
if (!preg_match('/^gpon-onu_\d+\/\d+\/\d+:\d+$/', $onu)) {
    die('Format ONU tidak valid');
}

try {
    $telnet = new TelnetService();
    $telnet->connect(
        $config['olt']['ip'],
        $config['olt']['username'],
        $config['olt']['password']
    );

    switch ($action) {

        case 'reboot':
                $telnet->send("configure terminal");
                $telnet->send("pon-onu-mng $onu");
                usleep(500000);

                $telnet->send("reboot");
                usleep(500000);

                // KIRIM KONFIRMASI
                $telnet->send("y");
                usleep(500000);
            
                $telnet->send("exit");
            
                echo "✅ ONU $onu BERHASIL DI-REBOOT (confirmed)";
                break;


        case 'disable':
            $telnet->send("configure terminal");
            $telnet->send("interface $onu");
            usleep(500000);
            $telnet->send("shutdown");
            usleep(500000);
            $telnet->send("exit");
            echo "🚫 ONU $onu berhasil di-DISABLE";
            break;

        case 'enable':
            $telnet->send("configure terminal");
            $telnet->send("interface $onu");
              usleep(500000);
            $telnet->send("no shutdown");
              usleep(500000);
            $telnet->send("exit");
            echo "✅ ONU $onu berhasil di-ENABLE";
            break;

        default:
            echo "❌ Action tidak dikenal";
    }

    $telnet->close();

} catch (Exception $e) {
    echo "❌ ERROR: " . $e->getMessage();
}
