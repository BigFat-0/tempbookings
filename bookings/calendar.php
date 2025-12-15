<?php
session_start();
require_once '../db_connect.php';

// --- Validation & Initialization ---
if(isset($_GET['rebook_old_id'])) {
    $_SESSION['rebook_old_id'] = filter_input(INPUT_GET, 'rebook_old_id', FILTER_VALIDATE_INT);
}

$service_id = filter_input(INPUT_GET, 'service_id', FILTER_VALIDATE_INT);
if (!$service_id && isset($_SESSION['booking_service_id'])) {
    $service_id = $_SESSION['booking_service_id'];
} elseif (!$service_id) {
    header("Location: index.php");
    exit;
}
$_SESSION['booking_service_id'] = $service_id;

$barber_id = filter_input(INPUT_GET, 'barber_id', FILTER_VALIDATE_INT); // 0 or false for 'Any'
$month = filter_input(INPUT_GET, 'month', FILTER_VALIDATE_INT, ['options' => ['default' => date('m'), 'min_range' => 1, 'max_range' => 12]]);
$year = filter_input(INPUT_GET, 'year', FILTER_VALIDATE_INT, ['options' => ['default' => date('Y'), 'min_range' => date('Y'), 'max_range' => date('Y') + 1]]);

// --- Data Fetching ---
try {
    // Fetch barbers for the filter dropdown
    $barbers_stmt = $pdo->query("SELECT id, full_name FROM barbers WHERE status = 'active' ORDER BY full_name");
    $barbers = $barbers_stmt->fetchAll(PDO::FETCH_ASSOC);

    // Fetch available dates
    // Logic: A date is available if there is at least one shift on that day 
    // AND that specific barber is NOT on holiday on that day.
    $sql = "
        SELECT DISTINCT s.shift_date
        FROM shifts s
        LEFT JOIN holidays h ON s.barber_id = h.barber_id 
            AND s.shift_date BETWEEN h.start_date AND h.end_date
        WHERE s.shift_date >= CURDATE()
          AND h.id IS NULL
    ";
    
    if ($barber_id) {
        $sql .= " AND s.barber_id = :barber_id";
    }

    $stmt = $pdo->prepare($sql);
    if ($barber_id) {
        $stmt->bindParam(':barber_id', $barber_id, PDO::PARAM_INT);
    }
    $stmt->execute();
    $available_dates_raw = $stmt->fetchAll(PDO::FETCH_COLUMN);
    $available_dates = array_flip($available_dates_raw);

} catch (PDOException $e) {
    die("Error fetching data: " . $e->getMessage());
}


// --- Calendar Logic ---
$first_day_of_month = mktime(0, 0, 0, $month, 1, $year);
$days_in_month = date('t', $first_day_of_month);
$day_of_week = date('w', $first_day_of_month);
$today = date('Y-m-d');
$prev_month = $month == 1 ? 12 : $month - 1;
$prev_year = $month == 1 ? $year - 1 : $year;
$next_month = $month == 12 ? 1 : $month + 1;
$next_year = $month == 12 ? $year + 1 : $year;

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Select a Date - Bladez Barbers</title>
    <link rel="stylesheet" href="../style.css">
</head>
<body>

<div class="container">
    <h1>Select a Date</h1>
    <form action="calendar.php" method="get" class="form-group">
        <label for="barber_id">Filter by Barber:</label>
        <select name="barber_id" id="barber_id" onchange="this.form.submit()">
            <option value="">Any Available Barber</option>
            <?php foreach ($barbers as $b): ?>
                <option value="<?php echo $b['id']; ?>" <?php echo ($barber_id == $b['id']) ? 'selected' : ''; ?>>
                    <?php echo htmlspecialchars($b['full_name']); ?>
                </option>
            <?php endforeach; ?>
        </select>
        <input type="hidden" name="month" value="<?php echo $month; ?>">
        <input type="hidden" name="year" value="<?php echo $year; ?>">
    </form>

    <div class="calendar-nav">
        <a href="?month=<?php echo $prev_month; ?>&year=<?php echo $prev_year; ?>&barber_id=<?php echo $barber_id; ?>">&laquo; Previous Month</a>
        <span class="current-month"><?php echo date('F Y', $first_day_of_month); ?></span>
        <a href="?month=<?php echo $next_month; ?>&year=<?php echo $next_year; ?>&barber_id=<?php echo $barber_id; ?>">Next Month &raquo;</a>
    </div>

    <table class="calendar">
        <thead>
            <tr>
                <th>Sun</th><th>Mon</th><th>Tue</th><th>Wed</th><th>Thu</th><th>Fri</th><th>Sat</th>
            </tr>
        </thead>
        <tbody>
            <tr>
            <?php
            // Print blank days
            for ($i = 0; $i < $day_of_week; $i++) {
                echo "<td></td>";
            }

            for ($day = 1; $day <= $days_in_month; $day++) {
                $current_date_str = $year . '-' . str_pad($month, 2, '0', STR_PAD_LEFT) . '-' . str_pad($day, 2, '0', STR_PAD_LEFT);
                
                if (date('w', mktime(0, 0, 0, $month, $day, $year)) == 0) {
                    echo "</tr><tr>";
                }

                echo "<td>";
                if ($current_date_str >= $today && isset($available_dates[$current_date_str])) {
                    // Date is available
                    echo "<a href='slots.php?date={$current_date_str}&barber_id={$barber_id}' class='day-number'>{$day}</a>";
                    echo "<div class='gold-dot'></div>";
                } else {
                    // Date is in the past or unavailable
                    echo "<span class='day-number'>{$day}</span>";
                }
                echo "</td>";
            }

            // Print blank days at the end
            while ((($day_of_week + $days_in_month) % 7) != 0) {
                echo "<td></td>";
                $day_of_week++;
            }
            ?>
            </tr>
        </tbody>
    </table>
    <br>
    <a href="index.php" class="button">Back to Services</a>
</div>

</body>
</html>