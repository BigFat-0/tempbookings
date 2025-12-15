<?php
session_start();

// --- Validation & Initialization ---
$slot = filter_input(INPUT_GET, 'slot', FILTER_SANITIZE_FULL_SPECIAL_CHARS);
if (!$slot || !isset($_SESSION['booking_service_id']) || !isset($_SESSION['booking_date'])) {
    // If essential info is missing, redirect to the start
    header("Location: index.php");
    exit;
}
// Store the chosen slot in the session
$_SESSION['booking_slot'] = $slot;

$is_rebooking = isset($_SESSION['rebook_old_id']);
$customer_details = [
    'full_name' => '',
    'email' => '',
    'phone_number' => ''
];

// Retrieve booking details from session to display
$service_id = $_SESSION['booking_service_id'];
$date = $_SESSION['booking_date'];
$barber_id = $_SESSION['booking_barber_id']; // Could be 0/false for 'Any'

require_once '../db_connect.php';

try {
    if ($is_rebooking) {
        $stmt_customer = $pdo->prepare("
            SELECT c.full_name, c.email, c.phone_number 
            FROM customers c
            JOIN bookings b ON c.id = b.customer_id
            WHERE b.id = :booking_id
        ");
        $stmt_customer->execute([':booking_id' => $_SESSION['rebook_old_id']]);
        $customer_details = $stmt_customer->fetch(PDO::FETCH_ASSOC);
    }

    // Fetch service name
    $stmt_service = $pdo->prepare("SELECT name, price FROM services WHERE id = :service_id");
    $stmt_service->execute([':service_id' => $service_id]);
    $service = $stmt_service->fetch(PDO::FETCH_ASSOC);

    // Fetch barber name if a specific one was chosen
    $barber_name = "Any Available";
    if ($barber_id) {
        $stmt_barber = $pdo->prepare("SELECT full_name FROM barbers WHERE id = :barber_id");
        $stmt_barber->execute([':barber_id' => $barber_id]);
        $barber = $stmt_barber->fetch(PDO::FETCH_ASSOC);
        if ($barber) {
            $barber_name = $barber['full_name'];
        }
    }

} catch (PDOException $e) {
    die("Error retrieving booking details: " . $e->getMessage());
}

if (!$service) {
    // Service ID from session is invalid
    header("Location: index.php");
    exit;
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Enter Your Details - Bladez Barbers</title>
    <link rel="stylesheet" href="../style.css">
</head>
<body>

<div class="container">
    <h1>Your Details</h1>
    <p>Please provide your information to complete the booking.</p>

    <div class="booking-summary">
        <h3>Booking Summary:</h3>
        <p><strong>Service:</strong> <?php echo htmlspecialchars($service['name']); ?></p>
        <p><strong>Date:</strong> <?php echo htmlspecialchars(date('l, F jS, Y', strtotime($date))); ?></p>
        <p><strong>Time:</strong> <?php echo htmlspecialchars(date('g:i A', strtotime($slot))); ?></p>
        <p><strong>Barber:</strong> <?php echo htmlspecialchars($barber_name); ?></p>
        <p><strong>Price:</strong> $<?php echo htmlspecialchars($service['price']); ?></p>
    </div>

    <form action="process_booking.php" method="POST">
        <div class="form-group">
            <label for="full_name">Full Name:</label>
            <input type="text" id="full_name" name="full_name" value="<?php echo htmlspecialchars($customer_details['full_name']); ?>" <?php echo $is_rebooking ? 'readonly' : 'required'; ?>>
        </div>
        <div class="form-group">
            <label for="email">Email Address:</label>
            <input type="email" id="email" name="email" value="<?php echo htmlspecialchars($customer_details['email']); ?>" <?php echo $is_rebooking ? 'readonly' : 'required'; ?>>
        </div>
        <div class="form-group">
            <label for="phone_number">Phone Number:</label>
            <input type="tel" id="phone_number" name="phone_number" value="<?php echo htmlspecialchars($customer_details['phone_number']); ?>" <?php echo $is_rebooking ? 'readonly' : 'required'; ?>>
        </div>
        <div class="form-group">
            <input type="submit" value="<?php echo $is_rebooking ? 'Confirm Rebooking' : 'Confirm Booking'; ?>" class="button">
        </div>
    </form>
    
    <br>
    <a href="slots.php?date=<?php echo $date; ?>&barber_id=<?php echo $barber_id; ?>" class="button">Back to Slots</a>

</div>

</body>
</html>
