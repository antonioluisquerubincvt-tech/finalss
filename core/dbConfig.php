<?php
$host = "localhost";
$user = "root";
$password = "";
$dbname = "langkaan_waste_monitoring";
$dsn = "mysql:host={$host}; dbname={$dbname}";
$pdo = new PDO($dsn, $user, $password);
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
$pdo->exec("SET time_zone = '+08:00';");