# ROOMORA — Student Accommodation Finder Platform

> **Find Your Space. Build Your Future.**  
> A modern, full-stack student accommodation discovery platform connecting students with verified PGs, hostels, shared rooms, private rooms, and rental flats near their colleges.

**Theme:** Yellow (`#FACC15`) • Black (`#171717`) • White (`#FFFFFF`)  
**Tech Stack:** HTML5 • CSS3 • Vanilla JavaScript • PHP 8+ • MySQL (PDO) / SQLite Fallback • Google Maps Platform

---

## Key Features

### For Students
- **Smart Accommodation Search (`explore.php`)**: Filter by city, locality, nearby college, accommodation type (`PG`, `Hostel`, `Private Room`, `Shared Room`, `Flat`), monthly budget range, security deposit, sharing type (`Single`, `Double`, `Triple`, `Private`), gender preference (`Male`, `Female`, `Unisex`), food/electricity inclusion, and 12 amenities.
- **Interactive Map & College Distance Finder (`map-search.php`)**: Switch seamlessly between **List View** and **Map View** with yellow rent-pill markers, campus pins, Haversine distance & travel time estimates, and direct Google Maps Directions links.
- **6-Category Ratings & Photo Reviews (`property.php`)**: Rate stays across **Cleanliness, Location, Food Quality, Facilities, Owner Behaviour, and Value for Money**, upload room photos, vote reviews helpful, and view verified-stay badges.
- **Compare & Roommate Finder (`compare.php`, `roommates.php`)**: Compare up to 3 properties side-by-side and post or browse student roommate requests.
- **Student Dashboard (`student-dashboard.php`)**: Manage saved wishlist stays, recently viewed history, enquiries with owner replies, reviews, notifications, and profile settings.

### For Property Owners
- **Owner Console (`owner-dashboard.php`, `add-property.php`, `edit-property.php`)**: List PGs, hostels, or rooms with multi-image PHP uploads, click-to-pin map coordinates, rent/deposit/bed availability controls, and direct enquiry replies.

### For Admins
- **Moderation & Analytics (`admin-dashboard.php`)**: Approve, reject, suspend, or remove listings; resolve/dismiss reported properties and reviews; and manage user accounts.

---

## Project Structure

```text
roomora/
├── api/                    # JSON endpoints (wishlist, properties, helpful votes, notifications)
├── assets/
│   ├── css/style.css       # Yellow • Black • White responsive UI system
│   └── js/                 # Client interactions & Google Maps / OpenStreetMap integration
├── config/
│   ├── config.php          # App settings, Google Maps API key, cities, colleges, facilities
│   └── database.php        # MySQL PDO primary + automatic zero-config SQLite fallback
├── includes/               # Auth, CSRF, uploads, helpers, header, footer, shared partials
├── uploads/properties/     # Demo SVG room illustrations & uploaded property photos
├── database.sql            # MySQL schema + demo seed data
├── database_sqlite.sql     # SQLite zero-config schema + demo seed data
├── setup.php               # One-click MySQL database installer
└── START_ROOMORA.bat       # One-click Windows local server launcher
```

---

## Quick Start

### Option 1: XAMPP (Apache + MySQL + PHP)
1. Start **Apache** and **MySQL** in the XAMPP Control Panel.
2. Place this folder inside `C:\xampp\htdocs\roomora`.
3. Open `http://localhost/roomora/setup.php` and click **Initialize Database & Demo Data** (or import `database.sql` via phpMyAdmin).
4. Visit `http://localhost/roomora/`.

### Option 2: PHP Built-in Server (Zero-Config SQLite or MySQL)
```bash
git clone https://github.com/utkarshasonawane/Roomora.git
cd Roomora
php -S localhost:8000
```
Open `http://localhost:8000` in your browser. If MySQL is not running locally, ROOMORA automatically initializes `database/roomora.sqlite` with full demo data.

---

## Demo Login Accounts

Password for all demo accounts: `password`

| Role | Email | Password |
| :--- | :--- | :--- |
| **Student** | `student@roomora.in` | `password` |
| **Property Owner** | `owner@roomora.in` | `password` |
| **Admin** | `admin@roomora.in` | `password` |

---

## Google Maps Platform Setup (Optional)

1. Open [Google Cloud Console](https://console.cloud.google.com/) and create a project named **Roomora**.
2. Enable **Maps JavaScript API**, **Places API**, and **Routes API**.
3. Paste your restricted API key into `config/config.php` (`GOOGLE_MAPS_API_KEY`) or set the `ROOMORA_GOOGLE_MAPS_KEY` environment variable.
4. Without a key, ROOMORA automatically uses an interactive **OpenStreetMap + Leaflet** fallback so Map Search works out of the box.
