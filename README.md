# ROOMORA — Student Accommodation Finder Platform

**Tagline:** *Find Your Space. Build Your Future.*  
**Theme:** Yellow (`#FACC15`) • Black (`#171717`) • White (`#FFFFFF`)  
**Stack:** HTML5, CSS3, Vanilla JavaScript, PHP 8+, MySQL (PDO), Google Maps Platform (with automatic OpenStreetMap fallback)

---

## Features Implemented

- **Smart Search & Discovery (`explore.php`, `map-search.php`)**: Filter by city, locality, nearby college, accommodation type (PG, Hostel, Private Room, Shared Room, Flat), rent budget, deposit, sharing type, gender preference, food/electricity, and 12 facilities. Switch seamlessly between **List View** and **Map View**.
- **Google Maps Platform + Fallback (`assets/js/maps.js`)**: Price-pill markers, campus/college pin, distance & travel-time estimator, Google Maps Directions links, and click-to-pin coordinate picker for owners.
- **Property Details (`property.php`)**: Multi-photo gallery + lightbox viewer, facilities checklist, rules, WhatsApp direct contact, enquiry form, wishlist toggle, report modal, and similar stays.
- **6-Category Ratings & Photo Reviews (`property.php`)**: Cleanliness, Location, Food Quality, Facilities, Owner Behaviour, and Value for Money + verified-stay badges + student room photo uploads + helpful votes.
- **Role-Based Dashboards**:
  - **Student (`student-dashboard.php`)**: Saved wishlist, recently viewed, enquiries with owner replies, review editor, notification centre, profile settings.
  - **Owner (`owner-dashboard.php`, `add-property.php`, `edit-property.php`)**: Add/edit/pause/delete listings, multi-photo PHP uploads, map coordinate picker, reply to student enquiries.
  - **Admin (`admin-dashboard.php`)**: Platform analytics, approve/reject/suspend property submissions, report moderation, user management.
- **Compare & Roommate Finder (`compare.php`, `roommates.php`)**: Side-by-side comparison of up to 3 stays and a student roommate finder board.

---

## Quick Setup Commands (Windows / XAMPP / Laragon / PHP CLI)

### Option 1: Using XAMPP (Recommended on Windows)
1. Install **XAMPP** (Apache + MySQL + PHP) and start **Apache** and **MySQL** in the XAMPP Control Panel.
2. Copy or symlink this `roomora` folder into `C:\xampp\htdocs\roomora`.
3. Open your browser and visit:
   `http://localhost/roomora/setup.php`
   Click **Initialize Database & Demo Data** (or import `database.sql` in `http://localhost/phpmyadmin`).
4. Open the app at:
   `http://localhost/roomora/`

### Option 2: Using PHP Built-in Server + MySQL CLI
```powershell
# 1. Start MySQL and import the schema + seed data
mysql -u root -p < database.sql

# 2. Run PHP built-in dev server from the roomora folder
cd C:\Users\utkar\.gemini\antigravity\scratch\roomora
php -S localhost:8000
```
Then open `http://localhost:8000` in your browser.

---

## Demo Login Credentials (Password: `password`)

- **Student:** `student@roomora.in`
- **Property Owner:** `owner@roomora.in`
- **Admin:** `admin@roomora.in`

---

## Enabling Google Maps Platform (Optional)

1. Go to [Google Cloud Console](https://console.cloud.google.com/) and create a project named **Roomora**.
2. Enable **Maps JavaScript API**, **Places API**, and **Routes API**.
3. Create an API key restricted to your domain (e.g. `localhost`).
4. Paste your key into `config/config.php` (`GOOGLE_MAPS_API_KEY`) or set the `ROOMORA_GOOGLE_MAPS_KEY` environment variable.
   *(If left blank, Roomora automatically uses an interactive OpenStreetMap map so all map features work immediately.)*
