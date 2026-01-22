# Project Structure

FC25 Manager is organized into a modular PHP application structure.

## Directory Overview

```text
fc25-manager/
├── api/             # Backend endpoints for auth and async actions
├── assets/          # Static assets
│   ├── css/         # Stylesheets (style.css)
│   ├── js/          # JavaScript files
│   └── images/      # Images and icons
├── config/          # Configuration files
│   └── database.php # Database connection logic
├── docs/            # Project documentation
├── includes/        # Reusable PHP components
│   ├── db_connect.php # DB Singleton wrapper
│   ├── functions.php  # Global helper functions
│   └── navbar.php     # Main navigation component
├── pages/           # Frontend views (Main user interface)
│   ├── dashboard.php
│   ├── squad.php
│   ├── matches.php
│   └── ...
├── db_schema.sql    # Database structure import file
└── index.php        # Entry point (Login/Landing)
```

## Key Files

- **config/database.php**: Manages the PDO connection to the MySQL database using environment variables or hardcoded defaults.
- **includes/functions.php**: Contains core business logic, including `getActiveSave()`, `validateSession()`, and statistical calculation functions.
- **assets/css/style.css**: The main stylesheet containing the "Ultra Premium Glassmorphism Theme" variables and utility classes.
- **pages/dashboard.php**: The central hub for the user, displaying key stats and quick actions.
