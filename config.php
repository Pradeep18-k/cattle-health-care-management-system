<?php
//Database configuration
$host     = "localhost";
$dbname   = "cattle_healthcare";
$username = "root";
$password = "";

// Create connection
$conn = new mysqli($host, $username, $password, $dbname);

//check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

//    Email configuration
// Email configuration
$smtphost      = 'smtp.gmail.com';
$smtpusername  = 'cattlecare18@gmail.com';
$smtppassword  = 'veyg ftri qukn pgio';
$smtpPort      = 587;
$smtpFromEmail = 'cattlecare18@gmail.com';
$smtpFromName  = 'Cattle Healthcare System';
// Start session
if(session_status() == PHP_SESSION_NONE) {
    session_start();
}
?>
