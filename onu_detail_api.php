<?php
error_reporting(E_ALL);
ini_set('display_errors',1);

/* WAJIB load config */
$config = require 'config.php';

if(!isset($_GET['onu'])) die("ONU kosong");

$onu = $_GET['onu'];

/* koneksi db */
$db = new mysqli(
    $config['db']['host'],
    $config['db']['user'],
    $config['db']['pass'],
    $config['db']['name']
);

if($db->connect_error){
    die("DB gagal: ".$db->connect_error);
}

/* ambil data */
$stmt = $db->prepare("SELECT * FROM onu_active WHERE onu_index=?");
$stmt->bind_param("s",$onu);
$stmt->execute();
$res = $stmt->get_result();
$row = $res->fetch_assoc();

/* kalau tidak ada */
if(!$row){
    echo json_encode(["status"=>"notfound"]);
    exit;
}

/* return json */
header('Content-Type: application/json');
echo json_encode($row);
