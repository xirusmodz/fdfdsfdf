<?php
session_start();

$min_seconds = 40; // shortlink minimum time

function block($title, $msg){
echo "
<!DOCTYPE html>
<html>
<head>
<title>ACCESS BLOCKED</title>
<link href='https://fonts.googleapis.com/css2?family=Orbitron:wght@700&display=swap' rel='stylesheet'>
<style>
body{
background:#050008;
color:#fff;
font-family:Orbitron;
display:flex;
justify-content:center;
align-items:center;
height:100vh;
}
.box{
background:#0d001a;
padding:30px;
border-radius:20px;
box-shadow:0 0 30px #ff003c;
text-align:center;
}
h2{color:#ff003c}
a{color:#a100ff;text-decoration:none}
</style>
</head>
<body>
<div class='box'>
<h2>$title</h2>
<p>$msg</p>
<a href='index.php'>GO BACK</a>
</div>
</body>
</html>";
exit;
}

/* 🔒 STEP-1: FLOW CHECK */
if (
    !isset($_SESSION['flow_started']) ||
    !isset($_SESSION['magic_token']) ||
    !isset($_SESSION['start_time'])
){
    block("DIRECT ACCESS BLOCKED","Please use the shortlink to generate key");
}

/* 🔒 STEP-2: IP CHECK */
if ($_SESSION['secure_ip'] !== $_SERVER['REMOTE_ADDR']){
    block("SECURITY ERROR","IP address changed");
}

/* 🔒 STEP-3: BROWSER CHECK */
if ($_SESSION['secure_agent'] !== $_SERVER['HTTP_USER_AGENT']){
    block("SECURITY ERROR","Browser mismatch detected");
}

/* 🔒 STEP-4: TIME CHECK (SHORTLINK PROOF) */
if ((time() - $_SESSION['start_time']) < $min_seconds){
    block("BYPASS DETECTED","Shortlink not completed properly");
}

/* 🔒 STEP-5: ONE-TIME ACCESS */
if (isset($_SESSION['key_generated'])){
    block("ACCESS DENIED","Key already generated");
}
$_SESSION['key_generated'] = true;

/* ✅ FINAL KEY GENERATION */
$key = "FREE-" . strtoupper(bin2hex(random_bytes(4))) . "-XIRUS";

/* 🔒 CLEAR SESSION */
session_unset();
session_destroy();
?>
<!DOCTYPE html>
<html>
<head>
<title>XIRUS MODZ • KEY GENERATED</title>
<meta name="viewport" content="width=device-width, initial-scale=1">
<link href="https://fonts.googleapis.com/css2?family=Orbitron:wght@700&display=swap" rel="stylesheet">
<style>
body{
background:radial-gradient(circle at top,#120020,#020003 70%);
font-family:Orbitron;
color:#fff;
display:flex;
justify-content:center;
align-items:center;
height:100vh;
}
.card{
background:#0d001a;
padding:35px;
border-radius:22px;
box-shadow:0 0 40px #00ff41;
text-align:center;
animation:pop .6s ease;
}
@keyframes pop{
from{transform:scale(.8);opacity:0}
to{transform:scale(1);opacity:1}
}
.key{
margin:15px 0;
padding:12px;
background:#050008;
border-radius:12px;
color:#00ff41;
letter-spacing:2px;
box-shadow:inset 0 0 10px #000;
}
small{color:#aaa}
</style>
</head>

<body>
<div class="card">
<h2>KEY GENERATED</h2>
<div class="key"><?php echo $key; ?></div>
<small>Powered by XIRUS MODZ</small>
</div>
</body>
</html>
