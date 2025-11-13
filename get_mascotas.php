<?php
header('Content-Type: application/json');
session_start();

if (!isset($_GET['usuario_id'])) {
    echo json_encode([]);
    exit();
}

$conn = new PDO("mysql:host=localhost;dbname=misky_vet", "root", "");
$stmt = $conn->prepare("SELECT id, nombre, especie, raza FROM mascotas WHERE usuario_id = :usuario_id ORDER BY nombre");
$stmt->execute([':usuario_id' => $_GET['usuario_id']]);
$mascotas = $stmt->fetchAll(PDO::FETCH_ASSOC);

echo json_encode($mascotas);
?>
