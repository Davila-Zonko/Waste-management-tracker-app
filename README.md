# 🌿 EcoTrack — Waste Management Platform
**HTML + CSS + JavaScript + PHP + MySQL**

---

## 📋 Features Implemented (All 23 Backlog Items)

| ID | Epic | Feature | Status |
|----|------|---------|--------|
| PB01 | User Mgmt | Register with email & password | ✅ |
| PB02 | User Mgmt | Login / Logout securely | ✅ |
| PB03 | User Mgmt | Update profile (name, location, avatar) | ✅ |
| PB04 | User Mgmt | Admin manage user accounts | ✅ |
| PB05 | Waste Log | Log waste by category | ✅ |
| PB06 | Waste Log | Enter weight/volume per entry | ✅ |
| PB07 | Waste Log | Edit or delete waste log entry | ✅ |
| PB08 | Waste Log | View full waste history with filters | ✅ |
| PB09 | Recycling | See recycling percentage (live ring) | ✅ |
| PB10 | Recycling | View recycling trends (weekly/monthly toggle) | ✅ |
| PB11 | Recycling | Set goals + progress bar | ✅ |
| PB12 | Recycling | Badges at 50/75/100% milestones | ✅ |
| PB13 | Pickup | Schedule pickup (date, time slot, type) | ✅ |
| PB14 | Pickup | View upcoming and past pickups | ✅ |
| PB15 | Pickup | 24-hour reminder notification | ✅ |
| PB16 | Pickup | Admin confirm/cancel pickups | ✅ |
| PB17 | Dashboard | Summary dashboard with charts | ✅ |
| PB18 | Dashboard | Filter by date/category | ✅ |
| PB19 | Dashboard | Export recycling report as CSV | ✅ |
| PB20 | Dashboard | Admin system-wide analytics | ✅ |
| PB21 | Admin | Manage waste categories | ✅ |
| PB22 | Admin | Configure pickup zones | ✅ |
| PB23 | Admin | Notification & preference settings | ✅ |

**Extras:** Dark/Light mode · Floating leaf particles · Animated counters · Password strength meter · Circle progress ring · Scroll reveal animations · Toast notifications · Responsive mobile nav

---

## 🚀 Installation

### Requirements
- PHP 8.0+
- MySQL 5.7+ or MariaDB 10+
- Apache with mod_rewrite OR any PHP-capable web server
- Composer (optional but recommended for real email)

### Step 1 — Copy files
Place the `ecotrack/` folder inside your web root:
```
/var/www/html/ecotrack/       ← Linux/Apache
C:\xampp\htdocs\ecotrack\     ← XAMPP
C:\wamp64\www\ecotrack\       ← WampServer
```

### Step 2 — Create the database
Open phpMyAdmin (or MySQL CLI) and run:
```sql
SOURCE /path/to/ecotrack/db.sql;
```
Or paste the contents of `db.sql` directly into phpMyAdmin's SQL tab.

### Step 3 — Configure the app
Edit `includes/config.php`:
```php
define('DB_HOST', 'localhost');
define('DB_USER', 'root');        // your MySQL user
define('DB_PASS', '');            // your MySQL password
define('DB_NAME', 'ecotrack');
define('BASE_URL', 'http://localhost/ecotrack');  // adjust if needed
```

### Step 4 — Configure Email (for Forgot Password)
In `includes/config.php`, update SMTP settings:
```php
define('SMTP_HOST', 'smtp.gmail.com');
define('SMTP_PORT', 587);
define('SMTP_USER', 'youremail@gmail.com');
define('SMTP_PASS', 'your_16_char_app_password');  // Gmail App Password
define('SMTP_FROM', 'youremail@gmail.com');
define('SMTP_FROM_NAME', 'EcoTrack');
```

**To get a Gmail App Password:**
1. Go to myaccount.google.com → Security
2. Enable 2-Step Verification
3. Search "App passwords" → Generate one for "Mail"
4. Use the 16-character code as SMTP_PASS

### Step 5 — Install PHPMailer (recommended)
```bash
cd /path/to/ecotrack
composer require phpmailer/phpmailer
```
If Composer is not available, the app falls back to PHP's built-in `mail()` function (works on most shared hosting).

### Step 6 — Folder permissions
```bash
chmod 775 uploads/avatars/
```

### Step 7 — Visit the app
Open: `http://localhost/ecotrack`

**Default admin account:**
- Email: `admin@ecotrack.com`
- Password: `password`  *(change immediately after first login!)*

---

## 📁 File Structure

```
ecotrack/
├── index.php              ← Login + Register
├── forgot-password.php    ← Password reset request
├── reset-password.php     ← Password reset form
├── dashboard.php          ← Main dashboard
├── waste-log.php          ← Waste log CRUD
├── recycling.php          ← Recycling tracker + goals + badges
├── pickup.php             ← Pickup scheduling
├── analytics.php          ← Charts, export CSV
├── profile.php            ← User profile view
├── settings.php           ← Profile/password/preferences
├── db.sql                 ← Database schema + seed data
├── admin/
│   ├── index.php          ← Admin overview + user management
│   ├── categories.php     ← Waste category management
│   └── zones.php          ← Pickup zone management
├── api/
│   ├── logout.php
│   ├── set-theme.php
│   ├── slot-availability.php
│   └── mark-notifs.php
├── includes/
│   ├── config.php         ← DB + SMTP config, helpers
│   ├── header.php         ← Navbar + page open
│   ├── footer.php         ← JS + page close
│   └── mailer.php         ← Email sending (PHPMailer / mail())
├── assets/
│   ├── css/main.css       ← Full design system
│   └── js/main.js         ← Animations, helpers, chart defaults
└── uploads/
    └── avatars/           ← User avatar uploads (needs write permission)
```

---

## 🎨 Design System

- **Fonts:** Syne (headings) + DM Sans (body) — Google Fonts
- **Colors:** Emerald green · Sky blue · Amber gold · Ivory white · Deep forest
- **Dark mode:** Full dark palette, toggled per-user and saved to DB
- **Icons:** Font Awesome 6
- **Charts:** Chart.js 4
- **Animations:** CSS keyframes, IntersectionObserver reveal, animated counters, floating leaf particles

---

## 🔒 Security Features
- Passwords hashed with `password_hash(PASSWORD_DEFAULT)`
- Session-based authentication with role check
- CSRF-safe: forms use POST with server-side validation
- XSS protection via `htmlspecialchars()` on all output
- SQL injection prevention via PDO prepared statements
- Password reset tokens expire after 1 hour

---

*Built with ♻️ for a greener planet.*
