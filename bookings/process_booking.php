<?php
session_start();
require_once '../db_connect.php';

// --- Validation & Security Checks ---
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: index.php");
    exit;
}

// Retrieve all necessary data from session and POST
$service_id = $_SESSION['booking_service_id'] ?? null;
$date = $_SESSION['booking_date'] ?? null;
$slot = $_SESSION['booking_slot'] ?? null;
$barber_id_selected = $_SESSION['booking_barber_id'] ?? 0; // 0 for 'Any'

$customer_name = filter_input(INPUT_POST, 'full_name', FILTER_SANITIZE_FULL_SPECIAL_CHARS);
$customer_email = filter_input(INPUT_POST, 'email', FILTER_VALIDATE_EMAIL);
$customer_phone = filter_input(INPUT_POST, 'phone_number', FILTER_SANITIZE_FULL_SPECIAL_CHARS);

if (!$service_id || !$date || !$slot || !$customer_name || !$customer_email || !$customer_phone) {
    // Essential data is missing
    $_SESSION['error_message'] = "Your session expired or some data was missing. Please try again.";
    header("Location: index.php");
    exit;
}

try {
    $pdo->beginTransaction();

    // --- 1. Get Service Details (Price, Duration) ---
    $stmt = $pdo->prepare("SELECT price, duration_minutes FROM services WHERE id = :service_id");
    $stmt->execute([':service_id' => $service_id]);
    $service = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$service) { throw new Exception("Service not found."); }
    
    $total_price = $service['price'];
    $duration = (int)$service['duration_minutes'];
    $end_time = (new DateTime($slot))->add(new DateInterval('PT' . $duration . 'M'))->format('H:i:s');


    // --- 2. Find or Create Customer ---
    $stmt = $pdo->prepare("SELECT id FROM customers WHERE email = :email");
    $stmt->execute([':email' => $customer_email]);
    $customer_id = $stmt->fetchColumn();

    if (!$customer_id) {
        $stmt = $pdo->prepare("INSERT INTO customers (full_name, email, phone_number) VALUES (:name, :email, :phone)");
        $stmt->execute([':name' => $customer_name, ':email' => $customer_email, ':phone' => $customer_phone]);
        $customer_id = $pdo->lastInsertId();
    }

    // --- 3. Determine Barber ---
    $final_barber_id = $barber_id_selected;
    if (!$final_barber_id) { // If 'Any' barber was selected
        // Find an available barber for the given date and time
        $sql = "
            SELECT s.barber_id
            FROM shifts s
            LEFT JOIN bookings b ON s.barber_id = b.barber_id 
                               AND b.booking_date = :date 
                               AND b.start_time = :slot
            WHERE s.shift_date = :date
              AND :slot >= s.start_time AND :end_time <= s.end_time
              AND b.id IS NULL -- This is the crucial part: finds barbers with NO booking at this slot
            ORDER BY RAND() -- Pick a random one from the available ones
            LIMIT 1
        ";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([':date' => $date, ':slot' => $slot, ':end_time' => $end_time]);
        $final_barber_id = $stmt->fetchColumn();
    }
    
    if (!$final_barber_id) { throw new Exception("No barber is available at the selected time. Please try another slot."); }

    // --- 4. Final Conflict Check (Pessimistic Lock) ---
    // This ensures no two people can book the exact same slot at the same time.
    $stmt = $pdo->prepare("
        SELECT id FROM bookings 
        WHERE barber_id = :barber_id AND booking_date = :date AND start_time = :slot
        FOR UPDATE
    ");
    $stmt->execute([':barber_id' => $final_barber_id, ':date' => $date, ':slot' => $slot]);
    if ($stmt->fetch()) { throw new Exception("This slot was just booked by someone else. Please select a different time."); }


    // --- 5. Insert Booking ---
    $stmt = $pdo->prepare(
        "INSERT INTO bookings (customer_id, barber_id, service_id, booking_date, start_time, end_time, status, total_price)
         VALUES (:customer_id, :barber_id, :service_id, :date, :start_time, :end_time, 'booked', :price)"
    );
    $stmt->execute([
        ':customer_id' => $customer_id,
        ':barber_id' => $final_barber_id,
        ':service_id' => $service_id,
        ':date' => $date,
        ':start_time' => $slot,
        ':end_time' => $end_time,
        ':price' => $total_price
    ]);
    $booking_id = $pdo->lastInsertId();

    // --- 6. Commit ---
    $pdo->commit();

    // --- 7. Handle Rebooking Swap & Redirect ---
    if (isset($_SESSION['rebook_old_id'])) {
        $old_booking_id = $_SESSION['rebook_old_id'];
        unset($_SESSION['rebook_old_id']); // Unset immediately

        try {
            // This runs in a new transaction
            $stmt = $pdo->prepare("DELETE FROM bookings WHERE id = :id");
            $stmt->execute([':id' => $old_booking_id]);
        } catch (Exception $e) {
            // If this fails, it's not critical, but we should log it.
            // The new booking is already secure.
            error_log("Failed to delete old booking (ID: $old_booking_id) during rebook: " . $e->getMessage());
        }

        // Redirect admin back to the dashboard
        header("Location: /admin/dashboard.php?msg=rebook_success");
        exit;
    }

    // --- Standard Redirect for regular customers ---
    unset($_SESSION['booking_service_id'], $_SESSION['booking_date'], $_SESSION['booking_slot'], $_SESSION['booking_barber_id']);
    $_SESSION['last_booking_id'] = $booking_id;
    
    header("Location: summary.php");
    exit;

} catch (Exception $e) {
    // If anything went wrong, roll back the transaction
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    // Store error message and redirect back to customer details page
    $_SESSION['error_message'] = $e->getMessage();
    header("Location: customer_details.php?slot=" . urlencode($slot));
    exit;
}