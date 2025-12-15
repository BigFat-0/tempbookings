<?php
$host = 'dc4wsos4g4cs0gocws4w8s4c';
$port = 3306;
$dbname = 'BBDBMaster';
$user = 'BBDBUser';
$password = 'aILzFj7PaVssGYEynm1thsWPOY5Vfrov2PevZP9wE6j8DrljMQguYZBnZMzSwglz';
$dsn = "mysql:host={$host};port={$port};dbname={$dbname};charset=utf8mb4";

try {
    $pdo = new PDO($dsn, $user, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    // In a real application, you would log this error and show a generic message
    die("Could not connect to the database: " . $e->getMessage());
}
