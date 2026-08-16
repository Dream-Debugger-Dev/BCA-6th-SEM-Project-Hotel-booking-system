# Phase II — Complete & Submit (Online Hotel Room Booking System, DCA3202)

**For Kiro on my personal laptop:** read this whole file, detect what is already
installed, tell me what is missing, then help me complete every task below in order.
Ask me before assuming anything about my machine.

- **Student:** Anshik Kewat | **Reg. No.:** 2314509207 | **BCA 2023-2026**
- **Guide:** Kishan Kumar Maharana (Software Engineer, Rishabh Software)
- **Repo (public):** https://github.com/Dream-Debugger-Dev/BCA-6th-SEM-Project-Hotel-booking-system
- **Git identity for commits:** name `Anshik Kewat`, email `anshikkewat25@gmail.com`

---

## 0. How marks and submission actually work (from the DCA3202 guidelines)

| Component | Marks |
|---|---|
| Synopsis (Phase I — already done & approved) | 30 |
| **Project Report (Phase II)** | **50** |
| **Viva-voce (Phase II)** | **20** |
| **Total** | **100** |

- I must **pass the report and the synopsis separately**. Viva is **mandatory** — if I skip it, the report is marked "Absent" too.
- **Submission order (important):** I upload the **project report (with the presentation appended as PDF)** to the LMS. The Project Steering Committee (PSC) marks it. **Only after it is marked** does the University **email me viva instructions**, and I then **record the viva on their platform.**
- So the **viva is NOT uploaded with the project** — it is a separate step that happens after the report is approved.

---

## 1. Current status

**Done already:**
- Phase I synopsis — approved.
- Full working code — on GitHub (customer + admin modules, database.sql).
- Project report `.docx` — written (all chapters, 20 test cases, references).
- Presentation `.pptx` — 13 slides.

**Pending (this file covers all of it):**
- Run the app and fix any runtime bugs (it has only been syntax-checked, never actually run).
- Capture 14 screenshots + 4 for the slides.
- Draw 5 diagrams and insert them.
- Insert screenshots/diagrams into the report, get signatures, update the TOC.
- Export report + presentation to a single PDF.
- Upload to LMS. Then record the viva after approval.

---

## 2. Software to install on my laptop

Kiro: first **detect** what is present (run the checks in section 2.2), then give me install links only for what is missing.

### 2.1 Required
| Tool | Why | Download |
|---|---|---|
| **XAMPP (PHP 8.2)** | Apache + PHP + MySQL to run the app | https://www.apachefriends.org/download.html |
| **Git for Windows** | clone / commit / push | https://git-scm.com/download/win |
| **VS Code** | edit code | https://code.visualstudio.com/download |
| **draw.io** | draw the 5 diagrams (web, no install) | https://app.diagrams.net |

### 2.2 Detection commands (Kiro: run these and tell me what is missing)
```powershell
foreach ($c in 'git','code','php','mysql') {
  $x = Get-Command $c -ErrorAction SilentlyContinue
  if ($x) { "OK   $c -> $($x.Source)" } else { "MISS $c (needs install / not on PATH)" }
}
"XAMPP at C:\xampp : " + (Test-Path 'C:\xampp\xampp-control.exe')
```
Note: `php`/`mysql` normally are not on PATH even when XAMPP is installed — that is fine, they run through XAMPP. The key check is `C:\xampp\xampp-control.exe` exists.

### 2.3 Optional (only if I want to regenerate the report/slides here)
- **Python 3** — https://www.python.org/downloads/  then `pip install python-docx python-pptx`

---

## 3. Files I must copy to this laptop MANUALLY (they are NOT on GitHub)

These were generated on another machine and kept out of the public repo (they hold
personal/guide details and will hold signatures). I will bring them via email/USB/cloud
and place them in the cloned project under a `Project Report` folder:
- `Project Report - Anshik Kewat.docx`
- `Presentation - Anshik Kewat.pptx`
- this file (`PHASE-2-DO-THIS-ON-PC.md`)

If I forget to bring them, Kiro can regenerate the report and slides from the codebase
and README using python-docx / python-pptx — ask me first.

---

## 4. DETAILED TASK LIST (do in order, tick each box)

### A. Environment setup
- [ ] A1. Install XAMPP, Git, VS Code (only whatever section 2.2 reported missing).
- [ ] A2. Open XAMPP Control Panel, **Start Apache and MySQL** (both green).
- [ ] A3. If Apache will not start (port 80 busy): Config > httpd.conf, change `Listen 80` -> `Listen 8080` and `ServerName localhost:80` -> `localhost:8080`. Then use `localhost:8080` everywhere below.
- [ ] A4. Clone the repo into the web root:
  ```
  cd C:\xampp\htdocs
  git clone https://github.com/Dream-Debugger-Dev/BCA-6th-SEM-Project-Hotel-booking-system.git bca-project
  ```
  App path becomes `C:\xampp\htdocs\bca-project\hotel-booking`. Do NOT use a OneDrive folder.
