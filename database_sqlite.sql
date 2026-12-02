-- ROOMORA - SQLite Schema & Seed (Zero-Config Local Fallback)

PRAGMA foreign_keys = ON;

CREATE TABLE IF NOT EXISTS users (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  name TEXT NOT NULL,
  email TEXT NOT NULL UNIQUE,
  phone TEXT DEFAULT NULL,
  password_hash TEXT NOT NULL,
  role TEXT NOT NULL DEFAULT 'student',
  college_name TEXT DEFAULT NULL,
  city TEXT DEFAULT NULL,
  profile_image TEXT DEFAULT NULL,
  reset_token TEXT DEFAULT NULL,
  reset_expires_at TEXT DEFAULT NULL,
  is_active INTEGER NOT NULL DEFAULT 1,
  created_at TEXT DEFAULT CURRENT_TIMESTAMP,
  updated_at TEXT DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS properties (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  owner_id INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
  title TEXT NOT NULL,
  property_type TEXT NOT NULL DEFAULT 'PG',
  sharing_type TEXT NOT NULL DEFAULT 'Double',
  gender_preference TEXT NOT NULL DEFAULT 'Unisex',
  description TEXT NOT NULL,
  city TEXT NOT NULL,
  locality TEXT NOT NULL,
  nearby_college TEXT DEFAULT NULL,
  address TEXT NOT NULL,
  latitude REAL NOT NULL DEFAULT 18.5204,
  longitude REAL NOT NULL DEFAULT 73.8567,
  monthly_rent INTEGER NOT NULL,
  security_deposit INTEGER NOT NULL DEFAULT 0,
  food_included INTEGER NOT NULL DEFAULT 0,
  electricity_included INTEGER NOT NULL DEFAULT 0,
  furnished_status TEXT NOT NULL DEFAULT 'Furnished',
  facilities TEXT DEFAULT NULL,
  rules TEXT DEFAULT NULL,
  availability_status TEXT NOT NULL DEFAULT 'Available',
  available_beds INTEGER NOT NULL DEFAULT 1,
  approval_status TEXT NOT NULL DEFAULT 'pending',
  is_active INTEGER NOT NULL DEFAULT 1,
  is_featured INTEGER NOT NULL DEFAULT 0,
  views_count INTEGER NOT NULL DEFAULT 0,
  created_at TEXT DEFAULT CURRENT_TIMESTAMP,
  updated_at TEXT DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS property_images (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  property_id INTEGER NOT NULL REFERENCES properties(id) ON DELETE CASCADE,
  image_path TEXT NOT NULL,
  is_primary INTEGER NOT NULL DEFAULT 0,
  created_at TEXT DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS reviews (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  property_id INTEGER NOT NULL REFERENCES properties(id) ON DELETE CASCADE,
  student_id INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
  cleanliness_rating INTEGER NOT NULL,
  location_rating INTEGER NOT NULL,
  food_rating INTEGER NOT NULL,
  facilities_rating INTEGER NOT NULL,
  owner_rating INTEGER NOT NULL,
  value_rating INTEGER NOT NULL,
  overall_rating REAL NOT NULL,
  comment TEXT NOT NULL,
  is_verified_stay INTEGER NOT NULL DEFAULT 0,
  helpful_count INTEGER NOT NULL DEFAULT 0,
  status TEXT NOT NULL DEFAULT 'active',
  created_at TEXT DEFAULT CURRENT_TIMESTAMP,
  updated_at TEXT DEFAULT CURRENT_TIMESTAMP,
  UNIQUE (property_id, student_id)
);

CREATE TABLE IF NOT EXISTS review_images (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  review_id INTEGER NOT NULL REFERENCES reviews(id) ON DELETE CASCADE,
  image_path TEXT NOT NULL,
  created_at TEXT DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS enquiries (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  property_id INTEGER NOT NULL REFERENCES properties(id) ON DELETE CASCADE,
  student_id INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
  owner_id INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
  message TEXT NOT NULL,
  move_in_date TEXT DEFAULT NULL,
  owner_reply TEXT DEFAULT NULL,
  status TEXT NOT NULL DEFAULT 'pending',
  created_at TEXT DEFAULT CURRENT_TIMESTAMP,
  updated_at TEXT DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS wishlists (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  student_id INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
  property_id INTEGER NOT NULL REFERENCES properties(id) ON DELETE CASCADE,
  created_at TEXT DEFAULT CURRENT_TIMESTAMP,
  UNIQUE (student_id, property_id)
);

CREATE TABLE IF NOT EXISTS reports (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  property_id INTEGER DEFAULT NULL REFERENCES properties(id) ON DELETE CASCADE,
  review_id INTEGER DEFAULT NULL REFERENCES reviews(id) ON DELETE CASCADE,
  reported_by INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
  reason TEXT NOT NULL,
  details TEXT DEFAULT NULL,
  status TEXT NOT NULL DEFAULT 'open',
  created_at TEXT DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS notifications (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  user_id INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
  title TEXT NOT NULL,
  message TEXT NOT NULL,
  link TEXT DEFAULT NULL,
  is_read INTEGER NOT NULL DEFAULT 0,
  created_at TEXT DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS roommate_posts (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  student_id INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
  city TEXT NOT NULL,
  locality TEXT NOT NULL,
  nearby_college TEXT DEFAULT NULL,
  budget_max INTEGER NOT NULL,
  gender_preference TEXT NOT NULL DEFAULT 'Any',
  move_in_month TEXT NOT NULL,
  description TEXT NOT NULL,
  contact_phone TEXT DEFAULT NULL,
  status TEXT NOT NULL DEFAULT 'active',
  created_at TEXT DEFAULT CURRENT_TIMESTAMP
);

INSERT OR IGNORE INTO users (id, name, email, phone, password_hash, role, college_name, city, is_active) VALUES
(1, 'Roomora Admin', 'admin@roomora.in', '9800000001', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin', NULL, 'Pune', 1),
(2, 'Rajesh Deshmukh', 'owner@roomora.in', '9822011223', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'owner', NULL, 'Pune', 1),
(3, 'Snehal Patil', 'snehal.owner@roomora.in', '9823044556', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'owner', NULL, 'Shirpur', 1),
(4, 'Aarav Sharma', 'student@roomora.in', '9765012345', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'student', 'NMIMS Shirpur', 'Shirpur', 1),
(5, 'Priya Kulkarni', 'priya.student@roomora.in', '9765098765', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'student', 'COEP Technological University', 'Pune', 1);

INSERT OR IGNORE INTO properties (
  id, owner_id, title, property_type, sharing_type, gender_preference,
  description, city, locality, nearby_college, address,
  latitude, longitude, monthly_rent, security_deposit,
  food_included, electricity_included, furnished_status,
  facilities, rules, availability_status, available_beds,
  approval_status, is_active, is_featured
) VALUES
(1, 3, 'Scholars Hive Boys & Co-Ed PG near NMIMS', 'PG', 'Double', 'Male',
 'Modern student PG just 600m from NMIMS Shirpur campus gate. Spacious twin-sharing rooms with dedicated study desks, high-speed fiber Wi-Fi, home-style hygienic mess, and 24/7 CCTV security.',
 'Shirpur', 'Mukesh Patel Nagar', 'NMIMS Shirpur', 'Plot 14, Near NMIMS Main Gate, Shirpur, Maharashtra 425405',
 21.3526, 74.8805, 5800, 8000, 1, 1, 'Furnished',
 'Wi-Fi,Food / Mess,CCTV,24/7 Water,Power Backup,Study Table,Housekeeping,Parking',
 'Entry gate closes at 11:00 PM. No smoking or alcohol inside premises. Visitors allowed in common lounge only.',
 'Available', 6, 'approved', 1, 1),
(2, 3, 'Sunbeam Girls Hostel — Tapi Road', 'Hostel', 'Double', 'Female',
 'Safe, bright, and well-ventilated hostel exclusively for female students. Includes warden on premises, nutritious 3-times meals, laundry service, and biometric entry.',
 'Shirpur', 'Tapi Road', 'NMIMS Shirpur', '22 Tapi Campus Avenue, Shirpur, Maharashtra 425405',
 21.3489, 74.8762, 6200, 7500, 1, 1, 'Furnished',
 'Wi-Fi,AC,Attached Bathroom,Laundry,Food / Mess,CCTV,24/7 Water,Power Backup,Housekeeping,Study Table,Washing Machine',
 'Biometric attendance after 10:30 PM. Parents must inform warden for overnight leave.',
 'Limited Seats', 2, 'approved', 1, 1),
(3, 2, 'YellowBrick Student Residences — Hinjewadi Phase 1', 'PG', 'Double', 'Unisex',
 'Premium co-living style student PG in Hinjewadi Phase 1 with separate wings for boys and girls. Close to Symbiosis and IT park shuttle stops.',
 'Pune', 'Hinjewadi Phase 1', 'Symbiosis Institute (SIOM)', 'Lane 3, Wakad-Hinjewadi Link Road, Pune 411057',
 18.5913, 73.7389, 7200, 12000, 1, 0, 'Furnished',
 'Wi-Fi,AC,Attached Bathroom,Laundry,Food / Mess,Parking,CCTV,24/7 Water,Power Backup,Housekeeping,Study Table,Washing Machine',
 '1 month notice before vacating. Quiet hours after 11:00 PM.',
 'Available', 8, 'approved', 1, 1),
(4, 2, 'Shivajinagar Scholar Single Studio Room', 'Private Room', 'Private', 'Unisex',
 'Independent furnished private room ideal for COEP and Fergusson College students who prefer quiet study space with attached bath and balcony.',
 'Pune', 'Shivajinagar', 'COEP Technological University', '45 Ghole Road, Shivajinagar, Pune 411004',
 18.5284, 73.8478, 11500, 20000, 0, 0, 'Furnished',
 'Wi-Fi,Attached Bathroom,Parking,CCTV,24/7 Water,Power Backup,Study Table',
 'No loud music. Keep common staircase clean.',
 'Available', 3, 'approved', 1, 1),
(5, 2, 'Kothrud Budget Triple Sharing Hostel', 'Shared Room', 'Triple', 'Male',
 'Super affordable shared accommodation walking distance from MIT-WPU Kothrud. Clean bunk/single cots, high-speed Wi-Fi, and nearby tiffin centers.',
 'Pune', 'Kothrud', 'MIT-WPU Pune', '18 Paud Road, Near Rambaug Colony, Kothrud, Pune 411038',
 18.5074, 73.8077, 3800, 5000, 0, 1, 'Semi-Furnished',
 'Wi-Fi,Parking,24/7 Water,Study Table,CCTV',
 'Rent due by 5th of every month. Two-wheeler parking included.',
 'Available', 5, 'approved', 1, 0),
(6, 2, 'Vile Parle West Student Flat (2BHK Shared)', 'Flat', 'Double', 'Female',
 'Spacious 2BHK student apartment 500m from NMIMS Mumbai & Mithibai College. Fully equipped kitchen, washing machine, AC bedrooms, and high-speed broadband.',
 'Mumbai', 'Vile Parle West', 'NMIMS Mumbai', 'Flat 302, Gulmohar Cross Road, Vile Parle West, Mumbai 400056',
 19.1031, 72.8367, 16500, 30000, 0, 0, 'Furnished',
 'Wi-Fi,AC,Attached Bathroom,Washing Machine,CCTV,24/7 Water,Power Backup,Housekeeping,Study Table',
 'Society rules apply. Female students only.',
 'Limited Seats', 2, 'approved', 1, 1),
(7, 3, 'College Road Bright PG — Nashik', 'PG', 'Double', 'Male',
 'Well-maintained PG right off College Road, Nashik. Ideal for KTHM and KKWIEER students with easy city bus connectivity and homemade dinner.',
 'Nashik', 'College Road', 'KKWIEER Nashik', '9 Kulkarni Garden, College Road, Nashik 422005',
 20.0063, 73.7634, 5500, 6000, 1, 1, 'Furnished',
 'Wi-Fi,Food / Mess,Parking,CCTV,24/7 Water,Study Table,Housekeeping',
 'No overnight guests without prior permission.',
 'Available', 4, 'approved', 1, 0),
(8, 2, 'Powai Campus Edge Executive Room', 'Private Room', 'Single', 'Unisex',
 'Private air-conditioned single occupancy room near IIT Bombay main gate with workspace, ergonomic chair, and daily housekeeping.',
 'Mumbai', 'Powai', 'IIT Bombay', 'A-12 Lakeview Lane, Adi Shankaracharya Marg, Powai, Mumbai 400076',
 19.1296, 72.9133, 18500, 35000, 0, 0, 'Furnished',
 'Wi-Fi,AC,Attached Bathroom,Laundry,CCTV,24/7 Water,Power Backup,Housekeeping,Study Table,Washing Machine',
 '11 months student agreement preferred.',
 'Available', 2, 'pending', 1, 0);

INSERT OR IGNORE INTO property_images (id, property_id, image_path, is_primary) VALUES
(1, 1, 'uploads/properties/demo-pg-1.svg', 1),
(2, 1, 'uploads/properties/demo-study-1.svg', 0),
(3, 2, 'uploads/properties/demo-hostel-2.svg', 1),
(4, 2, 'uploads/properties/demo-study-1.svg', 0),
(5, 3, 'uploads/properties/demo-pg-3.svg', 1),
(6, 3, 'uploads/properties/demo-study-1.svg', 0),
(7, 4, 'uploads/properties/demo-room-4.svg', 1),
(8, 5, 'uploads/properties/demo-shared-5.svg', 1),
(9, 6, 'uploads/properties/demo-flat-6.svg', 1),
(10, 7, 'uploads/properties/demo-pg-7.svg', 1),
(11, 8, 'uploads/properties/demo-room-4.svg', 1);

INSERT OR IGNORE INTO reviews (
  id, property_id, student_id,
  cleanliness_rating, location_rating, food_rating, facilities_rating, owner_rating, value_rating,
  overall_rating, comment, is_verified_stay, helpful_count, status
) VALUES
(1, 1, 4, 5, 5, 4, 5, 5, 5, 4.83,
 'Stayed here during my second year at NMIMS Shirpur. Walking to campus takes barely 7 minutes. Wi-Fi speed is great for online classes and dinner tastes like home.',
 1, 14, 'active'),
(2, 3, 5, 5, 4, 4, 5, 5, 4, 4.50,
 'Very clean rooms and responsive owner. Bus stop for Hinjewadi and Pune city is right outside the lane. AC and washing machine work smoothly.',
 1, 9, 'active'),
(3, 4, 5, 5, 5, 3, 4, 5, 4, 4.33,
 'Super peaceful single room right near COEP! No mess included so food rating is neutral, plenty of great cafes nearby.',
 1, 6, 'active'),
(4, 2, 4, 5, 5, 5, 5, 4, 5, 4.83,
 'My sister stayed at Sunbeam Hostel for a full academic year. Very secure environment, prompt maintenance, and good mess hygiene.',
 0, 5, 'active');

INSERT OR IGNORE INTO wishlists (id, student_id, property_id) VALUES
(1, 4, 1),
(2, 4, 3),
(3, 5, 4);

INSERT OR IGNORE INTO enquiries (id, property_id, student_id, owner_id, message, move_in_date, owner_reply, status) VALUES
(1, 1, 4, 3, 'Hi, I am joining NMIMS Shirpur this July. Is a double-sharing room with balcony available?', '2026-07-01', 'Yes Aarav! We have 2 balcony double rooms open. You can visit between 10 AM and 6 PM.', 'replied'),
(2, 4, 5, 2, 'Hello, is two-wheeler covered parking available at Shivajinagar Studio?', '2026-08-01', NULL, 'pending');

INSERT OR IGNORE INTO notifications (id, user_id, title, message, link, is_read) VALUES
(1, 4, 'Owner Replied to Your Enquiry', 'Snehal Patil replied regarding Scholars Hive Boys & Co-Ed PG near NMIMS.', 'student-dashboard.php#enquiries', 0),
(2, 3, 'New Property Live', 'Your listing Sunbeam Girls Hostel is live and receiving views.', 'owner-dashboard.php', 1),
(3, 1, '1 Property Pending Verification', 'Powai Campus Edge Executive Room is awaiting your admin approval.', 'admin-dashboard.php', 0);

INSERT OR IGNORE INTO roommate_posts (id, student_id, city, locality, nearby_college, budget_max, gender_preference, move_in_month, description, contact_phone, status) VALUES
(1, 4, 'Shirpur', 'Mukesh Patel Nagar', 'NMIMS Shirpur', 6000, 'Male', 'July 2026',
 'Looking for a neat, studious roommate (B.Tech CS) to share a twin PG room within 1km of NMIMS Shirpur.',
 '9765012345', 'active'),
(2, 5, 'Pune', 'Shivajinagar', 'COEP Technological University', 9000, 'Female', 'August 2026',
 'Looking for 1 female flatmate for a 2BHK near Ghole Road / FC Road. Quiet study-friendly environment.',
 '9765098765', 'active');
