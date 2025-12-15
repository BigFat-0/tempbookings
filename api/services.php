<?php
require_once '../db_connect.php';

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *'); // For development purposes

try {
    $stmt = $pdo->query("SELECT id, name, price, duration_minutes FROM services ORDER BY name ASC");
    $services = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo json_encode($services);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Could not retrieve services: ' . $e->getMessage()]);
}
?>