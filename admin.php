<?php
session_start();
include 'db.php';

// LOGIN
if (isset($_POST['login'])) {
    if ($_POST['admin_pass'] === "xirusfamily977") {
        $_SESSION['is_admin'] = true;
        header("Location: admin.php"); exit;
    } else {
        $error = "ACCESS DENIED!";
    }
}

// LOGOUT
if (isset($_GET['logout'])) {
    session_destroy();
    header("Location: admin.php"); exit;
}

// CREATE VIP KEY
if (isset($_POST['create_key']) && isset($_SESSION['is_admin'])) {
    $days = max(1, (int)$_POST['custom_days']);
    $max_dev = (int)$_POST['max_devices'];
    $custom_input = trim($_POST['custom_key_input']);

    $new_key = !empty($custom_input) ? $custom_input : "VIP-".strtoupper(bin2hex(random_bytes(3)))."-XIRUS";
    $expiry = date('Y-m-d H:i:s', strtotime("+$days days"));

    $check = $conn->query("SELECT * FROM premium_keys WHERE key_code='$new_key'");
    if ($check->num_rows > 0) {
        $_SESSION['msg'] = "Key Already Exists!"; $_SESSION['msg_type'] = "error";
    } else {
        $stmt = $conn->prepare("INSERT INTO premium_keys (key_code,max_devices,expiry_date) VALUES (?,?,?)");
        $stmt->bind_param("sis", $new_key, $max_dev, $expiry);
        if($stmt->execute()){ $_SESSION['newly_created_key']=$new_key; $_SESSION['msg']="Key Generated!"; $_SESSION['msg_type']='success'; }
    }
    header("Location: admin.php"); exit;
}

// DELETE SELECTED / DELETE ALL RANDOM KEYS
if (isset($_POST['delete_selected']) && isset($_SESSION['is_admin'])) {
    if(!empty($_POST['check_list'])) {
        $ids = implode(',', array_map('intval', $_POST['check_list']));
        $conn->query("DELETE FROM ip_logs WHERE id IN ($ids)");
        $_SESSION['msg']='Selected Keys Deleted!'; $_SESSION['msg_type']='success';
    } else {
        $_SESSION['msg']='No Keys Selected!'; $_SESSION['msg_type']='error';
    }
    header("Location: admin.php"); exit;
}

if (isset($_POST['del_all_random']) && isset($_SESSION['is_admin'])) {
    $conn->query("DELETE FROM ip_logs");
    $_SESSION['msg']='All Random Keys Deleted!'; $_SESSION['msg_type']='success';
    header("Location: admin.php"); exit;
}

if (isset($_POST['del_all_vip']) && isset($_SESSION['is_admin'])) {
    $conn->query("DELETE FROM premium_keys");
    $_SESSION['msg']='All VIP Keys Deleted!'; $_SESSION['msg_type']='success';
    header("Location: admin.php"); exit;
}

