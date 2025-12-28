<?php
include 'db.php';
error_reporting(0);
header('Content-Type: application/json');

// ======================
// INPUT (FAST + SAFE)
// ======================
$user_key = trim($_REQUEST['key'] ?? $_REQUEST['user_key'] ?? '');
$serial   = trim($_REQUEST['hwid'] ?? $_REQUEST['serial'] ?? '');

if ($user_key === '') {
    exit(json_encode(["status"=>false,"reason"=>"Key Missing"]));
}

if ($serial === '') {
    $serial = "UNK_" . substr(md5($user_key), 0, 12);
}

$now = time();

// ======================
// CHECK PREMIUM KEY
// ======================
$stmt = $conn->prepare("
SELECT id, expiry_date, max_devices, devices_used, used_ips
FROM premium_keys
WHERE key_code = ?
LIMIT 1
");
$stmt->bind_param("s", $user_key);
$stmt->execute();
$res = $stmt->get_result();

if ($row = $res->fetch_assoc()) {

    if (strtotime($row['expiry_date']) <= $now) {
        exit(json_encode(["status"=>false,"reason"=>"Key Expired"]));
    }

    // FAST device check
    if ($row['used_ips'] && strpos($row['used_ips'], $serial) !== false) {
        goto SUCCESS;
    }

    if ($row['devices_used'] >= $row['max_devices']) {
        exit(json_encode(["status"=>false,"reason"=>"Device Limit Reached"]));
    }

    // Add new device (minimal string ops)
    $new_ips = $row['used_ips']
        ? $row['used_ips'] . ',' . $serial
        : $serial;

    $upd = $conn->prepare("
        UPDATE premium_keys
        SET used_ips = ?, devices_used = devices_used + 1
        WHERE id = ?
    ");
    $upd->bind_param("si", $new_ips, $row['id']);
    $upd->execute();

    goto SUCCESS;
}

// ======================
// CHECK FREE KEY
// ======================
$stmt = $conn->prepare("
SELECT created_at
FROM ip_logs
WHERE generated_key = ?
LIMIT 1
");
$stmt->bind_param("s", $user_key);
$stmt->execute();
$res = $stmt->get_result();

if ($row = $res->fetch_assoc()) {
    if (($now - strtotime($row['created_at'])) > 86400) {
        exit(json_encode(["status"=>false,"reason"=>"Free Key Expired"]));
    }
    goto SUCCESS;
}

exit(json_encode(["status"=>false,"reason"=>"Invalid Key"]));

// ======================
// SUCCESS RESPONSE
// ======================
SUCCESS:
$salt = "Vm8Lk7Uj2JmsjCPVPVjrLa7zgfx3uz9E";
$token = md5("PUBG-$user_key-$serial-$salt");

echo json_encode([
    "status" => true,
    "data" => [
        "token" => $token,
        "rng"   => $now,
        "EXP"   => "Active"
    ]
]);
