<?php
$host = 'localhost';
$db   = 'boots_shop';
$user = 'root';
$pass = ''; // Оставьте пустым для OpenServer
$pdo = new PDO("mysql:host=$host;dbname=$db;charset=utf8", $user, $pass);
?>