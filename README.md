# Integrated College Management & Student Services Portal

![HTML5](https://img.shields.io/badge/HTML5-E34F26?style=flat-square&logo=html5&logoColor=white)
![CSS3](https://img.shields.io/badge/CSS3-1572B6?style=flat-square&logo=css3&logoColor=white)
![JavaScript](https://img.shields.io/badge/JavaScript-F7DF1E?style=flat-square&logo=javascript&logoColor=black)
![jQuery](https://img.shields.io/badge/jQuery-3.7.1-0769AD?style=flat-square&logo=jquery&logoColor=white)
![PHP](https://img.shields.io/badge/PHP-8.x-777BB4?style=flat-square&logo=php&logoColor=white)
![MySQL](https://img.shields.io/badge/MySQL-MariaDB-4479A1?style=flat-square&logo=mysql&logoColor=white)

A responsive, database-driven **Integrated College Management and Student Services Portal** built for **Jyothy Institute of Technology (`JIT`)** using **HTML, CSS, JavaScript, jQuery 3.7.1, PHP (PDO), and MySQL/MariaDB**.

All student USNs follow the **`1JT24...`** format (e.g., `1JT24CS001`, `1JT24MC002`, `1JT24BC003`), with full student authentication (`Login` / `Logout`), dynamic AJAX interactions, printable receipts/summaries, and strict PDO prepared statements.

---

## Key Features & Modules

| # | Module | Files | Description |
|---|--------|-------|-------------|
| 1 | **Front-End Portal Design** | `includes/header.php`, `includes/footer.php`, `assets/css/style.css` | Responsive desktop & mobile layout, collapsible sidebar with SVG college crest, top bar, modals, toast notifications, status badges, and `@media print` styles |
| 2 | **Home / Dashboard** | `index.php` | Live MySQL summaries for student info, admission status, total fee, amount paid, pending fee, fee progress bar, leave counts (`Pending`/`Approved`/`Rejected`), and jQuery recent activity tabs |
| 3 | **Student Admission & Registration** | `admission.php`, `api/admission_api.php` | Online admission form (Name, DOB, Gender, Email, Mobile, Address, Qualifying Exam, Percentage/CGPA toggle, Course Selection with live fee preview, Mode of Study, collapsible Guardian/Location section, and Portal Password). Validates client + server, generates unique `ADM-YYYY-XXXX` ref & `1JT24...` USN, and displays a printable **Admission Summary** |
| 4 | **Fee Payment (Simulated)** | `fees.php`, `api/fee_api.php` | Retrieves course fee, paid amount, and pending fee from MySQL. Quick-fill chips (`25%`, `50%`, `Full`), payment method selector with dynamic hints, real-time remaining balance calculation, atomic `FOR UPDATE` transaction check against overpayment, and unique printable `RCP-YYYY-XXXX` receipts *(no real payment gateway)* |
| 5 | **Leave Application** | `leave.php`, `api/leave_api.php` | USN, Leave Type, Start/End Date, Reason, and collapsible supporting note. Live day-count calculation, `end_date >= start_date` validation (JS + PHP), unique `LVE-YYYY-XXXX` ref, edit pending requests (`UPDATE`), delete (`DELETE`), and Staff Review status controls (`Pending`/`Approved`/`Rejected`) |
| 6 | **Student Profile** | `profile.php`, `api/profile_api.php` | jQuery tabs (**Overview**, **Edit Profile**, **Course & Academic Details**). Validates and updates email, mobile, study mode, address, city/state/pincode, blood group, emergency contact, and bio in MySQL with live DOM refresh |
| 7 | **Application & Request Status** | `status.php` | Consolidated MySQL tables for Admissions, Fee Payments, and Leave Requests with **My Records / All Students** scope toggle, jQuery tabs, live search filter, printable modals (Summary / Receipt / Leave Details), status updates, and delete confirmations |
| 8 | **Student Login / Logout** | `login.php`, `logout.php`, `api/auth_api.php` | Secure bcrypt authentication (`password_verify`), sign in with **USN (`1JT24...`) or Email ID**, password show/hide toggle, 1-click demo quick-fill buttons, sidebar **Login / Logout** tab, session regeneration, and clean session destruction |

---

## Project Structure

```text
student_portal/
├── index.php                 # Home / Dashboard module (protected)
├── login.php                 # Student Login page
├── logout.php                # Logout handler
├── admission.php             # Student Admission & Registration (public)
├── fees.php                  # Simulated Fee Payment module (protected)
├── leave.php                 # Leave Application module (protected)
├── profile.php               # Student Profile module (protected)
├── status.php                # Application & Request Status (protected)
├── install.php               # Optional one-click local DB setup / reset tool
├── config/
│   └── db.php                # PDO MySQL config & college constants
├── includes/
│   ├── helpers.php           # Auth, CSRF, XSS escaping, USN/ref generators, DB helpers
│   ├── header.php            # Shared responsive sidebar & topbar layout
│   └── footer.php            # Shared footer, modals, toasts & JS includes
├── api/
│   ├── auth_api.php          # AJAX login / logout endpoint
│   ├── admission_api.php     # Admission CRUD API (SELECT, INSERT, UPDATE, DELETE)
│   ├── fee_api.php           # Fee payment, summary & receipt API
│   ├── leave_api.php         # Leave CRUD & status update API
│   ├── profile_api.php       # Profile retrieval & update API
│   └── session_api.php       # Session helper API
├── assets/
│   ├── css/style.css         # Responsive design system & print styles
│   └── js/
│       ├── jquery-3.7.1.min.js  # Local bundled jQuery (works offline)
│       └── app.js            # Shared validation, modals, toasts & AJAX helpers
└── sql/
    └── database.sql          # Full MySQL schema & seed data
```

---

## Database Schema (`college_portal_db`)

Defined in [`sql/database.sql`](sql/database.sql) with primary keys, foreign keys, indexes, and `ON DELETE CASCADE` relationships:

- **`courses`** — Program catalog & fee structure (`course_id` PK)
- **`students`** — Core student identity, `1JT24...` USN (`register_no`), email & bcrypt `password_hash` (`student_id` PK, `course_id` FK)
- **`student_profiles`** — Address, blood group, emergency contact, qualifying exam, score & bio (`profile_id` PK, `student_id` FK)
- **`admissions`** — Application reference numbers (`ADM-YYYY-XXXX`), score & status (`admission_id` PK, `student_id` FK, `course_id` FK)
- **`fee_payments`** — Simulated payment receipts (`RCP-YYYY-XXXX`), method, transaction ref & status (`payment_id` PK, `student_id` FK)
- **`leave_applications`** — Leave reference numbers (`LVE-YYYY-XXXX`), dates, duration, reason & approval status (`leave_id` PK, `student_id` FK)

---

## Demo Login Credentials

Seeded demo accounts (password for all three: **`student123`**):

| Student | USN | Email | Course |
|---------|-----|-------|--------|
| Aarav Sharma | `1JT24CS001` | `aarav.sharma@jyothyit.ac.in` | B.Tech CSE |
| Priya Nair | `1JT24MC002` | `priya.nair@jyothyit.ac.in` | MCA |
| Rohan Verma | `1JT24BC003` | `rohan.verma@jyothyit.ac.in` | BCA |

> New applicants registered via `admission.php` receive a newly generated `1JT24...` USN and can sign in immediately with the password they set during admission.

---

## Local Setup (XAMPP)

1. **Clone into XAMPP's `htdocs` folder:**
   ```bash
   cd C:\xampp\htdocs
   git clone https://github.com/ayushgopali/student_portal.git college_portal
   ```
2. Open **XAMPP Control Panel** and start **Apache** and **MySQL**.
3. **Import the database** using any of these options:
   - **One-click installer:** Visit `http://localhost/college_portal/install.php` and click **Initialize / Reset Database**.
   - **phpMyAdmin:** Open `http://localhost/phpmyadmin/`, go to **Import**, and upload `sql/database.sql`.
   - **Command Prompt (`cmd`):**
     ```cmd
     C:\xampp\mysql\bin\mysql.exe -u root < C:\xampp\htdocs\college_portal\sql\database.sql
     ```
4. **Open the portal:**
   ```
   http://localhost/college_portal/
   ```

---

## Inspecting the MySQL Back-End (CMD)

```cmd
C:\xampp\mysql\bin\mysql.exe -u root college_portal_db
```
Inside the prompt:
```sql
SHOW TABLES;
SELECT student_id, register_no AS usn, full_name, email FROM students;
SELECT application_ref, qualifying_exam, score_value, application_status FROM admissions;
SELECT receipt_no, amount_paid, payment_method, payment_status FROM fee_payments;
SELECT leave_ref, register_no AS usn, leave_type, total_days, status FROM leave_applications;
EXIT;
```

---

## Cloud Deployment (PHP + MySQL Hosting)

1. Provision a MySQL database & user on your PHP host (e.g., InfinityFree, Hostinger/cPanel, Railway, or Render).
2. Import `sql/database.sql` via phpMyAdmin or SQL console (adjust `CREATE DATABASE`/`USE` if your host prefixes database names).
3. Upload project files to `public_html/` (remove or restrict `install.php` in production).
4. Set database environment variables (`DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASS`) or update `config/db.php`.
5. Verify login/logout, form validations, database CRUD operations, printable slips, and mobile responsiveness over HTTPS.

---

## Security Highlights

- **PDO Prepared Statements** (`ATTR_EMULATE_PREPARES => false`) — prevents SQL injection
- **Bcrypt Password Hashing** (`password_hash` / `password_verify`) + `session_regenerate_id(true)`
- **CSRF Protection** token verified on all `POST` API endpoints
- **XSS Prevention** via output escaping (`htmlspecialchars` in PHP & `Portal.escapeHtml()` in JS)
- **Dual Validation** (client-side JavaScript/jQuery + strict server-side PHP validation)
- **Transactional Fee Payments** using `SELECT ... FOR UPDATE` to prevent race conditions and overpayment
- **Offline Ready** with locally bundled jQuery 3.7.1

---

## Author

- **Ayush Gopali** — [github.com/ayushgopali](https://github.com/ayushgopali)
