# 🏫 Digital Gatepass System
### Hostel In-Out Log & Gate Pass Management System

A comprehensive web-based gate pass and hostel in/out management system built with **PHP**, **MySQL**, and **Bootstrap**. Designed for educational institutions to digitally manage student gate passes, hostel movement logs, and campus security.

---

## ✨ Features

- 🎫 **Digital Gate Pass Generation** — Students can request gate passes online with PDF/barcode download
- 📷 **QR Code & Barcode Scanning** — Security staff can scan passes via camera at entry/exit
- 👨‍💼 **Multi-Role Dashboard** — Separate dashboards for Admin, Staff, and Security
- 📊 **Analytics & Reports** — Visual analytics for student movement trends
- 📄 **Export Options** — Export records to PDF, Excel (.xlsx), or Word (.docx)
- 📅 **Auto-Expiry & Cleanup** — Automatically deletes old/expired pass requests
- 🌐 **Multi-Language Support** — Language switcher with locale files
- 🌙 **Dark Mode** — System-wide dark/light mode toggle
- 🔔 **Toast Notifications** — Real-time feedback with toast alerts
- 📱 **Responsive Design** — Mobile-friendly layout
- ⚙️ **Admin Settings** — Customizable system settings, background, master data
- 📁 **Dynamic Tables** — Admin can create and manage custom data tables

## 📸 Screenshots

<details>
<summary><b>Click to expand screenshots</b></summary>

| Admin Dashboard | Login Page |
|:---:|:---:|
| <img src="screenshots/admin-dashboard.png" width="400"> | <img src="screenshots/login.png" width="400"> |

| Student Request Gatepass | Staff Pending Requests |
|:---:|:---:|
| <img src="screenshots/student-request.png" width="400"> | <img src="screenshots/staff-pending.png" width="400"> |

| QR Scanner Camera | QR Barcode View |
|:---:|:---:|
| <img src="screenshots/qr-scanner.png" width="400"> | <img src="screenshots/qr-barcode-view.png" width="400"> |

| Analytics Dashboard | View Logs |
|:---:|:---:|
| <img src="screenshots/analytics.png" width="400"> | <img src="screenshots/view-logs.png" width="400"> |

| Gatepass PDF | Dark Mode |
|:---:|:---:|
| <img src="screenshots/gatepass-pdf.png" width="400"> | <img src="screenshots/dark-mode.png" width="400"> |

</details>

---

## 🛠 Tech Stack

