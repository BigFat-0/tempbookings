# Bladez Barbers - Full Stack PHP Application

This is a full-stack PHP application for a barbershop website, designed to be deployed on Coolify using Nixpacks.

## Project Structure

- `/`: Contains configuration files (`nixpacks.toml`, `composer.json`), the database connection script (`db_connect.php`), and the main stylesheet (`style.css`).
- `/bookings`: The client-facing booking flow.
- `/admin`: The admin panel for managing staff, shifts, and viewing bookings.

## How to Use

1.  **Database Setup**:
    *   Ensure the MySQL database is running and accessible.
    *   The schema is provided in the initial prompt. Create the tables in your `BBDBMaster` database.
    *   The connection details are in `db_connect.php`.

2.  **Client Flow**:
    *   Navigate to `/bookings/index.php` to start the booking process.
    *   Select a service, then a date from the calendar, a time slot, and enter your details to book.

3.  **Admin Panel**:
    *   Navigate to `/admin/login.php`.
    *   Login with the hardcoded credentials:
        *   **Email**: `admin@domain.com`
        *   **Password**: `Password123`
    *   The dashboard allows you to manage barbers and their shifts.

## Deployment (Coolify)

*   The `nixpacks.toml` and `composer.json` files are configured for Coolify to detect and build the PHP environment correctly, including the necessary `pdo_mysql` and `mysqli` extensions.
*   Simply point your Coolify instance to this repository.

## Populating Data for Testing

To make the application functional, you'll need to insert some sample data into your database.

**1. Add Barbers:**
```sql
INSERT INTO barbers (full_name, status, bio, avatar_url) VALUES
('John Smith', 'active', 'Expert in modern and classic cuts.', NULL),
('Mike Ross', 'active', 'Specializes in beard trims and styling.', NULL),
('Sarah Connor', 'on_leave', 'Master of creative color and styling.', NULL);
```

**2. Add Services:**
```sql
INSERT INTO services (name, price, duration_minutes) VALUES
('Classic Haircut', 30.00, 30),
('Beard Trim', 15.00, 15),
('Haircut & Beard Trim', 40.00, 45);
```

**3. Add Shifts for Active Barbers:**
You need to add shifts for the application to show available slots.
```sql
-- Add shifts for John Smith (barber_id = 1) for the next few days
INSERT INTO shifts (barber_id, shift_date) VALUES
(1, CURDATE()),
(1, CURDATE() + INTERVAL 1 DAY),
(1, CURDATE() + INTERVAL 2 DAY);

-- Add shifts for Mike Ross (barber_id = 2)
INSERT INTO shifts (barber_id, shift_date) VALUES
(2, CURDATE()),
(2, CURDATE() + INTERVAL 1 DAY),
(2, CURDATE() + INTERVAL 3 DAY);
```
Now, when you visit the booking page, you should see available dates and slots based on this sample data.# tempbookings
