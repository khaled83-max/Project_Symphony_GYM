-- ============================================================
--  GymPulse Database Schema
-- ============================================================

CREATE DATABASE IF NOT EXISTS gympulse CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE gympulse;

-- ------------------------------------------------------------
-- Users
-- ------------------------------------------------------------
CREATE TABLE users (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    name        VARCHAR(100) NOT NULL,
    email       VARCHAR(150) NOT NULL UNIQUE,
    password    VARCHAR(255) NOT NULL,
    role        ENUM('user','admin') DEFAULT 'user',
    avatar      VARCHAR(255) DEFAULT NULL,
    created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Default admin (password: Admin@123)
INSERT INTO users (name, email, password, role) VALUES
('Admin','admin@gympulse.com','$2y$10$abcdefghijklmnopqrstuuVQZ1QZ1QZ1QZ1QZ1QZ1QZ1QZ1QZ1Qa','admin');

-- ------------------------------------------------------------
-- Activities / Classes
-- ------------------------------------------------------------
CREATE TABLE activities (
    id           INT AUTO_INCREMENT PRIMARY KEY,
    title        VARCHAR(120) NOT NULL,
    description  TEXT,
    category     VARCHAR(60),          -- e.g. Cardio, Strength, Yoga
    duration_min INT DEFAULT 60,
    calories_burn INT DEFAULT 0,
    max_spots    INT DEFAULT 20,
    trainer      VARCHAR(100),
    image        VARCHAR(255) DEFAULT NULL,
    created_at   TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

INSERT INTO activities (title, description, category, duration_min, calories_burn, max_spots, trainer) VALUES
('Power Cycling','High-intensity indoor cycling to torch calories fast.','Cardio',45,550,18,'Lina Moretti'),
('Olympic Lifting','Master the snatch and clean & jerk with expert coaching.','Strength',60,400,10,'Marcus Steele'),
('Sunrise Yoga','Gentle flow to start your day with clarity and calm.','Yoga',50,220,25,'Aria Sunfield'),
('HIIT Blitz','Full-body high-intensity interval training, no rest for the wicked.','Cardio',30,480,20,'Jake Torres'),
('Pilates Core','Deep core activation through precise Pilates movements.','Pilates',55,280,16,'Sara Kim'),
('Boxing Fundamentals','Learn jabs, crosses, and footwork in this beginner-friendly class.','Combat',60,500,12,'Dante Cruz');

-- ------------------------------------------------------------
-- Schedules
-- ------------------------------------------------------------
CREATE TABLE schedules (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    activity_id INT NOT NULL,
    day_of_week ENUM('Monday','Tuesday','Wednesday','Thursday','Friday','Saturday','Sunday'),
    start_time  TIME,
    end_time    TIME,
    room        VARCHAR(60) DEFAULT 'Main Floor',
    FOREIGN KEY (activity_id) REFERENCES activities(id) ON DELETE CASCADE
);

INSERT INTO schedules (activity_id, day_of_week, start_time, end_time, room) VALUES
(1,'Monday','07:00','07:45','Studio A'),
(1,'Wednesday','18:30','19:15','Studio A'),
(2,'Tuesday','09:00','10:00','Weight Room'),
(2,'Thursday','17:00','18:00','Weight Room'),
(3,'Monday','06:30','07:20','Studio B'),
(3,'Friday','08:00','08:50','Studio B'),
(4,'Tuesday','12:00','12:30','Main Floor'),
(4,'Thursday','12:00','12:30','Main Floor'),
(4,'Saturday','10:00','10:30','Main Floor'),
(5,'Wednesday','09:30','10:25','Studio B'),
(5,'Friday','17:00','17:55','Studio B'),
(6,'Monday','19:00','20:00','Combat Zone'),
(6,'Wednesday','19:00','20:00','Combat Zone'),
(6,'Saturday','11:00','12:00','Combat Zone');

-- ------------------------------------------------------------
-- Bookings
-- ------------------------------------------------------------
CREATE TABLE bookings (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    user_id     INT NOT NULL,
    schedule_id INT NOT NULL,
    booked_at   TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    status      ENUM('confirmed','cancelled') DEFAULT 'confirmed',
    UNIQUE KEY unique_booking (user_id, schedule_id),
    FOREIGN KEY (user_id)     REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (schedule_id) REFERENCES schedules(id) ON DELETE CASCADE
);

-- ------------------------------------------------------------
-- Calorie / Nutrition Entries (user food log)
-- ------------------------------------------------------------
CREATE TABLE calorie_log (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    user_id     INT NOT NULL,
    food_name   VARCHAR(150) NOT NULL,
    calories    INT NOT NULL,
    protein_g   DECIMAL(6,2) DEFAULT 0,
    carbs_g     DECIMAL(6,2) DEFAULT 0,
    fat_g       DECIMAL(6,2) DEFAULT 0,
    meal_type   ENUM('breakfast','lunch','dinner','snack') DEFAULT 'snack',
    logged_date DATE DEFAULT (CURRENT_DATE),
    created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- ------------------------------------------------------------
-- Food Database (admin managed)
-- ------------------------------------------------------------
CREATE TABLE foods (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    name        VARCHAR(150) NOT NULL,
    calories    INT NOT NULL,
    protein_g   DECIMAL(6,2) DEFAULT 0,
    carbs_g     DECIMAL(6,2) DEFAULT 0,
    fat_g       DECIMAL(6,2) DEFAULT 0,
    serving_g   INT DEFAULT 100,
    category    VARCHAR(60)
);

INSERT INTO foods (name, calories, protein_g, carbs_g, fat_g, serving_g, category) VALUES
('Chicken Breast (grilled)',165,31,0,3.6,100,'Protein'),
('Brown Rice',216,5,45,1.8,100,'Carbs'),
('Whole Egg',155,13,1.1,11,100,'Protein'),
('Banana',89,1.1,23,0.3,100,'Fruit'),
('Oats (dry)',389,17,66,7,100,'Carbs'),
('Salmon (baked)',208,20,0,13,100,'Protein'),
('Avocado',160,2,9,15,100,'Fats'),
('Greek Yogurt (plain)',59,10,3.6,0.4,100,'Dairy'),
('Almonds',579,21,22,50,100,'Nuts'),
('Broccoli',34,2.8,7,0.4,100,'Vegetables'),
('Sweet Potato',86,1.6,20,0.1,100,'Carbs'),
('Olive Oil',884,0,0,100,14,'Fats'),
('Whey Protein Shake',400,80,10,5,100,'Supplements'),
('White Bread',265,9,49,3.2,100,'Carbs'),
('Cheddar Cheese',403,25,1.3,33,100,'Dairy');