// DELETE INDIVIDUAL KEYS
if(isset($_GET['del_vip']) && isset($_SESSION['is_admin'])){
    $id=(int)$_GET['del_vip']; $conn->query("DELETE FROM premium_keys WHERE id=$id"); header("Location: admin.php"); exit;
}
if(isset($_GET['del_random']) && isset($_SESSION['is_admin'])){
    $id=(int)$_GET['del_random']; $conn->query("DELETE FROM ip_logs WHERE id=$id"); header("Location: admin.php"); exit;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>XIRUS MODZ ADMIN PANEL</title>
<link href="https://fonts.googleapis.com/css2?family=Orbitron:wght@500;700&display=swap" rel="stylesheet">
<style>
/* Neon Cyberpunk Styles */
:root{--pink:#ff2bdc;--cyan:#00f2ff;--green:#00ff41;--red:#ff1744;--bg:#05060a;--card:#0b0f1a;}
body{background:radial-gradient(circle at top,#0c1230,#05060a 60%);color:#fff;font-family:'Orbitron',sans-serif;}
h1,h2,h3{text-transform:uppercase;letter-spacing:2px;}
.logo-area h1{font-size:42px;background:linear-gradient(90deg,var(--cyan),var(--pink));-webkit-background-clip:text;-webkit-text-fill-color:transparent;text-shadow:0 0 25px rgba(255,0,255,.6);}
.card{background:linear-gradient(180deg,#0b0f1a,#070a14);border-radius:18px;padding:28px;margin-bottom:35px;position:relative;box-shadow:0 0 25px rgba(0,242,255,.25), inset 0 0 15px rgba(255,0,255,.15);border:1px solid rgba(0,242,255,.35);}
.card:before{content:"";position:absolute;inset:-1px;border-radius:18px;background:linear-gradient(90deg,var(--cyan),var(--pink),var(--green));z-index:-1;filter:blur(12px);opacity:.55;}
input{background:#05060a;border:1px solid rgba(0,242,255,.4);color:#fff;}
input:focus{box-shadow:0 0 20px var(--cyan);}
.btn-rgb{background:linear-gradient(90deg,var(--pink),var(--cyan));color:#000;text-shadow:none;cursor:pointer;}
.btn-rgb:hover{box-shadow:0 0 30px var(--pink);}
.logout-btn{border-color:var(--pink);color:var(--pink);cursor:pointer;}
.logout-btn:hover{background:var(--pink);}
.key-display{background:#02030a;border:2px solid var(--green);box-shadow:0 0 25px var(--green);}
table{background:rgba(0,0,0,.4);border-radius:14px;overflow:hidden;}
th{background:rgba(0,242,255,.08);color:var(--cyan);}
tr:hover{background:rgba(255,0,255,.08);}
.del-btn{border-color:var(--red);color:var(--red);cursor:pointer;}
.del-btn:hover{background:var(--red);}
.download-btn{background:linear-gradient(90deg,var(--cyan),var(--green));box-shadow:0 0 15px rgba(0,255,65,.5);cursor:pointer;}
.download-btn:hover{box-shadow:0 0 25px rgba(0,255,65,.9);}
.audio-btn{position:absolute;left:-9999px;}
</style>
</head>
<body>
<audio id="clickSound" src="click.mp3" class="audio-btn"></audio>
<div class="container">
<?php if(!isset($_SESSION['is_admin'])): ?>
<div class="logo-area">
<img src="logo.png" style="width:100px;height:100px;">
<h1>XIRUS MODZ</h1>
<p style="color:#aaa;letter-spacing:2px;">ADMIN ACCESS</p>
</div>
<div class="card" style="max-width:400px;margin:0 auto;">
<form method="POST">
<label>Password</label>
<input type="password" name="admin_pass" placeholder="Enter Password...">
<button type="submit" name="login" class="btn-rgb" onclick="playSound()">UNLOCK PANEL</button>
</form>
<?php if(isset($error)) echo "<p style='color:red;text-align:center;margin-top:10px;font-weight:bold;'>⚠️ $error</p>"; ?>
</div>
<?php else: ?>
<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:30px;">
<h2 style="color:#ff00ff;">XIRUS MODZ ADMIN PANEL</h2>
<a href="?logout=true" class="logout-btn" onclick="playSound()">LOGOUT</a>
</div>
<?php if(isset($_SESSION['newly_created_key'])): ?>
<div class="card">
<span style="color:#00ff41;font-weight:bold;">✅ NEW VIP KEY GENERATED</span>
<div class="key-display" id="generatedKey"><?php echo $_SESSION['newly_created_key'];?></div>
<button class="btn-rgb" style="width:auto;" onclick="copyGenKey();playSound()">COPY KEY</button>
</div>
<?php unset($_SESSION['newly_created_key']); endif;?>
<?php if(isset($_SESSION['msg'])){ $col=$_SESSION['msg_type']=='error'?'red':'#00ff41'; echo "<p style='color:$col;text-align:center;font-weight:bold;padding:10px;border:1px solid $col;border-radius:5px;'>".$_SESSION['msg']."</p>"; unset($_SESSION['msg']); } ?>
<div class="card">
<h3 style="color:#00ff41;">⚡ CREATE VIP KEY</h3>
<form method="POST">
<input type="text" name="custom_key_input" placeholder="Custom Key (Optional)">
<input type="number" name="max_devices" value="1" min="1">
<input type="number" name="custom_days" placeholder="Validity Days" required>
<button type="submit" name="create_key" class="btn-rgb" onclick="playSound()">GENERATE VIP KEY</button>
</form>
</div>
<script>
function copyGenKey(){
 var range=document.createRange();
 range.selectNode(document.getElementById('generatedKey'));
 window.getSelection().removeAllRanges();
 window.getSelection().addRange(range);
 document.execCommand('copy');
 window.getSelection().removeAllRanges();
 alert('Key Copied');
}
function playSound(){document.getElementById('clickSound').play();}
</script>
<?php endif; ?>
</div>
</body>
</html>