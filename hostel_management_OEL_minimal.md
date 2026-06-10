# 🏨 Hostel Management System — University OEL (3–5 Days)

> **Stack:** HTML5 · CSS3 · JavaScript · Core PHP · MySQL · OpenWeatherMap API (free)
> **Runs on:** XAMPP / WAMP (localhost) — no frameworks, no composer

---

## 1. WHAT THIS SYSTEM DOES

A simple admin panel to manage hostel rooms and tenants. Admin can log in, add/edit/delete rooms, register tenants, assign them to rooms, and check them out. A small weather widget uses the free OpenWeatherMap API.

### One Role Only — Admin
No tenant portal. Keep it simple. One login, one dashboard, three modules.

---

## 2. DATABASE — 3 TABLES

```sql
CREATE DATABASE hostel_db;
USE hostel_db;

-- 1. Admin login
CREATE TABLE users (
    id       INT AUTO_INCREMENT PRIMARY KEY,
    name     VARCHAR(100) NOT NULL,
    email    VARCHAR(100) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL        -- bcrypt hash
);

-- 2. Rooms
CREATE TABLE rooms (
    id      INT AUTO_INCREMENT PRIMARY KEY,
    room_no VARCHAR(10) UNIQUE NOT NULL,
    type    ENUM('single','double','triple') NOT NULL,
    rent    DECIMAL(8,2) NOT NULL,
    status  ENUM('available','occupied') DEFAULT 'available'
);

-- 3. Tenants
CREATE TABLE tenants (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    name       VARCHAR(100) NOT NULL,
    phone      VARCHAR(20)  NOT NULL,
    cnic       VARCHAR(20),
    room_id    INT,
    check_in   DATE NOT NULL,
    status     ENUM('active','checked_out') DEFAULT 'active',
    FOREIGN KEY (room_id) REFERENCES rooms(id)
);
```

**Seed via phpMyAdmin:** 1 admin user + 4 rooms + 2–3 tenants for demo.

---

## 3. FILE STRUCTURE

```
hostel/                    ← inside htdocs/
│
├── index.php              # Login page
├── logout.php
├── dashboard.php          # Home after login (simple welcome + weather widget)
│
├── config/
│   └── db.php             # PDO connection
│
├── includes/
│   ├── header.php         # <head>, navbar, sidebar
│   └── footer.php         # closing tags
│
├── modules/
│   ├── rooms.php          # Rooms — list, add, edit, delete
│   └── tenants.php        # Tenants — list, add, edit, check-out
│
├── api/
│   └── weather.php        # OpenWeatherMap proxy
│
└── assets/
    ├── css/style.css
    └── js/app.js
```

**Total files: 11**

---

## 4. PAGES & FEATURES

### `index.php` — Login
- Email + password form
- `password_verify()` to check against DB
- On success → `$_SESSION['user_id']` set → redirect to `dashboard.php`
- Wrong credentials → show inline error message

---

### `dashboard.php` — Home
- Simple welcome message: *"Welcome, [Admin Name]"*
- 3 quick-count cards pulled from DB:
  - Total Rooms
  - Available Rooms
  - Active Tenants
- **OpenWeatherMap widget** (city name, temperature, weather icon)

---

### `modules/rooms.php` — Room Management
- Table: Room No | Type | Rent | Status | Actions
- **Add Room** form (room_no, type, rent) — same page, POST to self
- **Edit** room (pre-filled form in a simple edit page or inline)
- **Delete** room — only if status = `available`
- Status badge: green "Available" / red "Occupied"

---

### `modules/tenants.php` — Tenant Management
- Table: Name | Phone | CNIC | Room | Check-in | Status | Actions
- **Add Tenant** form: name, phone, cnic, select room (dropdown shows available rooms only), check-in date
  - On save: mark selected room as `occupied`
- **Edit** tenant info
- **Check-out** button: set tenant status to `checked_out`, set room back to `available`
- Show only active tenants by default; small toggle/link to view checked-out ones

---

## 5. PHP SNIPPETS

### `config/db.php`
```php
<?php
$host = 'localhost'; $db = 'hostel_db'; $user = 'root'; $pass = '';
try {
    $pdo = new PDO("mysql:host=$host;dbname=$db;charset=utf8", $user, $pass,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
         PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]);
} catch (PDOException $e) { die("DB Error: " . $e->getMessage()); }
```

### Auth guard (top of every protected page)
```php
<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header('Location: ../index.php'); exit;
}
require_once '../config/db.php';
```

### Add Tenant + mark room occupied
```php
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $pdo->beginTransaction();
    $stmt = $pdo->prepare("INSERT INTO tenants (name,phone,cnic,room_id,check_in) VALUES (?,?,?,?,?)");
    $stmt->execute([$_POST['name'], $_POST['phone'], $_POST['cnic'], $_POST['room_id'], $_POST['check_in']]);
    $pdo->prepare("UPDATE rooms SET status='occupied' WHERE id=?")->execute([$_POST['room_id']]);
    $pdo->commit();
    $success = "Tenant added!";
}
```

### Check-out tenant
```php
if (isset($_GET['checkout'])) {
    $id = (int)$_GET['checkout'];
    $tenant = $pdo->prepare("SELECT room_id FROM tenants WHERE id=?");
    $tenant->execute([$id]);
    $room_id = $tenant->fetchColumn();
    $pdo->prepare("UPDATE tenants SET status='checked_out' WHERE id=?")->execute([$id]);
    $pdo->prepare("UPDATE rooms SET status='available' WHERE id=?")->execute([$room_id]);
    header('Location: tenants.php?msg=checked_out'); exit;
}
```

