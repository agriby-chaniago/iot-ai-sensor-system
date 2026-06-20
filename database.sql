-- IoT Kandang Murai — Database Setup
-- Run: mysql -u root -proot < database.sql

CREATE DATABASE IF NOT EXISTS iot_kandang_murai
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE iot_kandang_murai;

CREATE TABLE IF NOT EXISTS sensor_data (
    id               INT           AUTO_INCREMENT PRIMARY KEY,
    suhu             FLOAT         NOT NULL,
    kelembapan       FLOAT         NOT NULL,
    kondisi_prediksi VARCHAR(20)   DEFAULT NULL,
    created_at       DATETIME      DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;