- [ ] A5. Copy my `Project Report` folder (report, ppt, this file) into `C:\xampp\htdocs\bca-project\`.
- [ ] A6. Import DB: open http://localhost/phpmyadmin > Import > `hotel-booking/database.sql` > Go. It creates the `hotel_booking` database and all tables.
- [ ] A7. Confirm `hotel-booking/config/db.php` (host=localhost, db=hotel_booking, user=root, empty password). Change only if my MySQL differs.

### B. Run and fix (the code has never actually run — expect small fixes)
- [ ] B1. Temporarily enable error display so bugs are visible: at the top of `config/db.php` add `ini_set('display_errors','1'); error_reporting(E_ALL);` (remove before final submission).
- [ ] B2. Open http://localhost/bca-project/hotel-booking/ — home page loads with rooms.
- [ ] B3. Open http://localhost/bca-project/hotel-booking/admin/login.php — admin login loads.
- [ ] B4. Fix any errors Kiro finds. Priority areas that never ran: the SQL import, the availability query, image upload, and the booking transaction.
- [ ] B5. Logins: `admin` / `Admin@123` (admin) and `demo@example.com` / `Demo@123` (customer).

### C. Test the 20 cases (confirm each behaves correctly; note any fix)
Customer: register > login > search availability > filter + "only show available" > open room, change dates (total recalculates) > book > pay by card > confirmation > book again, pay at hotel (pending) > My Bookings > cancel a future booking > update profile > change password.
Admin: login > dashboard numbers correct > add room type > add room WITH image > see it on public site > change a booking to Checked In then Checked Out > "Mark paid" a pay-at-hotel booking > Customers > view a customer's bookings > Reports > change date range.
Edge cases: fully booked room for same dates = refused; check-out before check-in = rejected; past check-in = rejected; delete a room type still in use = refused; opening another user's booking URL = refused.
- [ ] C1. All customer flows pass.
- [ ] C2. All admin flows pass.
- [ ] C3. All edge cases behave correctly.
- [ ] C4. Change the default `admin` password (repo is public). In phpMyAdmin or via a quick script, replace the admin `password_hash`.

### D. Screenshots (save as PNG in `hotel-booking/docs/`, named 01..14)
- [ ] 01 Home with availability search
- [ ] 02 Room listing with filters
- [ ] 03 Room details + booking form
- [ ] 04 Registration page
- [ ] 05 Customer login
- [ ] 06 Payment page (card)
- [ ] 07 Booking confirmation / receipt
- [ ] 08 My Bookings
- [ ] 09 Admin login
- [ ] 10 Admin dashboard
- [ ] 11 Room management (list + add/edit)
- [ ] 12 Booking management with status change
- [ ] 13 Reports (occupancy + revenue)
- [ ] 14 phpMyAdmin showing hotel_booking tables

### E. Diagrams (draw in draw.io, export PNG)
- [ ] E1. System architecture (three-tier): Browser (HTML/CSS/JS/Bootstrap) -> PHP logic -> MySQL.
- [ ] E2. ER diagram: users, admins, room_types, rooms, bookings, payments. (room_types 1->* rooms; rooms 1->* bookings; users 1->* bookings; bookings 1->1 payments.)
- [ ] E3. DFD Level 0 (Customer & Admin <-> system <-> data) and Level 1 (Manage Account, Browse/Check Availability, Book & Pay, Administer).
- [ ] E4. Use case diagram (Customer + Administrator).
- [ ] E5. Booking status flow: pending -> confirmed -> checked_in -> checked_out (+ cancel branch).

### F. Finish the report (`Project Report - Anshik Kewat.docx`)
- [ ] F1. Replace every dashed placeholder (`[Figure ...]`, `[Insert screenshot]`) with the matching diagram/screenshot.
- [ ] F2. Bonafide Certificate: guide signs; fill Date + Place.
- [ ] F3. Declaration: I sign; fill Date + Place.
- [ ] F4. Update the Table of Contents: right-click the TOC field > Update Field > Update entire table (F9).
- [ ] F5. Confirm the 20 test-case results match what actually happened; correct any that differ.
- [ ] F6. Proofread. Read it so I can explain it in the viva.
- [ ] F7. Save As PDF.

### G. Finish the presentation (`Presentation - Anshik Kewat.pptx`)
- [ ] G1. Replace the 4 screenshot placeholders on the "Demonstration / Screenshots" slide.
- [ ] G2. Review, then export as PDF.

### H. Assemble the final PDF
- [ ] H1. Merge report PDF + presentation PDF into ONE PDF (any merge tool, or "Insert pages" in a PDF editor). Guidelines allow appending the presentation to the report.
- [ ] H2. Check the final PDF opens correctly and stays under the LMS size limit.

### I. Submit to LMS
- [ ] I1. Log in to the MUJ LMS > **BCA-Final-PROJECT** tile > Tests & Assignments > Assignments > **Project Report** assignment.
- [ ] I2. Upload the final PDF, click Submit, confirm the "submitted successfully" message.
- [ ] I3. Wait for PSC marking/approval (email intimation). If nothing in 5-7 days, email project.bca@onlinemanipal.com.

### J. Viva-voce (AFTER the report is marked)
- [ ] J1. Watch for the University email with viva recording instructions and the platform link.
- [ ] J2. Record the viva as instructed.
- [ ] J3. Prep: be able to explain in my own words — availability/overlap logic, double-booking prevention (transaction + row lock), password hashing, prepared statements vs SQL injection, CSRF, and the ER design.

### K. Push code (housekeeping)
- [ ] K1. `git add . && git commit -m "Runtime fixes + docs" && git push origin main`

---

## 5. Quick command reference
```powershell
# clone
cd C:\xampp\htdocs
git clone https://github.com/Dream-Debugger-Dev/BCA-6th-SEM-Project-Hotel-booking-system.git bca-project

# after edits
git add .
git commit -m "message"
git push origin main
```
URLs: site `http://localhost/bca-project/hotel-booking/` , admin `.../admin/login.php` , phpMyAdmin `http://localhost/phpmyadmin`.

---

*Kiro: start at Section 2.2 (detect installed software), report what is missing, then
guide me through Sections A -> K. The app has never actually run, so in Step B expect and
fix real runtime errors before we go further.*
