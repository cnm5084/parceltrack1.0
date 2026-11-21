PARCELTRACK LITE — MODULE 1 + MODULE 2
=====================================

PROJECT ENTRY LINK
------------------
After installing the folder in C:\xampp\htdocs\parceltrack, open:

http://localhost/parceltrack/

The root index.php redirects to:
http://localhost/parceltrack/public/index.php

IMPORTANT: If you rename the project folder, update app.base_url in config.ini.

FOLDER STRUCTURE
----------------
parceltrack/
  index.php
  database.sql
  config.ini.example
  src/
    bootstrap.php
    auth.php
  public/
    index.php
    login.php
    register.php
    logout.php
    change_password.php
    my_parcels.php
    register_parcel.php
    parcel_details.php
    track.php
    style.css
    admin/
      create_rider.php
  scripts/
    create_admin.php
    cleanup_rate_limits.php
    create_demo_data.php
    anonymise_delivered.php

INSTALLATION
------------
1. Install/start Apache and MySQL using XAMPP.
2. Copy the complete parceltrack folder to:
   C:\xampp\htdocs\parceltrack
3. Open phpMyAdmin: http://localhost/phpmyadmin
4. Import database.sql. It creates the parceltrack database, tables and views.
5. Create this folder OUTSIDE htdocs:
   C:\xampp\parceltrack-private
6. Copy config.ini.example to:
   C:\xampp\parceltrack-private\config.ini
7. Edit config.ini. The example uses XAMPP's default root account with an empty
   password. If your MySQL root account has a password, enter it.
8. Confirm app.base_url is /parceltrack/public.
9. Ensure PHP has pdo_mysql and mbstring enabled. Restart Apache if you changed
   php.ini.
10. Create the first Admin account from Command Prompt:

   cd C:\xampp\htdocs\parceltrack
   C:\xampp\php\php.exe tools\create_admin.php "ParcelTrack Admin" admin@example.com

   Enter a password of at least 10 characters when prompted.
11. Open http://localhost/parceltrack/
12. Log in as Admin. Admin can create Rider accounts. Sellers can self-register.

ROLE AND PAGE ACCESS
--------------------
Public:
  index.php
  track.php
  login.php
  register.php

Seller:
  register_parcel.php
  my_parcels.php
  parcel_details.php
  change_password.php

Admin:
  admin/create_rider.php
  change_password.php

Rider:
  Login and change password are supported. Rider delivery-update pages belong
  to Module 3 and are not implemented in M1 + M2 package.

TESTING CHECKLIST
-----------------
1. Register a seller with a valid email and 10+ character password.
2. Try registering the same email again; expect a duplicate-email message.
3. Log in with the correct seller credentials; expect My Parcels.
4. Log in with an incorrect password five times; expect a 15-minute lock.
5. Open register_parcel.php while logged out; expect redirect to Login.
6. Register a parcel with valid recipient details; expect a KC + 12 hex tracking
   number and a Registered history entry.
7. Enter a negative, zero, non-numeric or excessive parcel weight; expect rejection.
8. Enter an invalid Malaysian phone number; expect rejection.
9. Search My Parcels; only the logged-in seller's records should appear.
10. Change a parcel ID in parcel_details.php to another seller's ID; expect 404.
11. Track a valid number in public tracking; expect status and time only.
12. Attempt public tracking more than 20 times in 60 seconds; expect HTTP 429.
13. Log in as Admin and create a Rider; expect a one-time temporary password.
14. Log in as the Rider; expect forced password change.
15. Submit a form with a missing/incorrect CSRF token; expect HTTP 403.

NOTES
-----
- This is an academic prototype, not a production deployment.
- The SQL includes delivery_proofs and dashboard views for the shared project
  schema. Module 3 proof upload and delivery-update pages are not implemented.
- Optional CLI scripts are included for fictional demo data, rate-limit cleanup,
  and anonymising delivered parcel data older than 12 months. Run them only after
  setting the private configuration correctly.
- Do not use real customer data for coursework testing.
- Keep config.ini and any uploaded proof files outside htdocs.
- For a real deployment, use HTTPS, least-privilege database accounts, backups,
  secure server configuration and additional operational monitoring.
- The rubric's final marks still depend on your live demonstration, test evidence,
  individual code ownership and required Git commits.
