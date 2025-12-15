<?php
session_start();
require_once '../db_connect.php';

// --- Validation & Initialization ---
$booking_id = $_SESSION['last_booking_id'] ?? null;
unset($_SESSION['last_booking_id']); // Unset it so the page can't be refreshed

if (!$booking_id) {
    header("Location: index.php");
    exit;
}

// --- Data Fetching ---
try {
    $stmt = $pdo->prepare("
        SELECT 
            b.booking_date, 
            b.start_time, 
            c.full_name AS customer_name, 
            c.email AS customer_email,
            br.full_name AS barber_name,
            s.name AS service_name,
            s.duration_minutes,
            b.total_price
        FROM bookings b
        JOIN customers c ON b.customer_id = c.id
        JOIN barbers br ON b.barber_id = br.id
        JOIN services s ON b.service_id = s.id
        WHERE b.id = :booking_id
    ");
    $stmt->execute([':booking_id' => $booking_id]);
    $booking = $stmt->fetch(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    die("Error retrieving booking summary: " . $e->getMessage());
}

if (!$booking) {
    // This can happen if the user refreshes the summary page after the session variable is unset
    $message = "Booking details not found. Your booking may have been successful. Please check your email for a confirmation or contact us directly.";
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Booking Confirmed - Bladez Barbers</title>
    <link rel="stylesheet" href="../style.css">
</head>
<body>

<div class="container">
    <h1>Booking Confirmed!</h1>

    <?php if (isset($message)): ?>
        <p><?php echo $message; ?></p>
    <?php elseif ($booking): ?>
        <p>Thank you, <?php echo htmlspecialchars($booking['customer_name']); ?>. Your appointment is confirmed.</p>
        
        <div class="booking-summary">
            <h3>Appointment Details:</h3>
            <p><strong>Service:</strong> <?php echo htmlspecialchars($booking['service_name']); ?></p>
            <p><strong>Date:</strong> <?php echo htmlspecialchars(date('l, F jS, Y', strtotime($booking['booking_date']))); ?></p>
            <p><strong>Time:</strong> <?php echo htmlspecialchars(date('g:i A', strtotime($booking['start_time']))); ?></p>
            <p><strong>Barber:</strong> <?php echo htmlspecialchars($booking['barber_name']); ?></p>
            <p><strong>Duration:</strong> <?php echo htmlspecialchars($booking['duration_minutes']); ?> minutes</p>
            <p><strong>Total Price:</strong> $<?php echo htmlspecialchars($booking['total_price']); ?></p>
        </div>

        <p>A confirmation has been sent to <?php echo htmlspecialchars($booking['customer_email']); ?> (This is a demo, no email is actually sent).</p>
    <?php endif; ?>

    <br>
    <a href="index.php" class="button">Back to Home</a>
</div>

</body>
</html>
