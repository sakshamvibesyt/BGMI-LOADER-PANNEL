<?php

$servername = "localhost";
$dbname = "Dramaxpannel001";
$username = "Dramaxpannel001";
$password = "Dramaxpannel001";

$conn = mysqli_connect($servername,$username,$password,$dbname);

if(!$conn) {

die(" PROBLEM WITH CONNECTION : " . mysqli_connect_error());

}
  
?>
