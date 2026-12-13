<?php

$servername = "localhost";
$dbname = "sandipvippanelsi_00";
$username = "sandipvippanelsi_00";
$password = "sandipvippanelsi_00";

$conn = mysqli_connect($servername,$username,$password,$dbname);

if(!$conn) {

die(" PROBLEM WITH CONNECTION : " . mysqli_connect_error());

}
  
?>