# Project Overview

This is a full-stack PHP application for a barbershop called "Bladez Barbers". It provides a client-facing booking system and an admin panel for managing the barbers, their shifts, and customer bookings.

## Technologies

*   **Backend:** PHP
*   **Database:** MySQL (using PDO)
*   **Frontend:** HTML, CSS, JavaScript (no major frameworks)
*   **Dependency Management:** Composer

## Project Structure

The project is organized into three main directories:

*   `/`: The root directory contains configuration files (`nixpacks.toml`, `composer.json`), the database connection script (`db_connect.php`), and the main stylesheet (`style.css`).
*   `/bookings`: This is the client-facing part of the application, where customers can book appointments.
*   `/admin`: This is the admin panel, where staff can manage barbers, shifts, and bookings.

## Building and Running

### 1. Database Setup

1.  Make sure you have a MySQL database set up.
2.  The database schema is provided in the `README.md` file. Create the tables in your database.
3.  The database connection details are in `db_connect.php`. **You will need to update the credentials in this file to match your database setup.**

### 2. Running the Application

This project is designed to be run on a PHP-enabled web server (like Apache or Nginx) or deployed to a platform like Coolify.

*   To start the booking process, navigate to `/bookings/index.php`.
*   To access the admin panel, navigate to `/admin/login.php`.

### 3. Admin Credentials

The admin login credentials are hardcoded in `admin/login.php`:

*   **Email:** `admin@domain.com`
*   **Password:** `Password123`

## Development Conventions

*   The project uses plain PHP, with no major frameworks.
*   Database interaction is done through the PDO extension.
*   The admin panel makes extensive use of AJAX calls to a set of API endpoints located in `/admin/api/` to perform actions without reloading the page.
*   The project uses a single `style.css` file for styling both the client-facing and admin areas.
