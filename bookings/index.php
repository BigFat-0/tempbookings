<?php
require_once '../db_connect.php';

try {
    $stmt = $pdo->query("SELECT id, name, price, duration_minutes FROM services ORDER BY name ASC");
    $services = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    die("Could not retrieve services: " . $e->getMessage());
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Book a Service - Bladez Barbers</title>
    <link rel="stylesheet" href="../style.css">
</head>
<body>

    <div class="container">
        <h1>Our Services</h1>
        <p>Select a service to begin your booking.</p>
        
        <?php if (empty($services)): ?>
            <p>No services are available at this time. Please check back later.</p>
        <?php else: ?>
            <ul class="list-group">
                <?php foreach ($services as $service): ?>
                    <li class="list-group-item">
                        <div>
                            <h3><?php echo htmlspecialchars($service['name']); ?></h3>
                            <p>
                                Price: $<?php echo htmlspecialchars($service['price']); ?> | 
                                Duration: <?php echo htmlspecialchars($service['duration_minutes']); ?> minutes
                            </p>
                        </div>
                        <a href="calendar.php?service_id=<?php echo $service['id']; ?>" class="button">Book Now</a>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </div>

</body>
</html>
