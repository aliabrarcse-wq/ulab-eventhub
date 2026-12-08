# ULAB EventHub – University of Liberal Arts Bangladesh Campus Event Management System

**Course:** CSE 3120 – Web Programming (Fall 2026)  
**University Theme:** University of Liberal Arts Bangladesh (ULAB Blue & Gold, inspired by the Permanent Campus at 688 Beribadh Road, Mohammadpur, Dhaka-1207)  
**Stack:** Pure HTML5, CSS3, Procedural PHP (`mysqli`), MySQL / MariaDB, XAMPP (Zero JavaScript / Zero CSS frameworks)

---

## Quick Setup (XAMPP on Windows)

1. **Start XAMPP Services:**  
   Open **XAMPP Control Panel** and start **Apache** and **MySQL**.
2. **Import Database Schema & Seed Data:**  
   - Open `http://localhost/phpmyadmin/` (or use `C:\xampp\mysql\bin\mysql.exe -u root`).
   - Import `database/schema.sql`, then import `database/seed.sql`.
3. **Apache Mapping:**  
   `C:\xampp\apache\conf\extra\httpd-xampp.conf` maps `http://localhost/campus-events/` to `d:\OEL\public`.
4. **Open Application:**  
   Visit `http://localhost/campus-events/` in your browser.

---

## Seeded ULAB Demo Credentials (Local Testing)

| Role | Email | Password |
| :--- | :--- | :--- |
| **Administrator (OSA)** | `admin@ulab.edu.bd` | `Admin@2026` |
| **Student 1 (CSE)** | `ayesha.rahman@ulab.edu.bd` | `Student@2026` |
| **Student 2 (MSJ)** | `rafiq.hasan@ulab.edu.bd` | `Student@2026` |
| **Student 3 (BBA)** | `nadia.karim@ulab.edu.bd` | `Student@2026` |

---

## Project Structure

- `config/db.php` – Simple `mysqli_connect()` setup and PHP session bootstrap
- `includes/functions.php` – Output escaping (`clean()`), URL helpers, CSRF tokens, auth guards, and `validate_event_fields()`
- `includes/header.php` & `includes/footer.php` – Shared HTML5 header/navigation and ULAB footer
- `public/assets/css/style.css` – Hand-written responsive CSS3 in ULAB Blue (`#003366`) & Gold (`#c89211`)
- `public/assets/images/ulab-banner.jpg` & `ulab-logo.svg` – Official ULAB Permanent Campus photograph and ULAB logo sourced from [ulab.edu.bd](https://ulab.edu.bd/)
- `public/` – `index.php`, `event.php`, `login.php`, `register.php`, `logout.php`, `my-registrations.php`, `profile.php`
- `public/admin/` – `dashboard.php`, `events.php`, `add_event.php`, `edit_event.php`, `attendees.php`, `categories.php`
