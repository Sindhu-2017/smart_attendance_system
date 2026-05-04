<?php
session_start();
if (!isset($_SESSION['qr_token'])) {
    die("QR not verified");
}
?>
<!DOCTYPE html>
<html>
<head>
<title>Location Verification</title>
<style>
body{
    margin:0;
    font-family:Poppins;
    background:linear-gradient(135deg,#1e3c72,#2a5298);
    display:flex;
    justify-content:center;
    align-items:center;
    height:100vh;
    color:#fff;
}
.card{
    width:400px;
    padding:30px;
    border-radius:18px;
    background:rgba(255,255,255,.1);
    backdrop-filter:blur(10px);
    text-align:center;
}
button{
    padding:12px 18px;
    border:none;
    border-radius:8px;
    background:#00e676;
    font-weight:600;
    cursor:pointer;
}
.msg{margin-top:15px;font-weight:600;}
</style>
</head>
<body>

<div class="card">
<h2>Location Verification</h2>
<p>Click button to verify your location</p>

<button onclick="verifyLocation()">Verify Location</button>
<div class="msg" id="msg"></div>
</div>

<script>
function verifyLocation(){
    document.getElementById("msg").innerText="Checking location...";
    navigator.geolocation.getCurrentPosition(async function(pos){

        const fd=new FormData();
        fd.append("lat",pos.coords.latitude);
        fd.append("lng",pos.coords.longitude);

        const r=await fetch("check_location.php",{method:"POST",body:fd});
        const j=await r.json();

        if(j.status==="OK"){
            document.getElementById("msg").innerText="✔ Location Verified";
            setTimeout(()=>window.location="face_verification.php",1000);
        }else{
            document.getElementById("msg").innerText="❌ Outside classroom";
        }
    },()=>{
        document.getElementById("msg").innerText="Location access denied";
    });
}
</script>

</body>
</html>
