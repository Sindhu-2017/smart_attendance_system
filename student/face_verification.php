<?php
session_start();
if (!isset($_SESSION['location_ok'])) {
    die("Location not verified");
}
?>
<!DOCTYPE html>
<html>
<head>
<title>Face Verification</title>
<style>
body{
    margin:0;
    font-family:Poppins;
    background:linear-gradient(135deg,#141e30,#243b55);
    display:flex;
    justify-content:center;
    align-items:center;
    height:100vh;
    color:#fff;
}
.card{
    width:500px;
    padding:30px;
    border-radius:20px;
    background:rgba(255,255,255,.08);
    backdrop-filter:blur(15px);
    text-align:center;
}
h2{margin-top:0}
video{
    width:320px;
    height:240px;
    border-radius:10px;
    background:#000;
}
canvas{display:none;}
button{
    padding:10px 18px;
    border:none;
    border-radius:8px;
    margin:8px;
    font-weight:600;
    cursor:pointer;
}
.primary{background:#00e676;color:#000}
.secondary{background:#1976d2;color:#fff}
.msg{margin-top:15px;font-weight:600}
input{margin-top:15px}
</style>
</head>
<body>

<div class="card">
<h2>Face Verification</h2>

<!-- CAMERA SECTION -->
<video id="video" autoplay></video>
<canvas id="canvas" width="320" height="240"></canvas>

<br>

<button class="secondary" onclick="startCamera()">Start Camera</button>
<button class="primary" onclick="capture()">Capture & Verify</button>

<hr style="margin:20px 0;opacity:.3">

<!-- UPLOAD SECTION 
<p>Or Upload Existing Photo</p>
<input type="file" id="photoInput" accept="image/*">
<br>
<button class="primary" onclick="uploadFile()">Upload & Verify</button>-->

<div class="msg" id="msg"></div>

</div>

<script>
let video=document.getElementById("video");
let canvas=document.getElementById("canvas");
let context=canvas.getContext("2d");

function startCamera(){
    navigator.mediaDevices.getUserMedia({video:true})
    .then(stream=>{
        video.srcObject=stream;
    })
    .catch(()=>{
        alert("Camera access denied");
    });
}

async function capture(){
    context.drawImage(video,0,0,320,240);
    const blob=await new Promise(resolve=>canvas.toBlob(resolve,"image/jpeg"));
    sendToServer(blob);
}

function uploadFile(){
    const file=document.getElementById("photoInput").files[0];
    if(!file){ alert("Select image"); return;}
    sendToServer(file);
}

async function sendToServer(file){
    document.getElementById("msg").innerText = "Verifying face...";
    const fd = new FormData();
    fd.append("selfie", file);

    const r = await fetch("upload_selfie_api.php", {method: "POST", body: fd});
    const j = await r.json();

    if(j.status === "SUCCESS"){
        document.getElementById("msg").style.color = "#00e676";
        document.getElementById("msg").innerText = "✔ Attendance Marked Present. Redirecting...";
        // Redirect to dashboard after 2 seconds
        setTimeout(() => {
            window.location.href = "../student_dashboard.php";
        }, 2000);
    } else {
        document.getElementById("msg").style.color = "#ff5252";
        document.getElementById("msg").innerText = "❌ Face verification failed: " + (j.python_output || "");
    }
}
</script>

</body>
</html>
