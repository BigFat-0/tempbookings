<?php
require_once __DIR__ . '/db_connect.php';

try {
    $sql = "
        CREATE TABLE products (
            id INT PRIMARY KEY AUTO_INCREMENT,
            name VARCHAR(255) NOT NULL,
            description TEXT,
            price DECIMAL(10, 2) NOT NULL,
            image_url VARCHAR(255),
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        );
    ";
    $pdo->exec($sql);
    echo "Table 'products' created successfully.\n";
} catch (PDOException $e) {
    if ($e->getCode() == '42S01') { // SQLSTATE for "Base table or view already exists"
        echo "Table 'products' already exists, skipping creation.\n";
    } else {
        echo "Error creating table: " . $e->getMessage() . "\n";
    }
}
?>
