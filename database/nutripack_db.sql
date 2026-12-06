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

-- SEEDER DATA AWAL: MENU MAKANAN
INSERT IGNORE INTO menu_items (id, name, meal_type, base_calories, protein_g, carbs_g, fat_g, allergens, health_tags) VALUES
(1, 'Grilled Chicken Herb & Quinoa Bowl', 'lunch', 540, 42.0, 52.0, 16.5, JSON_ARRAY(), JSON_ARRAY('high_protein', 'low_gi', 'heart_healthy')),
(2, 'Steamed Salmon, Brown Rice & Asparagus', 'dinner', 590, 39.0, 48.0, 24.0, JSON_ARRAY('seafood'), JSON_ARRAY('omega_3', 'diabetes_friendly')),
(3, 'Tofu Tempeh Stir-Fry & Red Rice', 'lunch', 480, 24.5, 56.0, 15.0, JSON_ARRAY('soy'), JSON_ARRAY('plant_based', 'high_fiber')),
(4, 'Oatmeal Chia Greek Yogurt Berry Cup', 'breakfast', 360, 18.0, 44.0, 11.0, JSON_ARRAY('dairy'), JSON_ARRAY('low_glycemic', 'gut_friendly')),
(5, 'Peanut Satay Chicken & Cauliflower Rice', 'dinner', 520, 38.0, 28.0, 26.0, JSON_ARRAY('peanut'), JSON_ARRAY('low_carb', 'high_protein')),
(6, 'Scrambled Egg Whites, Spinach & Sourdough', 'breakfast', 340, 25.0, 36.0, 9.5, JSON_ARRAY('egg', 'gluten'), JSON_ARRAY('lean_protein'));