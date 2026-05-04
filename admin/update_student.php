<?php
require_once "../config.php";

$r=$_POST['regno'];
$d=$_POST['degree'];
$t=$_POST['type'];
$dept=$_POST['department'];
$y=$_POST['year'];

$stmt=$conn->prepare("
UPDATE students
SET Degree=?, DeptType=?, Department=?, Year=?
WHERE RegNo=?
");
$stmt->bind_param("sssis",$d,$t,$dept,$y,$r);

if($stmt->execute()){
    echo "Student updated successfully";
}else{
    echo "Update failed";
}
