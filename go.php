<?php
session_start();

// Links Configuration
$link_1 = "https://vplink.in/zp9b"; 
$link_2 = "https://earnlinks.in/uZMZr"; 
$link_3 = "https://linkpays.in/24Rq"; 

if (isset($_GET['id'])) {
    $id = $_GET['id'];
    
    // --- 🔒 LEVEL 1: FINGERPRINTING ---
    // User ka IP aur Browser info save kar lo
    $_SESSION['secure_ip'] = $_SERVER['REMOTE_ADDR'];
    $_SESSION['secure_agent'] = $_SERVER['HTTP_USER_AGENT'];
    
    // --- 🔒 LEVEL 2: TIME STAMP ---
    $_SESSION['start_time'] = time();
    
    // --- 🔒 LEVEL 3: MAGIC TOKEN (Proof ki ye banda yahi se gaya hai) ---
    $_SESSION['magic_token'] = bin2hex(random_bytes(16)); // Random code
    
    // Valid Flow Flag Set Karo
    $_SESSION['flow_started'] = true;

    // Redirect to Shortlink
    if ($id == 1) { header("Location: $link_1"); }
    elseif ($id == 2) { header("Location: $link_2"); }
    elseif ($id == 3) { header("Location: $link_3"); }
    else { echo "Invalid Server ID"; }
    
    exit;
}
?>
