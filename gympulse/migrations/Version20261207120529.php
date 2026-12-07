<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261207120529 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE activities (id INT AUTO_INCREMENT NOT NULL, title VARCHAR(120) NOT NULL, description LONGTEXT DEFAULT NULL, category VARCHAR(60) NOT NULL, duration_min INT NOT NULL, calories_burn INT NOT NULL, max_spots INT NOT NULL, image_name VARCHAR(255) DEFAULT NULL, image_size INT DEFAULT NULL, created_at DATETIME NOT NULL, updated_at DATETIME DEFAULT NULL, trainer_id INT DEFAULT NULL, INDEX IDX_B5F1AFE5FB08EDF6 (trainer_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE bookings (id INT AUTO_INCREMENT NOT NULL, booked_at DATETIME NOT NULL, status VARCHAR(20) NOT NULL, updated_at DATETIME DEFAULT NULL, user_id INT NOT NULL, schedule_id INT NOT NULL, INDEX idx_booking_user_schedule (user_id, schedule_id), INDEX IDX_7A853C35A76ED395 (user_id), INDEX IDX_7A853C35A40BC2D5 (schedule_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE calorie_log (id INT AUTO_INCREMENT NOT NULL, food_name VARCHAR(150) NOT NULL, calories INT NOT NULL, protein_g NUMERIC(6, 2) NOT NULL, carbs_g NUMERIC(6, 2) NOT NULL, fat_g NUMERIC(6, 2) NOT NULL, meal_type VARCHAR(20) NOT NULL, logged_date DATE NOT NULL, created_at DATETIME NOT NULL, updated_at DATETIME DEFAULT NULL, user_id INT NOT NULL, food_id INT DEFAULT NULL, INDEX idx_calorie_user_date (user_id, logged_date), INDEX IDX_C9C627B2A76ED395 (user_id), INDEX IDX_C9C627B2BA8E87C4 (food_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE foods (id INT AUTO_INCREMENT NOT NULL, name VARCHAR(150) NOT NULL, calories INT NOT NULL, protein_g NUMERIC(6, 2) NOT NULL, carbs_g NUMERIC(6, 2) NOT NULL, fat_g NUMERIC(6, 2) NOT NULL, serving_g INT NOT NULL, category VARCHAR(60) NOT NULL, created_at DATETIME NOT NULL, updated_at DATETIME DEFAULT NULL, PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE membership_plans (id INT AUTO_INCREMENT NOT NULL, name VARCHAR(120) NOT NULL, description LONGTEXT DEFAULT NULL, price NUMERIC(10, 2) NOT NULL, duration_days INT NOT NULL, features LONGTEXT DEFAULT NULL, image_name VARCHAR(255) DEFAULT NULL, image_size INT DEFAULT NULL, is_active TINYINT NOT NULL, created_at DATETIME NOT NULL, updated_at DATETIME DEFAULT NULL, PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE schedules (id INT AUTO_INCREMENT NOT NULL, day_of_week VARCHAR(20) NOT NULL, start_time TIME NOT NULL, end_time TIME NOT NULL, room VARCHAR(60) NOT NULL, created_at DATETIME NOT NULL, updated_at DATETIME DEFAULT NULL, activity_id INT NOT NULL, UNIQUE INDEX unique_schedule_slot (activity_id, day_of_week, start_time), INDEX IDX_313BDC8E81C06096 (activity_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE subscriptions (id INT AUTO_INCREMENT NOT NULL, start_date DATE NOT NULL, end_date DATE NOT NULL, total_price NUMERIC(10, 2) NOT NULL, status VARCHAR(20) NOT NULL, created_at DATETIME NOT NULL, updated_at DATETIME DEFAULT NULL, user_id INT NOT NULL, membership_plan_id INT NOT NULL, INDEX idx_subscription_user (user_id), INDEX IDX_4778A01613494CA (membership_plan_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE trainers (id INT AUTO_INCREMENT NOT NULL, full_name VARCHAR(100) NOT NULL, specialty VARCHAR(100) NOT NULL, bio LONGTEXT DEFAULT NULL, experience_years INT NOT NULL, photo_name VARCHAR(255) DEFAULT NULL, photo_size INT DEFAULT NULL, created_at DATETIME NOT NULL, updated_at DATETIME DEFAULT NULL, PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE users (id INT AUTO_INCREMENT NOT NULL, email VARCHAR(180) NOT NULL, roles JSON NOT NULL, password VARCHAR(255) NOT NULL, name VARCHAR(100) NOT NULL, avatar_name VARCHAR(255) DEFAULT NULL, avatar_size INT DEFAULT NULL, created_at DATETIME NOT NULL, updated_at DATETIME DEFAULT NULL, UNIQUE INDEX unique_email (email), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('ALTER TABLE activities ADD CONSTRAINT FK_B5F1AFE5FB08EDF6 FOREIGN KEY (trainer_id) REFERENCES trainers (id) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE bookings ADD CONSTRAINT FK_7A853C35A76ED395 FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE bookings ADD CONSTRAINT FK_7A853C35A40BC2D5 FOREIGN KEY (schedule_id) REFERENCES schedules (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE calorie_log ADD CONSTRAINT FK_C9C627B2A76ED395 FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE calorie_log ADD CONSTRAINT FK_C9C627B2BA8E87C4 FOREIGN KEY (food_id) REFERENCES foods (id) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE schedules ADD CONSTRAINT FK_313BDC8E81C06096 FOREIGN KEY (activity_id) REFERENCES activities (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE subscriptions ADD CONSTRAINT FK_4778A01A76ED395 FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE subscriptions ADD CONSTRAINT FK_4778A01613494CA FOREIGN KEY (membership_plan_id) REFERENCES membership_plans (id) ON DELETE CASCADE');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE activities DROP FOREIGN KEY FK_B5F1AFE5FB08EDF6');
        $this->addSql('ALTER TABLE bookings DROP FOREIGN KEY FK_7A853C35A76ED395');
        $this->addSql('ALTER TABLE bookings DROP FOREIGN KEY FK_7A853C35A40BC2D5');
        $this->addSql('ALTER TABLE calorie_log DROP FOREIGN KEY FK_C9C627B2A76ED395');
        $this->addSql('ALTER TABLE calorie_log DROP FOREIGN KEY FK_C9C627B2BA8E87C4');
        $this->addSql('ALTER TABLE schedules DROP FOREIGN KEY FK_313BDC8E81C06096');
        $this->addSql('ALTER TABLE subscriptions DROP FOREIGN KEY FK_4778A01A76ED395');
        $this->addSql('ALTER TABLE subscriptions DROP FOREIGN KEY FK_4778A01613494CA');
        $this->addSql('DROP TABLE activities');
        $this->addSql('DROP TABLE bookings');
        $this->addSql('DROP TABLE calorie_log');
        $this->addSql('DROP TABLE foods');
        $this->addSql('DROP TABLE membership_plans');
        $this->addSql('DROP TABLE schedules');
        $this->addSql('DROP TABLE subscriptions');
        $this->addSql('DROP TABLE trainers');
        $this->addSql('DROP TABLE users');
    }
}
