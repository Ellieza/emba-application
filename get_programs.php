<?php
require_once '../config/db.php';
$school_id = (int)$_GET['school_id'];
$programs = $pdo->prepare("SELECT * FROM programs WHERE school_id=? ORDER BY name");
$programs->execute([$school_id]);
echo json_encode($programs->fetchAll());
?>