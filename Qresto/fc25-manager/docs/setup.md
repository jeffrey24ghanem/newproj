# Setup Guide

Follow these steps to get FC25 Manager running on your local machine.

## Prerequisites

- **Web Server**: Apache (via XAMPP, WAMP, or similar)
- **PHP**: Version 8.0 or higher
- **Database**: MySQL / MariaDB

## Installation

1.  **Clone the Repository**
    Place the `fc25-manager` folder into your web server's root directory (e.g., `htdocs` for XAMPP).

2.  **Database Setup**
    - Open your MySQL management tool (e.g., phpMyAdmin).
    - Create a new database named `fc25_manager` (or your preferred name).
    - Import the `db_schema.sql` file located in the root directory.

3.  **Configuration**
    - Open `config/database.php`.
    - Update the database credentials if necessary (default is often `root` with no password for XAMPP):
      ```php
      $host = 'localhost';
      $db   = 'fc25_manager';
      $user = 'root';
      $pass = '';
      ```

4.  **Running the App**
    - Start your Apache and MySQL servers.
    - Navigate to `http://localhost/fc25-manager` in your browser.
    - Create a new account and start your managerial career.

## Troubleshooting

-   **Database Connection Error**: Ensure your credentials in `config/database.php` match your MySQL setup.
-   **Missing Styles**: Checks `assets/css/style.css` pathing if you are running in a subdirectory deeper than standard.
