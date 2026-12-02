<?php
/**
 * ROOMORA - Global Configuration
 */

if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.cookie_httponly', '1');
    ini_set('session.use_strict_mode', '1');
    session_start();
}

// App Branding
define('APP_NAME', 'ROOMORA');
define('APP_TAGLINE', 'Find Your Space. Build Your Future.');

// Database Credentials (override via environment variables if set)
define('DB_HOST', getenv('ROOMORA_DB_HOST') ?: '127.0.0.1');
define('DB_PORT', getenv('ROOMORA_DB_PORT') ?: '3306');
define('DB_NAME', getenv('ROOMORA_DB_NAME') ?: 'roomora_db');
define('DB_USER', getenv('ROOMORA_DB_USER') ?: 'root');
define('DB_PASS', getenv('ROOMORA_DB_PASS') !== false ? getenv('ROOMORA_DB_PASS') : '');

// Google Maps Platform API Key
// Get your key from https://console.cloud.google.com/ (Maps JS API, Places API, Routes API)
// Recommended: set ROOMORA_GOOGLE_MAPS_KEY environment variable or replace the empty string below.
define('GOOGLE_MAPS_API_KEY', getenv('ROOMORA_GOOGLE_MAPS_KEY') ?: '');

// File Upload Settings
define('ROOT_PATH', dirname(__DIR__));
define('UPLOAD_PROPERTIES_DIR', ROOT_PATH . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'properties');
define('UPLOAD_REVIEWS_DIR', ROOT_PATH . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'reviews');
define('MAX_UPLOAD_SIZE', 5 * 1024 * 1024); // 5 MB

// Supported Cities & Presets
define('ROOMORA_CITIES', ['Pune', 'Mumbai', 'Shirpur', 'Nashik', 'Nagpur', 'Bengaluru', 'Delhi']);

// Supported Facilities List
define('ROOMORA_FACILITIES', [
    'Wi-Fi',
    'AC',
    'Attached Bathroom',
    'Laundry',
    'Food / Mess',
    'Parking',
    'CCTV',
    '24/7 Water',
    'Power Backup',
    'Housekeeping',
    'Study Table',
    'Washing Machine',
]);

// Known Colleges with Coordinates for Instant Distance Finder
define('ROOMORA_COLLEGES', [
    'NMIMS Shirpur' => ['city' => 'Shirpur', 'lat' => 21.3510, 'lng' => 74.8780],
    'COEP Technological University' => ['city' => 'Pune', 'lat' => 18.5293, 'lng' => 73.8565],
    'MIT-WPU Pune' => ['city' => 'Pune', 'lat' => 18.5177, 'lng' => 73.8151],
    'Symbiosis Institute (SIOM)' => ['city' => 'Pune', 'lat' => 18.5679, 'lng' => 73.7690],
    'NMIMS Mumbai' => ['city' => 'Mumbai', 'lat' => 19.1034, 'lng' => 72.8371],
    'IIT Bombay' => ['city' => 'Mumbai', 'lat' => 19.1334, 'lng' => 72.9133],
    'KKWIEER Nashik' => ['city' => 'Nashik', 'lat' => 20.0136, 'lng' => 73.8222],
]);
