<?php
require 'services/routeros_api.class.php';

$API = new RouterosAPI();
var_dump($API->connect('192.168.22.1', 'Refaldi', 'Refi#6669'));
