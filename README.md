# Online Hotel Room Booking System

BCA Final Year Project (**DCA3202**) — Centre for Distance and Online Education,
Manipal University Jaipur.

A web-based hotel room booking system where guests can browse rooms, check live
availability for their dates, reserve a room and pay online, while the hotel
manages rooms, bookings and reports from a separate admin panel.

| | |
|---|---|
| **Student** | Anshik Kewat |
| **Roll Number** | 2314509207 |
| **Session** | 2023–2026 |
| **Project Guide** | Kishan Kumar Maharana |
| **Brand used in the UI** | StayEase Hotels |

---

## 1. Technology stack

| Layer | Technology |
|---|---|
| Frontend | HTML5, CSS3, JavaScript (Bootstrap 5 via CDN) |
| Backend | PHP 8 (vanilla PHP, no framework) |
| Database | MySQL / MariaDB |
| Server | Apache (XAMPP) |
| Editor | Visual Studio Code |

**Requirements:** XAMPP 8.1 or newer (PHP **8.1+** is required — the code uses
`match` expressions and the `never` return type). Enable `pdo_mysql` and
`mbstring` in XAMPP. XAMPP 8.2.x is recommended.

---

## 2. Features

### Customer module
- Registration and login with hashed passwords
- Browse rooms with images, prices, capacity and amenities
- Filter by room type, sort by price or capacity
- **Live availability check** for a chosen check-in / check-out range
- Booking with automatic total calculation (nights × price per night)
- **Simulated** payment: card form or "pay at hotel"
- Printable booking confirmation / receipt
- Booking history with status tracking and cancellation
- Profile management and password change

### Admin module
- Separate admin login
- Dashboard: room units, bookings, customers, revenue, occupancy, arrivals,
  departures, outstanding payments and booking status breakdown
- Room types: full CRUD
- Rooms: full CRUD with image upload, unit quantity and maintenance status
- Bookings: search / filter, change status, mark payments as collected
- Customers: search, booking totals, per-customer booking history
- Reports: occupancy rate, room nights sold, revenue by room type, month-by-month
  trend, cancellations (printable)

---

## 3. Setup instructions

### Step 1 — Install XAMPP
Download XAMPP (PHP 8.1+) from <https://www.apachefriends.org/> and install it.
Start **Apache** and **MySQL** from the XAMPP Control Panel.

> If Apache refuses to start because port 80 is in use, open
> `Config → httpd.conf` and change `Listen 80` to `Listen 8080` and
> `ServerName localhost:80` to `localhost:8080`. Then use
> `http://localhost:8080/...` in all URLs below.

### Step 2 — Copy the project into htdocs
Place the `hotel-booking` folder inside the XAMPP web root:

```
C:\xampp\htdocs\hotel-booking
```

Or clone the repository and copy the folder:

```bash
git clone https://github.com/Dream-Debugger-Dev/BCA-6th-SEM-Project-Hotel-booking-system.git
```

> Do not run the project from a OneDrive-synced folder — file syncing can
> interfere with Apache and with the `.git` folder.

### Step 3 — Create the database
1. Open <http://localhost/phpmyadmin>
2. Go to the **Import** tab
3. Choose `hotel-booking/database.sql` and click **Go**

The script creates the `hotel_booking` database, all six tables and the sample
data, so nothing needs to be created by hand.

### Step 4 — Check the database settings
`hotel-booking/config/db.php` uses the standard XAMPP defaults:

```php
const DB_HOST = 'localhost';
const DB_NAME = 'hotel_booking';
const DB_USER = 'root';
const DB_PASS = '';
```

Change `DB_USER` / `DB_PASS` only if your MySQL uses a different account.

### Step 5 — Open the application

| Page | URL |
|---|---|
| Website | <http://localhost/hotel-booking/> |
| Admin panel | <http://localhost/hotel-booking/admin/login.php> |

---

## 4. Default login details

| Role | Username / E-mail | Password |
|---|---|---|
| Administrator | `admin` | `Admin@123` |
| Demo customer | `demo@example.com` | `Demo@123` |

Change these before showing the project publicly.

---

## 5. Folder structure

```
hotel-booking/
├── config/
│   └── db.php                  PDO connection + site constants
├── includes/
│   ├── functions.php           Helpers: escaping, auth, CSRF, availability
│   ├── header.php              Customer page header + navigation
│   ├── footer.php              Customer page footer
│   └── room-card.php           Reusable room card partial
├── assets/
│   ├── css/style.css           Custom styling
│   ├── js/main.js              Date pairing, live totals, validation
│   └── images/                 Room images (+ uploads/ for admin uploads)
├── admin/
│   ├── includes/               Admin header (enforces login) and footer
│   ├── login.php  logout.php
│   ├── dashboard.php           Statistics overview
│   ├── rooms.php               Room CRUD + image upload
│   ├── room-types.php          Category CRUD
│   ├── bookings.php            Booking + payment management
│   ├── customers.php           Customer records
│   └── reports.php             Occupancy and revenue reports
├── index.php                   Home page with availability search
├── rooms.php                   Room listing with filters
├── room-details.php            Room details + booking form
├── register.php  login.php  logout.php  profile.php
├── book.php                    Creates the booking
├── payment.php                 Simulated payment
├── booking-confirmation.php    Receipt
├── my-bookings.php             Booking history
├── cancel-booking.php          Cancellation handler
└── database.sql                Schema + sample data
```

