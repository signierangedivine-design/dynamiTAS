-- 1. CRÉATION DE LA BASE DE DONNÉES AVEC SON NOM UNIFIÉ
CREATE DATABASE IF NOT EXISTS todolist_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

-- 2. SÉLECTION ET ACTIVATION DE LA BASE DE DONNÉES
USE todolist_db;

-- 3. CRÉATION DE LA TABLE DES UTILISATEURS (Membres de l'équipe)
CREATE TABLE IF NOT EXISTS utilisateurs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nom VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    mot_de_passe VARCHAR(255) DEFAULT NULL,
    role VARCHAR(50) DEFAULT 'Membre',
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- 4. CRÉATION DE LA TABLE DES TÂCHES (Avec gestion des Priorités)
CREATE TABLE IF NOT EXISTS taches (
    id INT AUTO_INCREMENT PRIMARY KEY,
    titre VARCHAR(200) NOT NULL,
    projet VARCHAR(100) DEFAULT NULL,
    date_echeance DATE NOT NULL,
    priorite VARCHAR(50) DEFAULT 'Normale', -- Peut être 'Faible', 'Normale', 'Urgente'
    statut VARCHAR(50) DEFAULT 'pending',   -- Peut être 'pending', 'progress', 'completed'
    utilisateur_id INT DEFAULT NULL,         -- L'utilisateur assigné à la tâche (Chef de tâche)
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- 5. CRÉATION DE LA TABLE DES ÉTAPES (Sous-tâches pour l'évolution d'une tâche)
CREATE TABLE IF NOT EXISTS etapes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    tache_id INT NOT NULL,                  -- Liaison avec la tâche principale
    libelle VARCHAR(255) NOT NULL,          -- Nom ou description de la sous-étape
    est_terminee TINYINT(1) DEFAULT 0,       -- 0 = En cours, 1 = Terminée/Cochée
    FOREIGN KEY (tache_id) REFERENCES taches(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- 6. INSERTION DE DONNÉES DE TEST (Pour tester l'assignation immédiatement)
INSERT INTO utilisateurs (nom, email, role) VALUES 
('SIGNIER Ange Divine', 'ange.divine@example.com', 'Chef de projet'),
('MAMBOU Alliance Ingrid', 'alliance.ingrid@example.com', 'Développeur Front-end'),
('Utilisateur Test', 'test@example.com', 'Membre');
