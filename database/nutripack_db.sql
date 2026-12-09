USE nutripack_db;

-- 1. Pengguna & Persetujuan UU PDP
CREATE TABLE IF NOT EXISTS users (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(120) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('customer', 'corporate_admin', 'courier', 'admin') DEFAULT 'customer',
    uu_pdp_agreed BOOLEAN NOT NULL DEFAULT FALSE,
    uu_pdp_agreed_at DATETIME NULL,
    delivery_address TEXT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- 2. Profil Metabolik (BMR & TDEE), Kondisi Kesehatan & Alergi
CREATE TABLE IF NOT EXISTS nutrition_profiles (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id BIGINT UNSIGNED NOT NULL UNIQUE,
    gender ENUM('male', 'female') NOT NULL,
    age TINYINT UNSIGNED NOT NULL,
    weight_kg DECIMAL(5,2) NOT NULL,
    height_cm DECIMAL(5,2) NOT NULL,
    activity_factor DECIMAL(4,3) NOT NULL DEFAULT 1.375,
    goal ENUM('deficit', 'maintain', 'surplus') NOT NULL DEFAULT 'maintain',
    bmr_kcal INT UNSIGNED NOT NULL,
    tdee_kcal INT UNSIGNED NOT NULL,
    target_kcal INT UNSIGNED NOT NULL,
    health_conditions JSON NULL,
    allergies JSON NULL,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_nutrition_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- 3. Master Paket (Ditampilkan di Company Profile & Dipilih di Aplikasi Mobile)
CREATE TABLE IF NOT EXISTS packages (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    code VARCHAR(40) NOT NULL UNIQUE,
    name VARCHAR(100) NOT NULL,
    segment ENUM('B2C', 'B2B') DEFAULT 'B2C',
    duration_days INT UNSIGNED NOT NULL,
    meals_per_day TINYINT UNSIGNED NOT NULL DEFAULT 2,
    price_idr BIGINT UNSIGNED NOT NULL,
    description TEXT NOT NULL,
    is_active BOOLEAN DEFAULT TRUE
);

-- 4. Langganan Aktif Pengguna
CREATE TABLE IF NOT EXISTS subscriptions (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id BIGINT UNSIGNED NOT NULL,
    package_id BIGINT UNSIGNED NOT NULL,
    start_date DATE NOT NULL,
    end_date DATE NOT NULL,
    delivery_slot VARCHAR(50) DEFAULT '11:30 - 13:00',
    status ENUM('active', 'paused', 'completed', 'cancelled') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_sub_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_sub_package FOREIGN KEY (package_id) REFERENCES packages(id)
);

-- 5. Katalog Menu & Kandungan Gizi
CREATE TABLE IF NOT EXISTS menu_items (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(150) NOT NULL,
    meal_type ENUM('breakfast', 'lunch', 'dinner', 'snack') NOT NULL,
    base_calories INT UNSIGNED NOT NULL,
    protein_g DECIMAL(5,1) NOT NULL,
    carbs_g DECIMAL(5,1) NOT NULL,
    fat_g DECIMAL(5,1) NOT NULL,
    allergens JSON NULL,
    health_tags JSON NULL,
    image_path VARCHAR(255) NULL,
    is_available BOOLEAN DEFAULT TRUE
);

-- 6. Penyesuaian Komposisi Makanan Harian Pengguna
CREATE TABLE IF NOT EXISTS meal_compositions (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    subscription_id BIGINT UNSIGNED NOT NULL,
    menu_item_id BIGINT UNSIGNED NOT NULL,
    meal_date DATE NOT NULL,
    meal_type ENUM('breakfast', 'lunch', 'dinner', 'snack') NOT NULL,
    portion_multiplier DECIMAL(3,2) NOT NULL DEFAULT 1.00,
    carbs_ratio TINYINT UNSIGNED NOT NULL DEFAULT 45,
    protein_ratio TINYINT UNSIGNED NOT NULL DEFAULT 30,
    fat_ratio TINYINT UNSIGNED NOT NULL DEFAULT 25,
    adjusted_calories INT UNSIGNED NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_comp_sub FOREIGN KEY (subscription_id) REFERENCES subscriptions(id) ON DELETE CASCADE,
    CONSTRAINT fk_comp_menu FOREIGN KEY (menu_item_id) REFERENCES menu_items(id)
);

-- 7. Pengajuan Katering Korporat (B2B)
CREATE TABLE IF NOT EXISTS b2b_inquiries (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    company_name VARCHAR(150) NOT NULL,
    pic_name VARCHAR(120) NOT NULL,
    contact_email VARCHAR(150) NOT NULL,
    contact_phone VARCHAR(30) NOT NULL,
    estimated_portions INT UNSIGNED NOT NULL,
    notes TEXT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- SEEDER DATA AWAL: PAKET LANGGANAN
INSERT IGNORE INTO packages (code, name, segment, duration_days, meals_per_day, price_idr, description) VALUES
('DAILY_FIT', 'Paket Harian NutriFit', 'B2C', 1, 2, 75000, 'Cocok untuk uji coba makan siang dan malam terukur sesuai target kalori harian.'),
('WEEKLY_PRO', 'Paket Mingguan NutriPro', 'B2C', 7, 2, 490000, 'Langganan 7 hari dengan kustomisasi komposisi makro dan penyaringan alergen otomatis.'),
('MONTHLY_CARE', 'Paket Bulanan Clinical & Wellness', 'B2C', 30, 3, 2550000, 'Program 30 hari penuh (sarapan, makan siang, makan malam) dengan pemantauan target TDEE.'),
('B2B_CORP', 'Kontrak Katering Kantor & Pabrik', 'B2B', 30, 1, 38000, 'Harga per porsi berbasis kontrak volume harian dengan jadwal pengiriman batch terjadwal.');

-- SEEDER DATA AWAL: MENU MAKANAN & ADD-ON
INSERT IGNORE INTO menu_items (id, name, meal_type, base_calories, protein_g, carbs_g, fat_g, allergens, health_tags, image_path) VALUES
(1, 'NutriLite — Grilled Chicken & Red Rice (Low Calorie)', 'lunch', 350, 48.0, 35.0, 8.0, JSON_ARRAY(), JSON_ARRAY('high_protein', 'low_calorie', 'diabetes', 'hipertensi', 'kolesterol'), 'assets/menu4.jpeg'),
(2, 'NutriCare — Steamed Salmon & Mashed Potato (Special Diet)', 'dinner', 490, 39.0, 42.0, 16.0, JSON_ARRAY('seafood', 'dairy'), JSON_ARRAY('omega_3', 'diabetes', 'hipertensi', 'kolesterol'), 'assets/menu8.jpeg'),
(3, 'NutriVegan — Tofu Tempeh & Red Rice (Plant-Based)', 'lunch', 480, 18.0, 33.0, 15.0, JSON_ARRAY('soy'), JSON_ARRAY('plant_based', 'vegetarian', 'vegan', 'kolesterol', 'diabetes'), 'assets/menu1.jpeg'),
(4, 'Oatmeal Chia Greek Yogurt Berry Cup', 'breakfast', 360, 18.0, 44.0, 11.0, JSON_ARRAY('dairy'), JSON_ARRAY('low_glycemic', 'gut_friendly', 'vegetarian'), 'assets/menu6.jpeg'),
(5, 'NutriMax — High Protein Chicken, Steak & Quinoa', 'dinner', 620, 52.0, 48.0, 20.0, JSON_ARRAY('egg'), JSON_ARRAY('high_protein', 'bulking', 'cutting'), 'assets/menu5.jpeg'),
(6, 'Scrambled Egg Whites, Spinach & Sourdough', 'breakfast', 340, 25.0, 36.0, 9.5, JSON_ARRAY('egg', 'gluten'), JSON_ARRAY('lean_protein', 'diabetes'), 'assets/menu6.jpeg'),
(7, 'NutriDetox — Cold-Pressed Green Juice (Add-On)', 'snack', 110, 2.0, 24.0, 0.5, JSON_ARRAY(), JSON_ARRAY('addon', 'low_calorie', 'diabetes', 'hipertensi', 'kolesterol', 'vegetarian', 'vegan'), 'assets/menu2.jpeg'),
(8, 'NutriSnack — Low Sugar Protein Bar (Add-On)', 'snack', 190, 18.0, 16.0, 6.0, JSON_ARRAY('peanut', 'dairy'), JSON_ARRAY('addon', 'high_protein', 'low_sugar', 'vegetarian'), 'assets/menu3.jpeg');