---

## 6. OpenWeatherMap API

1. Register free at **openweathermap.org** → copy your API key
2. Paste into `api/weather.php`:

```php
<?php
$key  = 'YOUR_FREE_API_KEY';
$city = 'Karachi';
header('Content-Type: application/json');
echo file_get_contents("https://api.openweathermap.org/data/2.5/weather?q=$city&appid=$key&units=metric");
```

3. Call from `dashboard.php` via JS:

```javascript
fetch('../api/weather.php')
  .then(r => r.json())
  .then(d => {
    document.getElementById('weather').innerHTML =
      `<img src="https://openweathermap.org/img/wn/${d.weather[0].icon}.png">
       <strong>${Math.round(d.main.temp)}°C</strong> — ${d.weather[0].description}`;
  });
```

---

## 7. CSS (Minimal but Clean)

```css
:root {
  --primary: #1a4b7c;
  --accent:  #e8a020;
  --success: #27a85a;
  --danger:  #e53e3e;
  --bg:      #f4f6f9;
  --white:   #ffffff;
}

* { box-sizing: border-box; margin: 0; padding: 0; }
body { font-family: 'Segoe UI', sans-serif; background: var(--bg); }

/* Layout */
.wrapper { display: flex; min-height: 100vh; }
.sidebar { width: 210px; background: var(--primary); padding: 20px; }
.sidebar a { display: block; color: #cce; padding: 9px 12px; border-radius: 6px; text-decoration: none; margin-bottom: 4px; }
.sidebar a:hover, .sidebar a.active { background: rgba(255,255,255,.2); color: #fff; }
.main { flex: 1; padding: 28px; }

/* Cards */
.cards { display: grid; grid-template-columns: repeat(3, 1fr); gap: 16px; margin-bottom: 24px; }
.card  { background: var(--white); border-radius: 10px; padding: 20px; box-shadow: 0 2px 8px rgba(0,0,0,.07); }
.card .number { font-size: 2.2rem; font-weight: 700; color: var(--primary); }

/* Table */
table { width: 100%; border-collapse: collapse; background: var(--white); border-radius: 10px; overflow: hidden; }
th { background: var(--primary); color: #fff; padding: 11px 14px; text-align: left; }
td { padding: 10px 14px; border-bottom: 1px solid #e5e7eb; }
tr:last-child td { border-bottom: none; }

/* Buttons */
.btn         { padding: 7px 14px; border: none; border-radius: 6px; cursor: pointer; font-size: .88rem; text-decoration: none; display: inline-block; }
.btn-primary { background: var(--primary); color: #fff; }
.btn-success { background: var(--success);  color: #fff; }
.btn-danger  { background: var(--danger);   color: #fff; }
.btn-sm      { padding: 4px 10px; font-size: .8rem; }

/* Badges */
.badge           { padding: 3px 10px; border-radius: 20px; font-size: .78rem; font-weight: 600; }
.badge-available { background: #d1fae5; color: #065f46; }
.badge-occupied  { background: #fee2e2; color: #991b1b; }
.badge-active    { background: #dbeafe; color: #1e40af; }

/* Form */
.form-box { background: var(--white); border-radius: 10px; padding: 24px; max-width: 480px; box-shadow: 0 2px 8px rgba(0,0,0,.07); }
.form-group { margin-bottom: 14px; }
label { display: block; font-weight: 600; margin-bottom: 5px; font-size: .9rem; }
input, select { width: 100%; padding: 8px 11px; border: 1px solid #d1d5db; border-radius: 6px; }

/* Alert */
.alert         { padding: 10px 16px; border-radius: 7px; margin-bottom: 16px; }
.alert-success { background: #d1fae5; color: #065f46; }
.alert-error   { background: #fee2e2; color: #991b1b; }
```

---

## 8. SECURITY (MINIMUM)

- `password_hash(PASSWORD_BCRYPT)` when creating admin user
- `password_verify()` on login
- PDO prepared statements on **every** query — no raw `$_POST` in SQL
- `htmlspecialchars()` on everything echoed to the page
- `session_start()` + session check at top of every protected page

---

## 9. DAY-BY-DAY PLAN

| Day | Task |
|-----|------|
| **Day 1** | Create DB + 3 tables in phpMyAdmin. Build `config/db.php`, `includes/header.php`, `includes/footer.php`, and the login page (`index.php` + session logic) |
| **Day 2** | Build `modules/rooms.php` — room list table, add form, edit, delete |
| **Day 3** | Build `modules/tenants.php` — tenant list, add form (with room dropdown), check-out logic |
| **Day 4** | Build `dashboard.php` with 3 count cards + OpenWeatherMap weather widget. Clean up CSS styling across all pages |
| **Day 5** | Add seed data for demo, test all flows, fix bugs, write README |

---

## 10. DEMO FLOW (Viva / Presentation)

1. Open `localhost/hostel/` → Login with admin credentials
2. Dashboard shows room count, tenant count, weather
3. Go to **Rooms** → Add a new room → it appears with "Available" badge
4. Go to **Tenants** → Add a tenant, assign to that room → room flips to "Occupied"
5. Back to **Rooms** → confirm badge changed to "Occupied"
6. **Check-out** the tenant → room goes back to "Available"
7. Done ✅

---

*Simple. Clean. Works. That's the goal.*
