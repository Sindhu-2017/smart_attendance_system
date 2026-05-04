<?php
session_start();
require_once __DIR__ . "/../config.php";
header("Content-Type: application/json");

if (!isset($_SESSION['qr_token'])) {
    echo json_encode(["status"=>"INVALID"]);
    exit;
}

$lat = $_POST['lat'] ?? null;
$lng = $_POST['lng'] ?? null;

if (!$lat || !$lng) {
    echo json_encode(["status"=>"NO_LOCATION"]);
    exit;
}

$q = $conn->prepare("
    SELECT id, classroom_lat, classroom_long, classroom_radius 
    FROM qr_sessions 
    WHERE qr_token=?
    LIMIT 1
");
$q->bind_param("s", $_SESSION['qr_token']);
$q->execute();
$qr = $q->get_result()->fetch_assoc();
$q->close();

if (!$qr) {
    echo json_encode(["status"=>"QR_NOT_FOUND"]);
    exit;
}

/* HAVERSINE DISTANCE */
$R = 6371000;

$dLat = deg2rad($qr['classroom_lat'] - $lat);
$dLon = deg2rad($qr['classroom_long'] - $lng);

$a = sin($dLat/2)**2 +
     cos(deg2rad($lat)) *
     cos(deg2rad($qr['classroom_lat'])) *
     sin($dLon/2)**2;

$distance = 2 * atan2(sqrt($a), sqrt(1-$a)) * $R;

if ($distance <= $qr['classroom_radius']) {

    $_SESSION['location_ok'] = true;
    $_SESSION['location_lat'] = $lat;
    $_SESSION['location_lng'] = $lng;
    $_SESSION['distance_m'] = round($distance,2);

    echo json_encode([
        "status"=>"OK",
        "distance"=>round($distance,2)
    ]);

} else {

    echo json_encode([
        "status"=>"FAIL",
        "distance"=>round($distance,2)
    ]);
}
?>
