<?php

header('Access-Control-Allow-Origin: *'); 
header("Access-Control-Allow-Credentials: true");
header('Access-Control-Allow-Methods: GET, PUT, POST, DELETE, OPTIONS');
header('Access-Control-Max-Age: 1000');
header('Access-Control-Allow-Headers: Origin, Content-Type, X-Auth-Token, Authorization');

// Handle preflight OPTIONS request
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

// Parse JSON input if Content-Type is application/json
$contentType = isset($_SERVER["CONTENT_TYPE"]) ? trim($_SERVER["CONTENT_TYPE"]) : '';
if (strpos($contentType, 'application/json') !== false) {
    $json = file_get_contents("php://input");
    $_POST = json_decode($json, true) ?: [];
}

include "epg-api.php";


if($_POST["init"]){
    echo downloadEpg();
    return;
}

$list = (object)array("epg_listings"=>[]);



if(!$_POST["epg_id"] ||  !$_POST["start"] || !$_POST["stop"]){
    echo json_encode($list);
    return;
}

$list->epg_listings = getEpg($_POST["epg_id"], $_POST["start"], $_POST["stop"]);


echo json_encode($list);