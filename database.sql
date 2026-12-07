-- E-Stock Pro : script de la base de données
-- Auteure : KADIRI Sanae
-- À exécuter dans phpMyAdmin (onglet SQL), une seule fois.

CREATE DATABASE IF NOT EXISTS gestion_stock_db
    CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE gestion_stock_db;

-- 1. Table des catégories
CREATE TABLE IF NOT EXISTS categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    libelle VARCHAR(50) NOT NULL UNIQUE
);

-- 2. Table des produits
CREATE TABLE IF NOT EXISTS produits (
    id INT AUTO_INCREMENT PRIMARY KEY,
    libelle VARCHAR(100) NOT NULL,
    prix DECIMAL(10,2) NOT NULL,
    quantite INT NOT NULL DEFAULT 0,
    seuil_alerte INT NOT NULL DEFAULT 5,
    categorie_id INT,
    date_ajout DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (categorie_id) REFERENCES categories(id) ON DELETE SET NULL
);

-- 3. Table des utilisateurs
CREATE TABLE IF NOT EXISTS utilisateurs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nom VARCHAR(50) NOT NULL,
    prenom VARCHAR(50) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    mot_de_passe VARCHAR(255) NOT NULL,
    role ENUM('ADMIN', 'GESTIONNAIRE') DEFAULT 'GESTIONNAIRE'
);

-- Jeu de données initial (INSERT IGNORE : pas d'erreur si on relance le script)
INSERT IGNORE INTO categories (libelle)
VALUES ('Informatique'), ('Périphériques'), ('Bureautique');

-- Comptes de test (mot de passe de chacun : password)
INSERT IGNORE INTO utilisateurs (nom, prenom, email, mot_de_passe, role) VALUES
('Kadiri', 'Sanae', 'admin@estock.ma',
 '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'ADMIN'),
('Bennani', 'Youssef', 'stock@estock.ma',
 '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'GESTIONNAIRE');

-- Produits de démonstration (3 produits sont en alerte)
INSERT INTO produits (libelle, prix, quantite, seuil_alerte, categorie_id) VALUES
('Ordinateur portable 15 pouces', 6500.00, 12,  5, 1),
('Disque SSD 512 Go',              650.00,  4,  5, 1),
('Routeur Wi-Fi 6',                480.00,  9,  4, 1),
('Souris sans fil',                120.00, 35, 10, 2),
('Clavier mécanique',              450.00,  5,  5, 2),
('Écran 24 pouces',               1300.00,  7,  3, 2),
('Ramette papier A4',               45.00, 120, 30, 3),
('Agrafeuse',                       35.00,  0,  5, 3);