# Verification & Test Execution Log

**Application:** ULAB EventHub – University of Liberal Arts Bangladesh Campus Event Management System  
**Stack:** Pure HTML5, CSS3, Procedural PHP (`mysqli`), SQL (XAMPP)  
**Environment:** Windows, XAMPP Apache 2.4.71, PHP 8.5.13, MariaDB 10.11.19 (`http://localhost/campus-events/`)  
**Execution Date:** 2026-12-08

## 1. Automated Syntax & HTTP / CRUD / Security Suite

| ID | Test Case | Expected Result | Observed Result |
| :--- | :--- | :--- | :--- |
| TC-01 | PHP syntax check (`php -l`) across all 17 `.php` files | Zero syntax errors | **Pass** (0 errors across all 17 files) |
| TC-02 | Public catalog (`GET /index.php`) | HTTP 200; renders ULAB EventHub, `ulab-banner.jpg`, 6 upcoming events; hides `draft`; zero JS/Bootstrap | **Pass** |
| TC-03 | Keyword search (`GET /index.php?q=OWASP`) | Filters down to matching upcoming event | **Pass** (1 match) |
| TC-04 | Guest access to `/admin/dashboard.php` | Redirect (`302`) to `/login.php` | **Pass** (HTTP 302) |
| TC-05 | Student signup (`POST /register.php`) | Creates `student` account (`@ulab.edu.bd`), hashes password, signs in | **Pass** |
| TC-06 | Student access to `/admin/dashboard.php` | Returns HTTP `403 Forbidden` | **Pass** (HTTP 403) |
| TC-07 | Capacity boundary booking (`event.php?id=4`, capacity 2) | 2nd booking succeeds (`1` -> `0` seats left) | **Pass** |
| TC-08 | Overbooking rejection (`event.php?id=4`, 0 seats left) | UI shows full; direct POST blocked inside `mysqli_begin_transaction` | **Pass** |
| TC-09 | Student cancellation (`POST /my-registrations.php`) | Sets `status = 'cancelled'`, frees seat (`0` -> `1` left) | **Pass** |
| TC-10 | Invalid CSRF token (`POST /my-registrations.php`) | Request rejected with security verification error | **Pass** |
| TC-11 | Delete cancelled registration (`POST /my-registrations.php`) | Executes `DELETE FROM registrations` for cancelled row | **Pass** |
| TC-12 | Admin login (`admin@ulab.edu.bd`) | Lands on Administrator Dashboard | **Pass** |
| TC-13 | Admin Create / Update / Delete event | `add_event.php` (`INSERT`), `edit_event.php` (`UPDATE`), `events.php` confirm & `DELETE` | **Pass** |
| TC-14 | Admin CSV roster export (`admin/attendees.php?event_id=1&export=csv`) | Downloads CSV containing active registered students (`231014014`) | **Pass** |
