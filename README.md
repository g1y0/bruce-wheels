# Bruce Wheels

Bruce Wheels is a PHP and MySQL-based vehicle dealership web
application. It provides a vehicle catalog and customer functions,
alongside an administrative area for managing vehicle inventory and
viewing system information.

## Project structure

The following is the top-level folder and file layout:

``` text
bruce-wheels/
├── admin_page/
│   ├── backup-download.php
│   ├── backup-restore.php
│   ├── backup.php
│   ├── inventory.php
│   ├── reports.php
│   ├── vehicleadd.php
│   └── vehicleedit.php
├── assets/
├── config/
│   ├── config.php
│   └── db.php
├── database/
│   └── schema.sql
├── includes/
│   ├── helpers.php
│   ├── init.php
│   └── queries.php
├── .gitignore
├── README.md
├── admin.php
├── catalog.php
├── index.php
├── login.php
├── logout.php
├── mark-sold.php
├── my-reservations.php
├── register.php
├── reservations.php
├── reserve.php
├── vehicle.php
└── wishlist.php
```

### Main folders

  -----------------------------------------------------------------------
  Folder                              Purpose
  ----------------------------------- -----------------------------------
  `admin_page/`                       Administrative pages for inventory,
                                      adding and editing vehicles,
                                      reports, and database
                                      backup/recovery.

  `assets/`                           Front-end resources such as
                                      stylesheets, scripts, images,
                                      logos, and other static files.

  `config/`                           Application configuration and the
                                      MySQL/PDO database connection.

  `database/`                         Database schema and SQL setup
                                      files.

  `includes/`                         Shared PHP initialization, helper
                                      functions, and reusable database
                                      queries.
  -----------------------------------------------------------------------

### Important files

  -----------------------------------------------------------------------
  File                                Purpose
  ----------------------------------- -----------------------------------
  `index.php`                         Main entry page of the website.

  `catalog.php`                       Displays the vehicle catalog.

  `vehicle.php`                       Displays an individual vehicle's
                                      details.

  `login.php` / `register.php` /      User authentication pages and
  `logout.php`                        logout handling.

  `reserve.php`                       Handles a vehicle reservation.

  `reservations.php`                  Reservation-related page for the
                                      administrative workflow.

  `my-reservations.php`               Displays a customer's reservations.

  `wishlist.php`                      Handles a customer's wishlist.

  `mark-sold.php`                     Handles marking a vehicle as sold.

  `admin.php`                         Main administrative dashboard,
                                      including administrative controls
                                      and links to management pages.

  `admin_page/inventory.php`          Displays and manages the vehicle
                                      inventory.

  `admin_page/vehicleadd.php`         Form and processing for adding a
                                      vehicle.

  `admin_page/vehicleedit.php`        Form and processing for editing an
                                      existing vehicle.

  `admin_page/reports.php`            Administrative reports page.

  `admin_page/backup.php`             Backup and recovery interface.

  `admin_page/backup-download.php`    Exports records from the
                                      application's nine database tables
                                      into a downloadable JSON backup.

  `admin_page/backup-restore.php`     Validates an uploaded JSON backup
                                      and restores its records to the
                                      existing database.

  `config/config.php`                 Stores application configuration,
                                      such as the base URL and project
                                      paths.

  `config/db.php`                     Creates/provides the database
                                      connection used by the application.

  `includes/init.php`                 Loads the session, configuration,
                                      database connection, helpers, and
                                      query functions needed by pages.

  `includes/helpers.php`              Contains shared helper functions,
                                      such as output escaping, URL
                                      generation, redirects, flash
                                      messages, and role checks.

  `includes/queries.php`              Holds reusable database query
                                      functions.

  `database/schema.sql`               Defines the database structure and
                                      its tables/relationships.
  -----------------------------------------------------------------------

## Requirements

-   PHP with the extensions required by the project, including PDO
    MySQL.
-   MySQL or MariaDB.
-   A local PHP development environment such as XAMPP.
-   A web browser.

## Local setup with XAMPP

1.  Install and open XAMPP.

2.  Copy or clone this project into the web server directory. For a
    typical Windows XAMPP installation, the project folder should be:

    ``` text
    C:\xampp\htdocs\bruce-wheels
    ```

3.  Start **Apache** and **MySQL** from the XAMPP Control Panel.

4.  Open phpMyAdmin:

    ``` text
    http://localhost/phpmyadmin
    ```

5.  Create the database expected by the application (currently
    `bruce_wheels`).

6.  Import `database/schema.sql` to create the tables and relationships.

7.  Check `config/config.php` and `config/db.php`. Make sure the base
    URL, database host, database name, username, and password match your
    local setup.

8.  Open the application in your browser:

    ``` text
    http://localhost/bruce-wheels/
    ```

**Important database warning:** Inspect `database/schema.sql` before
importing it into a database that already contains data. The project's
schema script has been written to drop and recreate the `bruce_wheels`
database. Running it against an existing database can delete its current
contents. Back up any important data first.

## Where to start

For normal local use, start the application through:

``` text
http://localhost/bruce-wheels/
```

Do not open PHP files directly from the file manager. They need to be
served by Apache so PHP can execute and connect to MySQL.

For administrative tasks, sign in with an account that has the required
administrator role, then open the admin dashboard:

``` text
http://localhost/bruce-wheels/admin.php
```

The dashboard links to the administrative pages under `admin_page/`.
Access to administrative functions is intended to be restricted to
administrators.

## Database overview

The application database is named `bruce_wheels` in the local
configuration and contains these nine tables:

-   `users`
-   `makes`
-   `models`
-   `variants`
-   `vehicles`
-   `vehicle_photos`
-   `reservations`
-   `wishlists`
-   `sales`

The vehicle data is relational: makes are associated with models, models
with variants, and vehicles with variants. Related records such as
photos, reservations, wishlists, and sales refer to the relevant
vehicles and/or users through foreign keys.

## Backup and recovery

The backup and recovery pages are located in `admin_page/`.

1.  Open the admin dashboard and choose **Backup & Recovery**.
2.  Use **Download Backup** to export the records from the nine
    application tables into a JSON file.
3.  Keep the downloaded backup file somewhere safe.
4.  To restore, select a valid Bruce Wheels JSON backup and follow the
    confirmation step on the page.

**Recovery warning:** Restoring a backup replaces the current records in
the application's tables with the records from the selected backup.
Download a current backup before restoring. The current implementation
backs up database records; it does not include uploaded vehicle image
files or automatically scheduled backups. Recovery expects the existing
database tables and columns to match the application's schema.

## Development notes

-   Shared initialization is loaded through `includes/init.php`.
-   Database access is provided through `config/db.php`.
-   Reusable helper functions are in `includes/helpers.php`.
-   Reusable SQL operations are in `includes/queries.php`.
-   Keep credentials and other environment-specific secrets out of Git.
    Configure them locally and do not commit real passwords.
-   When working with Git branches, check `git status` before switching
    branches so uncommitted changes are not accidentally lost.

## Troubleshooting

-   **The page does not load:** Confirm Apache is running and the
    project is inside XAMPP's `htdocs` directory.
-   **Database connection error:** Confirm MySQL is running and verify
    the database settings in `config/config.php` and `config/db.php`.
-   **Page or asset paths are incorrect:** Check the configured base URL
    in `config/config.php`. For the local setup described above, it
    should correspond to `/bruce-wheels/`.
-   **A database table is missing:** Confirm that the correct database
    was created and that the schema was imported. Be careful not to
    rerun the drop-and-recreate schema script on a database containing
    data.
