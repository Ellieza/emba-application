<?php
require_once '../config/db.php';
$faculty_id = (int)$_GET['faculty_id'];
$schools = $pdo->prepare("SELECT * FROM schools WHERE faculty_id=? ORDER BY name");
$schools->execute([$faculty_id]);
echo json_encode($schools->fetchAll());
?>