| Layer       | Technology                          |
|-------------|-------------------------------------|
| Backend     | PHP 8.x                             |
| Database    | MySQL (via MySQLi)                  |
| PDF Library | [dompdf](https://github.com/dompdf/dompdf) v3.1 |
| QR Codes    | PHP QR Code Library                 |
| Frontend    | HTML5, CSS3, Bootstrap, Vanilla JS  |
| Server      | Apache (XAMPP recommended)          |
| Package Mgr | Composer                            |

---

## 👥 User Roles

| Role       | Description                                                              |
|------------|--------------------------------------------------------------------------|
| **Admin**  | Full system control — manage staff, students, settings, analytics, logs  |
| **Staff**  | Approve/reject gate pass requests, view pending requests and analytics   |
| **Security** | Scan QR/barcode at gate, record entry/exit, verify passes             |
| **Student** | Submit gate pass requests, view pass status, download gate pass PDF    |

---

## ✅ Prerequisites

- [XAMPP](https://www.apachefriends.org/) (PHP 8.0+ & MySQL 5.7+)
- [Composer](https://getcomposer.org/)
- A modern web browser (Chrome, Firefox, Edge)

---

## 🚀 Installation

### 1. Clone the Repository

```bash
git clone https://github.com/hanak13/Digital-Gatepass-System.git
cd Digital-Gatepass-System
```

Or download and extract the ZIP into your XAMPP `htdocs` folder.

### 2. Install PHP Dependencies

```bash
composer install
```

### 3. Import the Database

1. Start **Apache** and **MySQL** via XAMPP Control Panel.
2. Open [http://localhost/phpmyadmin](http://localhost/phpmyadmin)
3. Create a new database named **`db`**
4. Import `db.sql` via the **Import** tab.

### 4. Configure Database Connection

Open `db_connect.php` and update if needed:

```php
$servername = "localhost";
$username   = "root";
$password   = "";       // Set your MySQL password here
$dbname     = "db";
```

Or use environment variables (recommended for production):
```
DB_HOST=localhost
DB_USER=root
DB_PASS=your_password
DB_NAME=db
```

### 5. Default Login Credentials

| Role     | Username   | Password       |
|----------|------------|----------------|
| Admin    | `admin`    | `admin123`     |
| Security | `security` | `security123`  |

> ⚠️ **Change these immediately after first login!**

### 6. Run the Application

Visit: [http://localhost/Digital-Gatepass-System/](http://localhost/Digital-Gatepass-System/)

---

## 🎨 Customization

After setting up, personalize the system for your institution by updating these strings in the source files:

| Placeholder | Replace With |
|---|---|
| `Your University` / `YOUR UNIVERSITY` | Your actual university name |
| `Your Institute Name` | Your institute's full name |
| `Your City, Your State` | Your address |
| `hostel@yourdomain.com` | Your hostel email |
| `Institution Founder` | Your founder's name (in footer quotes) |

**Files to update:** `login.php`, `footer.php`, `staff-footer.php`, `security-footer.php`, `header.php`, `navbar.php` (or set `college_name` in Admin Settings), and the export/download files.

You can also upload your logo through **Admin Settings → Logo Upload**.

---

## ⚙️ Configuration

| File                  | Purpose                                      |
|-----------------------|----------------------------------------------|
| `db_connect.php`      | Database credentials & helper functions      |
| `admin-settings.php`  | System settings (UI, email, background, etc.)|
| `lang/`               | Language translation files                   |
| `uploads/`            | Uploaded files (gate pass documents, images) |

---

## 📁 Project Structure

```
project/
├── index.php                   # Landing page
├── login.php                   # Login page (all roles)
├── db_connect.php              # DB connection & utility functions
│
├── admin-dashboard.php         # Admin main dashboard
├── admin-staff.php             # Staff management
├── admin-analytics.php         # Admin analytics & charts
├── admin-settings.php          # System settings
├── admin-masters.php           # Master data management
├── admin-dynamic-tables.php    # Custom dynamic tables
├── admin-security-users.php    # Security user management
│
├── staff-pending-requests.php  # Staff: pending approvals
├── staff-analytics.php         # Staff: analytics view
│
├── student-request-gatepass.php # Student: submit gate pass
├── student-view-qr.php         # Student: QR code view
├── student-show-barcode.php    # Student: barcode view
│
├── security-dashboard.php      # Security staff dashboard
├── qr-scanner-camera.php       # Camera-based QR scanner
│
├── download-gatepass.php       # Gate pass PDF download
├── download-bulk-gatepass.php  # Bulk PDF download
├── export-pdf.php              # Records export to PDF
├── export-excel.php            # Records export to Excel
├── export-word.php             # Records export to Word
│
├── view-logs.php               # View all in/out logs
├── view-applications.php       # View all applications
│
├── theme.css                   # Main stylesheet
├── responsive.css              # Mobile responsiveness
├── dark-mode.js                # Dark/light mode toggle
│
├── lang/                       # Language files
├── uploads/                    # User-uploaded files
├── qrcodes/                    # Generated QR codes
├── dompdf-3.1.4/               # PDF generation library
└── vendor/                     # Composer dependencies
```

---

## 🔑 Key Modules

### Gate Pass Flow
1. **Student** submits a gate pass request → `student-request-gatepass.php`
2. **Staff** reviews and approves/rejects → `form-approve-request.php`
3. **Student** downloads QR/barcode pass → `student-view-qr.php`
4. **Security** scans the pass at the gate → `qr-scanner-camera.php`
5. Entry/exit is logged → `view-logs.php`

### Auto Serial Numbering
- Gate pass serials: `BLOCK + HOSTEL + TYPE + YYMM + 4-digit seq`  
  Example: `ABDP26020014`
- Request serials: `YYMM-LETTER-4DIGITS`  
  Example: `2602-A-0001`

### Export & Reports
- PDF via **dompdf**
- Excel via **PhpSpreadsheet**
- Word via **PhpOffice/PHPWord**

---

## 🔒 Security

- ✅ **Prepared Statements** — All queries use parameterized statements (no SQL injection)
- ✅ **CSRF Protection** — Token-based CSRF validation on all forms
- ✅ **Password Hashing** — Bcrypt with cost factor 12
- ✅ **Session Timeout** — Auto-logout after inactivity (default: 1 hour)
- ✅ **File Upload Validation** — MIME type + extension validation + image re-encoding
- ✅ **Input Sanitization** — `cleanInput()` applied to all user input
- ✅ **XSS Protection** — `htmlspecialchars()` on all output

---

## 🌐 Multi-Language Support

Language files are located in the `lang/` directory. Use the language switcher (`lang-switcher.php`) to toggle between available languages.

---

## 📝 License

This project is licensed under the [MIT License](LICENSE).

---

> **Note:** Make sure the `uploads/` and `qrcodes/` directories have proper write permissions on your server.
