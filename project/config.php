<?php
	
	session_start();
	
	$host = "localhost:3306";  
    $user = "root";  
    $password = '';  
    $db_name = "raiseupdb";  
          
    $conn = mysqli_connect($host, $user, $password, $db_name); 

?>    