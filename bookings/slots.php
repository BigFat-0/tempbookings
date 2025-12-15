<?php
session_start();
require_once '../db_connect.php';

// --- Validation & Initialization ---
if(isset($_GET['rebook_old_id'])) {
    $_SESSION['rebook_old_id'] = filter_input(INPUT_GET, 'rebook_old_id', FILTER_VALIDATE_INT);
}

$service_id = $_SESSION['booking_service_id'] ?? null;
$date = filter_input(INPUT_GET, 'date', FILTER_SANITIZE_FULL_SPECIAL_CHARS);
$barber_id = filter_input(INPUT_GET, 'barber_id', FILTER_VALIDATE_INT); // Can be 0 or false for 'Any'

if (!$service_id || !$date || !DateTime::createFromFormat('Y-m-d', $date)) {
    header("Location: index.php");
    exit;
}

$_SESSION['booking_date'] = $date;
$_SESSION['booking_barber_id'] = $barber_id;

// --- Data Fetching ---
try {
    // Fetch service details to get duration
    $service_stmt = $pdo->prepare("SELECT duration_minutes FROM services WHERE id = :service_id");
    $service_stmt->execute([':service_id' => $service_id]);
    $service = $service_stmt->fetch(PDO::FETCH_ASSOC);
    $duration = $service ? (int)$service['duration_minutes'] : 30;

    // Fetch existing bookings for the selected date
    $bookings_sql = "SELECT start_time, barber_id FROM bookings WHERE booking_date = :booking_date AND status IN ('confirmed', 'pending', 'booked')";
    $bookings_stmt = $pdo->prepare($bookings_sql);
    $bookings_stmt->execute([':booking_date' => $date]);
    $bookings_raw = $bookings_stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $booked_slots = [];
    foreach ($bookings_raw as $booking) {
        $booked_slots[$booking['barber_id']][] = $booking['start_time'];
    }

    // Fetch shifts for the selected date, EXCLUDING those on holiday
    $shifts_sql = "
        SELECT s.barber_id, s.start_time, s.end_time 
        FROM shifts s
        LEFT JOIN holidays h ON s.barber_id = h.barber_id 
            AND :shift_date BETWEEN h.start_date AND h.end_date
        WHERE s.shift_date = :shift_date_where
          AND h.id IS NULL
    ";
    
    if ($barber_id) {
        $shifts_sql .= " AND s.barber_id = :barber_id";
    }

    $shifts_stmt = $pdo->prepare($shifts_sql);
    $shifts_stmt->bindValue(':shift_date', $date);
    $shifts_stmt->bindValue(':shift_date_where', $date);
    if ($barber_id) {
        $shifts_stmt->bindValue(':barber_id', $barber_id);
    }
    $shifts_stmt->execute();
    $shifts = $shifts_stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    die("Error fetching availability: " . $e->getMessage());
}

// --- Slot Generation Logic ---
$available_slots = [];
$slot_start_time = new DateTime('09:00:00');
$slot_end_time = new DateTime('17:00:00'); // Shop closes at 17:00, last booking can start at 16:30
$interval = new DateInterval('PT' . $duration . 'M');
$time_period = new DatePeriod($slot_start_time, $interval, $slot_end_time);

foreach ($time_period as $time) {
    $slot_time_str = $time->format('H:i:s');
    $is_available = false;

    // Check against shifts and bookings
    foreach($shifts as $shift) {
        $shift_start = new DateTime($shift['start_time']);
        $shift_end = new DateTime($shift['end_time']);

        if ($time >= $shift_start && $time < $shift_end) {
            // Barber is working at this time
            // Now check if they are already booked
            if (!isset($booked_slots[$shift['barber_id']]) || !in_array($slot_time_str, $booked_slots[$shift['barber_id']])) {
                $is_available = true;
                break; // Found an available barber for this slot, no need to check others
            }
        }
    }
    
    if($is_available) {
        $available_slots[] = $slot_time_str;
    }
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Select a Time Slot - Bladez Barbers</title>
    <link rel="stylesheet" href="../style.css">
    <style>
        .slot-container {
            max-width: 400px;
            margin: 0 auto;
            text-align: center;
        }
        .slot-dropdown {
            width: 100%;
            padding: 15px;
            margin-bottom: 20px;
            font-size: 1.1rem;
            background-color: #111;
            color: #fff;
            border: 1px solid #D4AF37;
            border-radius: 5px;
        }
        .slot-dropdown:focus {
            outline: none;
            box-shadow: 0 0 10px rgba(212, 175, 55, 0.5);
        }
        .book-btn {
            width: 100%;
            padding: 15px;
            font-size: 1.2rem;
            font-weight: bold;
            background-color: #D4AF37;
            color: #000;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            transition: background-color 0.3s;
        }
        .book-btn:hover {
            background-color: #b5952f;
        }
    </style>
</head>
<body>

<div class="container">
    <h1>Select a Time Slot</h1>
    <p>Available slots for <strong><?php echo htmlspecialchars(date('l, F jS, Y', strtotime($date))); ?></strong></p>

    <div class="slot-container">
        <?php if (empty($available_slots)): ?>
            <p>We're sorry, but there are no available slots for this day. Please try another date.</p>
        <?php else: ?>
            <form action="customer_details.php" method="GET">
                <select name="slot" class="slot-dropdown" required>
                    <option value="">Select a time...</option>
                    <?php foreach ($available_slots as $slot): ?>
                        <option value="<?php echo htmlspecialchars($slot); ?>">
                            <?php echo htmlspecialchars(date('g:i A', strtotime($slot))); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <button type="submit" class="book-btn">Book Selected Time</button>
            </form>
        <?php endif; ?>
    </div>
    
    <br><br>
    <a href="calendar.php?barber_id=<?php echo $barber_id; ?>" class="button">Back to Calendar</a>
</div>

</body>
</html>