---

## 6. Database design

| Table | Purpose |
|---|---|
| `users` | Registered customers |
| `admins` | Administrator accounts |
| `room_types` | Room categories (Standard, Deluxe, Suite, Family) |
| `rooms` | Room listings, price, capacity, amenities, unit quantity, status |
| `bookings` | Reservations with dates, guests, amount and status |
| `payments` | Payment record for each booking (simulated) |

**Availability rule.** Each room listing has a `quantity` (number of identical
units). A room is unavailable for a requested range when the number of
overlapping bookings reaches that quantity. Two ranges overlap when
`existing.check_in < requested.check_out` **and**
`existing.check_out > requested.check_in`. Cancelled and checked-out bookings
never block a room.

**Booking statuses:** `pending → confirmed → checked_in → checked_out`, plus
`cancelled`.

---

## 7. Security measures

- **SQL injection:** every query uses PDO prepared statements with bound
  parameters; emulated prepares are disabled.
- **Passwords:** stored using `password_hash()` (bcrypt) and checked with
  `password_verify()`. Plain passwords are never saved.
- **XSS:** all dynamic output is escaped through the `e()` helper
  (`htmlspecialchars`).
- **CSRF:** every state-changing form includes a token that is verified on the
  server.
- **Session safety:** the session ID is regenerated on login and logout.
- **Session cookies:** HTTP-only and SameSite=Lax, with Secure enabled when
  the site runs over HTTPS.
- **Access control:** customer pages use `requireLogin()`; every admin page
  enforces `requireAdmin()`. Bookings are always filtered by the owner's
  `user_id` so one guest cannot read or cancel another's booking.
- **Uploads:** room images are validated with `getimagesize()`, limited to 2 MB,
  restricted to JPG / PNG / WEBP (SVG is rejected because it can carry scripts)
  and saved under a generated filename.
- **Race conditions:** the booking insert runs inside a transaction that locks
  the room row (`SELECT ... FOR UPDATE`) and re-checks availability, so the last
  unit cannot be sold twice.
- **Admin status changes:** activating a booking takes the same room lock and
  rechecks capacity for its dates. The payments table allows one payment per
  booking.

> The payment screen is **simulated**. No real gateway is contacted and no card
> data is stored — only the method, amount, status and a generated reference.

---

## 8. Automated checks and testing checklist

Run the database-independent PHP business-rule checks from the application
folder:

```bash
php tests/run.php
```

The script covers strict date parsing, stay length, status labels, HTML escaping
and currency formatting. Database-backed workflows still require XAMPP and the
manual checks below.

Run through this after setting the project up:

**Customer**
1. Register a new account, then log in
2. Search availability from the home page
3. Filter rooms by type and tick "only show available rooms"
4. Open a room, change the dates and watch the total recalculate
5. Book a room → pay by card → confirmation page appears
6. Book another room → choose "pay at hotel" → payment shows as pending
7. Check "My Bookings", then cancel a future booking
8. Update the profile and change the password

**Admin**
1. Log in at `/admin/login.php`
2. Dashboard figures match the bookings made
3. Add a room type, then add a room with an uploaded image
4. Confirm the new room appears on the public site
5. Change a booking status to Checked In, then Checked Out
6. Use "Mark paid" on a pay-at-hotel booking
7. Open Customers and view a customer's bookings
8. Open Reports and change the date range

**Edge cases worth demonstrating in the report**
- Booking a fully booked room for the same dates is refused
- Check-out before check-in is rejected
- Past check-in dates are rejected
- A room type still linked to rooms cannot be deleted
- Opening another user's booking URL is refused

---

## 9. Verification status

The source includes a lightweight PHP business-rule test script. Environment
verification must use a machine with PHP, Apache and MySQL available. At the
time of this revision, the editing environment did not provide PHP or a running
XAMPP stack, so:

- **Not run here:** `php -l`, `php tests/run.php`, SQL import, browser workflows,
  and responsive checks. Run the checklist above after setup and record actual
  outcomes in the report appendix.
- **Environment-dependent:** browser workflows and SQL import need Apache and
  MySQL. No result should be marked passed until someone runs it.

---

## 10. Project documents

The synopsis and university guideline documents are intentionally **not** stored
in this public repository because they contain handwritten signatures and the
project guide's personal contact details.

---

*Developed for academic purposes as part of the BCA programme.*
