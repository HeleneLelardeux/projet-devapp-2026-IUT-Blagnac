-- phpMyAdmin SQL Dump
-- version 5.2.1deb1+deb12u1
-- https://www.phpmyadmin.net/
--
-- Hôte : localhost:3306
-- Généré le : dim. 11 jan. 2026 à 16:21
-- Version du serveur : 8.4.5
-- Version de PHP : 8.2.28

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Base de données : `R2025MYSAE3011`
--

DELIMITER $$
--
-- Procédures
--
CREATE DEFINER=`R2025MYSAE3011`@`%` PROCEDURE `AttribuerPointsFidelite` (IN `p_idClient` INT, IN `p_idCommande` INT)   BEGIN
    DECLARE v_montantTotal DECIMAL(10,2);
    DECLARE v_nouveauxPoints INT;
    DECLARE v_pointsAvant INT;
    DECLARE v_pointsApres INT;
    DECLARE v_nomClient VARCHAR(50);
    DECLARE v_prenomClient VARCHAR(50);
    DECLARE v_idClientCommande INT;
    
    -- Récupérer les informations de la commande
    SELECT montantTotal, idClient
    INTO v_montantTotal, v_idClientCommande
    FROM COMMANDE
    WHERE idCommande = p_idCommande;
    
    -- Vérifier que la commande existe
    IF v_montantTotal IS NULL THEN
        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'Commande introuvable';
    END IF;
    
    -- Vérifier que le client correspond bien à la commande
    IF v_idClientCommande <> p_idClient THEN
        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'Le client ne correspond pas à cette commande';
    END IF;
    
    -- Récupérer les points actuels et infos du client
    SELECT pointsFideliteClient, NomClient, PrenomClient
    INTO v_pointsAvant, v_nomClient, v_prenomClient
    FROM CLIENT
    WHERE idClient = p_idClient;
    
    -- Calculer les nouveaux points (1 point = 10€)
    SET v_nouveauxPoints = FLOOR(v_montantTotal / 10);
    
    -- Mettre à jour les points du client
    UPDATE CLIENT
    SET pointsFideliteClient = pointsFideliteClient + v_nouveauxPoints
    WHERE idClient = p_idClient;
    
    -- Récupérer le total après mise à jour
    SELECT pointsFideliteClient INTO v_pointsApres
    FROM CLIENT
    WHERE idClient = p_idClient;
    
    -- Afficher le résultat
    SELECT 
        p_idClient AS 'ID Client',
        CONCAT(v_prenomClient, ' ', v_nomClient) AS 'Nom Complet',
        p_idCommande AS 'ID Commande',
        v_montantTotal AS 'Montant Total (€)',
        v_nouveauxPoints AS 'Points Gagnés',
        v_pointsAvant AS 'Points Avant',
        v_pointsApres AS 'Points Après',
        CONCAT('+', v_nouveauxPoints, ' points attribués avec succès !') AS 'Message';
END$$

CREATE DEFINER=`R2025MYSAE3011`@`%` PROCEDURE `ReapproStockAuto` ()   BEGIN
    DECLARE v_count INT DEFAULT 0;
    
    -- Compter les produits à réapprovisionner
    SELECT COUNT(*) INTO v_count
    FROM PRODUIT
    WHERE stockProduit <= 10;
    
    -- Si des produits sont en rupture
    IF v_count > 0 THEN
        
        -- Réapprovisionner (+50 unités pour chaque produit)
        UPDATE PRODUIT
        SET stockProduit = stockProduit + 50
        WHERE stockProduit <= 10;
        
        -- Message de confirmation
        SELECT CONCAT(v_count, ' produit(s) réapprovisionné(s) avec succès (+50 unités chacun)') AS resultat;
        
        -- Recalcul : afficher uniquement les produits réapprovisionnés
        SELECT idProduit, libelleProduit, stockProduit AS nouveau_stock
        FROM PRODUIT
        WHERE stockProduit BETWEEN 11 AND 60
        ORDER BY stockProduit;
        
    ELSE
        SELECT 'Aucun produit à réapprovisionner (tous les stocks > 10)' AS resultat;
    END IF;
END$$

CREATE DEFINER=`R2025MYSAE3011`@`%` PROCEDURE `UpdateNoteMoyenne` (IN `p_idProduit` INT)   BEGIN
    UPDATE PRODUIT
    SET noteMoyenne = (
        SELECT COALESCE(AVG(note), 0) 
        FROM AVIS 
        WHERE idProduit = p_idProduit
    )
    WHERE idProduit = p_idProduit;
END$$

DELIMITER ;

-- --------------------------------------------------------

--
-- Structure de la table `ADRESSE_LIVRAISON`
--

CREATE TABLE `ADRESSE_LIVRAISON` (
  `idAdresse` int NOT NULL,
  `voie` varchar(200) NOT NULL,
  `ville` varchar(100) NOT NULL,
  `codePostal` varchar(25) NOT NULL,
  `complement` varchar(200) DEFAULT NULL,
  `nomDestinataire` varchar(100) NOT NULL,
  `telephoneContact` varchar(20) DEFAULT NULL,
  `emailContact` varchar(100) DEFAULT NULL,
  `pointRelais` varchar(100) DEFAULT NULL,
  `idClient` int DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Déchargement des données de la table `ADRESSE_LIVRAISON`
--

INSERT INTO `ADRESSE_LIVRAISON` (`idAdresse`, `voie`, `ville`, `codePostal`, `complement`, `nomDestinataire`, `telephoneContact`, `emailContact`, `pointRelais`, `idClient`) VALUES
(2, '8 Avenue Victor Hugo', 'Paris', '75116', 'Appt 3', 'Sophie Martin', '0623456789', NULL, 'Relais Colis - Champs', 2),
(3, '22 Rue de la République', 'Lyon', '69001', NULL, 'Claire Petit', '0645678901', NULL, NULL, 4),
(4, '3 Rue de la Liberté', 'Marseille', '13001', NULL, 'Pierre Durand', '0656789012', NULL, 'Point Relais - Marseille', 5),
(5, '7 Rue Lafayette', 'Lyon', '69002', NULL, 'Emma Lefevre', '0667890123', NULL, NULL, 6),
(6, '18 Rue Nationale', 'Lille', '59000', NULL, 'Antoine Moreau', '0678901234', NULL, 'La Poste - Lille', 8),
(7, '10 Avenue de la République', 'Toulouse', '31000', NULL, 'Julien Michel', '0690123456', NULL, NULL, 9),
(8, '14 Rue Victor Hugo', 'Strasbourg', '67000', 'Étage 3', 'Laura Thomas', '0689012345', NULL, 'Relais 24/24 - Strasbourg', 10),
(9, '11 Boulevard Voltaire', 'Paris', '75011', NULL, 'Alexandre Robert', '0690123456', NULL, NULL, 11),
(10, '6 Rue de Lille', 'Lille', '59000', 'Bureau 15', 'Camille Richard', '0623456781', NULL, 'Point Relais - Lille', 12),
(11, '9 Avenue Jean Jaurès', 'Paris', '75019', 'Apt 2B', 'Hugo Petit', '0634567892', NULL, NULL, 13),
(12, '4 Rue des Fleurs', 'Marseille', '13002', NULL, 'Manon Durand', '0645678903', NULL, 'La Poste - Marseille Centre', 14),
(13, '2 Rue Carnot', 'Lyon', '69003', 'Apt 7C', 'Thomas Lemoine', '0656789014', NULL, NULL, 16),
(14, '13 Rue de la Paix', 'Paris', '75002', 'Studio', 'Chloé Faure', '0667890125', NULL, 'Relais Colis - Paix', 17),
(15, '17 Boulevard de la République', 'Marseille', '13003', 'Apt 11', 'David Mercier', '0678901236', NULL, NULL, 18),
(16, '19 Rue des Lilas', 'Nantes', '44000', NULL, 'Marie Garnier', '0689012347', NULL, 'Point Relais - Nantes', 19),
(17, '20 Avenue du Général Leclerc', 'Paris', '75014', 'Apt 4A', 'Nicolas Chevalier', '0690123458', NULL, NULL, 20),
(18, '16 Rue de l\'Église', 'Lyon', '69004', 'Apt 6B', 'Sarah François', '0601234569', NULL, 'La Poste - Lyon', 21),
(20, '8 Avenue Victor Hugo', 'Paris', '75116', 'Apt 3', 'Sophie Martin', '0623456789', NULL, 'Relais Colis - Champs', 2),
(21, '22 Rue de la République', 'Lyon', '69001', 'Apt 9', 'Claire Petit', '0645678901', NULL, NULL, 4),
(22, '3 Rue de la Liberté', 'Marseille', '13001', NULL, 'Pierre Durand', '0656789012', NULL, 'Point Relais - Marseille', 5),
(23, '7 Rue Lafayette', 'Lyon', '69002', 'Apt 8', 'Emma Lefevre', '0667890123', NULL, NULL, 6),
(24, '5 Rue de la Gare', 'Nantes', '44000', 'Bureau 7', 'Julie Simon', '0689012345', NULL, 'La Poste - Nantes', 8),
(25, '10 Avenue de la République', 'Toulouse', '31000', NULL, 'Julien Michel', '0690123456', NULL, NULL, 9),
(26, '14 Rue Victor Hugo', 'Strasbourg', '67000', 'Apt 5', 'Laura Thomas', '0601234567', NULL, 'Relais 24/24 - Strasbourg', 10),
(27, '11 Boulevard Voltaire', 'Paris', '75011', 'Apt 12', 'Alexandre Robert', '0612345670', NULL, NULL, 11),
(28, '6 Rue de Lille', 'Lille', '59000', NULL, 'Camille Richard', '0623456781', NULL, 'Point Relais - Lille', 12),
(29, '9 Avenue Jean Jaurès', 'Paris', '75019', 'Apt 1A', 'Hugo Petit', '0634567892', NULL, NULL, 13),
(30, '4 Rue des Fleurs', 'Marseille', '13002', 'Apt 6', 'Manon Durand', '0645678903', NULL, 'La Poste - Marseille', 14),
(31, '30 Avenue des Champs-Élysées', 'Paris', '75008', 'Suite 100', 'Paul Lefevre', '0612345672', NULL, NULL, 16),
(32, '17 Boulevard de la République', 'Marseille', '13003', NULL, 'David Mercier', '0678901236', NULL, 'Relais Colis - République', 17),
(33, '19 Rue des Lilas', 'Nantes', '44000', 'Apt 3B', 'Marie Garnier', '0689012347', NULL, NULL, 18),
(34, '20 Avenue du Général Leclerc', 'Paris', '75014', 'Apt 9', 'Nicolas Chevalier', '0690123458', NULL, 'Point Relais - Leclerc', 19),
(35, '16 Rue de l\'Église', 'Lyon', '69004', NULL, 'Sarah François', '0601234569', NULL, NULL, 20),
(36, '12 Rue des Champs', 'Toulouse', '31000', 'Apt 2', 'Maxime Blanc', '0612345671', NULL, 'La Poste - Toulouse', 21),
(38, '8 Avenue Victor Hugo', 'Paris', '75116', NULL, 'Sophie Martin', '0623456789', NULL, 'Relais 24/24 - Victor Hugo', 2),
(39, '22 Rue de la République', 'Lyon', '69001', 'Apt 7B', 'Claire Petit', '0645678901', NULL, NULL, 4),
(40, '3 Rue de la Liberté', 'Marseille', '13001', 'Apt 11', 'Pierre Durand', '0656789012', NULL, 'Point Relais - Liberté', 5),
(41, '7 Rue Lafayette', 'Lyon', '69002', NULL, 'Emma Lefevre', '0667890123', NULL, NULL, 6),
(42, '5 Rue de la Gare', 'Nantes', '44000', 'Bureau 5', 'Julie Simon', '0689012345', NULL, 'La Poste - Gare', 8),
(43, '10 Avenue de la République', 'Toulouse', '31000', 'Apt 8A', 'Julien Michel', '0690123456', NULL, NULL, 9),
(44, '14 Rue Victor Hugo', 'Strasbourg', '67000', NULL, 'Laura Thomas', '0601234567', NULL, 'Relais Colis - Victor Hugo', 10),
(45, '11 Boulevard Voltaire', 'Paris', '75011', 'Apt 5', 'Alexandre Robert', '0612345670', NULL, NULL, 11),
(46, '6 Rue de Lille', 'Lille', '59000', NULL, 'Camille Richard', '0623456781', NULL, 'Point Relais - Lille Centre', 12),
(47, '9 Avenue Jean Jaurès', 'Paris', '75019', 'Apt 1', 'Hugo Petit', '0634567892', NULL, NULL, 13),
(48, '4 Rue des Fleurs', 'Marseille', '13002', 'Apt 10', 'Manon Durand', '0645678903', NULL, 'La Poste - Fleurs', 14),
(49, '2 Rue Carnot', 'Lyon', '69003', NULL, 'Thomas Lemoine', '0656789014', NULL, NULL, 16),
(50, '13 Rue de la Paix', 'Paris', '75002', 'Suite 300', 'Chloé Faure', '0667890125', NULL, 'Relais 24/24 - Paix', 17),
(51, '17 Boulevard de la République', 'Marseille', '13003', 'Apt 6B', 'David Mercier', '0678901236', NULL, NULL, 18),
(52, '19 Rue des Lilas', 'Nantes', '44000', NULL, 'Marie Garnier', '0689012347', NULL, 'Point Relais - Nantes Centre', 19),
(53, '20 Avenue du Général Leclerc', 'Paris', '75014', 'Apt 9A', 'Nicolas Chevalier', '0690123458', NULL, NULL, 20),
(54, '16 Rue de l\'Église', 'Lyon', '69004', 'Apt 3', 'Sarah François', '0601234569', NULL, 'La Poste - Église', 21),
(56, '8 Avenue Victor Hugo', 'Paris', '75116', 'Apt 2B', 'Sophie Martin', '0623456789', NULL, 'Relais Colis - Hugo', 2),
(57, '22 Rue de la République', 'Lyon', '69001', 'Apt 4', 'Claire Petit', '0645678901', NULL, NULL, 4),
(58, '3 Rue de la Liberté', 'Marseille', '13001', NULL, 'Pierre Durand', '0656789012', NULL, 'Point Relais - Marseille', 5),
(59, '7 Rue Lafayette', 'Lyon', '69002', 'Apt 7', 'Emma Lefevre', '0667890123', NULL, NULL, 6),
(60, '5 Rue de la Gare', 'Nantes', '44000', NULL, 'Julie Simon', '0689012345', NULL, 'La Poste - Nantes', 8),
(61, '10 Avenue de la République', 'Toulouse', '31000', 'Bureau 12', 'Julien Michel', '0690123456', NULL, NULL, 9),
(62, '14 Rue Victor Hugo', 'Strasbourg', '67000', 'Apt 5A', 'Laura Thomas', '0601234567', NULL, 'Relais 24/24 - Hugo', 10),
(63, '11 Boulevard Voltaire', 'Paris', '75011', NULL, 'Alexandre Robert', '0612345670', NULL, NULL, 11),
(64, '6 Rue de Lille', 'Lille', '59000', 'Apt 8', 'Camille Richard', '0623456781', NULL, 'Point Relais - Lille', 12),
(65, '9 Avenue Jean Jaurès', 'Paris', '75019', 'Apt 1', 'Hugo Petit', '0634567892', NULL, NULL, 13),
(66, '4 Rue des Fleurs', 'Marseille', '13002', NULL, 'Manon Durand', '0645678903', NULL, 'La Poste - Fleurs', 14),
(67, '36 Rue Lafayette', 'Lyon', '69007', 'Suite 200', 'Sébastien Gautier', '0678901238', NULL, NULL, 16),
(68, '31 Rue du Moulin', 'Lyon', '69006', 'Apt 3B', 'Alice Moreau', '0623456783', NULL, 'Relais Colis - Moulin', 17),
(69, '32 Boulevard de la Liberté', 'Lille', '59002', NULL, 'Marc Girard', '0634567894', NULL, NULL, 18),
(70, '33 Rue de Paris', 'Nantes', '44002', 'Apt 6', 'Léa Andre', '0645678905', NULL, 'Point Relais - Paris', 19),
(71, '34 Rue Jean Jaurès', 'Marseille', '13006', 'Bureau 8', 'Damien Lemoine', '0656789016', NULL, NULL, 20),
(72, '35 Rue Victor Hugo', 'Strasbourg', '67002', NULL, 'Julie Fabre', '0667890127', NULL, 'La Poste - Hugo', 21),
(74, '8 Avenue Victor Hugo', 'Paris', '75116', 'Apt 4', 'Sophie Martin', '0623456789', NULL, 'Relais 24/24 - Victor', 2),
(75, '22 Rue de la République', 'Lyon', '69001', NULL, 'Claire Petit', '0645678901', NULL, NULL, 4),
(76, '3 Rue de la Liberté', 'Marseille', '13001', 'Apt 9', 'Pierre Durand', '0656789012', NULL, 'Point Relais - Liberté', 5),
(77, '7 Rue Lafayette', 'Lyon', '69002', NULL, 'Emma Lefevre', '0667890123', NULL, NULL, 6),
(78, '5 Rue de la Gare', 'Nantes', '44000', 'Apt 7B', 'Julie Simon', '0689012345', NULL, 'La Poste - Gare', 8),
(79, '10 Avenue de la République', 'Toulouse', '31000', 'Bureau 10', 'Julien Michel', '0690123456', NULL, NULL, 9),
(80, '14 Rue Victor Hugo', 'Strasbourg', '67000', NULL, 'Laura Thomas', '0601234567', NULL, 'Relais Colis - Victor', 10),
(81, '11 Boulevard Voltaire', 'Paris', '75011', 'Apt 5C', 'Alexandre Robert', '0612345670', NULL, NULL, 11),
(82, '6 Rue de Lille', 'Lille', '59000', 'Apt 8', 'Camille Richard', '0623456781', NULL, 'Point Relais - Lille', 12),
(83, '9 Avenue Jean Jaurès', 'Paris', '75019', NULL, 'Hugo Petit', '0634567892', NULL, NULL, 13),
(84, '4 Rue des Fleurs', 'Marseille', '13002', 'Apt 1A', 'Manon Durand', '0645678903', NULL, 'La Poste - Fleurs', 14),
(85, '2 Rue Carnot', 'Lyon', '69003', 'Suite 400', 'Thomas Lemoine', '0656789014', NULL, NULL, 16),
(86, '31 Rue du Moulin', 'Lyon', '69006', 'Apt 6B', 'Alice Moreau', '0667890127', NULL, 'Relais 24/24 - Moulin', 17),
(87, '32 Boulevard de la Liberté', 'Lille', '59002', NULL, 'Marc Girard', '0678901238', NULL, NULL, 18),
(88, '33 Rue de Paris', 'Nantes', '44002', 'Apt 3', 'Léa Andre', '0689012349', NULL, 'Point Relais - Paris', 19),
(89, '34 Rue Jean Jaurès', 'Marseille', '13006', NULL, 'Damien Lemoine', '0690123460', NULL, NULL, 20),
(90, '35 Rue Victor Hugo', 'Strasbourg', '67002', 'Apt 9', 'Julie Fabre', '0601234571', NULL, 'La Poste - Hugo', 21),
(92, '8 Avenue Victor Hugo', 'Paris', '75116', 'Apt 2B', 'Sophie Martin', '0623456789', NULL, 'Relais Colis - Hugo', 2),
(93, '22 Rue de la République', 'Lyon', '69001', NULL, 'Claire Petit', '0645678901', NULL, NULL, 4),
(94, '3 Rue de la Liberté', 'Marseille', '13001', 'Apt 4A', 'Pierre Durand', '0656789012', NULL, 'Point Relais - Liberté', 5),
(95, '7 Rue Lafayette', 'Lyon', '69002', NULL, 'Emma Lefevre', '0667890123', NULL, NULL, 6),
(96, '5 Rue de la Gare', 'Nantes', '44000', 'Apt 7', 'Julie Simon', '0689012345', NULL, 'La Poste - Gare', 8),
(97, '10 Avenue de la République', 'Toulouse', '31000', 'Suite 100', 'Julien Michel', '0690123456', NULL, NULL, 9),
(98, '14 Rue Victor Hugo', 'Strasbourg', '67000', 'Apt 5B', 'Laura Thomas', '0601234567', NULL, 'Relais 24/24 - Hugo', 10),
(99, '11 Boulevard Voltaire', 'Paris', '75011', NULL, 'Alexandre Robert', '0612345670', NULL, NULL, 11),
(100, '6 Rue de Lille', 'Lille', '59000', 'Apt 8', 'Camille Richard', '0623456781', NULL, 'Point Relais - Lille', 12),
(101, '3 Rue au Lote', 'Toulouse', '31000', 'RDC', 'Ahé Ess', '0612345678', 'sae@gmail.com', NULL, 51),
(102, 'Place du Capitole', 'Toulouse', '31000', NULL, 'Ahé Ess', '0612345678', 'sae@gmail.com', 'La Poste - Toulouse', 51),
(103, '3 Rue au Lote', 'Toulouse', '31000', NULL, 'Ahé Ess', '0612345678', NULL, NULL, 51),
(104, '1 Place Georges Brassens', 'Blagnac', '31700', NULL, 'Testor Edgeur', NULL, 'Testor@mail.fr', 'Relais de la Ruine', 57),
(105, '34 Rue Achetéhemelle', 'Toulouse', '31000', 'Apt 3', 'Testor Edgeur', NULL, 'Testor@mail.fr', NULL, 57),
(106, '3 Rue', 'Toulouse', '31000', 'Au lote', 'Ahé Ess', '0612345678', 'sae@gmail.com', NULL, 51),
(107, '123 tthfg', 'gjh', '75142', 'fgh', 'Martin Guibert', NULL, 'martinguibert@test.fr', NULL, 58),
(108, '475 fghg', 'fghfg', '78214', NULL, 'Martin Guibert', NULL, 'martinguibert@test.fr', 'fghfg', 58),
(109, '15 Rue de la saucisse', 'enfer64', '666666666', '402 chiasse', 'craft bobot', NULL, 'bobotcraft@craft.fr', NULL, 60),
(110, '145 fdsf', 'dfgdg', '275657', 'sdfsd', 'test teste', NULL, 'test@test.test', NULL, 61),
(111, '12 Rue de Laba', 'Toulouse', '31000', NULL, 'Alexis TokTok', NULL, 'Alexis@mail.fr', 'Relais de Laba', 62),
(112, '54 Rue Achetéhemelle', 'Toulouse', '31000', 'Apt 3', 'Alexis TokTok', NULL, 'Alexis@mail.fr', NULL, 62),
(113, '45 Route du sel', 'Blagnac', '31700', 'Apt 8', 'Encore Last', NULL, 'Encore@mail.fr', NULL, 63),
(114, '5 Rue Andre Michel', 'Montpellier', '34000', '', 'Mercedes REY', NULL, 'mercedesperrine@gmail.com', NULL, 64),
(115, '54 Avenue du pain', 'Tarbes', '65000', '', 'Pallette Redon', NULL, 'Redon@gmail.com', NULL, 65),
(116, '12 Rue speciale', 'Toulouse', '31000', '', '132 123', NULL, 'test@test.com', NULL, 66),
(117, '12 Rue Ici', 'Toulouse', '31000', '', '123 123', NULL, 'oral@123.123', NULL, 67),
(118, '88 Espace special', 'Tarbes', '65000', 'Apt 17', 'tomtom pompom', NULL, 'pomtom@mail.fr', NULL, 69),
(119, '2 Cheminement Delpont', 'Blagnac', '31400', NULL, 'Hélène Lelardeux', '0784309896', 'helene.lelardeux@mailo.com', NULL, 70);

-- --------------------------------------------------------

--
-- Structure de la table `AVIS`
--

CREATE TABLE `AVIS` (
  `idAvis` int NOT NULL,
  `note` int DEFAULT NULL,
  `commentaire` text,
  `dateAvis` date DEFAULT NULL,
  `reponse` text,
  `dateReponse` date DEFAULT NULL,
  `photoAvis` longblob,
  `idProduit` int DEFAULT NULL,
  `idClient` int DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Déchargement des données de la table `AVIS`
--

INSERT INTO `AVIS` (`idAvis`, `note`, `commentaire`, `dateAvis`, `reponse`, `dateReponse`, `photoAvis`, `idProduit`, `idClient`) VALUES
(1, 0, 'Satisfaisant, conforme à la description.', '2025-11-11', 'Merci pour votre feedback.', '2025-11-12', NULL, 1, 28),
(2, 3, 'Correct mais un peu cher pour ce que c\'est.', '2025-11-05', 'Merci pour votre feedback.', '2025-11-06', NULL, 1, 18),
(3, 3, 'Peut être amélioré, sinon satisfait.', '2025-11-04', 'Nous prenons note de votre remarque.', '2025-11-05', NULL, 1, 34),
(4, 3, 'Correct mais un peu cher pour ce que c\'est.', '2025-11-13', 'Merci beaucoup !', '2025-11-14', NULL, 1, 33),
(5, 3, 'Fonctionne bien, mais pourrait être amélioré.', '2025-11-02', 'Merci pour votre retour.', '2025-11-03', NULL, 1, 7),
(6, 2, 'Produit robuste et durable.', '2025-11-07', 'Merci pour votre retour.', '2025-11-08', NULL, 1, 18),
(7, 2, 'Satisfaisant, conforme à la description.', '2025-11-01', 'Nous prenons note de votre remarque.', '2025-11-02', NULL, 2, 6),
(8, 1, 'Super article, livraison rapide.', '2025-11-19', 'Ravis que le produit vous convienne.', '2025-11-20', NULL, 2, 20),
(9, 5, 'Top, je rachèterai !', '2025-11-04', 'Merci pour votre commentaire.', '2025-11-05', NULL, 2, 43),
(10, 5, 'Qualité au rendez-vous, je recommande.', '2025-11-13', 'Merci pour votre feedback.', '2025-11-14', NULL, 2, 3),
(11, 2, 'Top, je rachèterai !', '2025-11-24', 'Merci beaucoup !', '2025-11-25', NULL, 2, 7),
(12, 5, 'Bonne performance et design agréable.', '2025-11-14', 'Merci pour votre retour.', '2025-11-15', NULL, 3, 45),
(13, 1, 'Déçu par la qualité.', '2025-11-13', 'Merci pour votre feedback.', '2025-11-14', NULL, 3, 43),
(14, 2, 'Fonctionne bien, mais pourrait être amélioré.', '2025-11-20', 'Merci pour votre feedback.', '2025-11-21', NULL, 3, 37),
(15, 3, 'Moyen, espérait mieux.', '2025-11-19', 'Merci pour votre commentaire.', '2025-11-20', NULL, 3, 4),
(16, 3, 'Fonctionne bien, mais pourrait être amélioré.', '2025-11-10', 'Merci pour votre retour positif.', '2025-11-11', NULL, 3, 16),
(17, 1, 'Produit correct, emballage soigné.', '2025-11-08', 'Merci pour votre confiance.', '2025-11-09', NULL, 3, 31),
(18, 5, 'Top, je rachèterai !', '2025-11-29', 'Merci pour votre commentaire.', '2025-11-30', NULL, 3, 24),
(19, 1, 'Satisfaisant, conforme à la description.', '2025-11-25', 'Merci beaucoup !', '2025-11-26', NULL, 3, 33),
(20, 2, 'Déçu par la qualité.', '2025-11-11', 'Merci pour votre avis !', '2025-11-12', NULL, 4, 5),
(21, 3, 'Bonne performance et design agréable.', '2025-11-02', 'Heureux que le produit vous plaise.', '2025-11-03', NULL, 4, 12),
(22, 3, 'Pratique et facile à utiliser.', '2025-11-12', 'Nous prenons note de votre remarque.', '2025-11-13', NULL, 4, 39),
(23, 2, 'Acheté pour offrir, très apprécié.', '2025-11-21', 'Nous prenons note de votre remarque.', '2025-11-22', NULL, 4, 8),
(24, 5, 'Excellent, très utile.', '2025-11-04', 'Nous prenons note de votre remarque.', '2025-11-05', NULL, 4, 12),
(25, 1, 'Très joli design, conforme à la photo.', '2025-11-04', 'Nous prenons note de votre remarque.', '2025-11-05', NULL, 4, 7),
(26, 2, 'Moyen, espérait mieux.', '2025-11-21', 'Heureux que le produit vous plaise.', '2025-11-22', NULL, 5, 36),
(27, 3, 'Très bon rapport qualité/prix.', '2025-11-24', 'Merci pour votre commentaire.', '2025-11-25', NULL, 5, 36),
(28, 3, 'Acheté pour offrir, très apprécié.', '2025-11-22', 'Merci pour votre retour positif.', '2025-11-23', NULL, 5, 14),
(29, 2, 'Satisfaisant, conforme à la description.', '2025-11-28', 'Merci beaucoup !', '2025-11-29', NULL, 5, 4),
(30, 3, 'Top, je rachèterai !', '2025-11-18', 'Heureux que le produit vous plaise.', '2025-11-19', NULL, 5, 19),
(31, 4, 'Produit correct, emballage soigné.', '2025-11-18', 'Heureux que le produit vous plaise.', '2025-11-19', NULL, 5, 22),
(32, 2, 'Produit exceptionnel, je suis très satisfait.', '2025-11-18', 'Merci pour votre confiance.', '2025-11-19', NULL, 5, 40),
(33, 3, 'Satisfaisant, conforme à la description.', '2025-11-17', 'Merci pour votre confiance.', '2025-11-18', NULL, 5, 19),
(34, 2, 'Pratique et facile à utiliser.', '2025-11-17', 'Heureux que le produit vous plaise.', '2025-11-18', NULL, 5, 16),
(35, 1, 'Correct mais un peu cher pour ce que c\'est.', '2025-11-21', 'Merci pour votre retour positif.', '2025-11-22', NULL, 6, 18),
(36, 5, 'Produit exceptionnel, je suis très satisfait.', '2025-11-15', 'Merci pour votre retour positif.', '2025-11-16', NULL, 6, 5),
(37, 4, 'Service client réactif et efficace.', '2025-11-24', 'Ravis que le produit vous convienne.', '2025-11-25', NULL, 6, 28),
(38, 1, 'Bonne performance et design agréable.', '2025-11-12', 'Merci pour votre commentaire.', '2025-11-13', NULL, 6, 38),
(39, 2, 'Correct mais un peu cher pour ce que c\'est.', '2025-11-23', 'Merci pour votre feedback.', '2025-11-24', NULL, 6, 31),
(40, 1, 'Peut être amélioré, sinon satisfait.', '2025-11-12', 'Merci beaucoup !', '2025-11-13', NULL, 6, 22),
(41, 1, 'Très bon rapport qualité/prix.', '2025-11-01', 'Heureux que le produit vous plaise.', '2025-11-02', NULL, 6, 3),
(42, 2, 'Excellent, très utile.', '2025-11-05', 'Merci beaucoup !', '2025-11-06', NULL, 6, 32),
(43, 1, 'Satisfaisant, conforme à la description.', '2025-11-05', 'Merci beaucoup !', '2025-11-06', NULL, 6, 35),
(44, 1, 'Moyen, espérait mieux.', '2025-11-24', 'Ravis que le produit vous convienne.', '2025-11-25', NULL, 6, 23),
(45, 5, 'Très joli design, conforme à la photo.', '2025-11-27', 'Ravis que le produit vous convienne.', '2025-11-28', NULL, 7, 44),
(46, 3, 'Qualité au rendez-vous, je recommande.', '2025-11-25', 'Heureux que le produit vous plaise.', '2025-11-26', NULL, 7, 22),
(47, 4, 'Produit robuste et durable.', '2025-11-10', 'Ravis que le produit vous convienne.', '2025-11-11', NULL, 7, 14),
(48, 2, 'Peut être amélioré, sinon satisfait.', '2025-11-05', 'Merci pour votre confiance.', '2025-11-06', NULL, 7, 2),
(49, 4, 'Produit exceptionnel, je suis très satisfait.', '2025-11-30', 'Ravis que le produit vous convienne.', '2025-12-01', NULL, 7, 37),
(50, 1, 'Service client réactif et efficace.', '2025-11-25', 'Heureux que le produit vous plaise.', '2025-11-26', NULL, 7, 31),
(51, 2, 'Peut être amélioré, sinon satisfait.', '2025-11-29', 'Merci pour votre avis !', '2025-11-30', NULL, 7, 29),
(52, 1, 'Super article, livraison rapide.', '2025-11-27', 'Ravis que le produit vous convienne.', '2025-11-28', NULL, 7, 19),
(53, 1, 'Très joli design, conforme à la photo.', '2025-11-07', 'Ravis que le produit vous convienne.', '2025-11-08', NULL, 7, 19),
(54, 4, 'Fonctionne bien, mais pourrait être amélioré.', '2025-11-11', 'Merci pour votre retour.', '2025-11-12', NULL, 7, 18),
(55, 4, 'Très bon rapport qualité/prix.', '2025-11-26', 'Merci pour votre retour positif.', '2025-11-27', NULL, 8, 26),
(56, 3, 'Excellent, très utile.', '2025-11-14', 'Merci pour votre commentaire.', '2025-11-15', NULL, 8, 27),
(57, 1, 'Fonctionne bien, mais pourrait être amélioré.', '2025-11-21', 'Nous prenons note de votre remarque.', '2025-11-22', NULL, 8, 13),
(58, 1, 'Fonctionne bien, mais pourrait être amélioré.', '2025-11-27', 'Merci pour votre retour positif.', '2025-11-28', NULL, 8, 16),
(59, 5, 'Produit exceptionnel, je suis très satisfait.', '2025-11-04', 'Merci pour votre confiance.', '2025-11-05', NULL, 8, 12),
(60, 3, 'Ne correspond pas à mes attentes.', '2025-11-13', 'Merci pour votre retour.', '2025-11-14', NULL, 8, 23),
(61, 2, 'Produit exceptionnel, je suis très satisfait.', '2025-11-17', 'Merci pour votre confiance.', '2025-11-18', NULL, 8, 44),
(62, 4, 'Produit correct, emballage soigné.', '2025-11-14', 'Merci pour votre retour.', '2025-11-15', NULL, 8, 27),
(63, 2, 'Moyen, espérait mieux.', '2025-11-29', 'Merci pour votre retour.', '2025-11-30', NULL, 9, 2),
(64, 2, 'Moyen, espérait mieux.', '2025-11-11', 'Merci pour votre retour positif.', '2025-11-12', NULL, 9, 1),
(65, 4, 'Très bon rapport qualité/prix.', '2025-11-15', 'Merci pour votre retour positif.', '2025-11-16', NULL, 9, 11),
(66, 2, 'Déçu par la qualité.', '2025-11-16', 'Merci beaucoup !', '2025-11-17', NULL, 9, 29),
(67, 1, 'Top, je rachèterai !', '2025-11-09', 'Merci pour votre retour.', '2025-11-10', NULL, 9, 23),
(68, 5, 'Excellent, très utile.', '2025-11-18', 'Merci pour votre retour positif.', '2025-11-19', NULL, 9, 23),
(69, 5, 'Fonctionne bien, mais pourrait être amélioré.', '2025-11-22', 'Merci pour votre retour.', '2025-11-23', NULL, 10, 32),
(70, 3, 'Excellent, très utile.', '2025-11-02', 'Merci pour votre confiance.', '2025-11-03', NULL, 10, 28),
(71, 1, 'Super article, livraison rapide.', '2025-11-01', 'Heureux que le produit vous plaise.', '2025-11-02', NULL, 10, 34),
(72, 3, 'Excellent, très utile.', '2025-11-24', 'Merci pour votre feedback.', '2025-11-25', NULL, 10, 21),
(73, 2, 'Produit correct, emballage soigné.', '2025-11-22', 'Merci pour votre feedback.', '2025-11-23', NULL, 10, 26),
(74, 4, 'Excellent, très utile.', '2025-11-09', 'Merci pour votre feedback.', '2025-11-10', NULL, 10, 2),
(75, 3, 'Très bon rapport qualité/prix.', '2025-11-13', 'Nous prenons note de votre remarque.', '2025-11-14', NULL, 10, 31),
(76, 3, 'Qualité au rendez-vous, je recommande.', '2025-11-30', 'Merci pour votre avis !', '2025-12-01', NULL, 10, 33),
(77, 1, 'Acheté pour offrir, très apprécié.', '2025-11-01', 'Heureux que le produit vous plaise.', '2025-11-02', NULL, 10, 1),
(78, 2, 'Produit correct, emballage soigné.', '2025-11-23', 'Ravis que le produit vous convienne.', '2025-11-24', NULL, 11, 21),
(79, 5, 'Produit correct, emballage soigné.', '2025-11-24', 'Merci pour votre commentaire.', '2025-11-25', NULL, 11, 35),
(80, 3, 'Produit robuste et durable.', '2025-11-18', 'Merci pour votre avis !', '2025-11-19', NULL, 11, 20),
(81, 5, 'Excellent, très utile.', '2025-11-02', 'Ravis que le produit vous convienne.', '2025-11-03', NULL, 11, 15),
(82, 3, 'Top, je rachèterai !', '2025-11-30', 'Merci pour votre confiance.', '2025-12-01', NULL, 11, 41),
(83, 1, 'Produit exceptionnel, je suis très satisfait.', '2025-11-09', 'Merci pour votre avis !', '2025-11-10', NULL, 11, 26),
(84, 4, 'Service client réactif et efficace.', '2025-11-06', 'Merci pour votre retour.', '2025-11-07', NULL, 12, 21),
(85, 3, 'Correct mais un peu cher pour ce que c\'est.', '2025-11-30', 'Merci pour votre retour.', '2025-12-01', NULL, 12, 31),
(86, 2, 'Moyen, espérait mieux.', '2025-11-02', 'Ravis que le produit vous convienne.', '2025-11-03', NULL, 12, 42),
(87, 2, 'Produit exceptionnel, je suis très satisfait.', '2025-11-17', 'Merci pour votre retour.', '2025-11-18', NULL, 12, 4),
(88, 4, 'Service client réactif et efficace.', '2025-11-16', 'Heureux que le produit vous plaise.', '2025-11-17', NULL, 12, 17),
(89, 2, 'Service client réactif et efficace.', '2025-11-17', 'Merci beaucoup !', '2025-11-18', NULL, 12, 8),
(90, 4, 'Satisfaisant, conforme à la description.', '2025-11-17', 'Merci pour votre avis !', '2025-11-18', NULL, 12, 5),
(91, 2, 'Produit robuste et durable.', '2025-11-08', 'Merci beaucoup !', '2025-11-09', NULL, 12, 5),
(92, 3, 'Ne correspond pas à mes attentes.', '2025-11-29', 'Merci pour votre retour.', '2025-11-30', NULL, 12, 9),
(93, 2, 'Service client réactif et efficace.', '2025-11-21', 'Merci pour votre commentaire.', '2025-11-22', NULL, 12, 13),
(94, 1, 'Déçu par la qualité.', '2025-11-03', 'Heureux que le produit vous plaise.', '2025-11-04', NULL, 13, 38),
(95, 4, 'Correct mais un peu cher pour ce que c\'est.', '2025-11-05', 'Merci pour votre retour positif.', '2025-11-06', NULL, 13, 8),
(96, 1, 'Satisfaisant, conforme à la description.', '2025-11-28', 'Ravis que le produit vous convienne.', '2025-11-29', NULL, 13, 21),
(97, 3, 'Très joli design, conforme à la photo.', '2025-11-17', 'Merci pour votre confiance.', '2025-11-18', NULL, 13, 28),
(98, 1, 'Ne correspond pas à mes attentes.', '2025-11-30', 'Nous prenons note de votre remarque.', '2025-12-01', NULL, 13, 32),
(99, 2, 'Fonctionne bien, mais pourrait être amélioré.', '2025-11-29', 'Merci beaucoup !', '2025-11-30', NULL, 13, 7),
(100, 4, 'Pratique et facile à utiliser.', '2025-11-30', 'Merci pour votre confiance.', '2025-12-01', NULL, 13, 33),
(101, 1, 'Top, je rachèterai !', '2025-11-19', 'Merci pour votre retour positif.', '2025-11-20', NULL, 13, 7),
(102, 5, 'Moyen, espérait mieux.', '2025-11-16', 'Merci beaucoup !', '2025-11-17', NULL, 13, 44),
(103, 4, 'Bonne performance et design agréable.', '2025-11-02', 'Merci pour votre confiance.', '2025-11-03', NULL, 14, 40),
(104, 1, 'Très joli design, conforme à la photo.', '2025-11-23', 'Merci beaucoup !', '2025-11-24', NULL, 14, 15),
(105, 5, 'Correct mais un peu cher pour ce que c\'est.', '2025-11-27', 'Merci pour votre retour.', '2025-11-28', NULL, 14, 40),
(106, 4, 'Satisfaisant, conforme à la description.', '2025-11-24', 'Heureux que le produit vous plaise.', '2025-11-25', NULL, 14, 42),
(107, 4, 'Top, je rachèterai !', '2025-11-17', 'Merci pour votre commentaire.', '2025-11-18', NULL, 14, 37),
(108, 2, 'Produit robuste et durable.', '2025-11-28', 'Merci pour votre retour positif.', '2025-11-29', NULL, 14, 25),
(109, 5, 'Top, je rachèterai !', '2025-11-23', 'Nous prenons note de votre remarque.', '2025-11-24', NULL, 14, 18),
(110, 5, 'Produit exceptionnel, je suis très satisfait.', '2025-11-20', 'Merci pour votre retour.', '2025-11-21', NULL, 14, 16),
(111, 3, 'Excellent, très utile.', '2025-11-03', 'Merci pour votre avis !', '2025-11-04', NULL, 14, 40),
(112, 3, 'Déçu par la qualité.', '2025-11-03', 'Nous prenons note de votre remarque.', '2025-11-04', NULL, 15, 16),
(113, 3, 'Ne correspond pas à mes attentes.', '2025-11-30', 'Merci pour votre confiance.', '2025-12-01', NULL, 15, 3),
(114, 1, 'Service client réactif et efficace.', '2025-11-23', 'Heureux que le produit vous plaise.', '2025-11-24', NULL, 15, 37),
(115, 5, 'Acheté pour offrir, très apprécié.', '2025-11-04', 'Merci pour votre confiance.', '2025-11-05', NULL, 15, 30),
(116, 2, 'Produit correct, emballage soigné.', '2025-11-16', 'Merci pour votre avis !', '2025-11-17', NULL, 15, 31),
(117, 2, 'Peut être amélioré, sinon satisfait.', '2025-11-26', 'Merci pour votre commentaire.', '2025-11-27', NULL, 15, 21),
(118, 4, 'Moyen, espérait mieux.', '2025-11-20', 'Merci pour votre feedback.', '2025-11-21', NULL, 16, 42),
(119, 3, 'Excellent, très utile.', '2025-11-14', 'Merci pour votre retour positif.', '2025-11-15', NULL, 16, 39),
(120, 3, 'Moyen, espérait mieux.', '2025-11-07', 'Merci pour votre retour.', '2025-11-08', NULL, 16, 35),
(121, 3, 'Service client réactif et efficace.', '2025-11-26', 'Merci pour votre feedback.', '2025-11-27', NULL, 16, 6),
(122, 5, 'Déçu par la qualité.', '2025-11-04', 'Merci pour votre avis !', '2025-11-05', NULL, 16, 30),
(123, 3, 'Très joli design, conforme à la photo.', '2025-11-11', 'Merci pour votre feedback.', '2025-11-12', NULL, 16, 16),
(124, 4, 'Super article, livraison rapide.', '2025-11-15', 'Heureux que le produit vous plaise.', '2025-11-16', NULL, 17, 5),
(125, 3, 'Produit correct, emballage soigné.', '2025-11-20', 'Ravis que le produit vous convienne.', '2025-11-21', NULL, 17, 43),
(126, 5, 'Service client réactif et efficace.', '2025-11-24', 'Merci beaucoup !', '2025-11-25', NULL, 17, 1),
(127, 4, 'Produit exceptionnel, je suis très satisfait.', '2025-11-29', 'Heureux que le produit vous plaise.', '2025-11-30', NULL, 17, 27),
(128, 3, 'Moyen, espérait mieux.', '2025-11-19', 'Merci pour votre feedback.', '2025-11-20', NULL, 17, 19),
(129, 1, 'Moyen, espérait mieux.', '2025-11-04', 'Heureux que le produit vous plaise.', '2025-11-05', NULL, 17, 27),
(130, 5, 'Très joli design, conforme à la photo.', '2025-11-03', 'Nous prenons note de votre remarque.', '2025-11-04', NULL, 17, 2),
(131, 5, 'Produit robuste et durable.', '2025-11-04', 'Merci pour votre feedback.', '2025-11-05', NULL, 17, 13),
(132, 3, 'Déçu par la qualité.', '2025-11-09', 'Merci pour votre commentaire.', '2025-11-10', NULL, 18, 19),
(133, 5, 'Peut être amélioré, sinon satisfait.', '2025-11-20', 'Merci pour votre avis !', '2025-11-21', NULL, 18, 10),
(134, 5, 'Qualité au rendez-vous, je recommande.', '2025-11-26', 'Ravis que le produit vous convienne.', '2025-11-27', NULL, 18, 15),
(135, 4, 'Super article, livraison rapide.', '2025-11-27', 'Merci pour votre commentaire.', '2025-11-28', NULL, 18, 20),
(136, 2, 'Fonctionne bien, mais pourrait être amélioré.', '2025-11-12', 'Merci pour votre retour.', '2025-11-13', NULL, 18, 19),
(137, 5, 'Fonctionne bien, mais pourrait être amélioré.', '2025-11-26', 'Merci pour votre confiance.', '2025-11-27', NULL, 18, 8),
(138, 1, 'Qualité au rendez-vous, je recommande.', '2025-11-20', 'Merci pour votre commentaire.', '2025-11-21', NULL, 18, 3),
(139, 3, 'Déçu par la qualité.', '2025-11-06', 'Nous prenons note de votre remarque.', '2025-11-07', NULL, 18, 20),
(140, 4, 'Satisfaisant, conforme à la description.', '2025-11-02', 'Nous prenons note de votre remarque.', '2025-11-03', NULL, 18, 20),
(141, 5, 'Qualité au rendez-vous, je recommande.', '2025-11-01', 'Ravis que le produit vous convienne.', '2025-11-02', NULL, 18, 41),
(142, 1, 'Qualité au rendez-vous, je recommande.', '2025-11-08', 'Merci pour votre confiance.', '2025-11-09', NULL, 19, 33),
(143, 1, 'Satisfaisant, conforme à la description.', '2025-11-25', 'Merci pour votre feedback.', '2025-11-26', NULL, 19, 17),
(144, 1, 'Satisfaisant, conforme à la description.', '2025-11-28', 'Merci pour votre avis !', '2025-11-29', NULL, 19, 5),
(145, 3, 'Produit correct, emballage soigné.', '2025-11-18', 'Merci pour votre confiance.', '2025-11-19', NULL, 19, 42),
(146, 4, 'Produit exceptionnel, je suis très satisfait.', '2025-11-13', 'Heureux que le produit vous plaise.', '2025-11-14', NULL, 19, 37),
(147, 2, 'Fonctionne bien, mais pourrait être amélioré.', '2025-11-13', 'Nous prenons note de votre remarque.', '2025-11-14', NULL, 19, 12),
(148, 2, 'Très joli design, conforme à la photo.', '2025-11-24', 'Merci pour votre avis !', '2025-11-25', NULL, 19, 43),
(149, 4, 'Excellent, très utile.', '2025-11-21', 'Merci pour votre feedback.', '2025-11-22', NULL, 19, 29),
(150, 5, 'Produit correct, emballage soigné.', '2025-11-29', 'Nous prenons note de votre remarque.', '2025-11-30', NULL, 19, 22),
(151, 5, 'Très bon rapport qualité/prix.', '2025-11-07', 'Merci pour votre retour positif.', '2025-11-08', NULL, 19, 7),
(152, 4, 'Produit exceptionnel, je suis très satisfait.', '2025-11-23', 'Merci beaucoup !', '2025-11-24', NULL, 20, 45),
(153, 1, 'Très bon rapport qualité/prix.', '2025-11-20', 'Merci beaucoup !', '2025-11-21', NULL, 20, 32),
(154, 5, 'Super article, livraison rapide.', '2025-11-18', 'Merci pour votre confiance.', '2025-11-19', NULL, 20, 30),
(155, 1, 'Acheté pour offrir, très apprécié.', '2025-11-21', 'Heureux que le produit vous plaise.', '2025-11-22', NULL, 20, 40),
(156, 2, 'Produit robuste et durable.', '2025-11-27', 'Ravis que le produit vous convienne.', '2025-11-28', NULL, 20, 5),
(157, 3, 'Peut être amélioré, sinon satisfait.', '2025-11-20', 'Merci pour votre commentaire.', '2025-11-21', NULL, 20, 24),
(158, 5, 'Pratique et facile à utiliser.', '2025-11-30', 'Merci pour votre feedback.', '2025-12-01', NULL, 20, 32),
(159, 2, 'Déçu par la qualité.', '2025-11-26', 'Ravis que le produit vous convienne.', '2025-11-27', NULL, 20, 8),
(160, 3, 'Top, je rachèterai !', '2025-11-26', 'Merci pour votre retour positif.', '2025-11-27', NULL, 20, 40),
(161, 1, 'Bonne performance et design agréable.', '2025-11-16', 'Merci pour votre confiance.', '2025-11-17', NULL, 20, 3),
(162, 3, 'Produit exceptionnel, je suis très satisfait.', '2025-11-07', 'Ravis que le produit vous convienne.', '2025-11-08', NULL, 21, 5),
(163, 2, 'Acheté pour offrir, très apprécié.', '2025-11-14', 'Merci pour votre retour positif.', '2025-11-15', NULL, 21, 17),
(164, 2, 'Qualité au rendez-vous, je recommande.', '2025-11-28', 'Merci pour votre avis !', '2025-11-29', NULL, 21, 45),
(165, 3, 'Fonctionne bien, mais pourrait être amélioré.', '2025-11-15', 'Merci pour votre confiance.', '2025-11-16', NULL, 21, 8),
(166, 3, 'Excellent, très utile.', '2025-11-24', 'Heureux que le produit vous plaise.', '2025-11-25', NULL, 21, 42),
(167, 1, 'Peut être amélioré, sinon satisfait.', '2025-11-01', 'Heureux que le produit vous plaise.', '2025-11-02', NULL, 21, 26),
(168, 5, 'Satisfaisant, conforme à la description.', '2025-11-20', 'Ravis que le produit vous convienne.', '2025-11-21', NULL, 21, 42),
(169, 3, 'Top, je rachèterai !', '2025-11-22', 'Merci beaucoup !', '2025-11-23', NULL, 21, 5),
(170, 5, 'Super article, livraison rapide.', '2025-11-05', 'Merci beaucoup !', '2025-11-06', NULL, 21, 24),
(171, 1, 'Peut être amélioré, sinon satisfait.', '2025-11-24', 'Merci pour votre commentaire.', '2025-11-25', NULL, 22, 17),
(172, 1, 'Super article, livraison rapide.', '2025-11-27', 'Merci beaucoup !', '2025-11-28', NULL, 22, 24),
(173, 1, 'Correct mais un peu cher pour ce que c\'est.', '2025-11-04', 'Merci pour votre commentaire.', '2025-11-05', NULL, 22, 43),
(174, 2, 'Top, je rachèterai !', '2025-11-18', 'Merci pour votre avis !', '2025-11-19', NULL, 22, 36),
(175, 4, 'Fonctionne bien, mais pourrait être amélioré.', '2025-11-30', 'Merci pour votre retour.', '2025-12-01', NULL, 22, 14),
(176, 4, 'Produit robuste et durable.', '2025-11-24', 'Merci beaucoup !', '2025-11-25', NULL, 22, 27),
(177, 5, 'Correct mais un peu cher pour ce que c\'est.', '2025-11-13', 'Merci beaucoup !', '2025-11-14', NULL, 22, 31),
(178, 3, 'Peut être amélioré, sinon satisfait.', '2025-11-20', 'Ravis que le produit vous convienne.', '2025-11-21', NULL, 22, 26),
(179, 2, 'Déçu par la qualité.', '2025-11-27', 'Merci beaucoup !', '2025-11-28', NULL, 22, 6),
(180, 4, 'Ne correspond pas à mes attentes.', '2025-11-14', 'Merci pour votre confiance.', '2025-11-15', NULL, 23, 13),
(181, 5, 'Très bon rapport qualité/prix.', '2025-11-05', 'Merci pour votre avis !', '2025-11-06', NULL, 23, 43),
(182, 4, 'Qualité au rendez-vous, je recommande.', '2025-11-04', 'Merci pour votre retour.', '2025-11-05', NULL, 23, 24),
(183, 5, 'Fonctionne bien, mais pourrait être amélioré.', '2025-11-23', 'Merci beaucoup !', '2025-11-24', NULL, 23, 26),
(184, 1, 'Pratique et facile à utiliser.', '2025-11-04', 'Merci pour votre confiance.', '2025-11-05', NULL, 23, 33),
(185, 2, 'Peut être amélioré, sinon satisfait.', '2025-11-24', 'Merci pour votre avis !', '2025-11-25', NULL, 23, 21),
(186, 1, 'Ne correspond pas à mes attentes.', '2025-11-07', 'Merci pour votre confiance.', '2025-11-08', NULL, 23, 34),
(187, 1, 'Super article, livraison rapide.', '2025-11-07', 'Ravis que le produit vous convienne.', '2025-11-08', NULL, 23, 3),
(188, 2, 'Très joli design, conforme à la photo.', '2025-11-15', 'Merci beaucoup !', '2025-11-16', NULL, 23, 15),
(189, 4, 'Correct mais un peu cher pour ce que c\'est.', '2025-11-28', 'Merci pour votre commentaire.', '2025-11-29', NULL, 24, 12),
(190, 4, 'Très joli design, conforme à la photo.', '2025-11-19', 'Merci pour votre avis !', '2025-11-20', NULL, 24, 43),
(191, 4, 'Déçu par la qualité.', '2025-11-10', 'Merci beaucoup !', '2025-11-11', NULL, 24, 12),
(192, 3, 'Satisfaisant, conforme à la description.', '2025-11-07', 'Nous prenons note de votre remarque.', '2025-11-08', NULL, 24, 37),
(193, 1, 'Peut être amélioré, sinon satisfait.', '2025-11-09', 'Merci pour votre retour.', '2025-11-10', NULL, 24, 26),
(194, 4, 'Produit exceptionnel, je suis très satisfait.', '2025-11-24', 'Merci pour votre feedback.', '2025-11-25', NULL, 24, 4),
(195, 2, 'Produit correct, emballage soigné.', '2025-11-11', 'Ravis que le produit vous convienne.', '2025-11-12', NULL, 24, 26),
(196, 2, 'Fonctionne bien, mais pourrait être amélioré.', '2025-11-14', 'Ravis que le produit vous convienne.', '2025-11-15', NULL, 24, 9),
(197, 1, 'Satisfaisant, conforme à la description.', '2025-11-17', 'Merci pour votre retour.', '2025-11-18', NULL, 25, 8),
(198, 3, 'Peut être amélioré, sinon satisfait.', '2025-11-08', 'Merci pour votre avis !', '2025-11-09', NULL, 25, 2),
(199, 5, 'Qualité au rendez-vous, je recommande.', '2025-11-21', 'Merci pour votre retour positif.', '2025-11-22', NULL, 25, 26),
(200, 3, 'Produit robuste et durable.', '2025-11-07', 'Merci pour votre feedback.', '2025-11-08', NULL, 25, 29),
(201, 4, 'Qualité au rendez-vous, je recommande.', '2025-11-30', 'Nous prenons note de votre remarque.', '2025-12-01', NULL, 25, 16),
(202, 2, 'Qualité au rendez-vous, je recommande.', '2025-11-23', 'Nous prenons note de votre remarque.', '2025-11-24', NULL, 25, 22),
(203, 4, 'Excellent, très utile.', '2025-11-14', 'Merci pour votre retour.', '2025-11-15', NULL, 25, 10),
(204, 4, 'Produit exceptionnel, je suis très satisfait.', '2025-11-20', 'Merci pour votre retour.', '2025-11-21', NULL, 25, 26),
(205, 4, 'Satisfaisant, conforme à la description.', '2025-11-12', 'Ravis que le produit vous convienne.', '2025-11-13', NULL, 25, 1),
(206, 3, 'Excellent, très utile.', '2025-11-08', 'Merci pour votre commentaire.', '2025-11-09', NULL, 26, 41),
(207, 2, 'Acheté pour offrir, très apprécié.', '2025-11-20', 'Heureux que le produit vous plaise.', '2025-11-21', NULL, 26, 30),
(208, 3, 'Service client réactif et efficace.', '2025-11-18', 'Ravis que le produit vous convienne.', '2025-11-19', NULL, 26, 16),
(209, 3, 'Top, je rachèterai !', '2025-11-15', 'Merci pour votre feedback.', '2025-11-16', NULL, 26, 41),
(210, 1, 'Moyen, espérait mieux.', '2025-11-03', 'Merci pour votre retour.', '2025-11-04', NULL, 26, 30),
(211, 2, 'Ne correspond pas à mes attentes.', '2025-11-19', 'Nous prenons note de votre remarque.', '2025-11-20', NULL, 26, 45),
(212, 2, 'Pratique et facile à utiliser.', '2025-11-06', 'Nous prenons note de votre remarque.', '2025-11-07', NULL, 26, 14),
(213, 3, 'Fonctionne bien, mais pourrait être amélioré.', '2025-11-29', 'Heureux que le produit vous plaise.', '2025-11-30', NULL, 26, 25),
(214, 3, 'Satisfaisant, conforme à la description.', '2025-11-19', 'Nous prenons note de votre remarque.', '2025-11-20', NULL, 27, 16),
(215, 1, 'Produit robuste et durable.', '2025-11-23', 'Heureux que le produit vous plaise.', '2025-11-24', NULL, 27, 9),
(216, 1, 'Très joli design, conforme à la photo.', '2025-11-09', 'Heureux que le produit vous plaise.', '2025-11-10', NULL, 27, 27),
(217, 3, 'Bonne performance et design agréable.', '2025-11-12', 'Merci pour votre retour.', '2025-11-13', NULL, 27, 12),
(218, 1, 'Qualité au rendez-vous, je recommande.', '2025-11-06', 'Heureux que le produit vous plaise.', '2025-11-07', NULL, 27, 44),
(219, 4, 'Produit exceptionnel, je suis très satisfait.', '2025-11-04', 'Merci pour votre commentaire.', '2025-11-05', NULL, 27, 43),
(220, 1, 'Pratique et facile à utiliser.', '2025-11-29', 'Merci pour votre retour positif.', '2025-11-30', NULL, 27, 37),
(221, 2, 'Bonne performance et design agréable.', '2025-11-18', 'Merci pour votre avis !', '2025-11-19', NULL, 28, 26),
(222, 5, 'Fonctionne bien, mais pourrait être amélioré.', '2025-11-25', 'Heureux que le produit vous plaise.', '2025-11-26', NULL, 28, 3),
(223, 3, 'Pratique et facile à utiliser.', '2025-11-01', 'Merci pour votre avis !', '2025-11-02', NULL, 28, 24),
(224, 5, 'Acheté pour offrir, très apprécié.', '2025-11-24', 'Merci pour votre feedback.', '2025-11-25', NULL, 28, 39),
(225, 2, 'Moyen, espérait mieux.', '2025-11-23', 'Nous prenons note de votre remarque.', '2025-11-24', NULL, 28, 44),
(226, 3, 'Produit correct, emballage soigné.', '2025-11-17', 'Merci beaucoup !', '2025-11-18', NULL, 28, 5),
(227, 3, 'Correct mais un peu cher pour ce que c\'est.', '2025-11-21', 'Merci beaucoup !', '2025-11-22', NULL, 28, 41),
(228, 5, 'Super article, livraison rapide.', '2025-11-21', 'Ravis que le produit vous convienne.', '2025-11-22', NULL, 28, 19),
(229, 3, 'Déçu par la qualité.', '2025-11-20', 'Merci pour votre retour positif.', '2025-11-21', NULL, 28, 45),
(230, 3, 'Service client réactif et efficace.', '2025-11-13', 'Merci pour votre retour.', '2025-11-14', NULL, 28, 9),
(231, 3, 'Déçu par la qualité.', '2025-11-02', 'Merci pour votre commentaire.', '2025-11-03', NULL, 29, 13),
(232, 3, 'Moyen, espérait mieux.', '2025-11-09', 'Merci pour votre confiance.', '2025-11-10', NULL, 29, 17),
(233, 5, 'Service client réactif et efficace.', '2025-11-16', 'Merci pour votre retour positif.', '2025-11-17', NULL, 29, 25),
(234, 5, 'Ne correspond pas à mes attentes.', '2025-11-06', 'Merci pour votre retour positif.', '2025-11-07', NULL, 29, 2),
(235, 2, 'Satisfaisant, conforme à la description.', '2025-11-08', 'Nous prenons note de votre remarque.', '2025-11-09', NULL, 29, 10),
(236, 1, 'Correct mais un peu cher pour ce que c\'est.', '2025-11-21', 'Heureux que le produit vous plaise.', '2025-11-22', NULL, 29, 1),
(237, 4, 'Produit robuste et durable.', '2025-11-28', 'Heureux que le produit vous plaise.', '2025-11-29', NULL, 30, 17),
(238, 3, 'Pratique et facile à utiliser.', '2025-11-18', 'Merci pour votre retour positif.', '2025-11-19', NULL, 30, 21),
(239, 2, 'Peut être amélioré, sinon satisfait.', '2025-11-24', 'Merci pour votre confiance.', '2025-11-25', NULL, 30, 15),
(240, 3, 'Top, je rachèterai !', '2025-11-17', 'Merci pour votre retour positif.', '2025-11-18', NULL, 30, 15),
(241, 4, 'Super article, livraison rapide.', '2025-11-06', 'Nous prenons note de votre remarque.', '2025-11-07', NULL, 30, 11),
(242, 4, 'Très bon rapport qualité/prix.', '2025-11-10', 'Heureux que le produit vous plaise.', '2025-11-11', NULL, 30, 41),
(243, 3, 'Bonne performance et design agréable.', '2025-11-29', 'Nous prenons note de votre remarque.', '2025-11-30', NULL, 30, 43),
(244, 2, 'Très bon rapport qualité/prix.', '2025-11-01', 'Nous prenons note de votre remarque.', '2025-11-02', NULL, 30, 20),
(245, 4, 'Qualité au rendez-vous, je recommande.', '2025-11-02', 'Merci pour votre confiance.', '2025-11-03', NULL, 30, 8),
(246, 2, 'Pratique et facile à utiliser.', '2025-11-14', 'Merci pour votre avis !', '2025-11-15', NULL, 30, 18),
(247, 1, 'Déçu par la qualité.', '2025-11-26', 'Merci beaucoup !', '2025-11-27', NULL, 31, 2),
(248, 4, 'Produit robuste et durable.', '2025-11-26', 'Heureux que le produit vous plaise.', '2025-11-27', NULL, 31, 11),
(249, 5, 'Produit exceptionnel, je suis très satisfait.', '2025-11-05', 'Heureux que le produit vous plaise.', '2025-11-06', NULL, 31, 39),
(250, 2, 'Moyen, espérait mieux.', '2025-11-05', 'Nous prenons note de votre remarque.', '2025-11-06', NULL, 31, 41),
(251, 4, 'Déçu par la qualité.', '2025-11-22', 'Merci pour votre retour.', '2025-11-23', NULL, 31, 26),
(252, 3, 'Service client réactif et efficace.', '2025-11-13', 'Ravis que le produit vous convienne.', '2025-11-14', NULL, 31, 29),
(253, 5, 'Correct mais un peu cher pour ce que c\'est.', '2025-11-07', 'Merci pour votre retour.', '2025-11-08', NULL, 32, 29),
(254, 2, 'Bonne performance et design agréable.', '2025-11-05', 'Merci pour votre feedback.', '2025-11-06', NULL, 32, 35),
(255, 4, 'Service client réactif et efficace.', '2025-11-27', 'Merci pour votre retour.', '2025-11-28', NULL, 32, 26),
(256, 1, 'Service client réactif et efficace.', '2025-11-06', 'Merci pour votre feedback.', '2025-11-07', NULL, 32, 36),
(257, 2, 'Produit correct, emballage soigné.', '2025-11-18', 'Nous prenons note de votre remarque.', '2025-11-19', NULL, 32, 18),
(258, 3, 'Bonne performance et design agréable.', '2025-11-04', 'Heureux que le produit vous plaise.', '2025-11-05', NULL, 32, 36),
(259, 2, 'Acheté pour offrir, très apprécié.', '2025-11-30', 'Ravis que le produit vous convienne.', '2025-12-01', NULL, 32, 15),
(260, 3, 'Service client réactif et efficace.', '2025-11-01', 'Heureux que le produit vous plaise.', '2025-11-02', NULL, 32, 23),
(261, 2, 'Produit correct, emballage soigné.', '2025-11-17', 'Ravis que le produit vous convienne.', '2025-11-18', NULL, 32, 42),
(262, 4, 'Fonctionne bien, mais pourrait être amélioré.', '2025-11-17', 'Nous prenons note de votre remarque.', '2025-11-18', NULL, 33, 15),
(263, 5, 'Produit robuste et durable.', '2025-11-13', 'Merci beaucoup !', '2025-11-14', NULL, 33, 5),
(264, 1, 'Correct mais un peu cher pour ce que c\'est.', '2025-11-26', 'Merci pour votre commentaire.', '2025-11-27', NULL, 33, 37),
(265, 2, 'Très bon rapport qualité/prix.', '2025-11-15', 'Ravis que le produit vous convienne.', '2025-11-16', NULL, 33, 4),
(266, 4, 'Fonctionne bien, mais pourrait être amélioré.', '2025-11-03', 'Ravis que le produit vous convienne.', '2025-11-04', NULL, 33, 19),
(267, 4, 'Peut être amélioré, sinon satisfait.', '2025-11-26', 'Merci pour votre commentaire.', '2025-11-27', NULL, 33, 26),
(268, 2, 'Produit robuste et durable.', '2025-11-14', 'Heureux que le produit vous plaise.', '2025-11-15', NULL, 33, 29),
(269, 2, 'Moyen, espérait mieux.', '2025-11-21', 'Merci pour votre retour.', '2025-11-22', NULL, 33, 35),
(270, 1, 'Pratique et facile à utiliser.', '2025-11-03', 'Merci pour votre commentaire.', '2025-11-04', NULL, 33, 22),
(271, 5, 'Qualité au rendez-vous, je recommande.', '2025-11-16', 'Merci pour votre feedback.', '2025-11-17', NULL, 33, 19),
(272, 1, 'Correct mais un peu cher pour ce que c\'est.', '2025-11-29', 'Merci pour votre retour.', '2025-11-30', NULL, 34, 37),
(273, 1, 'Excellent, très utile.', '2025-11-04', 'Merci pour votre avis !', '2025-11-05', NULL, 34, 18),
(274, 3, 'Correct mais un peu cher pour ce que c\'est.', '2025-11-15', 'Ravis que le produit vous convienne.', '2025-11-16', NULL, 34, 35),
(275, 2, 'Correct mais un peu cher pour ce que c\'est.', '2025-11-29', 'Merci beaucoup !', '2025-11-30', NULL, 34, 14),
(276, 2, 'Produit exceptionnel, je suis très satisfait.', '2025-11-01', 'Ravis que le produit vous convienne.', '2025-11-02', NULL, 34, 24),
(277, 4, 'Déçu par la qualité.', '2025-11-20', 'Merci pour votre confiance.', '2025-11-21', NULL, 34, 10),
(278, 5, 'Correct mais un peu cher pour ce que c\'est.', '2025-11-15', 'Merci pour votre retour.', '2025-11-16', NULL, 34, 38),
(279, 5, 'Très joli design, conforme à la photo.', '2025-11-27', 'Merci pour votre feedback.', '2025-11-28', NULL, 35, 25),
(280, 4, 'Produit exceptionnel, je suis très satisfait.', '2025-11-11', 'Nous prenons note de votre remarque.', '2025-11-12', NULL, 35, 27),
(281, 3, 'Acheté pour offrir, très apprécié.', '2025-11-08', 'Merci pour votre retour.', '2025-11-09', NULL, 35, 17),
(282, 2, 'Bonne performance et design agréable.', '2025-11-24', 'Heureux que le produit vous plaise.', '2025-11-25', NULL, 35, 1),
(283, 1, 'Très joli design, conforme à la photo.', '2025-11-12', 'Merci pour votre feedback.', '2025-11-13', NULL, 35, 28),
(284, 3, 'Produit correct, emballage soigné.', '2025-11-23', 'Merci beaucoup !', '2025-11-24', NULL, 35, 8),
(285, 2, 'Excellent, très utile.', '2025-11-24', 'Merci pour votre avis !', '2025-11-25', NULL, 35, 19),
(286, 4, 'Top, je rachèterai !', '2025-11-01', 'Nous prenons note de votre remarque.', '2025-11-02', NULL, 35, 29),
(287, 1, 'Très joli design, conforme à la photo.', '2025-11-25', 'Merci pour votre retour positif.', '2025-11-26', NULL, 35, 30),
(288, 1, 'Pratique et facile à utiliser.', '2025-11-01', 'Nous prenons note de votre remarque.', '2025-11-02', NULL, 35, 28),
(289, 4, 'Acheté pour offrir, très apprécié.', '2025-11-17', 'Merci pour votre retour positif.', '2025-11-18', NULL, 36, 6),
(290, 1, 'Très bon rapport qualité/prix.', '2025-11-06', 'Ravis que le produit vous convienne.', '2025-11-07', NULL, 36, 23),
(291, 3, 'Produit correct, emballage soigné.', '2025-11-01', 'Heureux que le produit vous plaise.', '2025-11-02', NULL, 36, 21),
(292, 4, 'Bonne performance et design agréable.', '2025-11-03', 'Merci pour votre retour positif.', '2025-11-04', NULL, 36, 38),
(293, 1, 'Déçu par la qualité.', '2025-11-13', 'Nous prenons note de votre remarque.', '2025-11-14', NULL, 36, 16),
(294, 5, 'Fonctionne bien, mais pourrait être amélioré.', '2025-11-17', 'Merci pour votre avis !', '2025-11-18', NULL, 36, 19),
(295, 4, 'Excellent, très utile.', '2025-11-13', 'Merci pour votre confiance.', '2025-11-14', NULL, 36, 27),
(296, 3, 'Produit exceptionnel, je suis très satisfait.', '2025-11-14', 'Merci pour votre retour positif.', '2025-11-15', NULL, 37, 20),
(297, 4, 'Très joli design, conforme à la photo.', '2025-11-24', 'Nous prenons note de votre remarque.', '2025-11-25', NULL, 37, 11),
(298, 3, 'Bonne performance et design agréable.', '2025-11-10', 'Merci pour votre retour positif.', '2025-11-11', NULL, 37, 13),
(299, 2, 'Qualité au rendez-vous, je recommande.', '2025-11-04', 'Merci pour votre commentaire.', '2025-11-05', NULL, 37, 41),
(300, 1, 'Excellent, très utile.', '2025-11-08', 'Merci pour votre feedback.', '2025-11-09', NULL, 37, 18),
(301, 2, 'Pratique et facile à utiliser.', '2025-11-02', 'Merci beaucoup !', '2025-11-03', NULL, 37, 10),
(302, 1, 'Top, je rachèterai !', '2025-11-13', 'Merci pour votre confiance.', '2025-11-14', NULL, 38, 12),
(303, 2, 'Déçu par la qualité.', '2025-11-27', 'Ravis que le produit vous convienne.', '2025-11-28', NULL, 38, 40),
(304, 3, 'Excellent, très utile.', '2025-11-22', 'Merci pour votre confiance.', '2025-11-23', NULL, 38, 40),
(305, 5, 'Qualité au rendez-vous, je recommande.', '2025-11-26', 'Merci pour votre retour.', '2025-11-27', NULL, 38, 30),
(306, 5, 'Très bon rapport qualité/prix.', '2025-11-08', 'Merci pour votre retour.', '2025-11-09', NULL, 38, 28),
(307, 5, 'Top, je rachèterai !', '2025-11-15', 'Heureux que le produit vous plaise.', '2025-11-16', NULL, 38, 36),
(308, 4, 'Excellent, très utile.', '2025-11-24', 'Merci pour votre avis !', '2025-11-25', NULL, 38, 36),
(309, 1, 'Top, je rachèterai !', '2025-11-10', 'Merci beaucoup !', '2025-11-11', NULL, 38, 42),
(310, 4, 'Ne correspond pas à mes attentes.', '2025-11-15', 'Merci pour votre retour.', '2025-11-16', NULL, 38, 2),
(311, 4, 'Bonne performance et design agréable.', '2025-11-24', 'Merci pour votre retour positif.', '2025-11-25', NULL, 38, 27),
(312, 1, 'Produit robuste et durable.', '2025-11-10', 'Ravis que le produit vous convienne.', '2025-11-11', NULL, 39, 8),
(313, 2, 'Bonne performance et design agréable.', '2025-11-21', 'Merci pour votre retour.', '2025-11-22', NULL, 39, 7),
(314, 3, 'Peut être amélioré, sinon satisfait.', '2025-11-27', 'Merci pour votre confiance.', '2025-11-28', NULL, 39, 11),
(315, 1, 'Acheté pour offrir, très apprécié.', '2025-11-15', 'Merci pour votre retour positif.', '2025-11-16', NULL, 39, 34),
(316, 4, 'Moyen, espérait mieux.', '2025-11-05', 'Heureux que le produit vous plaise.', '2025-11-06', NULL, 39, 1),
(317, 4, 'Satisfaisant, conforme à la description.', '2025-11-18', 'Merci pour votre avis !', '2025-11-19', NULL, 40, 14),
(318, 5, 'Super article, livraison rapide.', '2025-11-02', 'Ravis que le produit vous convienne.', '2025-11-03', NULL, 40, 18),
(319, 5, 'Acheté pour offrir, très apprécié.', '2025-11-11', 'Merci pour votre avis !', '2025-11-12', NULL, 40, 16),
(320, 1, 'Pratique et facile à utiliser.', '2025-11-28', 'Heureux que le produit vous plaise.', '2025-11-29', NULL, 40, 35),
(321, 4, 'Correct mais un peu cher pour ce que c\'est.', '2025-11-21', 'Nous prenons note de votre remarque.', '2025-11-22', NULL, 40, 22),
(322, 2, 'Correct mais un peu cher pour ce que c\'est.', '2025-11-05', 'Merci pour votre feedback.', '2025-11-06', NULL, 40, 38),
(323, 5, 'Bonne performance et design agréable.', '2025-11-28', 'Merci pour votre confiance.', '2025-11-29', NULL, 40, 23),
(324, 3, 'Fonctionne bien, mais pourrait être amélioré.', '2025-11-04', 'Merci beaucoup !', '2025-11-05', NULL, 40, 6),
(325, 5, 'Super article, livraison rapide.', '2025-11-14', 'Merci pour votre retour.', '2025-11-15', NULL, 40, 38),
(326, 5, 'Très joli design, conforme à la photo.', '2025-11-28', 'Merci pour votre confiance.', '2025-11-29', NULL, 41, 35),
(327, 2, 'Très joli design, conforme à la photo.', '2025-11-02', 'Merci pour votre confiance.', '2025-11-03', NULL, 41, 28),
(328, 1, 'Qualité au rendez-vous, je recommande.', '2025-11-24', 'Merci pour votre commentaire.', '2025-11-25', NULL, 41, 9),
(329, 2, 'Correct mais un peu cher pour ce que c\'est.', '2025-11-30', 'Merci pour votre retour.', '2025-12-01', NULL, 41, 26),
(330, 1, 'Fonctionne bien, mais pourrait être amélioré.', '2025-11-25', 'Merci beaucoup !', '2025-11-26', NULL, 41, 38),
(331, 5, 'Service client réactif et efficace.', '2025-11-11', 'Merci pour votre retour.', '2025-11-12', NULL, 41, 22),
(332, 5, 'Ne correspond pas à mes attentes.', '2025-11-05', 'Merci beaucoup !', '2025-11-06', NULL, 41, 32),
(333, 1, 'Excellent, très utile.', '2025-11-20', 'Merci pour votre confiance.', '2025-11-21', NULL, 42, 10),
(334, 5, 'Top, je rachèterai !', '2025-11-03', 'Heureux que le produit vous plaise.', '2025-11-04', NULL, 42, 10),
(335, 5, 'Moyen, espérait mieux.', '2025-11-06', 'Nous prenons note de votre remarque.', '2025-11-07', NULL, 42, 8),
(336, 5, 'Super article, livraison rapide.', '2025-11-24', 'Nous prenons note de votre remarque.', '2025-11-25', NULL, 42, 14),
(337, 3, 'Déçu par la qualité.', '2025-11-17', 'Merci pour votre feedback.', '2025-11-18', NULL, 42, 25),
(338, 3, 'Produit correct, emballage soigné.', '2025-11-21', 'Merci pour votre retour.', '2025-11-22', NULL, 42, 29),
(339, 2, 'Ne correspond pas à mes attentes.', '2025-11-05', 'Merci pour votre retour positif.', '2025-11-06', NULL, 42, 29),
(340, 4, 'Excellent, très utile.', '2025-11-11', 'Heureux que le produit vous plaise.', '2025-11-12', NULL, 42, 45),
(341, 1, 'Produit correct, emballage soigné.', '2025-11-25', 'Heureux que le produit vous plaise.', '2025-11-26', NULL, 42, 30),
(342, 4, 'Excellent, très utile.', '2025-11-14', 'Nous prenons note de votre remarque.', '2025-11-15', NULL, 42, 2),
(343, 1, 'Bonne performance et design agréable.', '2025-11-20', 'Ravis que le produit vous convienne.', '2025-11-21', NULL, 43, 2),
(344, 5, 'Peut être amélioré, sinon satisfait.', '2025-11-02', 'Merci pour votre retour positif.', '2025-11-03', NULL, 43, 18),
(345, 4, 'Produit exceptionnel, je suis très satisfait.', '2025-11-16', 'Merci beaucoup !', '2025-11-17', NULL, 43, 19),
(346, 5, 'Déçu par la qualité.', '2025-11-17', 'Merci pour votre retour positif.', '2025-11-18', NULL, 43, 41),
(347, 3, 'Produit exceptionnel, je suis très satisfait.', '2025-11-22', 'Ravis que le produit vous convienne.', '2025-11-23', NULL, 43, 6),
(348, 5, 'Très bon rapport qualité/prix.', '2025-11-19', 'Merci beaucoup !', '2025-11-20', NULL, 43, 33),
(349, 4, 'Correct mais un peu cher pour ce que c\'est.', '2025-11-18', 'Merci pour votre retour positif.', '2025-11-19', NULL, 43, 29),
(350, 4, 'Produit exceptionnel, je suis très satisfait.', '2025-11-17', 'Merci pour votre retour positif.', '2025-11-18', NULL, 43, 14),
(351, 2, 'Correct mais un peu cher pour ce que c\'est.', '2025-11-18', 'Nous prenons note de votre remarque.', '2025-11-19', NULL, 43, 32),
(352, 2, 'Produit correct, emballage soigné.', '2025-11-04', 'Merci pour votre retour positif.', '2025-11-05', NULL, 44, 25),
(353, 1, 'Satisfaisant, conforme à la description.', '2025-11-21', 'Merci pour votre feedback.', '2025-11-22', NULL, 44, 19),
(354, 1, 'Excellent, très utile.', '2025-11-23', 'Heureux que le produit vous plaise.', '2025-11-24', NULL, 44, 23),
(355, 2, 'Pratique et facile à utiliser.', '2025-11-15', 'Merci pour votre commentaire.', '2025-11-16', NULL, 44, 32),
(356, 5, 'Satisfaisant, conforme à la description.', '2025-11-02', 'Merci pour votre confiance.', '2025-11-03', NULL, 44, 7),
(357, 1, 'Très bon rapport qualité/prix.', '2025-11-16', 'Merci pour votre retour.', '2025-11-17', NULL, 44, 8),
(358, 1, 'Top, je rachèterai !', '2025-11-26', 'Merci pour votre feedback.', '2025-11-27', NULL, 44, 45),
(359, 5, 'Peut être amélioré, sinon satisfait.', '2025-11-14', 'Merci pour votre feedback.', '2025-11-15', NULL, 45, 6),
(360, 4, 'Déçu par la qualité.', '2025-11-28', 'Ravis que le produit vous convienne.', '2025-11-29', NULL, 45, 29),
(361, 3, 'Service client réactif et efficace.', '2025-11-01', 'Merci pour votre retour.', '2025-11-02', NULL, 45, 32),
(362, 5, 'Fonctionne bien, mais pourrait être amélioré.', '2025-11-17', 'Merci pour votre commentaire.', '2025-11-18', NULL, 45, 32),
(363, 5, 'Produit exceptionnel, je suis très satisfait.', '2025-11-02', 'Merci pour votre commentaire.', '2025-11-03', NULL, 45, 26),
(364, 2, 'Produit correct, emballage soigné.', '2025-11-14', 'Ravis que le produit vous convienne.', '2025-11-15', NULL, 45, 34),
(365, 2, 'Excellent, très utile.', '2025-11-15', 'Merci beaucoup !', '2025-11-16', NULL, 45, 36),
(366, 2, 'Produit exceptionnel, je suis très satisfait.', '2025-11-26', 'Heureux que le produit vous plaise.', '2025-11-27', NULL, 45, 3),
(367, 5, 'Peut être amélioré, sinon satisfait.', '2025-11-19', 'Ravis que le produit vous convienne.', '2025-11-20', NULL, 45, 6),
(368, 5, 'Qualité au rendez-vous, je recommande.', '2025-11-09', 'Nous prenons note de votre remarque.', '2025-11-10', NULL, 45, 20),
(369, 4, 'Produit robuste et durable.', '2025-11-13', 'Heureux que le produit vous plaise.', '2025-11-14', NULL, 46, 33),
(370, 4, 'Top, je rachèterai !', '2025-11-11', 'Merci pour votre commentaire.', '2025-11-12', NULL, 46, 19),
(371, 5, 'Acheté pour offrir, très apprécié.', '2025-11-28', 'Merci pour votre retour.', '2025-11-29', NULL, 46, 12),
(372, 3, 'Moyen, espérait mieux.', '2025-11-09', 'Merci pour votre avis !', '2025-11-10', NULL, 46, 23),
(373, 1, 'Fonctionne bien, mais pourrait être amélioré.', '2025-11-29', 'Merci pour votre retour positif.', '2025-11-30', NULL, 46, 23),
(374, 2, 'Pratique et facile à utiliser.', '2025-11-26', 'Merci pour votre commentaire.', '2025-11-27', NULL, 47, 44),
(375, 2, 'Très bon rapport qualité/prix.', '2025-11-12', 'Merci pour votre confiance.', '2025-11-13', NULL, 47, 32),
(376, 2, 'Super article, livraison rapide.', '2025-11-22', 'Nous prenons note de votre remarque.', '2025-11-23', NULL, 47, 24),
(377, 1, 'Très joli design, conforme à la photo.', '2025-11-02', 'Merci pour votre avis !', '2025-11-03', NULL, 47, 34),
(378, 2, 'Top, je rachèterai !', '2025-11-30', 'Merci pour votre confiance.', '2025-12-01', NULL, 47, 40),
(379, 5, 'Correct mais un peu cher pour ce que c\'est.', '2025-11-10', 'Merci beaucoup !', '2025-11-11', NULL, 47, 1),
(380, 3, 'Satisfaisant, conforme à la description.', '2025-11-17', 'Merci pour votre feedback.', '2025-11-18', NULL, 48, 13),
(381, 4, 'Ne correspond pas à mes attentes.', '2025-11-13', 'Merci pour votre confiance.', '2025-11-14', NULL, 48, 27),
(382, 3, 'Excellent, très utile.', '2025-11-22', 'Heureux que le produit vous plaise.', '2025-11-23', NULL, 48, 28),
(383, 5, 'Produit correct, emballage soigné.', '2025-11-27', 'Merci pour votre retour positif.', '2025-11-28', NULL, 48, 44),
(384, 4, 'Fonctionne bien, mais pourrait être amélioré.', '2025-11-25', 'Merci pour votre avis !', '2025-11-26', NULL, 48, 17),
(385, 1, 'Très joli design, conforme à la photo.', '2025-11-30', 'Merci pour votre confiance.', '2025-12-01', NULL, 49, 8),
(386, 4, 'Super article, livraison rapide.', '2025-11-05', 'Merci pour votre retour positif.', '2025-11-06', NULL, 49, 5),
(387, 5, 'Correct mais un peu cher pour ce que c\'est.', '2025-11-20', 'Nous prenons note de votre remarque.', '2025-11-21', NULL, 49, 3),
(388, 3, 'Déçu par la qualité.', '2025-11-24', 'Merci beaucoup !', '2025-11-25', NULL, 49, 19),
(389, 2, 'Correct mais un peu cher pour ce que c\'est.', '2025-11-30', 'Merci pour votre confiance.', '2025-12-01', NULL, 49, 39),
(390, 2, 'Produit exceptionnel, je suis très satisfait.', '2025-11-09', 'Heureux que le produit vous plaise.', '2025-11-10', NULL, 50, 22),
(391, 1, 'Produit exceptionnel, je suis très satisfait.', '2025-11-16', 'Heureux que le produit vous plaise.', '2025-11-17', NULL, 50, 16),
(392, 5, 'Super article, livraison rapide.', '2025-11-04', 'Nous prenons note de votre remarque.', '2025-11-05', NULL, 50, 28),
(393, 2, 'Pratique et facile à utiliser.', '2025-11-26', 'Merci beaucoup !', '2025-11-27', NULL, 50, 41),
(394, 3, 'Excellent, très utile.', '2025-11-13', 'Merci beaucoup !', '2025-11-14', NULL, 50, 26),
(395, 4, 'Produit correct, emballage soigné.', '2025-11-02', 'Merci pour votre confiance.', '2025-11-03', NULL, 50, 35),
(396, 4, 'Excellent, très utile.', '2025-11-20', 'Merci pour votre retour.', '2025-11-21', NULL, 50, 2),
(397, 5, 'Peut être amélioré, sinon satisfait.', '2025-11-13', 'Merci pour votre avis !', '2025-11-14', NULL, 50, 24),
(398, 5, 'Ne correspond pas à mes attentes.', '2025-11-14', 'Ravis que le produit vous convienne.', '2025-11-15', NULL, 51, 43),
(399, 4, 'Qualité au rendez-vous, je recommande.', '2025-11-06', 'Nous prenons note de votre remarque.', '2025-11-07', NULL, 51, 44),
(400, 2, 'Qualité au rendez-vous, je recommande.', '2025-11-23', 'Merci pour votre feedback.', '2025-11-24', NULL, 51, 38),
(401, 1, 'Déçu par la qualité.', '2025-11-19', 'Ravis que le produit vous convienne.', '2025-11-20', NULL, 51, 24),
(402, 2, 'Correct mais un peu cher pour ce que c\'est.', '2025-11-03', 'Merci pour votre commentaire.', '2025-11-04', NULL, 51, 37),
(403, 4, 'Super article, livraison rapide.', '2025-11-10', 'Ravis que le produit vous convienne.', '2025-11-11', NULL, 52, 31),
(404, 2, 'Bonne performance et design agréable.', '2025-11-05', 'Merci pour votre confiance.', '2025-11-06', NULL, 52, 17),
(405, 4, 'Qualité au rendez-vous, je recommande.', '2025-11-01', 'Ravis que le produit vous convienne.', '2025-11-02', NULL, 52, 20),
(406, 3, 'Correct mais un peu cher pour ce que c\'est.', '2025-11-14', 'Heureux que le produit vous plaise.', '2025-11-15', NULL, 52, 6),
(407, 3, 'Moyen, espérait mieux.', '2025-11-06', 'Merci pour votre feedback.', '2025-11-07', NULL, 52, 23),
(408, 1, 'Très bon rapport qualité/prix.', '2025-11-14', 'Ravis que le produit vous convienne.', '2025-11-15', NULL, 52, 7),
(409, 3, 'Moyen, espérait mieux.', '2025-11-07', 'Merci pour votre retour positif.', '2025-11-08', NULL, 52, 26),
(410, 4, 'Peut être amélioré, sinon satisfait.', '2025-11-19', 'Merci beaucoup !', '2025-11-20', NULL, 52, 30),
(411, 1, 'Satisfaisant, conforme à la description.', '2025-11-27', 'Merci pour votre retour.', '2025-11-28', NULL, 52, 26),
(412, 5, 'Acheté pour offrir, très apprécié.', '2025-11-23', 'Merci pour votre confiance.', '2025-11-24', NULL, 53, 25),
(413, 5, 'Moyen, espérait mieux.', '2025-11-27', 'Merci pour votre retour positif.', '2025-11-28', NULL, 53, 43),
(414, 5, 'Ne correspond pas à mes attentes.', '2025-11-29', 'Merci pour votre commentaire.', '2025-11-30', NULL, 53, 26),
(415, 5, 'Pratique et facile à utiliser.', '2025-11-27', 'Merci pour votre commentaire.', '2025-11-28', NULL, 53, 13),
(416, 5, 'Satisfaisant, conforme à la description.', '2025-11-01', 'Merci pour votre retour positif.', '2025-11-02', NULL, 53, 36),
(417, 5, 'Bonne performance et design agréable.', '2025-11-15', 'Merci beaucoup !', '2025-11-16', NULL, 53, 10);
INSERT INTO `AVIS` (`idAvis`, `note`, `commentaire`, `dateAvis`, `reponse`, `dateReponse`, `photoAvis`, `idProduit`, `idClient`) VALUES
(418, 4, 'Acheté pour offrir, très apprécié.', '2025-11-14', 'Nous prenons note de votre remarque.', '2025-11-15', NULL, 54, 31),
(419, 3, 'Top, je rachèterai !', '2025-11-19', 'Merci pour votre commentaire.', '2025-11-20', NULL, 54, 32),
(420, 2, 'Top, je rachèterai !', '2025-11-21', 'Merci pour votre retour.', '2025-11-22', NULL, 54, 22),
(421, 1, 'Bonne performance et design agréable.', '2025-11-11', 'Merci pour votre feedback.', '2025-11-12', NULL, 54, 32),
(422, 3, 'Peut être amélioré, sinon satisfait.', '2025-11-24', 'Heureux que le produit vous plaise.', '2025-11-25', NULL, 54, 20),
(423, 3, 'Super article, livraison rapide.', '2025-11-24', 'Merci pour votre commentaire.', '2025-11-25', NULL, 54, 24),
(424, 4, 'Qualité au rendez-vous, je recommande.', '2025-11-15', 'Nous prenons note de votre remarque.', '2025-11-16', NULL, 54, 16),
(425, 4, 'Acheté pour offrir, très apprécié.', '2025-11-27', 'Heureux que le produit vous plaise.', '2025-11-28', NULL, 54, 6),
(426, 4, 'Très joli design, conforme à la photo.', '2025-11-03', 'Merci pour votre confiance.', '2025-11-04', NULL, 54, 40),
(427, 4, 'Déçu par la qualité.', '2025-11-08', 'Merci pour votre retour positif.', '2025-11-09', NULL, 54, 29),
(428, 1, 'Satisfaisant, conforme à la description.', '2025-11-22', 'Merci pour votre commentaire.', '2025-11-23', NULL, 55, 13),
(429, 4, 'Déçu par la qualité.', '2025-11-21', 'Merci pour votre feedback.', '2025-11-22', NULL, 55, 19),
(430, 1, 'Excellent, très utile.', '2025-11-17', 'Merci pour votre commentaire.', '2025-11-18', NULL, 55, 29),
(431, 2, 'Très bon rapport qualité/prix.', '2025-11-29', 'Merci pour votre commentaire.', '2025-11-30', NULL, 55, 21),
(432, 5, 'Produit robuste et durable.', '2025-11-19', 'Ravis que le produit vous convienne.', '2025-11-20', NULL, 55, 16),
(433, 4, 'Top, je rachèterai !', '2025-11-05', 'Merci pour votre retour positif.', '2025-11-06', NULL, 56, 18),
(434, 1, 'Excellent, très utile.', '2025-11-21', 'Ravis que le produit vous convienne.', '2025-11-22', NULL, 56, 13),
(435, 1, 'Top, je rachèterai !', '2025-11-30', 'Nous prenons note de votre remarque.', '2025-12-01', NULL, 56, 25),
(436, 3, 'Très bon rapport qualité/prix.', '2025-11-24', 'Merci pour votre retour positif.', '2025-11-25', NULL, 56, 24),
(437, 2, 'Super article, livraison rapide.', '2025-11-04', 'Ravis que le produit vous convienne.', '2025-11-05', NULL, 56, 18),
(438, 1, 'Peut être amélioré, sinon satisfait.', '2025-11-10', 'Merci pour votre confiance.', '2025-11-11', NULL, 56, 16),
(439, 2, 'Produit robuste et durable.', '2025-11-01', 'Merci beaucoup !', '2025-11-02', NULL, 56, 28),
(440, 5, 'Qualité au rendez-vous, je recommande.', '2025-11-17', 'Merci pour votre confiance.', '2025-11-18', NULL, 57, 22),
(441, 3, 'Excellent, très utile.', '2025-11-05', 'Merci pour votre confiance.', '2025-11-06', NULL, 57, 15),
(442, 3, 'Super article, livraison rapide.', '2025-11-29', 'Merci pour votre confiance.', '2025-11-30', NULL, 57, 14),
(443, 5, 'Satisfaisant, conforme à la description.', '2025-11-06', 'Merci beaucoup !', '2025-11-07', NULL, 57, 10),
(444, 2, 'Ne correspond pas à mes attentes.', '2025-11-14', 'Merci beaucoup !', '2025-11-15', NULL, 57, 33),
(445, 3, 'Ne correspond pas à mes attentes.', '2025-11-04', 'Merci pour votre commentaire.', '2025-11-05', NULL, 57, 25),
(446, 1, 'Service client réactif et efficace.', '2025-11-14', 'Nous prenons note de votre remarque.', '2025-11-15', NULL, 57, 21),
(447, 2, 'Excellent, très utile.', '2025-11-02', 'Merci beaucoup !', '2025-11-03', NULL, 57, 27),
(448, 5, 'Produit robuste et durable.', '2025-11-08', 'Merci pour votre feedback.', '2025-11-09', NULL, 57, 27),
(449, 2, 'Qualité au rendez-vous, je recommande.', '2025-11-04', 'Merci beaucoup !', '2025-11-05', NULL, 58, 8),
(450, 3, 'Satisfaisant, conforme à la description.', '2025-11-08', 'Merci pour votre confiance.', '2025-11-09', NULL, 58, 11),
(451, 3, 'Déçu par la qualité.', '2025-11-22', 'Heureux que le produit vous plaise.', '2025-11-23', NULL, 58, 37),
(452, 5, 'Satisfaisant, conforme à la description.', '2025-11-07', 'Merci pour votre avis !', '2025-11-08', NULL, 58, 8),
(453, 5, 'Fonctionne bien, mais pourrait être amélioré.', '2025-11-24', 'Merci pour votre retour.', '2025-11-25', NULL, 58, 40),
(454, 2, 'Acheté pour offrir, très apprécié.', '2025-11-21', 'Nous prenons note de votre remarque.', '2025-11-22', NULL, 58, 35),
(455, 5, 'Très bon rapport qualité/prix.', '2025-11-25', 'Merci pour votre feedback.', '2025-11-26', NULL, 58, 23),
(456, 4, 'Très bon rapport qualité/prix.', '2025-11-11', 'Merci pour votre retour positif.', '2025-11-12', NULL, 59, 13),
(457, 1, 'Très bon rapport qualité/prix.', '2025-11-17', 'Heureux que le produit vous plaise.', '2025-11-18', NULL, 59, 10),
(458, 1, 'Peut être amélioré, sinon satisfait.', '2025-11-16', 'Heureux que le produit vous plaise.', '2025-11-17', NULL, 59, 34),
(459, 3, 'Moyen, espérait mieux.', '2025-11-24', 'Merci pour votre commentaire.', '2025-11-25', NULL, 59, 4),
(460, 4, 'Moyen, espérait mieux.', '2025-11-19', 'Merci pour votre commentaire.', '2025-11-20', NULL, 59, 12),
(461, 2, 'Produit exceptionnel, je suis très satisfait.', '2025-11-03', 'Ravis que le produit vous convienne.', '2025-11-04', NULL, 59, 36),
(462, 2, 'Excellent, très utile.', '2025-11-14', 'Merci pour votre avis !', '2025-11-15', NULL, 59, 45),
(463, 4, 'Moyen, espérait mieux.', '2025-11-06', 'Merci pour votre avis !', '2025-11-07', NULL, 59, 15),
(464, 4, 'Correct mais un peu cher pour ce que c\'est.', '2025-11-16', 'Nous prenons note de votre remarque.', '2025-11-17', NULL, 59, 38),
(465, 2, 'Produit robuste et durable.', '2025-11-25', 'Nous prenons note de votre remarque.', '2025-11-26', NULL, 59, 22),
(466, 4, 'Excellent, très utile.', '2025-11-14', 'Merci pour votre confiance.', '2025-11-15', NULL, 60, 43),
(467, 4, 'Ne correspond pas à mes attentes.', '2025-11-12', 'Merci beaucoup !', '2025-11-13', NULL, 60, 38),
(468, 5, 'Bonne performance et design agréable.', '2025-11-02', 'Merci pour votre retour.', '2025-11-03', NULL, 60, 20),
(469, 3, 'Satisfaisant, conforme à la description.', '2025-11-16', 'Heureux que le produit vous plaise.', '2025-11-17', NULL, 60, 27),
(470, 5, 'Produit exceptionnel, je suis très satisfait.', '2025-11-27', 'Merci pour votre retour.', '2025-11-28', NULL, 60, 21),
(471, 2, 'Satisfaisant, conforme à la description.', '2025-11-02', 'Merci pour votre avis !', '2025-11-03', NULL, 60, 8),
(472, 1, 'Déçu par la qualité.', '2025-11-01', 'Heureux que le produit vous plaise.', '2025-11-02', NULL, 60, 4),
(473, 3, 'Acheté pour offrir, très apprécié.', '2025-11-14', 'Merci beaucoup !', '2025-11-15', NULL, 60, 5),
(474, 1, 'Ne correspond pas à mes attentes.', '2025-11-24', 'Heureux que le produit vous plaise.', '2025-11-25', NULL, 60, 9),
(475, 3, 'Ne correspond pas à mes attentes.', '2025-11-16', 'Merci pour votre commentaire.', '2025-11-17', NULL, 61, 37),
(476, 4, 'Ne correspond pas à mes attentes.', '2025-11-21', 'Merci pour votre retour.', '2025-11-22', NULL, 61, 33),
(477, 2, 'Top, je rachèterai !', '2025-11-03', 'Merci pour votre feedback.', '2025-11-04', NULL, 61, 37),
(478, 1, 'Peut être amélioré, sinon satisfait.', '2025-11-14', 'Merci pour votre retour positif.', '2025-11-15', NULL, 61, 7),
(479, 1, 'Top, je rachèterai !', '2025-11-30', 'Merci pour votre confiance.', '2025-12-01', NULL, 61, 8),
(480, 5, 'Satisfaisant, conforme à la description.', '2025-11-30', 'Merci pour votre avis !', '2025-12-01', NULL, 62, 38),
(481, 1, 'Très bon rapport qualité/prix.', '2025-11-10', 'Merci pour votre retour.', '2025-11-11', NULL, 62, 1),
(482, 4, 'Top, je rachèterai !', '2025-11-01', 'Merci pour votre avis !', '2025-11-02', NULL, 62, 35),
(483, 4, 'Acheté pour offrir, très apprécié.', '2025-11-21', 'Merci pour votre avis !', '2025-11-22', NULL, 62, 16),
(484, 2, 'Produit exceptionnel, je suis très satisfait.', '2025-11-14', 'Merci pour votre confiance.', '2025-11-15', NULL, 62, 10),
(485, 5, 'Bonne performance et design agréable.', '2025-11-05', 'Merci pour votre retour positif.', '2025-11-06', NULL, 63, 11),
(486, 3, 'Très joli design, conforme à la photo.', '2025-11-28', 'Merci pour votre confiance.', '2025-11-29', NULL, 63, 17),
(487, 1, 'Ne correspond pas à mes attentes.', '2025-11-06', 'Heureux que le produit vous plaise.', '2025-11-07', NULL, 63, 38),
(488, 4, 'Correct mais un peu cher pour ce que c\'est.', '2025-11-16', 'Nous prenons note de votre remarque.', '2025-11-17', NULL, 63, 10),
(489, 1, 'Bonne performance et design agréable.', '2025-11-14', 'Merci pour votre confiance.', '2025-11-15', NULL, 63, 24),
(490, 2, 'Super article, livraison rapide.', '2025-11-20', 'Merci pour votre retour positif.', '2025-11-21', NULL, 63, 44),
(491, 4, 'Produit correct, emballage soigné.', '2025-11-01', 'Merci pour votre confiance.', '2025-11-02', NULL, 63, 33),
(492, 5, 'Produit correct, emballage soigné.', '2025-11-16', 'Merci pour votre confiance.', '2025-11-17', NULL, 64, 7),
(493, 1, 'Fonctionne bien, mais pourrait être amélioré.', '2025-11-28', 'Merci beaucoup !', '2025-11-29', NULL, 64, 12),
(494, 2, 'Très joli design, conforme à la photo.', '2025-11-22', 'Ravis que le produit vous convienne.', '2025-11-23', NULL, 64, 10),
(495, 3, 'Déçu par la qualité.', '2025-11-18', 'Merci pour votre commentaire.', '2025-11-19', NULL, 64, 44),
(496, 2, 'Bonne performance et design agréable.', '2025-11-01', 'Merci pour votre feedback.', '2025-11-02', NULL, 64, 6),
(497, 5, 'Produit robuste et durable.', '2025-11-22', 'Merci pour votre confiance.', '2025-11-23', NULL, 64, 45),
(498, 5, 'Moyen, espérait mieux.', '2025-11-21', 'Merci pour votre avis !', '2025-11-22', NULL, 64, 23),
(499, 1, 'Top, je rachèterai !', '2025-11-18', 'Merci pour votre feedback.', '2025-11-19', NULL, 64, 12),
(500, 3, 'Fonctionne bien, mais pourrait être amélioré.', '2025-11-13', 'Merci pour votre retour positif.', '2025-11-14', NULL, 64, 40),
(501, 5, 'Top, je rachèterai !', '2025-11-21', 'Merci pour votre feedback.', '2025-11-22', NULL, 64, 26),
(502, 2, 'Bonne performance et design agréable.', '2025-11-15', 'Merci pour votre confiance.', '2025-11-16', NULL, 65, 32),
(503, 4, 'Satisfaisant, conforme à la description.', '2025-11-11', 'Merci pour votre confiance.', '2025-11-12', NULL, 65, 27),
(504, 5, 'Qualité au rendez-vous, je recommande.', '2025-11-04', 'Heureux que le produit vous plaise.', '2025-11-05', NULL, 65, 21),
(505, 2, 'Produit robuste et durable.', '2025-11-28', 'Heureux que le produit vous plaise.', '2025-11-29', NULL, 65, 44),
(506, 4, 'Bonne performance et design agréable.', '2025-11-15', 'Ravis que le produit vous convienne.', '2025-11-16', NULL, 65, 21),
(507, 5, 'Correct mais un peu cher pour ce que c\'est.', '2025-11-18', 'Merci pour votre avis !', '2025-11-19', NULL, 65, 4),
(508, 2, 'Déçu par la qualité.', '2025-11-02', 'Merci beaucoup !', '2025-11-03', NULL, 65, 15),
(509, 4, 'Top, je rachèterai !', '2025-11-08', 'Nous prenons note de votre remarque.', '2025-11-09', NULL, 65, 7),
(510, 3, 'Produit exceptionnel, je suis très satisfait.', '2025-11-04', 'Merci pour votre avis !', '2025-11-05', NULL, 65, 35),
(511, 3, 'Produit robuste et durable.', '2025-11-10', 'Merci pour votre avis !', '2025-11-11', NULL, 65, 22),
(512, 3, 'Très bon rapport qualité/prix.', '2025-11-15', 'Merci beaucoup !', '2025-11-16', NULL, 66, 5),
(513, 2, 'Déçu par la qualité.', '2025-11-14', 'Merci pour votre retour.', '2025-11-15', NULL, 66, 29),
(514, 2, 'Ne correspond pas à mes attentes.', '2025-11-03', 'Ravis que le produit vous convienne.', '2025-11-04', NULL, 66, 1),
(515, 2, 'Pratique et facile à utiliser.', '2025-11-02', 'Merci pour votre retour.', '2025-11-03', NULL, 66, 34),
(516, 2, 'Moyen, espérait mieux.', '2025-11-11', 'Merci pour votre commentaire.', '2025-11-12', NULL, 66, 20),
(517, 4, 'Bonne performance et design agréable.', '2025-11-28', 'Ravis que le produit vous convienne.', '2025-11-29', NULL, 66, 26),
(518, 3, 'Ne correspond pas à mes attentes.', '2025-11-19', 'Merci pour votre retour positif.', '2025-11-20', NULL, 66, 21),
(519, 1, 'Produit exceptionnel, je suis très satisfait.', '2025-11-10', 'Merci pour votre retour.', '2025-11-11', NULL, 66, 1),
(520, 1, 'Correct mais un peu cher pour ce que c\'est.', '2025-11-17', 'Merci pour votre feedback.', '2025-11-18', NULL, 67, 45),
(521, 5, 'Fonctionne bien, mais pourrait être amélioré.', '2025-11-06', 'Merci pour votre avis !', '2025-11-07', NULL, 67, 39),
(522, 4, 'Top, je rachèterai !', '2025-11-18', 'Merci pour votre retour.', '2025-11-19', NULL, 67, 11),
(523, 4, 'Excellent, très utile.', '2025-11-25', 'Heureux que le produit vous plaise.', '2025-11-26', NULL, 67, 32),
(524, 4, 'Moyen, espérait mieux.', '2025-11-27', 'Merci beaucoup !', '2025-11-28', NULL, 67, 31),
(525, 4, 'Ne correspond pas à mes attentes.', '2025-11-26', 'Merci pour votre commentaire.', '2025-11-27', NULL, 67, 3),
(526, 1, 'Produit robuste et durable.', '2025-11-24', 'Heureux que le produit vous plaise.', '2025-11-25', NULL, 68, 28),
(527, 3, 'Produit robuste et durable.', '2025-11-15', 'Merci pour votre confiance.', '2025-11-16', NULL, 68, 5),
(528, 1, 'Déçu par la qualité.', '2025-11-03', 'Heureux que le produit vous plaise.', '2025-11-04', NULL, 68, 2),
(529, 2, 'Satisfaisant, conforme à la description.', '2025-11-02', 'Nous prenons note de votre remarque.', '2025-11-03', NULL, 68, 24),
(530, 1, 'Très joli design, conforme à la photo.', '2025-11-05', 'Merci pour votre avis !', '2025-11-06', NULL, 68, 30),
(531, 4, 'Produit robuste et durable.', '2025-11-20', 'Merci beaucoup !', '2025-11-21', NULL, 68, 15),
(532, 2, 'Top, je rachèterai !', '2025-11-23', 'Merci pour votre retour.', '2025-11-24', NULL, 69, 33),
(533, 1, 'Produit exceptionnel, je suis très satisfait.', '2025-11-18', 'Merci pour votre feedback.', '2025-11-19', NULL, 69, 13),
(534, 3, 'Acheté pour offrir, très apprécié.', '2025-11-10', 'Merci pour votre commentaire.', '2025-11-11', NULL, 69, 22),
(535, 1, 'Acheté pour offrir, très apprécié.', '2025-11-29', 'Heureux que le produit vous plaise.', '2025-11-30', NULL, 69, 38),
(536, 4, 'Pratique et facile à utiliser.', '2025-11-24', 'Merci beaucoup !', '2025-11-25', NULL, 69, 44),
(537, 5, 'Produit exceptionnel, je suis très satisfait.', '2025-11-12', 'Merci pour votre confiance.', '2025-11-13', NULL, 69, 24),
(538, 4, 'Qualité au rendez-vous, je recommande.', '2025-11-24', 'Heureux que le produit vous plaise.', '2025-11-25', NULL, 69, 5),
(539, 3, 'Excellent, très utile.', '2025-11-01', 'Ravis que le produit vous convienne.', '2025-11-02', NULL, 69, 27),
(540, 3, 'Déçu par la qualité.', '2025-11-06', 'Ravis que le produit vous convienne.', '2025-11-07', NULL, 69, 12),
(541, 5, 'Très joli design, conforme à la photo.', '2025-11-24', 'Merci pour votre retour positif.', '2025-11-25', NULL, 69, 13),
(542, 4, 'Satisfaisant, conforme à la description.', '2025-11-06', 'Nous prenons note de votre remarque.', '2025-11-07', NULL, 70, 6),
(543, 1, 'Peut être amélioré, sinon satisfait.', '2025-11-16', 'Nous prenons note de votre remarque.', '2025-11-17', NULL, 70, 17),
(544, 3, 'Déçu par la qualité.', '2025-11-21', 'Merci pour votre commentaire.', '2025-11-22', NULL, 70, 36),
(545, 1, 'Fonctionne bien, mais pourrait être amélioré.', '2025-11-28', 'Ravis que le produit vous convienne.', '2025-11-29', NULL, 70, 4),
(546, 2, 'Service client réactif et efficace.', '2025-11-26', 'Heureux que le produit vous plaise.', '2025-11-27', NULL, 70, 39),
(547, 2, 'Pratique et facile à utiliser.', '2025-11-08', 'Merci pour votre confiance.', '2025-11-09', NULL, 70, 35),
(548, 1, 'Peut être amélioré, sinon satisfait.', '2025-11-07', 'Merci pour votre retour.', '2025-11-08', NULL, 71, 44),
(549, 4, 'Satisfaisant, conforme à la description.', '2025-11-12', 'Merci pour votre confiance.', '2025-11-13', NULL, 71, 34),
(550, 4, 'Peut être amélioré, sinon satisfait.', '2025-11-13', 'Merci beaucoup !', '2025-11-14', NULL, 71, 12),
(551, 2, 'Très joli design, conforme à la photo.', '2025-11-27', 'Merci beaucoup !', '2025-11-28', NULL, 71, 41),
(552, 5, 'Qualité au rendez-vous, je recommande.', '2025-11-22', 'Merci pour votre commentaire.', '2025-11-23', NULL, 71, 8),
(553, 5, 'Service client réactif et efficace.', '2025-11-17', 'Merci pour votre retour.', '2025-11-18', NULL, 71, 24),
(554, 5, 'Très joli design, conforme à la photo.', '2025-11-21', 'Merci pour votre confiance.', '2025-11-22', NULL, 71, 26),
(555, 1, 'Déçu par la qualité.', '2025-11-05', 'Merci pour votre avis !', '2025-11-06', NULL, 71, 21),
(556, 5, 'Qualité au rendez-vous, je recommande.', '2025-11-13', 'Heureux que le produit vous plaise.', '2025-11-14', NULL, 72, 3),
(557, 2, 'Peut être amélioré, sinon satisfait.', '2025-11-01', 'Merci pour votre feedback.', '2025-11-02', NULL, 72, 37),
(558, 3, 'Qualité au rendez-vous, je recommande.', '2025-11-04', 'Ravis que le produit vous convienne.', '2025-11-05', NULL, 72, 38),
(559, 3, 'Bonne performance et design agréable.', '2025-11-04', 'Merci pour votre commentaire.', '2025-11-05', NULL, 72, 24),
(560, 5, 'Excellent, très utile.', '2025-11-18', 'Merci pour votre confiance.', '2025-11-19', NULL, 72, 14),
(561, 4, 'Excellent, très utile.', '2025-11-22', 'Merci pour votre commentaire.', '2025-11-23', NULL, 72, 28),
(562, 3, 'Produit robuste et durable.', '2025-11-02', 'Nous prenons note de votre remarque.', '2025-11-03', NULL, 72, 42),
(563, 5, 'Déçu par la qualité.', '2025-11-27', 'Merci pour votre avis !', '2025-11-28', NULL, 72, 20),
(564, 3, 'Qualité au rendez-vous, je recommande.', '2025-11-01', 'Heureux que le produit vous plaise.', '2025-11-02', NULL, 72, 21),
(565, 4, 'Très joli design, conforme à la photo.', '2025-11-20', 'Heureux que le produit vous plaise.', '2025-11-21', NULL, 72, 21),
(566, 5, 'Bonne performance et design agréable.', '2025-11-27', 'Merci pour votre retour.', '2025-11-28', NULL, 73, 24),
(567, 1, 'Produit exceptionnel, je suis très satisfait.', '2025-11-21', 'Merci pour votre confiance.', '2025-11-22', NULL, 73, 41),
(568, 1, 'Service client réactif et efficace.', '2025-11-24', 'Merci pour votre confiance.', '2025-11-25', NULL, 73, 15),
(569, 3, 'Satisfaisant, conforme à la description.', '2025-11-23', 'Nous prenons note de votre remarque.', '2025-11-24', NULL, 73, 22),
(570, 2, 'Service client réactif et efficace.', '2025-11-10', 'Merci pour votre retour positif.', '2025-11-11', NULL, 73, 14),
(571, 1, 'Peut être amélioré, sinon satisfait.', '2025-11-04', 'Ravis que le produit vous convienne.', '2025-11-05', NULL, 73, 20),
(572, 2, 'Ne correspond pas à mes attentes.', '2025-11-05', 'Merci pour votre confiance.', '2025-11-06', NULL, 73, 32),
(573, 3, 'Peut être amélioré, sinon satisfait.', '2025-11-04', 'Merci beaucoup !', '2025-11-05', NULL, 73, 2),
(574, 1, 'Service client réactif et efficace.', '2025-11-19', 'Merci beaucoup !', '2025-11-20', NULL, 73, 18),
(575, 3, 'Ne correspond pas à mes attentes.', '2025-11-13', 'Merci pour votre confiance.', '2025-11-14', NULL, 74, 44),
(576, 5, 'Super article, livraison rapide.', '2025-11-04', 'Ravis que le produit vous convienne.', '2025-11-05', NULL, 74, 11),
(577, 4, 'Très bon rapport qualité/prix.', '2025-11-16', 'Heureux que le produit vous plaise.', '2025-11-17', NULL, 74, 21),
(578, 3, 'Acheté pour offrir, très apprécié.', '2025-11-28', 'Nous prenons note de votre remarque.', '2025-11-29', NULL, 74, 16),
(579, 5, 'Excellent, très utile.', '2025-11-17', 'Merci pour votre confiance.', '2025-11-18', NULL, 74, 6),
(580, 1, 'Très bon rapport qualité/prix.', '2025-11-08', 'Merci pour votre commentaire.', '2025-11-09', NULL, 74, 25),
(581, 5, 'Très bon rapport qualité/prix.', '2025-11-14', 'Merci pour votre retour positif.', '2025-11-15', NULL, 74, 15),
(582, 5, 'Qualité au rendez-vous, je recommande.', '2025-11-17', 'Merci pour votre retour positif.', '2025-11-18', NULL, 74, 3),
(583, 3, 'Ne correspond pas à mes attentes.', '2025-11-22', 'Ravis que le produit vous convienne.', '2025-11-23', NULL, 74, 40),
(584, 5, 'Produit correct, emballage soigné.', '2025-11-14', 'Merci pour votre retour positif.', '2025-11-15', NULL, 75, 36),
(585, 3, 'Excellent, très utile.', '2025-11-10', 'Ravis que le produit vous convienne.', '2025-11-11', NULL, 75, 26),
(586, 4, 'Très joli design, conforme à la photo.', '2025-11-03', 'Merci beaucoup !', '2025-11-04', NULL, 75, 29),
(587, 3, 'Produit exceptionnel, je suis très satisfait.', '2025-11-11', 'Merci pour votre avis !', '2025-11-12', NULL, 75, 10),
(588, 2, 'Moyen, espérait mieux.', '2025-11-07', 'Merci pour votre confiance.', '2025-11-08', NULL, 75, 25),
(589, 4, 'Moyen, espérait mieux.', '2025-11-29', 'Merci pour votre confiance.', '2025-11-30', NULL, 75, 21),
(590, 1, 'Super article, livraison rapide.', '2025-11-08', 'Merci pour votre confiance.', '2025-11-09', NULL, 75, 1),
(591, 2, 'Satisfaisant, conforme à la description.', '2025-11-24', 'Merci pour votre retour positif.', '2025-11-25', NULL, 75, 1),
(592, 2, 'Déçu par la qualité.', '2025-11-02', 'Heureux que le produit vous plaise.', '2025-11-03', NULL, 76, 28),
(593, 5, 'Ne correspond pas à mes attentes.', '2025-11-26', 'Merci pour votre retour.', '2025-11-27', NULL, 76, 42),
(594, 3, 'Produit robuste et durable.', '2025-11-06', 'Ravis que le produit vous convienne.', '2025-11-07', NULL, 76, 44),
(595, 3, 'Produit correct, emballage soigné.', '2025-11-24', 'Nous prenons note de votre remarque.', '2025-11-25', NULL, 76, 37),
(596, 4, 'Produit robuste et durable.', '2025-11-27', 'Merci beaucoup !', '2025-11-28', NULL, 76, 35),
(597, 5, 'Produit exceptionnel, je suis très satisfait.', '2025-11-27', 'Heureux que le produit vous plaise.', '2025-11-28', NULL, 77, 21),
(598, 2, 'Produit correct, emballage soigné.', '2025-11-19', 'Merci pour votre feedback.', '2025-11-20', NULL, 77, 6),
(599, 5, 'Déçu par la qualité.', '2025-11-22', 'Merci pour votre commentaire.', '2025-11-23', NULL, 77, 31),
(600, 4, 'Acheté pour offrir, très apprécié.', '2025-11-15', 'Merci pour votre feedback.', '2025-11-16', NULL, 77, 39),
(601, 2, 'Fonctionne bien, mais pourrait être amélioré.', '2025-11-06', 'Ravis que le produit vous convienne.', '2025-11-07', NULL, 77, 28),
(602, 3, 'Super article, livraison rapide.', '2025-11-26', 'Merci pour votre avis !', '2025-11-27', NULL, 77, 14),
(603, 1, 'Qualité au rendez-vous, je recommande.', '2025-11-04', 'Merci pour votre feedback.', '2025-11-05', NULL, 77, 27),
(604, 4, 'Fonctionne bien, mais pourrait être amélioré.', '2025-11-05', 'Merci beaucoup !', '2025-11-06', NULL, 78, 24),
(605, 4, 'Très bon rapport qualité/prix.', '2025-11-14', 'Merci pour votre avis !', '2025-11-15', NULL, 78, 23),
(606, 1, 'Déçu par la qualité.', '2025-11-05', 'Merci pour votre retour positif.', '2025-11-06', NULL, 78, 44),
(607, 2, 'Peut être amélioré, sinon satisfait.', '2025-11-04', 'Merci pour votre confiance.', '2025-11-05', NULL, 78, 29),
(608, 5, 'Ne correspond pas à mes attentes.', '2025-11-19', 'Merci pour votre retour positif.', '2025-11-20', NULL, 78, 42),
(609, 4, 'Produit robuste et durable.', '2025-11-06', 'Merci pour votre retour positif.', '2025-11-07', NULL, 78, 45),
(610, 3, 'Produit exceptionnel, je suis très satisfait.', '2025-11-14', 'Nous prenons note de votre remarque.', '2025-11-15', NULL, 78, 24),
(611, 1, 'Qualité au rendez-vous, je recommande.', '2025-11-14', 'Heureux que le produit vous plaise.', '2025-11-15', NULL, 78, 16),
(612, 1, 'Fonctionne bien, mais pourrait être amélioré.', '2025-11-05', 'Merci pour votre commentaire.', '2025-11-06', NULL, 78, 15),
(613, 1, 'Excellent, très utile.', '2025-11-04', 'Nous prenons note de votre remarque.', '2025-11-05', NULL, 79, 35),
(614, 1, 'Correct mais un peu cher pour ce que c\'est.', '2025-11-03', 'Merci pour votre confiance.', '2025-11-04', NULL, 79, 44),
(615, 5, 'Fonctionne bien, mais pourrait être amélioré.', '2025-11-07', 'Nous prenons note de votre remarque.', '2025-11-08', NULL, 79, 15),
(616, 5, 'Pratique et facile à utiliser.', '2025-11-25', 'Merci pour votre avis !', '2025-11-26', NULL, 79, 18),
(617, 5, 'Pratique et facile à utiliser.', '2025-11-04', 'Nous prenons note de votre remarque.', '2025-11-05', NULL, 79, 25),
(618, 2, 'Très joli design, conforme à la photo.', '2025-11-15', 'Merci pour votre feedback.', '2025-11-16', NULL, 79, 40),
(619, 1, 'Très joli design, conforme à la photo.', '2025-11-27', 'Merci pour votre retour positif.', '2025-11-28', NULL, 80, 32),
(620, 1, 'Bonne performance et design agréable.', '2025-11-14', 'Merci pour votre retour positif.', '2025-11-15', NULL, 80, 33),
(621, 3, 'Correct mais un peu cher pour ce que c\'est.', '2025-11-10', 'Merci pour votre commentaire.', '2025-11-11', NULL, 80, 30),
(622, 5, 'Moyen, espérait mieux.', '2025-11-21', 'Merci pour votre confiance.', '2025-11-22', NULL, 80, 1),
(623, 5, 'Moyen, espérait mieux.', '2025-11-30', 'Heureux que le produit vous plaise.', '2025-12-01', NULL, 80, 19),
(624, 2, 'Correct mais un peu cher pour ce que c\'est.', '2025-11-13', 'Merci beaucoup !', '2025-11-14', NULL, 80, 30),
(626, 4, 'Plutôt correct en vrai cette épée légendaire !', '2026-01-04', NULL, NULL, NULL, 2, 51),
(629, 4, 'Trop dark Sasuke à mon goût.', '2026-01-05', NULL, NULL, NULL, 5, 58),
(630, 0, 'Je ne comprend pas, j\'ai reçu du scotch ????', '2026-01-05', NULL, NULL, NULL, 2, 57),
(631, 3, 'Un bâton vraiment de qualité, il m\'a sauvé la vie deux fois lors de ma dernière excursion dans le donjon interdit, cependant il semble déjà un peu usé...', '2026-01-05', NULL, NULL, NULL, 3, 57),
(632, 0, 'caca', '2026-01-06', NULL, NULL, NULL, 17, 60),
(633, 5, 'Pas mal, pas mal', '2026-01-06', NULL, NULL, NULL, 3, 58),
(634, 5, 'Absolute cinema !!! Je suis un véritable chevalier maintenant !!!', '2026-01-06', 'Merci pour votre retour.', '2026-01-07', NULL, 2, 62),
(635, 4, 'Pas mal pas mal...', '2026-01-06', NULL, NULL, NULL, 2, 63),
(636, 1, 'NULLE NN JE RIGOL', '2026-01-07', NULL, NULL, NULL, 59, 64),
(637, 1, 'Vraiment choqué de la puissance des sorts dans cet anneau, il faudrait prévenir que ce produit n\'est pas fait pour les enfants ! Avoir un lance-flamme au bout d\'un doigt n\'était pas le plan initial pour mon fils ! Surtout que ma voiture est HS maintenant...', '2026-01-07', NULL, NULL, NULL, 23, 65),
(638, 5, 'Utile.', '2026-01-07', NULL, NULL, NULL, 19, 57),
(639, 5, 'Que ceci soit ta première leçon. Je n’ai pas d’amour pour toi et ton peuple. Au contraire, mon intention est de rayer l’humanité de la surface de cette planète. Et ne t’y trompe pas, j’ai les moyens d’y parvenir..\" - Une certaine liche', '2026-01-07', NULL, NULL, NULL, 4, 57),
(640, 4, 'Le drip est réel !', '2026-01-07', NULL, NULL, NULL, 79, 57),
(641, 5, 'Et un de plus pour ma collection hehehe...', '2026-01-07', NULL, NULL, NULL, 74, 57),
(642, 3, 'Je ne sais pas comment expliquer, mais depuis que j\'ai acheté cet Ocarina, je vois la lune différemment, sauf que les autres la voient normalement...', '2026-01-07', NULL, NULL, NULL, 61, 57),
(643, 5, 'Hype moment et aura (moi bloquant le souffle d\'un réacteur de fusée)', '2026-01-07', NULL, NULL, NULL, 16, 57),
(644, 5, 'J\'ai réussi à arrêter un feu de forêt grâce à ce livre !', '2026-01-07', NULL, NULL, NULL, 30, 57),
(645, 1, 'qsdqss', '2026-01-07', NULL, NULL, NULL, 14, 64),
(646, 5, 'Parfait pour réveiller mes Ronflex de compagnie, en plus d\'être un super instrument pour les débutants en musique !', '2026-01-10', NULL, NULL, NULL, 81, 58),
(647, 4, 'Je suis trop content, je peux enfin aller à Parmanie !!!', '2026-01-10', NULL, NULL, NULL, 81, 69),
(648, 4, 'Bien.', '2026-01-10', NULL, NULL, NULL, 4, 69),
(649, 5, 'Hype moment & aura !', '2026-01-10', NULL, NULL, NULL, 15, 69),
(650, 4, 'J\'ai eu le courage d\'écrire ce message.', '2026-01-11', NULL, NULL, NULL, 57, 57),
(651, 1, 'Je crains que ronflex se soit emparer de la flute...', '2026-01-11', NULL, NULL, NULL, 81, 70);

--
-- Déclencheurs `AVIS`
--
DELIMITER $$
CREATE TRIGGER `t_d_avis_maj_noteMoyenne` AFTER DELETE ON `AVIS` FOR EACH ROW BEGIN
    -- CAS DELETE : OLD.idProduit correspond au produit de l'avis supprimé
    -- On calcule la moyenne de tous les avis restants pour ce produit
    UPDATE PRODUIT
    SET noteMoyenne = ROUND((
        SELECT AVG(note)
        FROM AVIS
        WHERE idProduit = OLD.idProduit
    ), 1)
    WHERE idProduit = OLD.idProduit;
END
$$
DELIMITER ;
DELIMITER $$
CREATE TRIGGER `t_iu_avis_maj_noteMoyenne` AFTER INSERT ON `AVIS` FOR EACH ROW BEGIN
    -- CAS INSERT : NEW.idProduit correspond au produit de l'avis inséré
    -- On calcule la moyenne de tous les avis pour ce produit
    UPDATE PRODUIT
    SET noteMoyenne = ROUND((
        SELECT AVG(note)
        FROM AVIS
        WHERE idProduit = NEW.idProduit
    ), 1)
    WHERE idProduit = NEW.idProduit;
END
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Structure de la table `CARTE_BANCAIRE`
--

CREATE TABLE `CARTE_BANCAIRE` (
  `idCarte` int NOT NULL,
  `cardToken` varchar(100) NOT NULL,
  `cardLast4` char(4) NOT NULL,
  `cardBrand` varchar(30) NOT NULL,
  `titulaireCarte` varchar(100) NOT NULL,
  `dateExp` varchar(7) NOT NULL,
  `idClient` int DEFAULT NULL,
  `dateAjout` date NOT NULL,
  `isActive` tinyint(1) DEFAULT '1'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Déchargement des données de la table `CARTE_BANCAIRE`
--

INSERT INTO `CARTE_BANCAIRE` (`idCarte`, `cardToken`, `cardLast4`, `cardBrand`, `titulaireCarte`, `dateExp`, `idClient`, `dateAjout`, `isActive`) VALUES
(1, 'tok_1A2B3C4D', '1234', 'Visa', 'Alice Dupont', '12/25', 1, '2025-12-10', 1),
(2, 'tok_2B3C4D5E', '5678', 'MasterCard', 'Bob Martin', '11/24', 2, '2025-12-10', 1),
(3, 'tok_3C4D5E6F', '9012', 'Visa', 'Carole Petit', '08/26', 3, '2025-12-10', 1),
(4, 'tok_4D5E6F7G', '3456', 'American Express', 'David Laurent', '05/25', 4, '2025-12-10', 1),
(5, 'tok_5E6F7G8H', '7890', 'MasterCard', 'Emma Girard', '09/27', 5, '2025-12-10', 1),
(6, 'tok_6F7G8H9I', '2345', 'Visa', 'François Moreau', '07/25', 6, '2025-12-10', 1),
(7, 'tok_7G8H9I0J', '6789', 'Visa', 'Gabriel Lefevre', '03/26', 7, '2025-12-10', 1),
(8, 'tok_8H9I0J1K', '0123', 'MasterCard', 'Hélène Dubois', '10/24', 8, '2025-12-10', 1),
(9, 'tok_9I0J1K2L', '4567', 'Visa', 'Isabelle Roche', '06/25', 9, '2025-12-10', 1),
(10, 'tok_0J1K2L3M', '8901', 'American Express', 'Julien Bernard', '01/26', 10, '2025-12-10', 1),
(11, 'tok_0J1K2L5M', '5678', 'American Express', 'Ess Ahé', '01/26', 51, '2025-12-10', 1),
(12, 'tok_09964ea0', '5678', 'VISA', 'Edgeur Testor', '12/26', 57, '2025-12-18', 1),
(13, 'tok_8ba51171', '2457', 'VISA', 'Guibert', '02/27', 58, '2025-12-30', 1),
(14, 'tok_b00458da', '5698', 'VISA', 'toi', '26/27', 60, '2026-01-06', 0),
(15, 'tok_0b9fb383', '3456', 'VISA', 'moi toi', '05/27', 60, '2026-01-06', 1),
(16, 'tok_12345f3e', '1457', 'VISA', 'fghfgh', '17/45', 61, '2026-01-06', 0),
(17, 'tok_1813738a', '2454', 'VISA', 'retret', '17/12', 61, '2026-01-06', 0),
(18, 'tok_1854ead9', '4567', 'VISA', '43434', '12/25', 62, '2026-01-06', 0),
(19, 'tok_8900a14f', '4567', 'VISA', '43434', '12/25', 62, '2026-01-06', 0),
(20, 'tok_5ede1c83', '5678', 'VISA', 'Mercedes Rey', '03/28', 64, '2026-01-06', 1),
(21, 'tok_a56187f3', '4567', 'VISA', 'Alexis P', '01/12', 67, '2026-01-07', 0),
(22, 'tok_82c9fd59', '1234', 'VISA', 'Alexis P', '01/26', 67, '2026-01-07', 1);

-- --------------------------------------------------------

--
-- Structure de la table `CATEGORIE`
--

CREATE TABLE `CATEGORIE` (
  `idCategorie` int NOT NULL,
  `libelleCate` varchar(100) NOT NULL,
  `descriptionCate` text NOT NULL,
  `idCategorieParent` int DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Déchargement des données de la table `CATEGORIE`
--

INSERT INTO `CATEGORIE` (`idCategorie`, `libelleCate`, `descriptionCate`, `idCategorieParent`) VALUES
(100, 'Armes Légendaires', 'Epées et arcs', NULL),
(200, 'Grimoires Anciens', 'Livres de magie noire et codex élémentaires', NULL),
(300, 'Bijoux Mystiques', 'Anneaux de pouvoir et colliers enchantés', NULL),
(400, 'Potions & Élixirs', 'Consommables et breuvages magiques', NULL),
(500, 'Instruments Enchantés', 'Instruments à vent et à cordes', NULL),
(600, 'Baguettes & Sceptres', 'Baguettes, sceptres et bâtons magiques', NULL),
(700, 'Artéfacts Divins', 'Reliques et objets bénits', NULL),
(800, 'Talismans & Amulettes', 'Talismans, amulettes et charms', NULL),
(900, 'Armures Enchantées', 'Armures complètes et boucliers magiques', NULL),
(1000, 'Cristaux de Pouvoir', 'Gemmes élémentaires et pierres précieuses', NULL),
(1001, 'Épées Enchantées', 'Épées légendaires et enchantées', 100),
(1002, 'Arcs Mystiques', 'Arcs, arbalètes et équipements de tir', 100),
(1003, 'Armures Complètes', 'Armures offrant une protection intégrale du corps pour une défense maximale.', 900),
(1004, 'Gemmes Élémentaires', 'Cristaux et gemmes liés aux éléments', 1000),
(1005, 'Colliers Enchantés', 'Anneaux, colliers et bagues magiques', 300),
(1006, 'Pierres Précieuses', 'Gemmes rares et pierres de pouvoir', 1000),
(1007, 'Livres de Magie Noire', 'Livres de sorts et grimoires anciens', 200),
(1008, 'Codex Élémentaires', 'Grimoires axés sur les éléments', 200),
(1009, 'Reliques Sacrées', 'Objets sacrés et reliques', 700),
(1010, 'Objets Bénits', 'Objets consacrés et rituels', 700),
(1011, 'Anneaux de Pouvoir', 'Anneaux et bagues magiques', 300),
(1013, 'Potions de Guérison', 'Potions et élixirs restaurateurs', 400),
(1014, 'Potions de Pouvoir', 'Potions conférant bonus temporaires', 400),
(1015, 'Instruments à Vent', 'Flûtes, cors, ocarinas', 500),
(1016, 'Instruments à Cordes', 'Harpe, lyre, luth', 500),
(1017, 'Baguettes Magiques', 'Baguettes et baguettes spécialisées', 600),
(1018, 'Sceptres Royaux', 'Sceptres, bâtons de commandement', 600),
(1019, 'Amulettes Protectrices', 'Amulettes et talismans protecteurs', 800),
(1020, 'Charmes Magiques', 'Petits charmes et breloques enchantées', 800),
(1021, 'Boucliers Enchantés', 'Boucliers magiques pour la défense lors des combats', 900),
(1101, 'Épées Légères', 'Épées rapides et maniables (épées courtes, rapières)', 1001),
(1102, 'Épées Lourdes', 'Épées à deux mains et lourdes (espadons, claymores)', 1001);

-- --------------------------------------------------------

--
-- Structure de la table `CLIENT`
--

CREATE TABLE `CLIENT` (
  `idClient` int NOT NULL,
  `CivilitéClient` varchar(25) DEFAULT NULL,
  `NomClient` varchar(50) NOT NULL,
  `PrenomClient` varchar(50) NOT NULL,
  `TelClient` varchar(20) DEFAULT NULL,
  `DatenClient` date DEFAULT NULL,
  `NumAdrClient` int DEFAULT NULL,
  `VoieAdrClient` varchar(100) DEFAULT NULL,
  `CompAdrClient` varchar(100) DEFAULT NULL,
  `CodePosteAdrClient` varchar(10) DEFAULT NULL,
  `VilleClient` varchar(50) DEFAULT NULL,
  `pointsFideliteClient` int DEFAULT '0',
  `idUser` int DEFAULT NULL,
  `photo_profil` int NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Déchargement des données de la table `CLIENT`
--

INSERT INTO `CLIENT` (`idClient`, `CivilitéClient`, `NomClient`, `PrenomClient`, `TelClient`, `DatenClient`, `NumAdrClient`, `VoieAdrClient`, `CompAdrClient`, `CodePosteAdrClient`, `VilleClient`, `pointsFideliteClient`, `idUser`, `photo_profil`) VALUES
(1, 'madame', '123', '123', '123', '2025-12-01', 123, '123', '123', 'www', 'www', 34, 1, 0),
(2, 'Mme', 'Martin', 'Sophie', '0623456789', '1990-07-22', 8, 'Avenue Victor Hugo', 'Appt 3', '75116', 'Paris', 12, 2, 0),
(3, 'M.', 'Bernard', 'Luc', '0634567890', '1978-11-05', 15, 'Boulevard Saint-Germain', NULL, '75005', 'Paris', 56, 3, 0),
(4, 'Mme', 'Petit', 'Claire', '0645678901', '1995-02-17', 22, 'Rue de la République', NULL, '69001', 'Lyon', 20, 4, 0),
(5, 'M.', 'Durand', 'Pierre', '0656789012', '1982-08-30', 3, 'Rue de la Liberté', NULL, '13001', 'Marseille', 45, 5, 0),
(6, 'Mme', 'Lefevre', 'Emma', '0667890123', '1993-12-11', 7, 'Rue Lafayette', NULL, '69002', 'Lyon', 5, 6, 0),
(7, 'M.', 'Moreau', 'Antoine', '0678901234', '1980-06-25', 18, 'Rue Nationale', NULL, '59000', 'Lille', 60, 7, 0),
(8, 'Mme', 'Simon', 'Julie', '0689012345', '1992-09-10', 5, 'Rue de la Gare', NULL, '44000', 'Nantes', 22, 8, 0),
(9, 'M.', 'Michel', 'Julien', '0690123456', '1987-04-03', 10, 'Avenue de la République', NULL, '31000', 'Toulouse', 15, 9, 0),
(10, 'Mme', 'Thomas', 'Laura', '0601234567', '1991-01-20', 14, 'Rue Victor Hugo', NULL, '67000', 'Strasbourg', 8, 10, 0),
(11, 'M.', 'Robert', 'Alexandre', '0612345670', '1984-10-14', 11, 'Boulevard Voltaire', NULL, '75011', 'Paris', 50, 11, 0),
(12, 'Mme', 'Richard', 'Camille', '0623456781', '1996-05-29', 6, 'Rue de Lille', NULL, '59000', 'Lille', 30, 12, 0),
(13, 'M.', 'Petit', 'Hugo', '0634567892', '1988-07-12', 9, 'Avenue Jean Jaurès', NULL, '75019', 'Paris', 12, 13, 0),
(14, 'Mme', 'Durand', 'Manon', '0645678903', '1994-03-03', 4, 'Rue des Fleurs', NULL, '13002', 'Marseille', 27, 14, 0),
(15, 'M.', 'Lemoine', 'Thomas', '0656789014', '1983-12-18', 2, 'Rue Carnot', NULL, '69003', 'Lyon', 42, 15, 0),
(16, 'Mme', 'Faure', 'Chloé', '0667890125', '1997-09-07', 13, 'Rue de la Paix', NULL, '75002', 'Paris', 7, 16, 0),
(17, 'M.', 'Mercier', 'David', '0678901236', '1981-11-21', 17, 'Boulevard de la République', NULL, '13003', 'Marseille', 35, 17, 0),
(18, 'Mme', 'Garnier', 'Marie', '0689012347', '1995-06-02', 19, 'Rue des Lilas', NULL, '44000', 'Nantes', 18, 18, 0),
(19, 'M.', 'Chevalier', 'Nicolas', '0690123458', '1986-08-14', 20, 'Avenue du Général Leclerc', NULL, '75014', 'Paris', 40, 19, 0),
(20, 'Mme', 'François', 'Sarah', '0601234569', '1993-04-26', 16, 'Rue de l’Église', NULL, '69004', 'Lyon', 11, 20, 0),
(21, 'M.', 'Blanc', 'Maxime', '0612345671', '1982-02-09', 12, 'Rue des Champs', NULL, '31000', 'Toulouse', 28, 21, 0),
(22, 'Mme', 'Gauthier', 'Elodie', '0623456782', '1990-07-15', 8, 'Boulevard Saint-Michel', NULL, '75006', 'Paris', 22, 22, 0),
(23, 'M.', 'Garcia', 'Vincent', '0634567893', '1989-01-30', 21, 'Rue du Château', NULL, '13004', 'Marseille', 16, 23, 0),
(24, 'Mme', 'Roux', 'Julie', '0645678904', '1992-10-10', 23, 'Rue des Acacias', NULL, '69005', 'Lyon', 9, 24, 0),
(25, 'M.', 'David', 'Kevin', '0656789015', '1985-05-05', 24, 'Rue Pasteur', NULL, '59001', 'Lille', 33, 25, 0),
(26, 'Mme', 'Bertrand', 'Inès', '0667890126', '1991-11-19', 25, 'Rue Victor Hugo', NULL, '67001', 'Strasbourg', 14, 26, 0),
(27, 'M.', 'Morel', 'Julien', '0678901237', '1983-03-22', 26, 'Rue de Lyon', NULL, '44001', 'Nantes', 20, 27, 0),
(28, 'Mme', 'Laurent', 'Camille', '0689012348', '1994-12-28', 27, 'Boulevard de l’Indépendance', NULL, '75020', 'Paris', 31, 28, 0),
(29, 'M.', 'Simon', 'Romain', '0690123459', '1987-06-11', 28, 'Rue de la Gare', NULL, '31001', 'Toulouse', 19, 29, 0),
(30, 'Mme', 'Michel', 'Lucie', '0601234570', '1996-09-04', 29, 'Rue des Jardins', NULL, '13005', 'Marseille', 25, 30, 0),
(31, 'M.', 'Lefevre', 'Paul', '0612345672', '1980-01-18', 30, 'Avenue des Champs-Élysées', NULL, '75008', 'Paris', 37, 31, 0),
(32, 'Mme', 'Moreau', 'Alice', '0623456783', '1993-07-23', 31, 'Rue du Moulin', NULL, '69006', 'Lyon', 13, 32, 0),
(33, 'M.', 'Girard', 'Marc', '0634567894', '1988-11-01', 32, 'Boulevard de la Liberté', NULL, '59002', 'Lille', 21, 33, 0),
(34, 'Mme', 'Andre', 'Léa', '0645678905', '1995-03-14', 33, 'Rue de Paris', NULL, '44002', 'Nantes', 7, 34, 0),
(35, 'M.', 'Lemoine', 'Damien', '0656789016', '1984-08-20', 34, 'Rue Jean Jaurès', NULL, '13006', 'Marseille', 29, 35, 0),
(36, 'Mme', 'Fabre', 'Julie', '0667890127', '1992-05-07', 35, 'Rue Victor Hugo', NULL, '67002', 'Strasbourg', 5, 36, 0),
(37, 'M.', 'Gautier', 'Sébastien', '0678901238', '1986-12-12', 36, 'Rue Lafayette', NULL, '69007', 'Lyon', 18, 37, 0),
(38, 'Mme', 'Perrin', 'Émilie', '0689012349', '1994-09-17', 37, 'Rue des Fleurs', NULL, '75003', 'Paris', 27, 38, 0),
(39, 'M.', 'Renaud', 'Olivier', '0690123460', '1989-02-02', 38, 'Rue de la Paix', NULL, '31002', 'Toulouse', 10, 39, 0),
(40, 'Mme', 'Blanchard', 'Julie', '0601234571', '1991-06-29', 39, 'Rue de l’Église', NULL, '13007', 'Marseille', 22, 40, 0),
(41, 'M.', 'Carre', 'Julien', '0612345673', '1983-09-09', 40, 'Boulevard Voltaire', NULL, '75010', 'Paris', 38, 41, 0),
(42, 'Mme', 'Chevalier', 'Clara', '0623456784', '1990-12-21', 41, 'Rue de Lyon', NULL, '69008', 'Lyon', 16, 42, 0),
(43, 'M.', 'Garnier', 'Alexis', '0634567895', '1987-04-30', 42, 'Rue de la République', NULL, '13008', 'Marseille', 24, 43, 0),
(44, 'Mme', 'Fernandez', 'Camille', '0645678906', '1995-08-12', 43, 'Rue des Lilas', NULL, '44003', 'Nantes', 19, 44, 0),
(45, 'M.', 'Dupuis', 'Mathieu', '0656789017', '1985-11-27', 44, 'Rue Pasteur', NULL, '59003', 'Lille', 32, 45, 0),
(51, 'Madame', 'Ess', 'Ahé', '0123456789', '2008-01-06', 3, 'Rue', 'Au lote', '31000', 'Toulouse', 1359, 51, 5),
(53, NULL, '456', '456', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0, 53, 0),
(54, NULL, 'Lingo', 'Duo', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0, 54, 0),
(55, NULL, 'Eri', 'Peri', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0, 55, 0),
(56, NULL, 'Fer', 'Savaenen', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0, 56, 0),
(57, NULL, 'Edgeur', 'Testor', NULL, NULL, 34, 'Rue Achetéhemelle', 'Apt 3', '31000', 'Toulouse', 1506, 57, 0),
(58, NULL, 'Guibert', 'Martin', NULL, NULL, 123, 'tthfg', 'fgh', '75142', 'gjh', 980, 58, 10),
(59, NULL, 'Absol', 'Tery', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0, 59, 0),
(60, NULL, 'bobot', 'craft', NULL, NULL, 15, 'Rue de la saucisse', '402 chiasse', '666666666', 'enfer64', 588, 60, 0),
(61, NULL, 'teste', 'test', NULL, NULL, 145, 'fdsf', 'sdfsd', '275657', 'dfgdg', 0, 61, 0),
(62, NULL, 'TokTok', 'Alexis', NULL, NULL, 54, 'Rue Achetéhemelle', 'Apt 3', '31000', 'Toulouse', 88, 62, 0),
(63, NULL, 'Last', 'Encore', NULL, NULL, 45, 'Route du sel', 'Apt 8', '31700', 'Blagnac', 231, 63, 0),
(64, NULL, 'REY', 'Mercedes', NULL, NULL, 5, 'Rue Andre Michel', '', '34000', 'Montpellier', 2122, 64, 0),
(65, NULL, 'Redon', 'Pallette', NULL, NULL, 54, 'Avenue du pain', '', '65000', 'Tarbes', 267, 65, 0),
(66, NULL, '123', '132', NULL, NULL, 12, 'Rue speciale', '', '31000', 'Toulouse', 2823, 66, 0),
(67, NULL, '123', '123', NULL, NULL, 12, 'Rue Ici', '', '31000', 'Toulouse', 1602, 67, 0),
(69, NULL, 'pompom', 'tomtom', NULL, NULL, 88, 'Espace special', 'Apt 17', '65000', 'Tarbes', 395, 69, 0),
(70, 'Madame', 'Lelardeux', 'Hélène', '0784309896', '2006-04-03', 2, 'Cheminement Delpont', '', '31400', 'Blagnac', 210, 70, 2);

-- --------------------------------------------------------

--
-- Structure de la table `COMMANDE`
--

CREATE TABLE `COMMANDE` (
  `idCommande` int NOT NULL,
  `dateCommande` date NOT NULL,
  `statutCommande` varchar(10) DEFAULT NULL,
  `modeLivraison` varchar(50) NOT NULL,
  `montantHT` decimal(10,2) NOT NULL,
  `montantTVA` decimal(10,2) NOT NULL,
  `montantTotal` decimal(10,2) NOT NULL,
  `tauxTVA` decimal(3,2) NOT NULL,
  `remise` decimal(10,2) DEFAULT '0.00',
  `idClient` int DEFAULT NULL,
  `idPaiement` int DEFAULT NULL
) ;

--
-- Déchargement des données de la table `COMMANDE`
--

INSERT INTO `COMMANDE` (`idCommande`, `dateCommande`, `statutCommande`, `modeLivraison`, `montantHT`, `montantTVA`, `montantTotal`, `tauxTVA`, `remise`, `idClient`, `idPaiement`) VALUES
(1, '2025-11-01', 'A payé', 'Domicile', 19.99, 4.00, 23.99, 0.20, 0.00, 1, 1),
(2, '2025-11-01', 'Payé', 'PointRelais', 49.90, 9.98, 59.88, 0.20, 0.00, 2, 2),
(3, '2025-11-02', 'A payé', 'Domicile', 120.00, 24.00, 144.00, 0.20, 0.00, 4, 3),
(4, '2025-11-02', 'Payé', 'Domicile', 320.00, 64.00, 374.00, 0.20, 10.00, 5, 4),
(5, '2025-11-03', 'A payé', 'PointRelais', 780.00, 156.00, 936.00, 0.20, 0.00, 6, 5),
(6, '2025-11-03', 'Payé', 'Domicile', 1450.00, 290.00, 1715.00, 0.20, 25.00, 8, 6),
(7, '2025-11-04', 'A payé', 'PointRelais', 2340.00, 468.00, 2808.00, 0.20, 0.00, 9, 7),
(8, '2025-11-04', 'Payé', 'Domicile', 890.00, 178.00, 1068.00, 0.20, 0.00, 10, 8),
(9, '2025-11-05', 'A payé', 'PointRelais', 389.99, 78.00, 462.99, 0.20, 5.00, 11, 9),
(10, '2025-11-05', 'Payé', 'Domicile', 15.00, 3.00, 18.00, 0.20, 0.00, 12, 10),
(11, '2025-11-06', 'A payé', 'Domicile', 19.99, 4.00, 23.99, 0.20, 0.00, 13, 11),
(12, '2025-11-06', 'Payé', 'PointRelais', 49.90, 9.98, 59.88, 0.20, 0.00, 14, 12),
(13, '2025-11-07', 'A payé', 'Domicile', 120.00, 24.00, 144.00, 0.20, 0.00, 16, 13),
(14, '2025-11-07', 'Payé', 'PointRelais', 320.00, 64.00, 374.00, 0.20, 10.00, 17, 14),
(15, '2025-11-08', 'A payé', 'Domicile', 780.00, 156.00, 936.00, 0.20, 0.00, 18, 15),
(16, '2025-11-08', 'Payé', 'PointRelais', 1450.00, 290.00, 1715.00, 0.20, 25.00, 19, 16),
(17, '2025-11-09', 'A payé', 'Domicile', 2340.00, 468.00, 2808.00, 0.20, 0.00, 20, 17),
(18, '2025-11-09', 'Payé', 'PointRelais', 890.00, 178.00, 1068.00, 0.20, 0.00, 21, 18),
(19, '2025-11-10', 'A payé', 'Domicile', 389.99, 78.00, 462.99, 0.20, 5.00, 1, 19),
(20, '2025-11-10', 'Payé', 'PointRelais', 15.00, 3.00, 18.00, 0.20, 0.00, 2, 20),
(21, '2025-11-11', 'A payé', 'Domicile', 19.99, 4.00, 23.99, 0.20, 0.00, 4, 21),
(22, '2025-11-11', 'Payé', 'PointRelais', 49.90, 9.98, 59.88, 0.20, 0.00, 5, 22),
(23, '2025-11-12', 'A payé', 'Domicile', 120.00, 24.00, 144.00, 0.20, 0.00, 6, 23),
(24, '2025-11-12', 'Payé', 'Domicile', 320.00, 64.00, 374.00, 0.20, 10.00, 8, 24),
(25, '2025-11-13', 'A payé', 'PointRelais', 780.00, 156.00, 936.00, 0.20, 0.00, 9, 25),
(26, '2025-11-13', 'Payé', 'Domicile', 1450.00, 290.00, 1715.00, 0.20, 25.00, 10, 26),
(27, '2025-11-14', 'A payé', 'PointRelais', 2340.00, 468.00, 2808.00, 0.20, 0.00, 11, 27),
(28, '2025-11-14', 'Payé', 'Domicile', 890.00, 178.00, 1068.00, 0.20, 0.00, 12, 28),
(29, '2025-11-15', 'A payé', 'PointRelais', 389.99, 78.00, 462.99, 0.20, 5.00, 13, 29),
(30, '2025-11-15', 'Payé', 'Domicile', 15.00, 3.00, 18.00, 0.20, 0.00, 14, 30),
(31, '2025-11-16', 'A payé', 'Domicile', 19.99, 4.00, 23.99, 0.20, 0.00, 16, 31),
(32, '2025-11-16', 'Payé', 'PointRelais', 49.90, 9.98, 59.88, 0.20, 0.00, 17, 32),
(33, '2025-11-17', 'A payé', 'Domicile', 120.00, 24.00, 144.00, 0.20, 0.00, 18, 33),
(34, '2025-11-17', 'Payé', 'PointRelais', 320.00, 64.00, 374.00, 0.20, 10.00, 19, 34),
(35, '2025-11-18', 'A payé', 'Domicile', 780.00, 156.00, 936.00, 0.20, 0.00, 20, 35),
(36, '2025-11-18', 'Payé', 'Domicile', 1450.00, 290.00, 1715.00, 0.20, 25.00, 21, 36),
(37, '2025-11-19', 'A payé', 'PointRelais', 2340.00, 468.00, 2808.00, 0.20, 0.00, 1, 37),
(38, '2025-11-19', 'Payé', 'Domicile', 890.00, 178.00, 1068.00, 0.20, 0.00, 2, 38),
(39, '2025-11-20', 'A payé', 'PointRelais', 389.99, 78.00, 462.99, 0.20, 5.00, 4, 39),
(40, '2025-11-20', 'Payé', 'Domicile', 15.00, 3.00, 18.00, 0.20, 0.00, 5, 40),
(41, '2025-11-21', 'A payé', 'Domicile', 19.99, 4.00, 23.99, 0.20, 0.00, 6, 41),
(42, '2025-11-21', 'Payé', 'PointRelais', 49.90, 9.98, 59.88, 0.20, 0.00, 8, 42),
(43, '2025-11-22', 'A payé', 'Domicile', 120.00, 24.00, 144.00, 0.20, 0.00, 9, 43),
(44, '2025-11-22', 'Payé', 'PointRelais', 320.00, 64.00, 374.00, 0.20, 10.00, 10, 44),
(45, '2025-11-23', 'A payé', 'Domicile', 780.00, 156.00, 936.00, 0.20, 0.00, 11, 45),
(46, '2025-11-23', 'Payé', 'Domicile', 1450.00, 290.00, 1715.00, 0.20, 25.00, 12, 46),
(47, '2025-11-24', 'A payé', 'PointRelais', 2340.00, 468.00, 2808.00, 0.20, 0.00, 13, 47),
(48, '2025-11-24', 'Payé', 'Domicile', 890.00, 178.00, 1068.00, 0.20, 0.00, 14, 48),
(49, '2025-11-25', 'A payé', 'PointRelais', 389.99, 78.00, 462.99, 0.20, 5.00, 16, 49),
(50, '2025-11-25', 'Payé', 'Domicile', 15.00, 3.00, 18.00, 0.20, 0.00, 17, 50),
(51, '2025-11-26', 'A payé', 'Domicile', 19.99, 4.00, 23.99, 0.20, 0.00, 18, 51),
(52, '2025-11-26', 'Payé', 'PointRelais', 49.90, 9.98, 59.88, 0.20, 0.00, 19, 52),
(53, '2025-11-27', 'A payé', 'Domicile', 120.00, 24.00, 144.00, 0.20, 0.00, 20, 53),
(54, '2025-11-27', 'Payé', 'Domicile', 320.00, 64.00, 374.00, 0.20, 10.00, 21, 54),
(55, '2025-11-28', 'A payé', 'PointRelais', 780.00, 156.00, 936.00, 0.20, 0.00, 1, 55),
(56, '2025-11-28', 'Payé', 'Domicile', 1450.00, 290.00, 1715.00, 0.20, 25.00, 2, 56),
(57, '2025-11-29', 'A payé', 'PointRelais', 2340.00, 468.00, 2808.00, 0.20, 0.00, 4, 57),
(58, '2025-11-29', 'Payé', 'Domicile', 890.00, 178.00, 1068.00, 0.20, 0.00, 5, 58),
(59, '2025-11-30', 'A payé', 'PointRelais', 389.99, 78.00, 462.99, 0.20, 5.00, 6, 59),
(60, '2025-11-30', 'Payé', 'Domicile', 15.00, 3.00, 18.00, 0.20, 0.00, 8, 60),
(61, '2025-12-01', 'A payé', 'Domicile', 19.99, 4.00, 23.99, 0.20, 0.00, 9, 61),
(62, '2025-12-01', 'Payé', 'PointRelais', 49.90, 9.98, 59.88, 0.20, 0.00, 10, 62),
(63, '2025-12-02', 'A payé', 'Domicile', 120.00, 24.00, 144.00, 0.20, 0.00, 11, 63),
(64, '2025-12-02', 'Payé', 'PointRelais', 320.00, 64.00, 374.00, 0.20, 10.00, 12, 64),
(65, '2025-12-03', 'A payé', 'Domicile', 780.00, 156.00, 936.00, 0.20, 0.00, 13, 65),
(66, '2025-12-03', 'Payé', 'Domicile', 1450.00, 290.00, 1715.00, 0.20, 25.00, 14, 66),
(67, '2025-12-04', 'A payé', 'PointRelais', 2340.00, 468.00, 2808.00, 0.20, 0.00, 16, 67),
(68, '2025-12-04', 'Payé', 'Domicile', 890.00, 178.00, 1068.00, 0.20, 0.00, 17, 68),
(69, '2025-12-05', 'A payé', 'PointRelais', 389.99, 78.00, 462.99, 0.20, 5.00, 18, 69),
(70, '2025-12-05', 'Payé', 'Domicile', 15.00, 3.00, 18.00, 0.20, 0.00, 19, 70),
(71, '2025-12-06', 'A payé', 'Domicile', 19.99, 4.00, 23.99, 0.20, 0.00, 20, 71),
(72, '2025-12-06', 'Payé', 'PointRelais', 49.90, 9.98, 59.88, 0.20, 0.00, 21, 72),
(73, '2025-12-07', 'A payé', 'Domicile', 120.00, 24.00, 144.00, 0.20, 0.00, 1, 73),
(74, '2025-12-07', 'Payé', 'Domicile', 320.00, 64.00, 374.00, 0.20, 10.00, 2, 74),
(75, '2025-12-07', 'A payé', 'PointRelais', 780.00, 156.00, 936.00, 0.20, 0.00, 4, 75),
(76, '2025-12-07', 'Payé', 'Domicile', 1450.00, 290.00, 1715.00, 0.20, 25.00, 5, 76),
(77, '2025-12-08', 'A payé', 'PointRelais', 2340.00, 468.00, 2808.00, 0.20, 0.00, 6, 77),
(78, '2025-12-08', 'Payé', 'Domicile', 890.00, 178.00, 1068.00, 0.20, 0.00, 8, 78),
(79, '2025-12-08', 'A payé', 'PointRelais', 389.99, 78.00, 462.99, 0.20, 5.00, 9, 79),
(80, '2025-12-08', 'Payé', 'Domicile', 15.00, 3.00, 18.00, 0.20, 0.00, 10, 80),
(81, '2025-12-08', 'A payé', 'Domicile', 19.99, 4.00, 23.99, 0.20, 0.00, 11, 81),
(82, '2025-12-08', 'Payé', 'PointRelais', 49.90, 9.98, 59.88, 0.20, 0.00, 12, 82),
(83, '2025-12-08', 'A payé', 'Domicile', 120.00, 24.00, 144.00, 0.20, 0.00, 13, 83),
(84, '2025-12-08', 'Payé', 'PointRelais', 320.00, 64.00, 374.00, 0.20, 10.00, 14, 84),
(85, '2025-12-08', 'A payé', 'Domicile', 780.00, 156.00, 936.00, 0.20, 0.00, 16, 85),
(86, '2025-12-08', 'Payé', 'Domicile', 1450.00, 290.00, 1715.00, 0.20, 25.00, 17, 86),
(87, '2025-12-08', 'A payé', 'PointRelais', 2340.00, 468.00, 2808.00, 0.20, 0.00, 18, 87),
(88, '2025-12-08', 'Payé', 'Domicile', 890.00, 178.00, 1068.00, 0.20, 0.00, 19, 88),
(89, '2025-12-08', 'A payé', 'PointRelais', 389.99, 78.00, 462.99, 0.20, 5.00, 20, 89),
(90, '2025-12-08', 'Payé', 'Domicile', 15.00, 3.00, 18.00, 0.20, 0.00, 21, 90),
(91, '2025-12-08', 'A payé', 'Domicile', 19.99, 4.00, 23.99, 0.20, 0.00, 1, 91),
(92, '2025-12-08', 'Payé', 'PointRelais', 49.90, 9.98, 59.88, 0.20, 0.00, 2, 92),
(93, '2025-12-08', 'A payé', 'Domicile', 120.00, 24.00, 144.00, 0.20, 0.00, 4, 93),
(94, '2025-12-08', 'Payé', 'Domicile', 320.00, 64.00, 374.00, 0.20, 10.00, 5, 94),
(95, '2025-12-08', 'A payé', 'PointRelais', 780.00, 156.00, 936.00, 0.20, 0.00, 6, 95),
(96, '2025-12-08', 'Payé', 'Domicile', 1450.00, 290.00, 1715.00, 0.20, 25.00, 8, 96),
(97, '2025-12-08', 'A payé', 'PointRelais', 2340.00, 468.00, 2808.00, 0.20, 0.00, 9, 97),
(98, '2025-12-08', 'Payé', 'Domicile', 890.00, 178.00, 1068.00, 0.20, 0.00, 10, 98),
(99, '2025-12-08', 'A payé', 'PointRelais', 389.99, 78.00, 462.99, 0.20, 5.00, 11, 99),
(100, '2025-12-08', 'Payé', 'Domicile', 15.00, 3.00, 18.00, 0.20, 0.00, 12, 100),
(101, '2025-12-08', 'Payé', 'Domicile', 1200.00, 240.00, 1440.00, 0.20, 0.00, 51, 101),
(102, '2025-12-11', 'Payé', 'Domicile', 1440.00, 288.00, 1728.00, 0.20, 0.00, 51, 102),
(104, '2025-12-28', 'Payé', 'Point Relais', 780.00, 156.00, 935.70, 0.20, 0.30, 57, 108),
(105, '2025-12-28', 'Payé', 'Domicile', 1670.00, 334.00, 2003.60, 0.20, 0.40, 57, 109),
(106, '2025-12-28', 'Payé', 'Domicile', 1680.00, 336.00, 2015.60, 0.20, 0.40, 57, 110),
(107, '2025-12-28', 'Payé', 'Point Relais', 2900.00, 580.00, 3479.00, 0.20, 1.00, 57, 111),
(108, '2025-12-28', 'Payé', 'Domicile', 1950.00, 390.00, 2302.50, 0.20, 37.50, 57, 112),
(109, '2025-12-29', 'Payé', 'Domicile', 3900.00, 780.00, 4656.50, 0.20, 23.50, 57, 113),
(110, '2025-12-30', 'Payé', 'Domicile', 2730.00, 546.00, 3241.50, 0.20, 34.50, 51, 114),
(111, '2025-12-30', 'Payé', 'Domicile', 5500.00, 1100.00, 6567.60, 0.20, 32.40, 51, 115),
(112, '2026-01-03', 'Payé', 'Domicile', 1950.00, 390.00, 2338.70, 0.20, 1.30, 57, 116),
(113, '2026-01-03', 'Payé', 'Domicile', 1950.00, 390.00, 2339.50, 0.20, 0.50, 57, 117),
(114, '2026-01-04', 'Payé', 'Point Relais', 3900.00, 780.00, 4614.40, 0.20, 65.60, 51, 118),
(115, '2026-01-04', 'Payé', 'Point Relais', 1120.00, 224.00, 1332.70, 0.20, 11.30, 57, 119),
(116, '2026-01-04', 'Payé', 'Point Relais', 890.00, 178.00, 984.70, 0.20, 83.30, 57, 120),
(117, '2026-01-04', 'Payé', 'Domicile', 4800.00, 960.00, 5750.20, 0.20, 9.80, 57, 121),
(118, '2026-01-04', 'Payé', 'Domicile', 3900.00, 780.00, 4633.90, 0.20, 46.10, 51, 122),
(119, '2026-01-05', 'Payé', 'Domicile', 890.00, 178.00, 1021.70, 0.20, 46.30, 51, 123),
(121, '2026-01-05', 'Payé', 'Domicile', 9999.00, 1999.80, 11981.30, 0.20, 17.50, 57, 124),
(122, '2026-01-05', 'Payé', 'Domicile', 8369.18, 1673.84, 10043.01, 0.20, 0.00, 58, 125),
(123, '2026-01-05', 'Payé', 'Domicile', 4137.73, 827.55, 4864.87, 0.20, 100.40, 58, 126),
(124, '2026-01-05', 'Payé', 'Domicile', 2450.00, 490.00, 2790.20, 0.20, 149.80, 57, 127),
(125, '2026-01-05', 'Payé', 'Domicile', 6461.33, 1292.27, 7753.59, 0.20, 0.00, 58, 128),
(126, '2026-01-05', 'Payé', 'Domicile', 11252.65, 2250.53, 13377.08, 0.20, 126.10, 58, 129),
(127, '2026-01-05', 'Payé', 'Domicile', 4791.33, 958.27, 5615.89, 0.20, 133.70, 58, 130),
(128, '2026-01-05', 'Payé', 'Domicile', 780.00, 156.00, 879.90, 0.20, 56.10, 58, 131),
(129, '2026-01-06', 'Payé', 'Domicile', 1950.00, 390.00, 2340.00, 0.20, 0.00, 51, 133),
(130, '2026-01-06', 'Payé', 'Domicile', 4900.00, 980.00, 5880.00, 0.20, 0.00, 60, 132),
(131, '2026-01-06', 'Payé', 'Domicile', 1670.00, 334.00, 1970.40, 0.20, 33.60, 51, 134),
(132, '2026-01-06', 'Payé', 'Domicile', 1430.00, 286.00, 1696.30, 0.20, 19.70, 51, 135),
(133, '2026-01-06', 'Payé', 'Domicile', 780.00, 156.00, 936.00, 0.20, 0.00, 51, 136),
(134, '2026-01-06', 'Payé', 'Domicile', 780.00, 156.00, 909.80, 0.20, 26.20, 51, 137),
(135, '2026-01-06', 'Payé', 'Point Relais', 1950.00, 390.00, 2339.90, 0.20, 0.10, 62, 138),
(136, '2026-01-06', 'Payé', 'Domicile', 780.00, 156.00, 889.40, 0.20, 46.60, 62, 139),
(137, '2026-01-06', 'Payé', 'Domicile', 1780.00, 356.00, 2136.00, 0.20, 0.00, 63, 140),
(138, '2026-01-06', 'Payé', 'Domicile', 3900.00, 780.00, 4658.70, 0.20, 21.30, 63, 141),
(139, '2026-01-06', 'Payé', 'Domicile', 780.00, 156.00, 889.50, 0.20, 46.50, 63, 142),
(140, '2026-01-06', 'Payé', 'Domicile', 1950.00, 390.00, 2331.20, 0.20, 8.80, 63, 143),
(141, '2026-01-06', 'Payé', 'Domicile', 1950.00, 390.00, 2316.70, 0.20, 23.30, 63, 144),
(142, '2026-01-06', 'Payé', 'Domicile', 4570.00, 914.00, 5484.00, 0.20, 0.00, 51, 145),
(143, '2026-01-06', 'Payé', 'Domicile', 2730.00, 546.00, 3276.00, 0.20, 0.00, 51, 146),
(144, '2026-01-06', 'Payé', 'Domicile', 3100.00, 620.00, 3720.00, 0.20, 0.00, 58, 147),
(145, '2026-01-06', 'Payé', 'Domicile', 6300.00, 1260.00, 7560.00, 0.20, 0.00, 64, 148),
(147, '2026-01-07', 'Payé', 'Domicile', 2230.00, 446.00, 2676.00, 0.20, 0.00, 65, 149),
(149, '2026-01-07', 'Payé', 'Domicile', 11387.18, 2277.44, 13664.61, 0.20, 0.00, 64, 150),
(150, '2026-01-07', 'Payé', 'Domicile', 23531.00, 4706.20, 28237.20, 0.20, 0.00, 66, 151),
(151, '2026-01-07', 'Payé', 'Domicile', 13352.63, 2670.53, 16023.15, 0.20, 0.00, 67, 152),
(152, '2026-01-10', 'Payé', 'Domicile', 291.67, 58.33, 350.00, 0.20, 0.00, 51, 164),
(154, '2026-01-07', 'Payé', 'Domicile', 2408.33, 481.67, 2890.00, 0.20, 0.00, 51, 153),
(155, '2026-01-10', 'Payé', 'Domicile', 291.67, 58.33, 350.00, 0.20, 0.00, 58, 154),
(156, '2026-01-10', 'Payé', 'Domicile', 1625.00, 325.00, 1828.60, 0.20, 121.40, 58, 155),
(157, '2026-01-10', 'Payé', 'Domicile', 650.00, 130.00, 780.00, 0.20, 0.00, 58, 156),
(158, '2026-01-10', 'Payé', 'Domicile', 650.00, 130.00, 780.00, 0.20, 0.00, 58, 157),
(159, '2026-01-10', 'Payé', 'Domicile', 650.00, 130.00, 780.00, 0.20, 0.00, 58, 158),
(160, '2026-01-10', 'Payé', 'Domicile', 291.67, 58.33, 350.00, 0.20, 0.00, 58, 159),
(161, '2026-01-10', 'Payé', 'Domicile', 291.67, 58.33, 350.00, 0.20, 0.00, 58, 160),
(162, '2026-01-10', 'Payé', 'Domicile', 4583.33, 916.67, 5500.00, 0.20, 0.00, 58, 161),
(163, '2026-01-10', 'Payé', 'Domicile', 650.00, 130.00, 780.00, 0.20, 0.00, 58, 162),
(164, '2026-01-10', 'Payé', 'Domicile', 291.67, 58.33, 350.00, 0.20, 0.00, 51, 163),
(165, '2026-01-10', 'Payé', 'Domicile', 291.67, 58.33, 350.00, 0.20, 0.00, 69, 165),
(166, '2026-01-10', 'Payé', 'Domicile', 1683.33, 336.67, 2016.50, 0.20, 3.50, 69, 166),
(167, '2026-01-10', 'Payé', 'Domicile', 3316.67, 663.33, 3959.90, 0.20, 20.10, 69, 167),
(168, '2026-01-10', 'Payé', 'Domicile', 291.67, 58.33, 350.00, 0.20, 0.00, 51, 168),
(169, '2026-01-10', 'Payé', 'Domicile', 291.67, 58.33, 350.00, 0.20, 0.00, 58, 169),
(170, '2026-01-10', 'Payé', 'Domicile', 1391.67, 278.33, 1670.00, 0.20, 0.00, 58, 170),
(172, '2026-01-11', 'Payé', 'Domicile', 8565.83, 1713.17, 10279.00, 0.20, 0.00, 57, 172),
(173, '2026-01-11', 'Payé', 'Domicile', 233.33, 46.67, 244.00, 0.20, 36.00, 58, 173),
(174, '2026-01-11', 'A payé', 'Domicile', 0.00, 0.00, 0.00, 0.20, 0.00, 58, NULL),
(175, '2026-01-11', 'Payé', 'Domicile', 1750.00, 350.00, 2100.00, 0.20, 0.00, 70, 174);

-- --------------------------------------------------------

--
-- Structure de la table `COMPOSITION_PRODUIT`
--

CREATE TABLE `COMPOSITION_PRODUIT` (
  `idProduitParent` int NOT NULL,
  `idProduitEnfant` int NOT NULL,
  `quantiteComposition` int NOT NULL
) ;

--
-- Déchargement des données de la table `COMPOSITION_PRODUIT`
--

INSERT INTO `COMPOSITION_PRODUIT` (`idProduitParent`, `idProduitEnfant`, `quantiteComposition`) VALUES
(1, 2, 1),
(2, 3, 1),
(3, 4, 1),
(4, 5, 1),
(5, 14, 1),
(6, 13, 1),
(7, 8, 1),
(8, 9, 1),
(11, 13, 1),
(12, 14, 1),
(16, 15, 1),
(17, 18, 1),
(19, 20, 1),
(26, 28, 1),
(27, 28, 1),
(30, 29, 1),
(31, 29, 1),
(32, 29, 1),
(33, 26, 1),
(34, 27, 1),
(34, 36, 1),
(35, 28, 1),
(35, 36, 1),
(36, 29, 1),
(36, 37, 1),
(56, 80, 1);

-- --------------------------------------------------------

--
-- Structure de la table `LIGNE_COMMANDE`
--

CREATE TABLE `LIGNE_COMMANDE` (
  `idLigneCommande` int NOT NULL,
  `quantite` int NOT NULL,
  `prixUnitaire` decimal(10,2) NOT NULL,
  `sousTotal` decimal(10,2) NOT NULL,
  `idCommande` int DEFAULT NULL,
  `idProduit` int DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Déchargement des données de la table `LIGNE_COMMANDE`
--

INSERT INTO `LIGNE_COMMANDE` (`idLigneCommande`, `quantite`, `prixUnitaire`, `sousTotal`, `idCommande`, `idProduit`) VALUES
(1, 1, 2850.00, 2850.00, 1, 1),
(2, 1, 1950.00, 1950.00, 1, 2),
(3, 1, 780.00, 780.00, 1, 3),
(4, 1, 1670.00, 1670.00, 1, 4),
(5, 2, 3200.00, 6400.00, 1, 5),
(6, 1, 2340.00, 2340.00, 2, 6),
(7, 3, 1890.00, 5670.00, 2, 7),
(8, 1, 2560.00, 2560.00, 2, 8),
(9, 1, 1430.00, 1430.00, 2, 9),
(10, 2, 1780.00, 3560.00, 2, 10),
(11, 1, 4850.00, 4850.00, 3, 11),
(12, 1, 8900.00, 8900.00, 3, 12),
(13, 1, 6750.00, 6750.00, 3, 13),
(14, 3, 3420.00, 10260.00, 3, 14),
(15, 2, 3980.00, 7960.00, 3, 15),
(16, 1, 1680.00, 1680.00, 4, 16),
(17, 1, 2340.00, 2340.00, 4, 17),
(18, 1, 890.00, 890.00, 4, 18),
(19, 1, 9999.00, 9999.00, 4, 19),
(20, 2, 1450.00, 2900.00, 4, 20),
(21, 3, 1890.00, 5670.00, 5, 21),
(22, 1, 3670.00, 3670.00, 5, 22),
(23, 1, 2230.00, 2230.00, 5, 23),
(24, 1, 780.00, 780.00, 5, 24),
(25, 2, 1340.00, 2680.00, 5, 25),
(26, 1, 2890.00, 2890.00, 6, 26),
(27, 1, 8500.00, 8500.00, 6, 27),
(28, 3, 1670.00, 5010.00, 6, 28),
(29, 1, 2340.00, 2340.00, 6, 29),
(30, 2, 1450.00, 2900.00, 6, 30),
(31, 1, 1280.00, 1280.00, 7, 31),
(32, 1, 1590.00, 1590.00, 7, 32),
(33, 1, 1180.00, 1180.00, 7, 33),
(34, 1, 450.00, 450.00, 7, 34),
(35, 3, 15000.00, 45000.00, 7, 35),
(36, 1, 25000.00, 25000.00, 8, 36),
(37, 1, 8900.00, 8900.00, 8, 37),
(38, 1, 12000.00, 12000.00, 8, 38),
(39, 1, 9500.00, 9500.00, 8, 39),
(40, 2, 1890.00, 3780.00, 8, 40),
(41, 1, 2340.00, 2340.00, 9, 41),
(42, 3, 5670.00, 17010.00, 9, 42),
(43, 1, 3400.00, 3400.00, 9, 43),
(44, 1, 3100.00, 3100.00, 9, 44),
(45, 2, 2890.00, 5780.00, 9, 45),
(46, 1, 3250.00, 3250.00, 10, 46),
(47, 1, 2670.00, 2670.00, 10, 47),
(48, 1, 8900.00, 8900.00, 10, 48),
(49, 3, 7800.00, 23400.00, 10, 49),
(50, 2, 6750.00, 13500.00, 10, 50),
(51, 1, 450.00, 450.00, 11, 51),
(52, 1, 780.00, 780.00, 11, 52),
(53, 1, 5500.00, 5500.00, 11, 53),
(54, 1, 320.00, 320.00, 11, 54),
(55, 2, 680.00, 1360.00, 11, 55),
(56, 3, 540.00, 1620.00, 12, 56),
(57, 1, 280.00, 280.00, 12, 57),
(58, 1, 390.00, 390.00, 12, 58),
(59, 1, 2100.00, 2100.00, 12, 59),
(60, 2, 1560.00, 3120.00, 12, 60),
(61, 1, 4800.00, 4800.00, 13, 61),
(62, 1, 3400.00, 3400.00, 13, 62),
(63, 3, 2890.00, 8670.00, 13, 63),
(64, 1, 1780.00, 1780.00, 13, 64),
(65, 2, 1890.00, 3780.00, 13, 65),
(66, 1, 8900.00, 8900.00, 14, 66),
(67, 1, 2340.00, 2340.00, 14, 67),
(68, 1, 1560.00, 1560.00, 14, 68),
(69, 1, 3450.00, 3450.00, 14, 69),
(70, 3, 2890.00, 8670.00, 14, 70),
(71, 1, 1980.00, 1980.00, 15, 71),
(72, 1, 2670.00, 2670.00, 15, 72),
(73, 1, 340.00, 340.00, 15, 73),
(74, 1, 890.00, 890.00, 15, 74),
(75, 2, 780.00, 1560.00, 15, 75),
(76, 1, 560.00, 560.00, 16, 76),
(77, 3, 670.00, 2010.00, 16, 77),
(78, 1, 520.00, 520.00, 16, 78),
(79, 1, 1120.00, 1120.00, 16, 79),
(80, 2, 1450.00, 2900.00, 16, 80),
(81, 1, 2850.00, 2850.00, 17, 1),
(82, 1, 1950.00, 1950.00, 17, 2),
(83, 1, 780.00, 780.00, 17, 3),
(84, 3, 1670.00, 5010.00, 17, 4),
(85, 2, 3200.00, 6400.00, 17, 5),
(86, 1, 2340.00, 2340.00, 18, 6),
(87, 1, 1890.00, 1890.00, 18, 7),
(88, 1, 2560.00, 2560.00, 18, 8),
(89, 1, 1430.00, 1430.00, 18, 9),
(90, 2, 1780.00, 3560.00, 18, 10),
(91, 3, 4850.00, 14550.00, 19, 11),
(92, 1, 8900.00, 8900.00, 19, 12),
(93, 1, 6750.00, 6750.00, 19, 13),
(94, 1, 3420.00, 3420.00, 19, 14),
(95, 2, 3980.00, 7960.00, 19, 15),
(96, 1, 1680.00, 1680.00, 20, 16),
(97, 1, 2340.00, 2340.00, 20, 17),
(98, 3, 890.00, 2670.00, 20, 18),
(99, 1, 9999.00, 9999.00, 20, 19),
(100, 2, 1450.00, 2900.00, 20, 20),
(101, 1, 1440.00, 1440.00, 21, 15),
(102, 1, 780.00, 780.00, 104, 3),
(103, 1, 1670.00, 1670.00, 105, 4),
(104, 1, 1680.00, 1680.00, 106, 16),
(105, 2, 1450.00, 2900.00, 107, 30),
(106, 1, 1950.00, 1950.00, 108, 2),
(107, 2, 1950.00, 3900.00, 109, 2),
(108, 1, 780.00, 780.00, 110, 3),
(109, 1, 1950.00, 1950.00, 110, 2),
(110, 1, 5500.00, 5500.00, 111, 53),
(111, 1, 1950.00, 1950.00, 112, 2),
(112, 1, 1950.00, 1950.00, 113, 2),
(113, 2, 2890.00, 5780.00, 114, 45),
(114, 2, 1950.00, 3900.00, 114, 2),
(115, 1, 1120.00, 1120.00, 115, 79),
(116, 1, 890.00, 890.00, 116, 74),
(117, 1, 4800.00, 4800.00, 117, 61),
(118, 2, 1950.00, 3900.00, 118, 2),
(119, 1, 890.00, 890.00, 119, 74),
(121, 1, 9999.00, 9999.00, 121, 19),
(122, 1, 1950.00, 1950.00, 122, 2),
(123, 2, 936.00, 1872.00, 122, 52),
(124, 1, 1586.50, 1586.50, 122, 4),
(125, 1, 3040.00, 3040.00, 122, 5),
(126, 1, 1795.50, 1795.50, 123, 7),
(127, 1, 2432.00, 2432.00, 123, 8),
(128, 1, 780.00, 780.00, 124, 3),
(129, 1, 1670.00, 1670.00, 124, 4),
(130, 1, 1852.50, 1852.50, 125, 2),
(131, 1, 741.00, 741.00, 125, 3),
(132, 1, 741.00, 741.00, 125, 3),
(133, 1, 1586.50, 1586.50, 125, 4),
(134, 1, 1670.00, 1670.00, 125, 4),
(135, 2, 1852.50, 3705.00, 126, 2),
(136, 4, 741.00, 2964.00, 126, 3),
(137, 2, 1586.50, 3173.00, 126, 4),
(138, 1, 1670.00, 1670.00, 126, 4),
(139, 1, 1852.50, 1852.50, 127, 2),
(140, 2, 741.00, 1482.00, 127, 3),
(141, 1, 1586.50, 1586.50, 127, 4),
(142, 1, 780.00, 780.00, 128, 3),
(143, 1, 520.00, 520.00, 129, 78),
(144, 1, 2340.00, 2340.00, 130, 17),
(145, 1, 2560.00, 2560.00, 130, 8),
(146, 1, 1950.00, 1950.00, 129, 2),
(147, 1, 1670.00, 1670.00, 131, 4),
(148, 1, 1430.00, 1430.00, 132, 9),
(149, 1, 780.00, 780.00, 133, 3),
(150, 1, 780.00, 780.00, 134, 3),
(151, 1, 1950.00, 1950.00, 135, 2),
(152, 1, 1950.00, 1950.00, 135, 2),
(153, 1, 780.00, 780.00, 136, 3),
(154, 1, 1780.00, 1780.00, 137, 10),
(155, 1, 1950.00, 1950.00, 138, 2),
(156, 1, 1950.00, 1950.00, 138, 2),
(157, 1, 780.00, 780.00, 139, 3),
(158, 1, 1950.00, 1950.00, 140, 2),
(159, 1, 1950.00, 1950.00, 141, 2),
(160, 1, 780.00, 780.00, 142, 3),
(161, 1, 2230.00, 2230.00, 142, 23),
(162, 2, 780.00, 1560.00, 142, 24),
(163, 1, 780.00, 780.00, 143, 3),
(164, 1, 1670.00, 1670.00, 144, 4),
(165, 1, 1950.00, 1950.00, 143, 2),
(166, 1, 1430.00, 1430.00, 144, 9),
(167, 3, 2100.00, 6300.00, 145, 59),
(169, 1, 2230.00, 2230.00, 147, 23),
(171, 2, 3420.00, 6840.00, 149, 14),
(172, 1, 1586.50, 1586.50, 149, 4),
(173, 1, 3040.00, 3040.00, 149, 5),
(174, 2, 2560.00, 5120.00, 150, 8),
(175, 3, 3040.00, 9120.00, 150, 5),
(176, 3, 3249.00, 9747.00, 150, 14),
(177, 3, 1852.50, 5557.50, 151, 2),
(178, 3, 741.00, 2223.00, 151, 3),
(179, 3, 1950.00, 5850.00, 151, 2),
(180, 1, 5500.00, 5500.00, 152, 53),
(182, 1, 780.00, 780.00, 154, 3),
(183, 1, 2890.00, 2890.00, 154, 45),
(184, 1, 350.00, 350.00, 155, 81),
(185, 1, 1950.00, 1950.00, 156, 2),
(186, 1, 780.00, 780.00, 157, 3),
(187, 1, 780.00, 780.00, 158, 3),
(188, 1, 780.00, 780.00, 159, 3),
(189, 1, 350.00, 350.00, 160, 81),
(190, 1, 350.00, 350.00, 161, 81),
(191, 1, 5500.00, 5500.00, 162, 53),
(192, 1, 780.00, 780.00, 163, 3),
(193, 1, 350.00, 350.00, 164, 81),
(194, 1, 350.00, 350.00, 152, 81),
(195, 1, 350.00, 350.00, 165, 81),
(196, 1, 350.00, 350.00, 166, 81),
(197, 1, 1670.00, 1670.00, 166, 4),
(198, 1, 3980.00, 3980.00, 167, 15),
(199, 1, 350.00, 350.00, 168, 81),
(201, 1, 350.00, 350.00, 169, 81),
(202, 1, 1950.00, 1950.00, 169, 2),
(203, 1, 350.00, 350.00, 169, 81),
(204, 1, 2340.00, 2340.00, 170, 6),
(205, 1, 2340.00, 2340.00, 170, 6),
(206, 1, 1670.00, 1670.00, 170, 4),
(210, 1, 280.00, 280.00, 172, 57),
(211, 1, 9999.00, 9999.00, 172, 19),
(212, 1, 280.00, 280.00, 173, 57),
(213, 1, 1430.00, 1430.00, 174, 9),
(214, 6, 350.00, 2100.00, 175, 81);

-- --------------------------------------------------------

--
-- Structure de la table `LIVRAISON`
--

CREATE TABLE `LIVRAISON` (
  `idLivraison` int NOT NULL,
  `typeLivraison` varchar(50) DEFAULT NULL,
  `statutLivraison` varchar(50) DEFAULT NULL,
  `transporteur` varchar(50) NOT NULL,
  `dateExpedition` date NOT NULL,
  `dateLivraisonPrevue` date NOT NULL,
  `dateLivraisonReelle` date DEFAULT NULL,
  `idCommande` int DEFAULT NULL,
  `idAdresse` int DEFAULT NULL
) ;

--
-- Déchargement des données de la table `LIVRAISON`
--

INSERT INTO `LIVRAISON` (`idLivraison`, `typeLivraison`, `statutLivraison`, `transporteur`, `dateExpedition`, `dateLivraisonPrevue`, `dateLivraisonReelle`, `idCommande`, `idAdresse`) VALUES
(2, 'PointRelais', 'Livré', 'La Poste', '2025-11-02', '2025-11-06', '2025-11-05', 2, 2),
(3, 'Domicile', 'Livré', 'Fedex', '2025-11-03', '2025-11-07', '2025-11-06', 3, 3),
(4, 'PointRelais', 'Livré', 'UPS', '2025-11-03', '2025-11-07', '2025-11-06', 4, 4),
(5, 'Domicile', 'Livré', 'DHL', '2025-11-04', '2025-11-08', '2025-11-07', 5, 5),
(6, 'PointRelais', 'Livré', 'La Poste', '2025-11-04', '2025-11-08', '2025-11-07', 6, 6),
(7, 'Domicile', 'Livré', 'Fedex', '2025-11-05', '2025-11-09', '2025-11-08', 7, 7),
(8, 'PointRelais', 'Livré', 'UPS', '2025-11-05', '2025-11-09', '2025-11-08', 8, 8),
(9, 'Domicile', 'Livré', 'DHL', '2025-11-06', '2025-11-10', '2025-11-11', 9, 9),
(10, 'PointRelais', 'Livré', 'La Poste', '2025-11-06', '2025-11-10', '2025-11-09', 10, 10),
(11, 'Domicile', 'Livré', 'Fedex', '2025-11-07', '2025-11-11', '2025-11-10', 11, 11),
(12, 'PointRelais', 'Livré', 'UPS', '2025-11-07', '2025-11-11', '2025-11-10', 12, 12),
(13, 'Domicile', 'Livré', 'DHL', '2025-11-08', '2025-11-12', '2025-11-11', 13, 13),
(14, 'PointRelais', 'Livré', 'La Poste', '2025-11-08', '2025-11-12', '2025-11-11', 14, 14),
(15, 'Domicile', 'Livré', 'Fedex', '2025-11-09', '2025-11-13', '2025-11-12', 15, 15),
(16, 'PointRelais', 'Livré', 'UPS', '2025-11-09', '2025-11-13', '2025-11-12', 16, 16),
(17, 'Domicile', 'Livré', 'DHL', '2025-11-10', '2025-11-14', '2025-11-13', 17, 17),
(18, 'PointRelais', 'Livré', 'La Poste', '2025-11-10', '2025-11-14', '2025-11-13', 18, 18),
(20, 'PointRelais', 'Livré', 'UPS', '2025-11-11', '2025-11-15', '2025-11-14', 20, 20),
(21, 'Domicile', 'Livré', 'DHL', '2025-11-12', '2025-11-16', '2025-11-15', 21, 21),
(22, 'PointRelais', 'Livré', 'La Poste', '2025-11-12', '2025-11-16', '2025-11-15', 22, 22),
(23, 'Domicile', 'Livré', 'Fedex', '2025-11-13', '2025-11-17', '2025-11-16', 23, 23),
(24, 'PointRelais', 'Livré', 'UPS', '2025-11-13', '2025-11-17', '2025-11-18', 24, 24),
(25, 'Domicile', 'Livré', 'DHL', '2025-11-14', '2025-11-18', '2025-11-17', 25, 25),
(26, 'PointRelais', 'Livré', 'La Poste', '2025-11-14', '2025-11-18', '2025-11-17', 26, 26),
(27, 'Domicile', 'Livré', 'Fedex', '2025-11-15', '2025-11-19', '2025-11-18', 27, 27),
(28, 'PointRelais', 'Livré', 'UPS', '2025-11-15', '2025-11-19', '2025-11-18', 28, 28),
(29, 'Domicile', 'Livré', 'DHL', '2025-11-16', '2025-11-20', '2025-11-19', 29, 29),
(30, 'PointRelais', 'Livré', 'La Poste', '2025-11-16', '2025-11-20', '2025-11-19', 30, 30),
(31, 'Domicile', 'Livré', 'Fedex', '2025-11-17', '2025-11-21', '2025-11-20', 31, 31),
(32, 'PointRelais', 'Livré', 'UPS', '2025-11-17', '2025-11-21', '2025-11-20', 32, 32),
(33, 'Domicile', 'Livré', 'DHL', '2025-11-18', '2025-11-22', '2025-11-21', 33, 33),
(34, 'PointRelais', 'Livré', 'La Poste', '2025-11-18', '2025-11-22', '2025-11-21', 34, 34),
(35, 'Domicile', 'Livré', 'Fedex', '2025-11-19', '2025-11-23', '2025-11-22', 35, 35),
(36, 'PointRelais', 'Livré', 'UPS', '2025-11-19', '2025-11-23', '2025-11-22', 36, 36),
(38, 'PointRelais', 'Livré', 'La Poste', '2025-11-20', '2025-11-24', '2025-11-23', 38, 38),
(39, 'Domicile', 'Livré', 'Fedex', '2025-11-21', '2025-11-25', '2025-11-24', 39, 39),
(40, 'PointRelais', 'Livré', 'UPS', '2025-11-21', '2025-11-25', '2025-11-24', 40, 40),
(41, 'Domicile', 'Livré', 'DHL', '2025-11-22', '2025-11-26', '2025-11-25', 41, 41),
(42, 'PointRelais', 'Livré', 'La Poste', '2025-11-22', '2025-11-26', '2025-11-25', 42, 42),
(43, 'Domicile', 'Livré', 'Fedex', '2025-11-23', '2025-11-27', '2025-11-26', 43, 43),
(44, 'PointRelais', 'Livré', 'UPS', '2025-11-23', '2025-11-27', '2025-11-26', 44, 44),
(45, 'Domicile', 'Livré', 'DHL', '2025-11-24', '2025-11-28', '2025-11-27', 45, 45),
(46, 'PointRelais', 'Livré', 'La Poste', '2025-11-24', '2025-11-28', '2025-11-27', 46, 46),
(47, 'Domicile', 'Livré', 'Fedex', '2025-11-25', '2025-11-29', '2025-11-28', 47, 47),
(48, 'PointRelais', 'Livré', 'UPS', '2025-11-25', '2025-11-29', '2025-11-28', 48, 48),
(49, 'Domicile', 'Livré', 'DHL', '2025-11-26', '2025-11-30', '2025-11-29', 49, 49),
(50, 'PointRelais', 'Livré', 'La Poste', '2025-11-26', '2025-11-30', '2025-11-29', 50, 50),
(51, 'Domicile', 'Livré', 'Fedex', '2025-11-27', '2025-12-01', '2025-11-30', 51, 51),
(52, 'PointRelais', 'Livré', 'UPS', '2025-11-27', '2025-12-01', '2025-12-02', 52, 52),
(53, 'Domicile', 'Livré', 'DHL', '2025-11-28', '2025-12-02', '2025-12-01', 53, 53),
(54, 'PointRelais', 'Livré', 'La Poste', '2025-11-28', '2025-12-02', '2025-12-01', 54, 54),
(56, 'PointRelais', 'Livré', 'UPS', '2025-11-29', '2025-12-03', '2025-12-02', 56, 56),
(57, 'Domicile', 'Livré', 'DHL', '2025-11-30', '2025-12-04', '2025-12-03', 57, 57),
(58, 'PointRelais', 'Livré', 'La Poste', '2025-11-30', '2025-12-04', '2025-12-03', 58, 58),
(59, 'Domicile', 'Livré', 'Fedex', '2025-12-01', '2025-12-05', '2025-12-04', 59, 59),
(60, 'PointRelais', 'Livré', 'UPS', '2025-12-01', '2025-12-05', '2025-12-04', 60, 60),
(61, 'Domicile', 'Livré', 'DHL', '2025-12-02', '2025-12-06', '2025-12-05', 61, 61),
(62, 'PointRelais', 'Livré', 'La Poste', '2025-12-02', '2025-12-06', '2025-12-05', 62, 62),
(63, 'Domicile', 'Livré', 'Fedex', '2025-12-03', '2025-12-07', '2025-12-06', 63, 63),
(64, 'PointRelais', 'Livré', 'UPS', '2025-12-03', '2025-12-07', '2025-12-06', 64, 64),
(65, 'Domicile', 'Livré', 'DHL', '2025-12-04', '2025-12-08', '2025-12-09', 65, 65),
(66, 'PointRelais', 'Livré', 'La Poste', '2025-12-04', '2025-12-08', '2025-12-07', 66, 66),
(67, 'Domicile', 'Livré', 'Fedex', '2025-12-05', '2025-12-09', '2025-12-08', 67, 67),
(68, 'PointRelais', 'Livré', 'UPS', '2025-12-05', '2025-12-09', '2025-12-08', 68, 68),
(69, 'Domicile', 'Livré', 'DHL', '2025-12-06', '2025-12-10', '2025-12-09', 69, 69),
(70, 'PointRelais', 'Livré', 'La Poste', '2025-12-06', '2025-12-10', '2025-12-09', 70, 70),
(71, 'Domicile', 'Livré', 'Fedex', '2025-12-07', '2025-12-11', '2025-12-10', 71, 71),
(72, 'PointRelais', 'Livré', 'UPS', '2025-12-07', '2025-12-11', '2025-12-10', 72, 72),
(74, 'PointRelais', 'Livré', 'La Poste', '2025-12-08', '2025-12-12', '2025-12-11', 74, 74),
(75, 'Domicile', 'Livré', 'Fedex', '2025-12-08', '2025-12-12', '2025-12-11', 75, 75),
(76, 'PointRelais', 'Livré', 'UPS', '2025-12-08', '2025-12-12', '2025-12-11', 76, 76),
(77, 'Domicile', 'Livré', 'DHL', '2025-12-08', '2025-12-12', '2025-12-11', 77, 77),
(78, 'PointRelais', 'Livré', 'La Poste', '2025-12-08', '2025-12-12', '2025-12-11', 78, 78),
(79, 'Domicile', 'Livré', 'Fedex', '2025-12-08', '2025-12-12', '2025-12-11', 79, 79),
(80, 'PointRelais', 'Livré', 'UPS', '2025-12-08', '2025-12-12', '2025-12-11', 80, 80),
(81, 'Domicile', 'Livré', 'DHL', '2025-12-08', '2025-12-12', '2025-12-11', 81, 81),
(82, 'PointRelais', 'Livré', 'La Poste', '2025-12-08', '2025-12-12', '2025-12-11', 82, 82),
(83, 'Domicile', 'Livré', 'Fedex', '2025-12-08', '2025-12-12', '2025-12-11', 83, 83),
(84, 'PointRelais', 'Livré', 'UPS', '2025-12-08', '2025-12-12', '2025-12-11', 84, 84),
(85, 'Domicile', 'Livré', 'DHL', '2025-12-08', '2025-12-12', '2025-12-11', 85, 85),
(86, 'PointRelais', 'Livré', 'La Poste', '2025-12-08', '2025-12-12', '2025-12-11', 86, 86),
(87, 'Domicile', 'Livré', 'Fedex', '2025-12-08', '2025-12-12', '2025-12-11', 87, 87),
(88, 'PointRelais', 'Livré', 'UPS', '2025-12-08', '2025-12-12', '2025-12-11', 88, 88),
(89, 'Domicile', 'Livré', 'DHL', '2025-12-08', '2025-12-12', '2025-12-11', 89, 89),
(90, 'PointRelais', 'Livré', 'La Poste', '2025-12-08', '2025-12-12', '2025-12-11', 90, 90),
(92, 'PointRelais', 'Livré', 'UPS', '2025-12-08', '2025-12-12', '2025-12-11', 92, 92),
(93, 'Domicile', 'Livré', 'DHL', '2025-12-08', '2025-12-12', '2025-12-11', 93, 93),
(94, 'PointRelais', 'Livré', 'La Poste', '2025-12-08', '2025-12-12', '2025-12-11', 94, 94),
(95, 'Domicile', 'Livré', 'Fedex', '2025-12-08', '2025-12-12', '2025-12-11', 95, 95),
(96, 'PointRelais', 'Livré', 'UPS', '2025-12-08', '2025-12-12', '2025-12-11', 96, 96),
(97, 'Domicile', 'Livré', 'DHL', '2025-12-08', '2025-12-12', '2025-12-11', 97, 97),
(98, 'PointRelais', 'Livré', 'La Poste', '2025-12-08', '2025-12-12', '2025-12-11', 98, 98),
(99, 'Domicile', 'Livré', 'Fedex', '2025-12-08', '2025-12-12', '2025-12-11', 99, 99),
(100, 'PointRelais', 'Livré', 'UPS', '2025-12-08', '2025-12-12', '2025-12-11', 100, 100),
(101, 'Domicile', 'Livré', 'DHL', '2025-12-09', '2025-12-13', '2025-12-12', 101, 101),
(102, 'PointRelais', 'Livré', 'La Poste', '2025-12-12', '2025-12-16', '2025-12-15', 102, 102),
(104, 'PointRelais', 'Livré', 'La Poste', '2025-12-29', '2026-01-02', '2026-01-01', 104, 104),
(105, 'Domicile', 'Livré', 'UPS', '2025-12-29', '2026-01-02', '2026-01-01', 105, 105),
(106, 'Domicile', 'Livré', 'Fedex', '2025-12-29', '2026-01-02', '2026-01-01', 106, 105),
(107, 'PointRelais', 'Livré', 'Fedex', '2025-12-29', '2026-01-02', '2026-01-01', 107, 104),
(108, 'Domicile', 'Livré', 'DHL', '2025-12-29', '2026-01-02', '2026-01-01', 108, 105),
(109, 'Domicile', 'Livré', 'Fedex', '2025-12-30', '2026-01-03', '2026-01-02', 109, 105),
(110, 'Domicile', 'Livré', 'La Poste', '2025-12-31', '2026-01-04', '2026-01-03', 110, 106),
(111, 'Domicile', 'Livré', 'UPS', '2025-12-31', '2026-01-04', '2026-01-03', 111, 106),
(112, 'Domicile', 'Livré', 'DHL', '2026-01-04', '2026-01-08', '2026-01-07', 112, 105),
(113, 'Domicile', 'Livré', 'DHL', '2026-01-04', '2026-01-08', '2026-01-07', 113, 105),
(114, 'PointRelais', 'Livré', 'DHL', '2026-01-05', '2026-01-09', '2026-01-08', 114, 102),
(115, 'PointRelais', 'Livré', 'DHL', '2026-01-05', '2026-01-09', '2026-01-08', 115, 104),
(116, 'PointRelais', 'Livré', 'Fedex', '2026-01-05', '2026-01-09', '2026-01-08', 116, 104),
(117, 'Domicile', 'Livré', 'UPS', '2026-01-05', '2026-01-09', '2026-01-08', 117, 105),
(118, 'Domicile', 'Livré', 'UPS', '2026-01-05', '2026-01-09', '2026-01-08', 118, 106),
(119, 'Domicile', 'Livré', 'La Poste', '2026-01-06', '2026-01-10', '2026-01-09', 119, 106),
(120, 'Domicile', 'Livré', 'La Poste', '2026-01-06', '2026-01-10', '2026-01-09', 121, 105),
(121, 'Domicile', 'Livré', 'UPS', '2026-01-06', '2026-01-10', '2026-01-09', 122, 107),
(122, 'Domicile', 'Livré', 'DHL', '2026-01-06', '2026-01-10', '2026-01-09', 123, 107),
(123, 'Domicile', 'Livré', 'DHL', '2026-01-06', '2026-01-10', '2026-01-09', 124, 105),
(124, 'Domicile', 'Livré', 'Fedex', '2026-01-06', '2026-01-10', '2026-01-09', 125, 107),
(125, 'Domicile', 'Livré', 'Fedex', '2026-01-06', '2026-01-10', '2026-01-09', 126, 107),
(126, 'Domicile', 'Livré', 'DHL', '2026-01-06', '2026-01-10', '2026-01-09', 127, 107),
(127, 'Domicile', 'Livré', 'Fedex', '2026-01-06', '2026-01-10', '2026-01-09', 128, 107),
(128, 'Domicile', 'Livré', 'Fedex', '2026-01-07', '2026-01-11', '2026-01-10', 130, 109),
(129, 'Domicile', 'Livré', 'La Poste', '2026-01-07', '2026-01-11', '2026-01-10', 129, 106),
(130, 'Domicile', 'Livré', 'Fedex', '2026-01-07', '2026-01-11', '2026-01-10', 131, 106),
(131, 'Domicile', 'Livré', 'DHL', '2026-01-07', '2026-01-11', '2026-01-10', 132, 106),
(132, 'Domicile', 'Livré', 'Fedex', '2026-01-07', '2026-01-11', '2026-01-10', 133, 106),
(133, 'Domicile', 'Livré', 'UPS', '2026-01-07', '2026-01-11', '2026-01-10', 134, 106),
(134, 'PointRelais', 'Livré', 'DHL', '2026-01-07', '2026-01-11', '2026-01-10', 135, 111),
(135, 'Domicile', 'Livré', 'DHL', '2026-01-07', '2026-01-11', '2026-01-10', 136, 112),
(136, 'Domicile', 'Livré', 'UPS', '2026-01-07', '2026-01-11', '2026-01-10', 137, 113),
(137, 'Domicile', 'Livré', 'DHL', '2026-01-07', '2026-01-11', '2026-01-10', 138, 113),
(138, 'Domicile', 'Livré', 'UPS', '2026-01-07', '2026-01-11', '2026-01-10', 139, 113),
(139, 'Domicile', 'Livré', 'DHL', '2026-01-07', '2026-01-11', '2026-01-10', 140, 113),
(140, 'Domicile', 'Livré', 'Fedex', '2026-01-07', '2026-01-11', '2026-01-10', 141, 113),
(141, 'Domicile', 'Livré', 'DHL', '2026-01-07', '2026-01-11', '2026-01-10', 142, 106),
(142, 'Domicile', 'Livré', 'Fedex', '2026-01-07', '2026-01-11', '2026-01-10', 143, 106),
(143, 'Domicile', 'Livré', 'La Poste', '2026-01-07', '2026-01-11', '2026-01-10', 144, 107),
(144, 'Domicile', 'Livré', 'UPS', '2026-01-07', '2026-01-11', '2026-01-10', 145, 114),
(145, 'Domicile', 'En cours de livraison', 'DHL', '2026-01-08', '2026-01-12', '2026-01-13', 147, 115),
(146, 'Domicile', 'En cours de livraison', 'UPS', '2026-01-08', '2026-01-12', '2026-01-13', 149, 114),
(147, 'Domicile', 'En cours de livraison', 'La Poste', '2026-01-08', '2026-01-12', '2026-01-13', 150, 116),
(148, 'Domicile', 'En cours de livraison', 'La Poste', '2026-01-08', '2026-01-12', '2026-01-13', 151, 117),
(149, 'Domicile', 'En cours de livraison', 'Fedex', '2026-01-08', '2026-01-12', '2026-01-13', 154, 106),
(150, 'Domicile', 'En cours de livraison', 'UPS', '2026-01-11', '2026-01-15', '2026-01-14', 155, 107),
(151, 'Domicile', 'En cours de livraison', 'UPS', '2026-01-11', '2026-01-15', '2026-01-14', 156, 107),
(152, 'Domicile', 'En cours de livraison', 'Fedex', '2026-01-11', '2026-01-15', '2026-01-14', 157, 107),
(153, 'Domicile', 'En cours de livraison', 'Fedex', '2026-01-11', '2026-01-15', '2026-01-14', 158, 107),
(154, 'Domicile', 'En cours de livraison', 'La Poste', '2026-01-11', '2026-01-15', '2026-01-14', 159, 107),
(155, 'Domicile', 'En cours de livraison', 'DHL', '2026-01-11', '2026-01-15', '2026-01-14', 160, 107),
(156, 'Domicile', 'En cours de livraison', 'Fedex', '2026-01-11', '2026-01-15', '2026-01-14', 161, 107),
(157, 'Domicile', 'En cours de livraison', 'Fedex', '2026-01-11', '2026-01-15', '2026-01-14', 162, 107),
(158, 'Domicile', 'En cours de livraison', 'UPS', '2026-01-11', '2026-01-15', '2026-01-14', 163, 107),
(159, 'Domicile', 'En cours de livraison', 'La Poste', '2026-01-11', '2026-01-15', '2026-01-14', 164, 106),
(160, 'Domicile', 'En cours de livraison', 'DHL', '2026-01-11', '2026-01-15', '2026-01-14', 152, 106),
(161, 'Domicile', 'En cours de livraison', 'Fedex', '2026-01-11', '2026-01-15', '2026-01-14', 165, 118),
(162, 'Domicile', 'En cours de livraison', 'DHL', '2026-01-11', '2026-01-15', '2026-01-14', 166, 118),
(163, 'Domicile', 'En cours de livraison', 'UPS', '2026-01-11', '2026-01-15', '2026-01-14', 167, 118),
(164, 'Domicile', 'En cours de livraison', 'DHL', '2026-01-11', '2026-01-15', '2026-01-14', 168, 106),
(165, 'Domicile', 'En cours de livraison', 'Fedex', '2026-01-11', '2026-01-15', '2026-01-14', 169, 107),
(166, 'Domicile', 'En cours de livraison', 'Fedex', '2026-01-11', '2026-01-15', '2026-01-14', 170, 107),
(167, 'Domicile', 'En préparation', 'DHL', '2026-01-12', '2026-01-16', NULL, 172, 105),
(168, 'Domicile', 'En préparation', 'Fedex', '2026-01-12', '2026-01-16', NULL, 173, 107),
(169, 'Domicile', 'En préparation', 'Fedex', '2026-01-12', '2026-01-16', NULL, 175, 119);

-- --------------------------------------------------------

--
-- Structure de la table `PAIEMENT`
--

CREATE TABLE `PAIEMENT` (
  `idPaiement` int NOT NULL,
  `typePaiement` varchar(50) DEFAULT NULL,
  `montant` decimal(10,2) NOT NULL,
  `datePaiement` date NOT NULL
) ;

--
-- Déchargement des données de la table `PAIEMENT`
--

INSERT INTO `PAIEMENT` (`idPaiement`, `typePaiement`, `montant`, `datePaiement`) VALUES
(1, 'Carte', 23.99, '2025-11-02'),
(2, 'Paypal', 59.88, '2025-11-01'),
(3, 'Virement', 144.00, '2025-11-03'),
(4, 'Carte', 374.00, '2025-11-02'),
(5, 'Paypal', 936.00, '2025-11-04'),
(6, 'Virement', 1715.00, '2025-11-03'),
(7, 'Carte', 2808.00, '2025-11-05'),
(8, 'Paypal', 1068.00, '2025-11-04'),
(9, 'Virement', 462.99, '2025-11-06'),
(10, 'Carte', 18.00, '2025-11-05'),
(11, 'Paypal', 23.99, '2025-11-07'),
(12, 'Virement', 59.88, '2025-11-06'),
(13, 'Carte', 144.00, '2025-11-08'),
(14, 'Paypal', 374.00, '2025-11-07'),
(15, 'Virement', 936.00, '2025-11-09'),
(16, 'Carte', 1715.00, '2025-11-08'),
(17, 'Paypal', 2808.00, '2025-11-10'),
(18, 'Virement', 1068.00, '2025-11-09'),
(19, 'Carte', 462.99, '2025-11-11'),
(20, 'Paypal', 18.00, '2025-11-10'),
(21, 'Virement', 23.99, '2025-11-12'),
(22, 'Carte', 59.88, '2025-11-11'),
(23, 'Paypal', 144.00, '2025-11-13'),
(24, 'Virement', 374.00, '2025-11-12'),
(25, 'Carte', 936.00, '2025-11-14'),
(26, 'Paypal', 1715.00, '2025-11-13'),
(27, 'Virement', 2808.00, '2025-11-15'),
(28, 'Carte', 1068.00, '2025-11-14'),
(29, 'Paypal', 462.99, '2025-11-16'),
(30, 'Virement', 18.00, '2025-11-15'),
(31, 'Carte', 23.99, '2025-11-17'),
(32, 'Paypal', 59.88, '2025-11-16'),
(33, 'Virement', 144.00, '2025-11-18'),
(34, 'Carte', 374.00, '2025-11-17'),
(35, 'Paypal', 936.00, '2025-11-19'),
(36, 'Virement', 1715.00, '2025-11-18'),
(37, 'Carte', 2808.00, '2025-11-20'),
(38, 'Paypal', 1068.00, '2025-11-19'),
(39, 'Virement', 462.99, '2025-11-21'),
(40, 'Carte', 18.00, '2025-11-20'),
(41, 'Paypal', 23.99, '2025-11-22'),
(42, 'Virement', 59.88, '2025-11-21'),
(43, 'Carte', 144.00, '2025-11-23'),
(44, 'Paypal', 374.00, '2025-11-22'),
(45, 'Virement', 936.00, '2025-11-24'),
(46, 'Carte', 1715.00, '2025-11-23'),
(47, 'Paypal', 2808.00, '2025-11-25'),
(48, 'Virement', 1068.00, '2025-11-24'),
(49, 'Carte', 462.99, '2025-11-26'),
(50, 'Paypal', 18.00, '2025-11-25'),
(51, 'Virement', 23.99, '2025-11-27'),
(52, 'Carte', 59.88, '2025-11-26'),
(53, 'Paypal', 144.00, '2025-11-28'),
(54, 'Virement', 374.00, '2025-11-27'),
(55, 'Carte', 936.00, '2025-11-29'),
(56, 'Paypal', 1715.00, '2025-11-28'),
(57, 'Virement', 2808.00, '2025-11-30'),
(58, 'Carte', 1068.00, '2025-11-29'),
(59, 'Paypal', 462.99, '2025-12-01'),
(60, 'Virement', 18.00, '2025-11-30'),
(61, 'Carte', 23.99, '2025-12-02'),
(62, 'Paypal', 59.88, '2025-12-01'),
(63, 'Virement', 144.00, '2025-12-03'),
(64, 'Carte', 374.00, '2025-12-02'),
(65, 'Paypal', 936.00, '2025-12-04'),
(66, 'Virement', 1715.00, '2025-12-03'),
(67, 'Carte', 2808.00, '2025-12-05'),
(68, 'Paypal', 1068.00, '2025-12-04'),
(69, 'Virement', 462.99, '2025-12-06'),
(70, 'Carte', 18.00, '2025-12-05'),
(71, 'Paypal', 23.99, '2025-12-07'),
(72, 'Virement', 59.88, '2025-12-06'),
(73, 'Carte', 144.00, '2025-12-08'),
(74, 'Paypal', 374.00, '2025-12-07'),
(75, 'Virement', 936.00, '2025-12-08'),
(76, 'Carte', 1715.00, '2025-12-07'),
(77, 'Paypal', 2808.00, '2025-12-09'),
(78, 'Virement', 1068.00, '2025-12-08'),
(79, 'Carte', 462.99, '2025-12-09'),
(80, 'Paypal', 18.00, '2025-12-08'),
(81, 'Virement', 23.99, '2025-12-09'),
(82, 'Carte', 59.88, '2025-12-08'),
(83, 'Paypal', 144.00, '2025-12-09'),
(84, 'Virement', 374.00, '2025-12-08'),
(85, 'Carte', 936.00, '2025-12-09'),
(86, 'Paypal', 1715.00, '2025-12-08'),
(87, 'Virement', 2808.00, '2025-12-09'),
(88, 'Carte', 1068.00, '2025-12-08'),
(89, 'Paypal', 462.99, '2025-12-09'),
(90, 'Virement', 18.00, '2025-12-08'),
(91, 'Carte', 23.99, '2025-12-09'),
(92, 'Paypal', 59.88, '2025-12-08'),
(93, 'Virement', 144.00, '2025-12-09'),
(94, 'Carte', 374.00, '2025-12-08'),
(95, 'Paypal', 936.00, '2025-12-09'),
(96, 'Virement', 1715.00, '2025-12-08'),
(97, 'Carte', 2808.00, '2025-12-09'),
(98, 'Paypal', 1068.00, '2025-12-08'),
(99, 'Virement', 462.99, '2025-12-09'),
(100, 'Carte', 18.00, '2025-12-08'),
(101, 'Carte', 1440.00, '2025-11-02'),
(102, 'Carte', 1728.00, '2025-12-11'),
(103, 'Paypal', 450.00, '2025-12-11'),
(104, 'Carte', 1055.70, '2025-12-18'),
(105, 'Virement', 10678.70, '2025-12-19'),
(106, 'Paypal', 2328.70, '2025-12-20'),
(107, 'Paypal', 2328.40, '2025-12-24'),
(108, 'Carte', 935.70, '2025-12-28'),
(109, 'Carte', 2003.60, '2025-12-28'),
(110, 'Paypal', 2015.60, '2025-12-28'),
(111, 'Paypal', 3479.00, '2025-12-28'),
(112, 'Paypal', 2302.50, '2025-12-28'),
(113, 'Carte', 4656.50, '2025-12-29'),
(114, 'Carte', 3241.50, '2025-12-30'),
(115, 'Carte', 6567.60, '2025-12-30'),
(116, 'Carte', 2338.70, '2026-01-03'),
(117, 'Carte', 2339.50, '2026-01-03'),
(118, 'Carte', 4614.40, '2026-01-04'),
(119, 'Paypal', 1332.70, '2026-01-04'),
(120, 'Paypal', 984.70, '2026-01-04'),
(121, 'Carte', 5750.20, '2026-01-04'),
(122, 'Carte', 4633.90, '2026-01-04'),
(123, 'Carte', 1021.70, '2026-01-05'),
(124, 'Carte', 11981.30, '2026-01-05'),
(125, 'Carte', 10043.01, '2026-01-05'),
(126, 'Carte', 4864.87, '2026-01-05'),
(127, 'Carte', 2790.20, '2026-01-05'),
(128, 'Carte', 7753.59, '2026-01-05'),
(129, 'Carte', 13377.08, '2026-01-05'),
(130, 'Carte', 5615.89, '2026-01-05'),
(131, 'Carte', 879.90, '2026-01-05'),
(132, 'Carte', 5880.00, '2026-01-06'),
(133, 'Paypal', 2340.00, '2026-01-06'),
(134, 'Carte', 1970.40, '2026-01-06'),
(135, 'Carte', 1696.30, '2026-01-06'),
(136, 'Paypal', 936.00, '2026-01-06'),
(137, 'Carte', 909.80, '2026-01-06'),
(138, 'Paypal', 2339.90, '2026-01-06'),
(139, 'Virement', 889.40, '2026-01-06'),
(140, 'Virement', 2136.00, '2026-01-06'),
(141, 'Virement', 4658.70, '2026-01-06'),
(142, 'Virement', 889.50, '2026-01-06'),
(143, 'Virement', 2331.20, '2026-01-06'),
(144, 'Virement', 2316.70, '2026-01-06'),
(145, 'Carte', 5484.00, '2026-01-06'),
(146, 'Carte', 3276.00, '2026-01-06'),
(147, 'Carte', 3720.00, '2026-01-06'),
(148, 'Virement', 7560.00, '2026-01-06'),
(149, 'Paypal', 2676.00, '2026-01-07'),
(150, 'Carte', 13664.61, '2026-01-07'),
(151, 'Paypal', 28237.20, '2026-01-07'),
(152, 'Paypal', 16023.15, '2026-01-07'),
(153, 'Carte', 2890.00, '2026-01-07'),
(154, 'Carte', 350.00, '2026-01-10'),
(155, 'Carte', 1828.60, '2026-01-10'),
(156, 'Carte', 780.00, '2026-01-10'),
(157, 'Carte', 780.00, '2026-01-10'),
(158, 'Carte', 780.00, '2026-01-10'),
(159, 'Carte', 350.00, '2026-01-10'),
(160, 'Carte', 350.00, '2026-01-10'),
(161, 'Carte', 5500.00, '2026-01-10'),
(162, 'Carte', 780.00, '2026-01-10'),
(163, 'Carte', 350.00, '2026-01-10'),
(164, 'Carte', 350.00, '2026-01-10'),
(165, 'Paypal', 350.00, '2026-01-10'),
(166, 'Paypal', 2016.50, '2026-01-10'),
(167, 'Paypal', 3959.90, '2026-01-10'),
(168, 'Carte', 350.00, '2026-01-10'),
(169, 'Paypal', 350.00, '2026-01-10'),
(170, 'Carte', 1670.00, '2026-01-10'),
(171, 'Paypal', 780.00, '2026-01-11'),
(172, 'Carte', 10279.00, '2026-01-11'),
(173, 'Carte', 244.00, '2026-01-11'),
(174, 'Paypal', 2100.00, '2026-01-11');

-- --------------------------------------------------------

--
-- Structure de la table `PRODUIT`
--

CREATE TABLE `PRODUIT` (
  `idProduit` int NOT NULL,
  `libelleProduit` varchar(100) NOT NULL,
  `descriptionProduit` text NOT NULL,
  `prixProduit` decimal(10,2) NOT NULL,
  `stockProduit` int NOT NULL,
  `poidsProduit` decimal(8,2) NOT NULL,
  `tailleProduit` varchar(50) NOT NULL,
  `regionOrigine` varchar(100) NOT NULL,
  `photoProduit` longblob NOT NULL,
  `noteMoyenne` decimal(3,1) DEFAULT '0.0',
  `idCategorie` int DEFAULT NULL,
  `idRegroupement` int DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Déchargement des données de la table `PRODUIT`
--

INSERT INTO `PRODUIT` (`idProduit`, `libelleProduit`, `descriptionProduit`, `prixProduit`, `stockProduit`, `poidsProduit`, `tailleProduit`, `regionOrigine`, `photoProduit`, `noteMoyenne`, `idCategorie`, `idRegroupement`) VALUES
(1, 'Excalibur', 'Légendaire épée du Roi Arthur, forgée dans l\'île d\'Avalon par la Dame du Lac. Sa lame en acier céleste scintille d\'une lumière divine et peut trancher n\'importe quel métal terrestre. Le pommeau serti de saphirs confère à son porteur une force surhumaine et une protection contre les blessures mortelles. Gravures runiques anciennes sur la garde.', 2850.00, 0, 3.80, '150 cm', 'Royaume-Uni', 0x696d616765732f41726d65735f4cc3a967656e6461697265732fc38970c3a965735f456e6368616e74c3a965732f457863616c696275722e6a7067, 2.3, 1101, 2),
(2, 'Durandal', 'Épée sacrée de Roland, paladin de Charlemagne. Indestructible et bénie par trois saints, elle contient dans son pommeau des reliques sacrées : une dent de Saint Pierre, du sang de Saint Basile et des cheveux de Saint Denis. Sa lame ne s\'émousse jamais et brille d\'un éclat doré au combat. Résiste à toute magie noire.', 1950.00, 26, 4.20, '142 cm', 'France', 0x696d616765732f41726d65735f4cc3a967656e6461697265732fc38970c3a965735f456e6368616e74c3a965732f447572616e64616c2e6a7067, 3.1, 1102, 2),
(3, 'Le baton du druide', 'Bâton ancestral taillé dans le bois du Chêne Millénaire de la forêt de Brocéliande. Orné de cristaux naturels et de symboles celtiques gravés à la main. Canalise l\'énergie de la nature, permet de communiquer avec les esprits des arbres et d\'invoquer des tempêtes. Peut se transformer en serpent de défense si menacé.', 780.00, 29, 1.80, '180 cm', 'France', 0x696d616765732f41726d65735f4cc3a967656e6461697265732fc38970c3a965735f456e6368616e74c3a965732f4c655f6261746f6e5f64755f6472756964652e6a7067, 2.9, 1101, 3),
(4, 'Lame de Glace', 'Épée forgée dans la glace éternelle du Mont Hverfjall par les géants du Nord. La lame d\'un bleu cristallin reste froide en permanence (-50°C). Chaque coup inflige des dégâts de gel et peut geler instantanément l\'eau. La poignée en os de mammouth est isolée thermiquement. Émet une brume glaciale constante.', 1670.00, 87, 3.20, '135 cm', 'Islande', 0x696d616765732f41726d65735f4cc3a967656e6461697265732fc38970c3a965735f456e6368616e74c3a965732f4c616d655f64655f476c6163652e6a7067, 3.1, 1101, 3),
(5, 'Epee des Ames Perdues', 'Lame maudite forgée dans les forges des Enfers avec l\'acier des âmes damnées. La lame noire absorbe la lumière et aspire l\'énergie vitale des ennemis pour renforcer son porteur. Des visages tourmentés apparaissent sur le métal au combat. Murmure constamment dans une langue oubliée. Extrêmement dangereuse, réservée aux guerriers expérimentés.', 3200.00, 95, 3.90, '145 cm', 'Roumanie', 0x696d616765732f41726d65735f4cc3a967656e6461697265732fc38970c3a965735f456e6368616e74c3a965732f457065655f6465735f416d65735f506572647565732e6a7067, 2.8, 1102, 3),
(6, 'Tranchant de Lumiere', 'Épée sacrée bénie par les anges des sept cieux. La lame émet une lumière pure qui repousse les ténèbres et détruit les créatures des ombres. Forgée en or blanc céleste, elle ne pèse presque rien malgré sa solidité. Incapable de blesser les innocents. La lumière s\'intensifie en présence du mal.', 2340.00, 98, 2.40, '138 cm', 'Israël', 0x696d616765732f41726d65735f4cc3a967656e6461697265732fc38970c3a965735f456e6368616e74c3a965732f5472616e6368616e745f64655f4c756d696572652e6a7067, 1.9, 1101, 3),
(7, 'Arc de la Lune d\'Argent', 'Arc elfique légendaire sculpté dans le bois lunaire d\'Elvendar. La corde tissée avec des rayons de lune solidifiés ne se rompt jamais. Les flèches tirées laissent une traînée argentée et ignorent l\'armure physique. Frappe silencieusement. Précision parfaite même dans l\'obscurité totale. Brille doucement la nuit.', 1890.00, 99, 1.20, '165 cm', 'Royaume-Uni', 0x696d616765732f41726d65735f4cc3a967656e6461697265732f417263735f4d79737469717565732f4172635f64655f6c615f4c756e655f6427417267656e745f313736373730343632382e6a7067, 2.7, 1002, 3),
(8, 'Arc du Chasseur Divin', 'Arc composite béni par Artémis elle-même. Fabriqué avec les cornes d\'une licorne divine et du bois de frêne sacré. Les flèches tirées ne ratent jamais leur cible si l\'intention est pure. Peut invoquer des flèches lumineuses infinies. Accorde une vision accrue et permet de traquer n\'importe quelle proie.', 2560.00, 96, 1.50, '170 cm', 'Grèce', 0x696d616765732f41726d65735f4cc3a967656e6461697265732f417263735f4d79737469717565732f4172635f64755f43686173736575725f446976696e2e6a7067, 2.9, 1002, 3),
(9, 'Arc des Vents', 'Arc élémentaire façonné par les esprits du vent dans les nuages des plus hautes montagnes. Les flèches tirées contrôlent les courants d\'air, peuvent changer de trajectoire en plein vol et sont guidées par les vents. Aucune distance n\'est trop grande. Peut créer des tourbillons de vent pour se défendre.', 1430.00, 98, 0.90, '160 cm', 'Népal', 0x696d616765732f41726d65735f4cc3a967656e6461697265732f417263735f4d79737469717565732f4172635f6465735f56656e74732e6a7067, 2.7, 1002, 3),
(10, 'Arc de Feu', 'Arc de guerre nain forgé dans la lave du volcan Etna. Le bois renforcé de métal rouge incandescent est résistant à toute chaleur. Les flèches s\'enflamment automatiquement au tir et explosent à l\'impact. La corde en fils de feu élémentaire brûle sans se consumer. Laisse des empreintes brûlantes au sol.', 1780.00, 99, 2.10, '155 cm', 'Italie', 0x696d616765732f41726d65735f4cc3a967656e6461697265732f417263735f4d79737469717565732f4172635f64655f4665752e6a7067, 2.8, 1002, 3),
(11, 'Armure du Dragon Noir', 'Armure complète forgée à partir des écailles du légendaire dragon Svartalfar. Noire comme l\'obsidienne avec des reflets pourpres, elle est pratiquement indestructible. Résiste au feu draconique (1500°C) et aux énergies magiques. Augmente la force du porteur de 300%. Les épaulières sont ornées de cornes de dragon. Émet une aura de terreur.', 4850.00, 100, 35.00, 'Armure complète', 'Norvège', 0x696d616765732f41726d757265735f456e6368616e74c3a965732f41726d757265735f436f6d706cc3a87465732f41726d7572655f64755f447261676f6e5f4e6f69722e6a7067, 3.2, 1003, 3),
(12, 'Harnois de Mithril', 'Armure elfique légendaire en mithril pur, le métal le plus léger et résistant de la Terre du Milieu. Plus résistante que l\'acier mais légère comme une chemise. Scintille de mille feux sous la lune. Immunise contre les poisons et la plupart des sortilèges. Parfaitement silencieuse, ne gêne aucun mouvement. Inestimable et rarissime.', 8900.00, 99, 8.50, 'Armure complète', 'Nouvelle-Zélande', 0x696d616765732f41726d757265735f456e6368616e74c3a965732f41726d757265735f436f6d706cc3a87465732f4861726e6f69735f64655f4d69746872696c2e6a7067, 2.8, 1003, 3),
(13, 'Cuirasse de l\'Archange', 'Armure divine forgée dans les forges célestes par les anges gardiens. En or blanc céleste incrusté de diamants sacrés. Protège non seulement le corps mais aussi l\'âme. Repousse automatiquement les énergies démoniaques et nécromanciennes. Confère la capacité de lévitation courte. Les ailes gravées brillent au combat.', 6750.00, 100, 18.00, 'Armure complète', 'Italie', 0x696d616765732f41726d757265735f456e6368616e74c3a965732f41726d757265735f436f6d706cc3a87465732f43756972617373655f64655f6c2741726368616e67655f313736373730343734342e6a7067, 2.4, 1003, 2),
(14, 'Armure des Ombres', 'Armure fabriquée avec des ombres solidifiées et de l\'ébonite enchanté par des assassins légendaires. Permet au porteur de se fondre dans n\'importe quelle ombre et de devenir quasi-invisible dans la pénombre. Absorbe les sons. Rend les mouvements fluides et silencieux. La matière vivante semble aspirer la lumière autour d\'elle.', 3420.00, 95, 12.00, 'Armure complète', 'République tchèque', 0x696d616765732f41726d757265735f456e6368616e74c3a965732f41726d757265735f436f6d706cc3a87465732f41726d7572655f4465735f4f6d627265732e6a7067, 3.4, 1003, 3),
(15, 'Plates du Paladin', 'Harnois sacré porté par les paladins de l\'Ordre de la Lumière Éternelle. Acier béni gravé de prières anciennes et symboles saints. Brille d\'une aura dorée en présence du mal. Soigne lentement les blessures du porteur. Augmente la résistance aux malédictions et maladies. Les épaulières arborent le lion héraldique de l\'Ordre.', 3980.00, 98, 28.00, 'Armure complète', 'Royaume-Uni', 0x696d616765732f41726d757265735f456e6368616e74c3a965732f41726d757265735f436f6d706cc3a87465732f506c617465735f44755f50616c6164696e2e6a7067, 3.0, 1003, 3),
(16, 'Bouclier de l\'Aube', 'Bouclier circulaire en or massif gravé du symbole du soleil levant. Au centre, un rubis géant capte et amplifie la lumière solaire. Peut projeter des rayons aveuglants ou créer un dôme de lumière protectrice. Réfléchit automatiquement les sorts de ténèbres. Devient incandescent face aux morts-vivants.', 1680.00, 100, 8.50, '90 cm diamètre', 'Égypte', 0x696d616765732f41726d757265735f456e6368616e74c3a965732f426f75636c696572735f456e6368616e74c3a9732f426f75636c6965725f64655f6c27417562652e6a7067, 3.7, 1021, 3),
(17, 'Ecu du Gardien', 'Bouclier rectangulaire massif des anciens gardiens des frontières. Forgé en acier runique titanesque renforcé de magie défensive. Peut s\'étendre magiquement pour protéger plusieurs alliés. Absorbe et stocke l\'énergie des attaques pour la libérer en contre-attaque. Inébranlable, peut servir d\'ancrage.', 2340.00, 99, 22.00, '120x80 cm', 'Royaume-Uni', 0x696d616765732f41726d757265735f456e6368616e74c3a965732f426f75636c696572735f4d616769717565732f4563755f64755f4761726469656e2e6a7067, 3.3, 1021, 3),
(18, 'Bouclier des Ancetres', 'Bouclier tribal ancestral transmis depuis 50 générations. Bois de baobab millénaire renforcé de bronze enchanté. Chaque gravure représente un ancêtre héroïque dont l\'esprit veille et protège le porteur. Peut invoquer temporairement l\'avatar d\'un ancêtre guerrier. Immunise contre la peur et le doute.', 890.00, 100, 6.80, '85 cm diamètre', 'Kenya', 0x696d616765732f41726d757265735f456e6368616e74c3a965732f426f75636c696572735f4d616769717565732f426f75636c6965725f6465735f416e6365747265732e6a7067, 3.7, 1021, 3),
(19, 'Anneau de Domination', 'L\'Anneau Unique forgé dans les feux du Mont Doom. En or rouge maudit, gravé d\'inscriptions en langue noire qui n\'apparaissent qu\'au feu. Confère un pouvoir immense : contrôle sur les autres anneaux, invisibilité, longévité. Corrompt lentement l\'âme du porteur. Cherche constamment à retourner à son maître obscur. Extrêmement dangereux.', 9999.00, 98, 0.05, 'Ajustable', 'Nouvelle-Zélande', 0x696d616765732f42696a6f75785f4d79737469717565732f416e6e656175785f64655f506f75766f69722f416e6e6561755f64655f446f6d696e6174696f6e2e6a7067, 3.0, 1011, 3),
(20, 'Anneau d\'Invisibilite', 'Anneau en argent lunaire serti d\'une opale changeante. Rend le porteur complètement invisible à l\'œil nu et aux détections magiques basiques. L\'invisibilité peut être maintenue 3 heures par jour. Ne masque pas les sons ni l\'odeur. Permet aussi de voir les créatures invisibles. Refroidit légèrement le doigt.', 1450.00, 100, 0.02, 'Ajustable', 'Allemagne', 0x696d616765732f42696a6f75785f4d79737469717565732f416e6e656175785f64655f506f75766f69722f416e6e6561755f64496e7669736962696c6974652e6a7067, 2.7, 1011, 3),
(21, 'Bague de Telepathie', 'Anneau élégant en platine avec un améthyste taillé en forme d\'œil. Permet la communication télépathique dans un rayon de 10 km. Peut lire les pensées de surface avec concentration. Protège l\'esprit contre les intrusions mentales. Le porteur peut partager des images mentales. Chauffe légèrement lors d\'utilisation intense.', 1890.00, 100, 0.03, 'Ajustable', 'Grèce', 0x696d616765732f42696a6f75785f4d79737469717565732f416e6e656175785f64655f506f75766f69722f42616775655f44655f54656c657061746869652e6a7067, 3.0, 1011, NULL),
(22, 'Anneau du Temps', 'Bague mystérieuse en chronalium, métal temporel gris-bleuté. Serti d\'un fragment de sablier éternel. Permet de ralentir le temps de 50% autour du porteur pendant de courts moments. Peut entrevoir des échos du passé récent (quelques heures). Vieillit physiquement très lentement. Fait tic-tac imperceptiblement. Usage limité pour éviter les paradoxes.', 3670.00, 100, 0.04, 'Ajustable', 'Royaume-Uni', 0x696d616765732f42696a6f75785f4d79737469717565732f416e6e656175785f64655f506f75766f69722f416e6e6561755f64755f54656d70732e6a7067, 2.6, 1011, NULL),
(23, 'Sceau du Mage', 'Chevalière en or blanc gravée de runes arcaniques complexes. Pierre centrale : alexandrite qui change de couleur selon la magie ambiante. Amplifie la puissance des sorts de 40%. Permet de sceller des contrats magiques inviolables. Stocke un sort d\'urgence préprogrammé. Identifie la nature de la magie environnante.', 2230.00, 98, 0.03, 'Ajustable', 'Espagne', 0x696d616765732f42696a6f75785f4d79737469717565732f436f6c6c696572735f456e6368616e74c3a9732f53636561755f64755f4d6167652e6a7067, 2.6, 1005, NULL),
(24, 'Collier de Protection', 'Collier en argent consacré serti de sept pierres correspondant aux chakras. Au centre, un pentacle protecteur gravé. Crée un bouclier énergétique invisible contre les malédictions, sorts hostiles et énergies négatives. Prévient automatiquement des dangers imminents par vibration. Purifie l\'aura du porteur.', 780.00, 98, 0.12, '45 cm', 'États-Unis', 0x696d616765732f42696a6f75785f4d79737469717565732f436f6c6c696572735f456e6368616e74c3a9732f436f6c6c6965725f64655f50726f74656374696f6e2e6a7067, 3.0, 1005, NULL),
(25, 'Torque du Druide', 'Collier rigide celtique en or torsadé avec terminaisons en forme de têtes de dragons. Porté par les druides de haut rang. Permet de communiquer avec les animaux et plantes. Augmente considérablement les capacités de guérison naturelle. Protège des métamorphoses forcées. Connecte le porteur aux lignes telluriques.', 1340.00, 100, 0.25, 'Ouverture variable', 'Irlande', 0x696d616765732f42696a6f75785f4d79737469717565732f436f6c6c696572735f456e6368616e74c3a9732f546f727175655f64755f4472756964652e6a7067, 3.3, 1005, NULL),
(26, 'Pendentif de Vie', 'Pendentif en forme d\'Ankh égyptienne en or et turquoise. Au centre, une perle de phoenix luisant doucement. Régénère lentement les blessures et purifie le sang des toxines. Prolonge l\'espérance de vie naturelle. Peut ressusciter une fois son porteur s\'il meurt (puis le pendentif se brise). Émet une légère chaleur apaisante.', 2890.00, 100, 0.08, '50 cm', 'Égypte', 0x696d616765732f42696a6f75785f4d79737469717565732f436f6c6c696572735f456e6368616e74c3a9732f50656e64656e7469665f64655f5669652e6a7067, 2.4, 1005, NULL),
(27, 'Necronomicon', 'Le livre maudit écrit par l\'Arabe fou Abdul Alhazred. Relié en peau humaine avec des fermoirs en os. Contient les rituels interdits pour invoquer les Anciens Dieux, nécromancie avancée et secrets de l\'au-delà. Les pages semblent vivantes. Lire trop longtemps provoque cauchemars et folie. Murmure dans l\'obscurité. EXTRÊMEMENT DANGEREUX.', 8500.00, 100, 4.50, '35x28 cm', 'Syrie', 0x696d616765732f4772696d6f697265735f416e6369656e732f4c69767265735f64655f4d616769655f4e6f6972652f4e6563726f6e6f6d69636f6e2e6a7067, 2.0, 1007, NULL),
(28, 'Livre des Ombres', 'Grimoire personnel d\'une lignée de sorcières remontant au 13ème siècle. Couverture en cuir noir avec pentacle argenté. Contient sorts de protection, malédictions, potions et rituels lunaires. Les sorts s\'écrivent eux-mêmes selon le propriétaire. L\'encre brille faiblement la nuit. Protégé contre la lecture par les non-initiés.', 1670.00, 100, 2.80, '30x22 cm', 'France', 0x696d616765732f4772696d6f697265735f416e6369656e732f4c69767265735f64655f4d616769655f4e6f6972652f4c697672655f6465735f4f6d627265732e6a7067, 3.4, 1007, NULL),
(29, 'Grimoire des Maledictions', 'Recueil de malédictions compilé par des mages noirs sur trois siècles. Pages en parchemin sombre, encre de sang enchanté. Contient 666 malédictions différentes classées par puissance et domaine. Certaines pages sont scellées avec des avertissements. Toucher certaines malédictions sans protection peut les activer. Émet une aura malveillante palpable.', 2340.00, 100, 3.20, '32x24 cm', 'Roumanie', 0x696d616765732f4772696d6f697265735f416e6369656e732f4c69767265735f64655f4d616769655f4e6f6972652f4772696d6f6972655f6465735f4d616c6564696374696f6e732e6a7067, 3.2, 1007, NULL),
(30, 'Codex du Feu', 'Grimoire élémentaire en pierre de lave polie et métal résistant à la chaleur. Les pages en amiante magique ne brûlent jamais. Contient tous les sorts de pyrokinésie, invocations d\'élémentaires de feu et rituels solaires. Le livre est chaud au toucher (60°C constant). Des flammes dansent parfois sur la couverture. Donne une affinité naturelle avec le feu.', 1450.00, 100, 5.60, '28x20 cm', 'Italie', 0x696d616765732f4772696d6f697265735f416e6369656e732f436f6465785fc3896cc3a96d656e7461697265732f436f6465785f64755f4665752e6a7067, 3.3, 1008, NULL),
(31, 'Codex de l\'Eau', 'Grimoire aquatique dont la couverture est en écailles de dragon marin irisées. Les pages sont imperméables et peuvent être lues sous l\'eau. Contient hydrokinésie, communication avec créatures marines, contrôle des marées et météo. Le livre suinte légèrement d\'humidité. Un petit aquarium vivant est visible entre les pages de garde.', 1280.00, 100, 3.40, '28x20 cm', 'Espagne', 0x696d616765732f4772696d6f697265735f416e6369656e732f436f6465785fc3896cc3a96d656e7461697265732f436f6465785f64655f6c274561752e6a7067, 3.2, 1008, NULL),
(32, 'Codex de la Terre', 'Grimoire tellurique avec couverture en pierre vivante recouverte de mousse. Extrêmement lourd mais solide. Pages en feuilles d\'ardoise fine gravées. Contient géomancie, communication avec les esprits de la terre, contrôle de la roche et du métal. Des cristaux poussent lentement sur sa surface. Vibre légèrement lors de tremblements de terre.', 1590.00, 100, 8.90, '28x20 cm', 'Pérou', 0x696d616765732f4772696d6f697265735f416e6369656e732f436f6465785fc3896cc3a96d656e7461697265732f436f6465785f64655f6c615f54657272652e6a7067, 2.7, 1008, NULL),
(33, 'Codex de l\'Air', 'Grimoire aérien à la couverture en plumes de phoenix blanches. Étrangement léger, flotte légèrement si lâché. Pages en soie céleste translucide. Contient aérokinésie, vol, contrôle du climat et communication à distance. Les pages tournent toutes seules avec la brise. Émet un doux sifflement mélodieux quand ouvert.', 1180.00, 100, 0.80, '28x20 cm', 'Chine', 0x696d616765732f4772696d6f697265735f416e6369656e732f436f6465785fc3896cc3a96d656e7461697265732f436f6465785f64655f6c274169722e6a7067, 3.0, 1008, 3),
(34, 'Livre des Invocations de glandalf le malheureux', 'Grimoire comique et tragique d\'un mage incompétent légendaire. Contient des sorts d\'invocation... qui tournent toujours mal. Couverture brûlée, tachée et recousue maintes fois. Chaque sort a des notes de bas de page hilarantes expliquant les catastrophes résultantes. Étonnamment, certains sorts fonctionnent... de façon imprévisible. Divertissant mais dangereux.', 450.00, 100, 2.10, '26x18 cm', 'Italie', 0x696d616765732f4772696d6f697265735f416e6369656e732f436f6465785fc3896cc3a96d656e7461697265732f4c697672655f6465735f496e766f636174696f6e735f64655f676c616e64616c665f6c655f6d616c686575726575782e6a7067, 2.6, 1008, 2),
(35, 'Graal Sacre', 'Le Saint Graal, calice ayant contenu le sang du Christ. Coupe en or pur incrusté d\'émeraudes. Toute eau versée dedans devient eau sainte capable de guérir toute maladie. Accorde la vie éternelle à qui boit régulièrement. Émet une aura de paix divine. Brille d\'une lumière dorée en présence des purs de cœur. Inestimable.', 15000.00, 100, 0.60, '15 cm hauteur', 'Royaume-Uni', 0x696d616765732f417274c3a966616374735f446976696e732f52656c69717565735f53616372c3a965732f477261616c5f53616372652e6a7067, 2.6, 1009, 2),
(36, 'Arche d\'Alliance', 'Coffre sacré recouvert d\'or pur contenant les Tables de la Loi. Surmonté de deux chérubins. Émet un pouvoir divin dévastateur : foudroie les impurs qui la touchent, nivelle les murailles, provoque des fléaux. Protégée par un champ d\'énergie visible. Nécessite une pureté rituelle pour l\'approcher. Le plus puissant artéfact divin connu.', 25000.00, 100, 45.00, '131x79x79 cm', 'Éthiopie', 0x696d616765732f417274c3a966616374735f446976696e732f52656c69717565735f53616372c3a965732f41726368655f6427416c6c69616e63655f313736373730343832312e6a7067, 3.1, 1009, 2),
(37, 'Sceptre Celeste', 'Sceptre papal forgé dans les Cieux. Bâton en cristal céleste surmonté d\'une croix en diamant pur. Canalise directement le pouvoir divin. Peut bannir démons et créatures impures, bénir des armées entières, guérir en masse. Projette des rayons de lumière sainte. Seul un élu peut le manier sans être consumé.', 8900.00, 100, 2.80, '150 cm', 'Vatican', 0x696d616765732f417274c3a966616374735f446976696e732f52656c69717565735f53616372c3a965732f536365707472655f43656c657374652e6a7067, 2.5, 1009, 2),
(38, 'Couronne Divine', 'Couronne portée par les rois et reines choisis par les dieux. Or céleste incrusté de 12 pierres précieuses représentant les vertus. Confère sagesse divine, charisme surhumain et légitimité incontestable. Le porteur peut discerner le vrai du faux instantanément. Protège contre la corruption et les complots. Brille selon la vertu du porteur.', 12000.00, 100, 1.20, '25 cm diamètre', 'Allemagne', 0x696d616765732f417274c3a966616374735f446976696e732f52656c69717565735f53616372c3a965732f436f75726f6e6e655f446976696e652e6a7067, 3.4, 1009, 2),
(39, 'Calice de Resurrection', 'Calice béni par les archanges, forgé dans l\'argent des étoiles. Peut contenir l\'Élixir de Résurrection qui ramène les morts à la vie (une fois par décennie). Les gravures représentent le cycle vie-mort-renaissance. Émet une douce lueur argentée. Doit être utilisé dans les trois jours suivant la mort. Réservé aux âmes méritantes.', 9500.00, 100, 0.85, '20 cm hauteur', 'Grèce', 0x696d616765732f417274c3a966616374735f446976696e732f52656c69717565735f53616372c3a965732f43616c6964655f44655f526573737572656374696f6e2e6a7067, 2.2, 1009, 2),
(40, 'Croix de Lumiere', 'Croix en bois de cèdre du Liban superposée d\'argent consacré. Contient un fragment de la Vraie Croix. Repousse vampires, démons et créatures des ténèbres dans un rayon de 20m. Guérit les possessions démoniaques. Émet une lumière sainte visible uniquement par les êtres spirituels. Protège son porteur contre la corruption.', 1890.00, 100, 0.45, '30 cm', 'Israël', 0x696d616765732f417274c3a966616374735f446976696e732f4f626a6574735f42c3a96e6974732f43726f69785f64655f4c756d696572652e6a7067, 3.8, 1010, NULL),
(41, 'Encensoir Sacre', 'Encensoir en or fin richement décoré, utilisé lors des plus hautes cérémonies. L\'encens brûlé à l\'intérieur produit une fumée sacrée qui purifie un lieu des influences négatives, bénit les fidèles et permet de percevoir le monde spirituel. Les chaînes en argent sont indestructibles. La fumée forme parfois des formes angéliques.', 2340.00, 100, 1.80, '25 cm + chaînes', 'Vatican', 0x696d616765732f417274c3a966616374735f446976696e732f4f626a6574735f42c3a96e6974732f456e63656e736f69725f53616372652e6a7067, 3.0, 1010, NULL),
(42, 'Reliquaire des Saints', 'Coffret en or et cristal contenant les reliques de 12 saints majeurs. Chaque relique confère une bénédiction spécifique : guérison, courage, protection, etc. Le coffret émet une aura de sainteté palpable. Les malades qui le touchent sont soulagés. Gravures détaillées de la vie des saints sur chaque face. Les cristaux brillent selon la relique active.', 5670.00, 100, 3.50, '40x30x20 cm', 'Espagne', 0x696d616765732f417274c3a966616374735f446976696e732f4f626a6574735f42c3a96e6974732f52656c697175616972655f6465735f5361696e74732e6a7067, 3.3, 1010, NULL),
(43, 'Cristal de Feu Primordial', 'Cristal rubis géant extrait du cœur d\'un volcan actif. Chaud au toucher (80°C), pulse comme un cœur vivant. Contient l\'essence pure du feu primordial. Peut déclencher des éruptions volcaniques, créer des murs de flammes ou alimenter des forges magiques éternellement. Éclaire comme une torche vivante. Dangereux à manipuler sans protection.', 3400.00, 100, 2.80, '12x8 cm', 'Hawaï', 0x696d616765732f43726973746175785f64655f506f75766f69722f47656d6d65735fc3896cc3a96d656e7461697265732f4372697374616c5f64655f4665755f5072696d6f726469616c2e6a7067, 3.7, 1006, NULL),
(44, 'Gemme de Glace Eternelle', 'Diamant bleu glacé formé dans les profondeurs des glaciers millénaires. Froid intense constant (-100°C), ne fond jamais. Contient l\'essence de l\'hiver éternel. Peut déclencher des blizzards, geler des océans ou créer des forteresses de glace. Entoure d\'un nuage de brume glaciale. Conserve parfaitement tout aliment ou corps.', 3100.00, 100, 1.50, '10x10 cm', 'Argentine', 0x696d616765732f43726973746175785f64655f506f75766f69722f47656d6d65735fc3896cc3a96d656e7461697265732f47656d6d655f64655f476c6163655f457465726e656c6c652e6a7067, 1.9, 1006, NULL),
(45, 'Pierre de Foudre', 'Topaze électrique jaune-violet capturant l\'essence d\'un éclair ancestral. Crépite constamment d\'électricité statique. Peut invoquer la foudre, alimenter des machines magiques ou électriques, créer des tempêtes. Éclaire violemment lors d\'orages. Dangereux à toucher sans isolation. Les cheveux du porteur se dressent en permanence.', 2890.00, 97, 0.90, '8x6 cm', 'Grèce', 0x696d616765732f43726973746175785f64655f506f75766f69722f47656d6d65735fc3896cc3a96d656e7461697265732f5069657272655f64655f466f756472652e6a7067, 3.8, 1006, NULL),
(46, 'Cristal de Terre Mere', 'Émeraude brute géante imprégnée de l\'essence de la Terre-Mère. Vibre au rythme de la planète. Peut provoquer ou arrêter des tremblements de terre, faire pousser la végétation instantanément, communiquer avec l\'esprit de la Terre. Des racines et cristaux minuscules poussent lentement à sa surface. Ancre spirituellement son possesseur.', 3250.00, 100, 4.20, '15x12 cm', 'Brésil', 0x696d616765732f43726973746175785f64655f506f75766f69722f47656d6d65735fc3896cc3a96d656e7461697265732f4372697374616c5f64655f54657272655f4d6572652e6a7067, 3.4, 1006, NULL),
(47, 'Perle d\'Air Pur', 'Perle parfaite blanc nacré contenant l\'air des sommets célestes. Légère comme une plume, lévite doucement. Permet de respirer n\'importe où (sous l\'eau, espace, gaz toxique). Contrôle les vents et courants aériens. Crée des bulles d\'air pur. Le porteur ne ressent jamais le manque d\'oxygène. Émet un doux sifflement cristallin.', 2670.00, 100, 0.05, '5 cm diamètre', 'Népal', 0x696d616765732f43726973746175785f64655f506f75766f69722f47656d6d65735fc3896cc3a96d656e7461697265732f5065726c655f644169725f5075722e6a7067, 2.3, 1006, NULL),
(48, 'Diamant de Vie', 'Diamant rose parfait concentrant l\'essence de la vie. Pulse d\'une douce lumière rosée. Soigne instantanément toute blessure non-mortelle, neutralise poisons et maladies, régénère membres perdus sur plusieurs jours. Peut ranimer quelqu\'un au bord de la mort. Augmente l\'espérance de vie. Émet une chaleur vitale apaisante.', 8900.00, 100, 0.80, '6x6 cm', 'Inde', 0x696d616765732f43726973746175785f64655f506f75766f69722f506965727265735f5072c3a9636965757365732f4469616d616e745f64655f5669652e6a7067, 3.8, 1004, NULL),
(49, 'Rubis du Phoenix', 'Rubis flamboyant contenant l\'âme d\'un phoenix. Change de température selon son humeur (froid à brûlant). Confère la résurrection une fois par siècle : le porteur renaît de ses cendres en cas de mort. Immunise contre le feu. Fait vieillir très lentement. Des flammes dansent dans ses profondeurs. Chante doucement au lever du soleil.', 7800.00, 100, 0.65, '7x5 cm', 'Myanmar', 0x696d616765732f43726973746175785f64655f506f75766f69722f506965727265735f5072c3a9636965757365732f52756269735f64755f50686f656e69782e6a7067, 3.0, 1004, NULL),
(50, 'Saphir des Profondeurs', 'Saphir bleu océan contenant l\'esprit des abysses. Froid et humide au toucher. Permet de respirer sous l\'eau, communiquer avec les créatures marines, contrôler les courants océaniques. Résiste à toute pression. Révèle les trésors engloutis. Des vagues miniatures se meuvent dans la pierre. Appelle la pluie en cas de besoin.', 6750.00, 100, 0.70, '8x6 cm', 'Australie', 0x696d616765732f43726973746175785f64655f506f75766f69722f506965727265735f5072c3a9636965757365732f5361706869725f6465735f50726f666f6e64657572732e6a7067, 3.3, 1004, NULL),
(51, 'Potion de Vie', 'Fiole de cristal contenant un liquide rouge écarlate luminescent. Élaborée avec sang de licorne, larmes de phoenix et essence de mandragore. Soigne instantanément toutes blessures physiques (sauf membres perdus), neutralise poisons et maladies. Effet immédiat. Goût sucré de fruits d\'été. Une fiole suffit pour sauver une vie. Très demandée.', 450.00, 99, 0.15, '50 ml', 'Suisse', 0x696d616765732f506f74696f6e735f65745fc3896c69786972732f506f74696f6e735f64655f4775c3a97269736f6e2f506f74696f6e5f64655f5669655f4d616a657572652e6a7067, 2.8, 1013, NULL),
(52, 'Elixir de Regeneration', 'Flacon d\'or contenant un liquide vert émeraude scintillant. Préparé avec sève d\'Arbre-Monde, écailles de salamandre et rosée lunaire. Régénère lentement les membres perdus sur 3 jours, referme les pires cicatrices, restaure organes endommagés. Doit être bu quotidiennement pendant la régénération. Goût amer de plantes médicinales.', 780.00, 98, 0.20, '100 ml', 'Irlande', 0x696d616765732f506f74696f6e735f65745fc3896c69786972732f506f74696f6e735f64655f4775c3a97269736f6e2f456c697869725f64655f526567656e65726174696f6e2e6a7067, 2.8, 1013, 3),
(53, 'Breuvage de Resurrection', 'Ampoule en platine du plus rare élixir existant. Liquide doré opalescent fait d\'essence d\'ange, larmes divines et poudre de phoenix. Peut ramener un mort à la vie s\'il est mort depuis moins d\'une heure. Usage unique. Extrêmement rare et coûteux. Le revenant perd ses souvenirs des dernières minutes avant sa mort. Goût de miel céleste.', 5500.00, 98, 0.10, '30 ml', 'Chine', 0x696d616765732f506f74696f6e735f65745fc3896c69786972732f506f74696f6e735f64655f4775c3a97269736f6e2f42726575766167655f64655f526573757272656374696f6e2e6a7067, 5.0, 1013, NULL),
(54, 'Elixir de Force', 'Fiole robuste contenant un liquide rouge sombre épais. Fait de sang de géant, poudre d\'os de dragon et racines de chêne millénaire. Multiplie la force physique par 5 pendant 2 heures. Muscles gonflent visiblement. Permet exploits surhumains (soulever voitures, briser murs). Fatigue intense après effet. Goût métallique puissant.', 320.00, 100, 0.18, '50 ml', 'Norvège', 0x696d616765732f506f74696f6e735f65745fc3896c69786972732f506f74696f6e735f64655f506f75766f69722f456c697869725f64655f466f7263652e6a7067, 3.2, 1014, NULL),
(55, 'Philtre d\'Invisibilite', 'Flacon de verre sombre avec liquide transparent argenté. Distillé de poudre de fée, essence d\'ombre et larmes de fantôme. Rend complètement invisible pendant 1 heure. N\'affecte pas sons ni odeur. Vêtements et objets portés deviennent invisibles aussi. Sensation de froid pendant l\'effet. Goût de brume matinale.', 680.00, 100, 0.12, '40 ml', 'Royaume-Uni', 0x696d616765732f506f74696f6e735f65745fc3896c69786972732f506f74696f6e735f64655f506f75766f69722f5068696c7472655f6427496e7669736962696c6974652e6a7067, 2.6, 1014, NULL),
(56, 'Potion de Sagesse', 'Fiole élégante avec liquide bleu profond parsemé d\'étincelles dorées. Composée d\'encre de poulpe millénaire, essence de hibou et extrait de lotus bleu. Augmente drastiquement intelligence et mémoire pendant 3 heures. Permet de résoudre énigmes complexes, apprendre rapidement. Les yeux brillent d\'une lueur bleue. Goût de menthe et eucalyptus.', 540.00, 100, 0.14, '50 ml', 'Égypte', 0x696d616765732f506f74696f6e735f65745fc3896c69786972732f506f74696f6e735f64655f506f75766f69722f506f74696f6e5f64655f536167657373652e6a7067, 2.0, 1014, NULL),
(57, 'Breuvage de Courage', 'Flacon rouge vif contenant un liquide doré effervescent. Préparé avec cœur de lion, plumes d\'aigle et herbes de bravoure. Élimine toute peur, donne courage absolu pendant 4 heures. Permet d\'affronter n\'importe quelle situation terrifiante. Augmente la détermination. Possibles actions irréfléchies. Goût épicé chaleureux.', 280.00, 96, 0.16, '50 ml', 'Italie', 0x696d616765732f506f74696f6e735f65745fc3896c69786972732f506f74696f6e735f64655f506f75766f69722f42726575766167655f64655f436f75726167652e6a7067, 3.3, 1014, NULL),
(58, 'Potion de Vitesse', 'Fiole aérodynamique avec liquide jaune citron pétillant. Mélange d\'essence de guépard, ailes de faucon broyées et herbe de célérité. Multiplie vitesse de mouvement par 3 pendant 30 minutes. Réflexes surhumains. Le monde semble ralentir autour du buveur. Épuisement modéré après. Goût acidulé énergisant.', 390.00, 99, 0.13, '40 ml', 'Kenya', 0x696d616765732f506f74696f6e735f65745fc3896c69786972732f506f74696f6e735f64655f506f75766f69722f506f74696f6e5f64655f566974657373652e6a7067, 3.6, 1014, NULL),
(59, 'Flute du Vent Eternel', 'Flûte traversière en cristal de vent solidifié, transparente et irisée. Fabriquée par les esprits de l\'air. Chaque note jouée contrôle les vents : peut créer brises, bourrasques ou tornades selon la mélodie. Les oiseaux sont attirés par sa musique. Permet de voler brièvement en jouant une certaine mélodie. Son cristallin porte à des kilomètres.', 2100.00, 97, 0.35, '65 cm', 'Kazakhstan', 0x696d616765732f496e737472756d656e74735f456e6368616e74c3a9732f496e737472756d656e74735f615f56656e742f466c7574655f64755f56656e745f457465726e656c2e6a7067, 2.5, 1015, NULL),
(60, 'Cor de Convocation', 'Cor de guerre en ivoire de mammouth gravé de runes d\'appel. Utilisé autrefois pour convoquer les armées. Un souffle convoque instantanément tous les alliés dans un rayon de 50 km qui l\'entendent. Peut aussi appeler des créatures spécifiques (aigles géants, chevaux mystiques). Son grave porte sur des distances extraordinaires. Insufflé avec puissance, fait trembler la terre.', 1560.00, 100, 2.40, '80 cm', 'Islande', 0x696d616765732f496e737472756d656e74735f456e6368616e74c3a9732f496e737472756d656e74735f615f56656e742f436f725f64655f436f6e766f636174696f6e2e6a7067, 3.1, 1015, NULL),
(61, 'Ocarina du Temps', 'Ocarina bleu céruléen fait de pierre temporelle polie. Chaque mélodie joué manipule le temps : accélérer jour/nuit, téléportation vers lieux visités, ralentir le temps localement. Douze mélodies principales gravées sur un parchemin accompagnateur. Créé par les Sages du Temps. Tintement cristallin unique. Extrêmement puissant et recherché.', 4800.00, 99, 0.25, '15 cm', 'Finlande', 0x696d616765732f496e737472756d656e74735f456e6368616e74c3a9732f496e737472756d656e74735f615f56656e742f4f636172696e615f64755f54656d70732e6a7067, 2.3, 1015, 2),
(62, 'Harpe des Anges', 'Harpe majestueuse en bois de cèdre blanc et cordes tissées de rayons lunaires. Chaque note guérit les blessures spirituelles, apaise les tourments, calme la rage. Une mélodie complète peut guérir une foule entière. Les anges pleurent de joie en l\'entendant. Émet une lumière douce quand jouée. Seuls les cœurs purs peuvent en tirer de beaux sons.', 3400.00, 100, 5.80, '180 cm', 'France', 0x696d616765732f496e737472756d656e74735f456e6368616e74c3a9732f496e737472756d656e74735f615f436f726465732f48617270655f6465735f416e6765732e6a7067, 3.2, 1016, NULL),
(63, 'Lyre Hypnotique', 'Lyre grecque en bois de laurier doré avec cordes en cheveux de sirène. Toute créature entendant sa musique tombe sous le charme du musicien : hypnose, suggestion, contrôle émotionnel. Peut endormir Cerbère lui-même. Les notes semblent onduler dans l\'air. Dangereux entre de mauvaises mains. Orphée en possédait une similaire.', 2890.00, 100, 1.20, '70 cm', 'Grèce', 0x696d616765732f496e737472756d656e74735f456e6368616e74c3a9732f496e737472756d656e74735f615f436f726465732f4c7972655f4879706e6f74697175652e6a7067, 2.9, 1016, NULL),
(64, 'Luth du Barde', 'Luth magnifiquement ouvragé en bois d\'ébène et nacre, cordes d\'argent enchanté. Amplifie le pouvoir de toute musique magique. Les ballades jouées deviennent réalité (invoquer courage, peur, illusions visuelles). Chaque accord résonne avec les émotions des auditeurs. Les bardes légendaires se battaient pour le posséder. Ne se désaccorde jamais.', 1780.00, 100, 2.10, '90 cm', 'Royaume-Uni', 0x696d616765732f496e737472756d656e74735f456e6368616e74c3a9732f496e737472756d656e74735f615f436f726465732f4c7574685f64755f42617264652e6a7067, 3.2, 1016, NULL),
(65, 'Baguette d\'Etoiles', 'Baguette élancée en bois de sureau blanc, noyau de poussière d\'étoile. L\'extrémité est sertie d\'une minuscule étoile capturée qui scintille doucement. Spécialisée en magie lumineuse et céleste : projectiles stellaires, création de lumière, navigation astrale. Brille comme une étoile en action. Choisit son sorcier. Très rare.', 1890.00, 100, 0.18, '35 cm', 'Danemark', 0x696d616765732f4261677565747465735f65745f53636570747265732f4261677565747465735f4d616769717565732f42616775657474655f6445746f696c65732e6a7067, 3.4, 1017, NULL),
(66, 'Baguette de Sureau', 'La Baguette de la Mort, l\'une des Reliques de la Mort. Bois de sureau ancien, noyau de crin de Sombral. La baguette la plus puissante jamais créée. Invincible en duel, amplifie drastiquement la magie. Loyale seulement au vainqueur de son ancien maître. Maudite - attire la violence. Histoire sanglante. Pour sorciers exceptionnels uniquement.', 8900.00, 100, 0.20, '38 cm', 'Royaume-Uni', 0x696d616765732f4261677565747465735f65745f53636570747265732f4261677565747465735f4d616769717565732f42616775657474655f64655f5375726561752e6a7067, 2.4, 1017, 2),
(67, 'Baguette de Phoenix', 'Baguette en bois de houx rouge, noyau de plume de phoenix. Extrêmement fidèle à son sorcier. Spécialisée en défense et sorts de protection. Peut ressusciter une fois son porteur en cas de mort (puis perd ce pouvoir). Réagit à la loyauté et au courage. Chaude au toucher. Émet occasionnellement des étincelles dorées.', 2340.00, 100, 0.19, '32 cm', 'Égypte', 0x696d616765732f4261677565747465735f65745f53636570747265732f4261677565747465735f4d616769717565732f42616775657474655f64655f50686f656e69782e6a7067, 3.7, 1017, 2),
(68, 'Baguette de Foudre', 'Baguette en bois pétrifié foudroyé, noyau de nerf de dragon électrique. Électricité statique constante. Spécialisée en sorts électriques : éclairs, chaînes de foudre, boucliers électriques. Crépite durant les orages. Potentiellement dangereuse pour son porteur si mal contrôlée. Laisse une odeur d\'ozone.', 1560.00, 100, 0.22, '34 cm', 'Grèce', 0x696d616765732f4261677565747465735f65745f53636570747265732f4261677565747465735f4d616769717565732f42616775657474655f466f756472652e6a7067, 2.0, 1017, NULL),
(69, 'Sceptre de Pouvoir', 'Sceptre royal en or massif et platine, surmonté d\'un orbe cristallin. Symbole d\'autorité absolue. Augmente le charisme et l\'aura de commandement du porteur. Les ordres donnés en le brandissant sont presque impossibles à refuser. Amplifie les sorts de domination. Gravures de conquêtes glorieuses sur le manche.', 3450.00, 100, 2.80, '120 cm', 'France', 0x696d616765732f4261677565747465735f65745f53636570747265732f53636570747265735f526f796175782f536365707472655f64655f506f75766f69722e6a7067, 3.1, 1018, NULL),
(70, 'Sceptre Royal', 'Sceptre cérémoniel incrusté de rubis, émeraudes et saphirs. Transmis de génération en génération dans les lignées royales. Confère légitimité divine au souverain. Renforce les décisions justes, expose les trahisons. Peut projeter un rayon d\'autorité paralysant les rebelles. Symbole vivant du droit de régner.', 2890.00, 100, 2.50, '110 cm', 'Royaume-Uni', 0x696d616765732f4261677565747465735f65745f53636570747265732f53636570747265735f526f796175782f536365707472655f526f79616c2e6a7067, 2.2, 1018, NULL),
(71, 'Baton de Sagesse', 'Bâton de pouvoir en bois ancien noué naturellement, sommet ornés de cristaux de connaissance. Porté par les conseillers et sages royaux. Améliore drastiquement la mémoire et la réflexion stratégique. Permet de voir les conséquences futures des décisions importantes. Émet une aura de sérénité. Chauffe en présence de mensonges.', 1980.00, 100, 1.60, '180 cm', 'Égypte', 0x696d616765732f4261677565747465735f65745f53636570747265732f53636570747265735f526f796175782f4261746f6e5f64655f536167657373652e6a7067, 3.4, 1018, NULL),
(72, 'Sceptre de Controle', 'Sceptre intimidant en obsidienne noire gravée de runes de domination, surmonté d\'une griffe de dragon tenant un œil de démon. Permet de contrôler mentalement les créatures faibles d\'esprit. Brise la volonté des prisonniers. Amplifie les sorts de contrôle mental. Corrompt lentement son utilisateur. Usage déconseillé par les autorités magiques.', 2670.00, 100, 3.20, '100 cm', 'Roumanie', 0x696d616765732f4261677565747465735f65745f53636570747265732f53636570747265735f526f796175782f536365707472655f64655f436f6e74726f6c652e6a7067, 3.7, 1018, NULL),
(73, 'Amulette de Protection', 'Médaillon circulaire en argent béni gravé d\'un pentacle protecteur, serti d\'une agate noire. Crée un bouclier invisible contre les attaques magiques basiques, malédictions mineures et mauvais œil. Vibre en présence de danger magique. Doit être rechargée mensuellement lors de la pleine lune. Portée par les aventuriers prudents.', 340.00, 100, 0.08, '5 cm diamètre', 'États-Unis', 0x696d616765732f54616c69736d616e735f65745f416d756c65747465732f416d756c65747465735f50726f74c3a9637472696365732f416d756c657474655f64655f50726f74656374696f6e2e6a7067, 2.1, 1019, NULL),
(74, 'Talisman de Chance', 'Trèfle à quatre feuilles en jade véritable serti dans l\'or. Augmente significativement la chance du porteur : découvertes fortuites, éviter dangers par hasard, gains inattendus. Les probabilités se plient légèrement en sa faveur. L\'effet est subtil mais réel. Brille faiblement lors de coups de chance. Très recherché par les aventuriers et joueurs.', 890.00, 98, 0.06, '4 cm', 'Irlande', 0x696d616765732f54616c69736d616e735f65745f416d756c65747465732f416d756c65747465735f50726f74c3a9637472696365732f54616c69736d616e5f64655f4368616e63652e6a7067, 3.9, 1019, NULL),
(75, 'Medaillon de Guerison', 'Pendentif en forme de caducée en or rose, serti d\'une émeraude de guérison. Accélère naturellement la guérison des blessures (x3), purifie le sang des toxines légères, renforce le système immunitaire. Émet une douce chaleur apaisante. La pierre brille d\'un vert vif en présence de maladies. Populaire chez les clercs et guérisseurs.', 780.00, 100, 0.09, '6 cm', 'Grèce', 0x696d616765732f54616c69736d616e735f65745f416d756c65747465732f416d756c65747465735f50726f74c3a9637472696365732f4d656461696c6c6f6e5f64655f4775657269736f6e2e6a7067, 3.0, 1019, NULL),
(76, 'Pendentif de Force', 'Amulette représentant un poing serré en acier trempé magiquement, chaîne en titane. Augmente la force physique de 50% en permanence (sans effet secondaire). Améliore l\'endurance et la résistance à la fatigue. Les muscles du porteur deviennent plus denses. Pratique pour guerriers et travailleurs de force.', 560.00, 100, 0.12, '5x4 cm', 'Grèce', 0x696d616765732f54616c69736d616e735f65745f416d756c65747465732f416d756c65747465735f50726f74c3a9637472696365732f50656e64656e7469665f64655f466f7263652e6a7067, 3.4, 1019, 1),
(77, 'Charme de Resistance', 'Petit bouclier miniature en mithril gravé de runes défensives. Augmente la résistance à tous types de dégâts élémentaires (feu, glace, foudre, etc.) de 40%. Réduit aussi l\'impact des sorts offensifs. Forme une seconde peau énergétique invisible. Indispensable pour les explorateurs de donjons dangereux.', 670.00, 100, 0.07, '4 cm', 'Allemagne', 0x696d616765732f54616c69736d616e735f65745f416d756c65747465732f436861726d65735f4d616769717565732f436861726d655f64655f526573697374616e63652e6a7067, 3.1, 1020, 1),
(78, 'Talisman du Voyageur', 'Boussole enchantée en bronze antique dans un boîtier protecteur. Pointe toujours vers la destination désirée par le porteur. Ne se perd jamais, trouve toujours un chemin. Protège contre la désorientation magique. Augmente l\'endurance en voyage. Les voyageurs expérimentés ne partent jamais sans. Gravé de cartes anciennes sur le dos.', 520.00, 99, 0.15, '7 cm diamètre', 'Ouzbékistan', 0x696d616765732f54616c69736d616e735f65745f416d756c65747465732f436861726d65735f4d616769717565732f54616c69736d616e5f64755f566f7961676575722e6a7067, 2.8, 1020, 1),
(79, 'Amulette des Ombres', 'Camée en onyx noir représentant un corbeau, monture en argent noirci. Permet au porteur de se fondre dans les ombres, réduit drastiquement les bruits de pas, rend la détection difficile. Ne fonctionne que dans la pénombre ou l\'obscurité. Les yeux du corbeau brillent faiblement la nuit. Prisé par les voleurs et espions.', 1120.00, 99, 0.06, '5 cm', 'Italie', 0x696d616765732f54616c69736d616e735f65745f416d756c65747465732f436861726d65735f4d616769717565732f416d756c657474655f6465735f4f6d627265732e6a7067, 3.3, 1020, 1),
(80, 'Charme de Clairvoyance', 'Œil de cristal enchâssé dans un triangle d\'argent. Développe le sixième sens : prémonitions de danger imminent, intuitions renforcées, capacité de sentir les intentions. Permet occasionnellement de brèves visions du futur proche. Clignote rapidement en cas de danger mortel. Les devins et oracles en portent systématiquement.', 1450.00, 100, 0.05, '4 cm', 'Grèce', 0x696d616765732f54616c69736d616e735f65745f416d756c65747465732f436861726d65735f4d616769717565732f436861726d655f64655f436c616972766f79616e63652e6a7067, 2.8, 1020, 1),
(81, 'Pokéflûte', 'La Pokéflûte est un objet rare commun à plusieurs générations de jeux, elle est sous forme de station radio du Pokématos dans Pokémon. Cet objet s\'obtient d\'office au cours de la partie, et est le seul moyen de réveiller Ronflex. De plus, il permet de dissiper le sommeil des Pokémon endormis.', 350.00, 82, 0.20, '40 cm', 'Japon', 0x696d616765732f496e737472756d656e74735f456e6368616e74c3a9732f496e737472756d656e74735fc3a05f56656e742f506f6bc3a9666cc3bb74652e6a7067, 3.3, 1015, 2);

--
-- Déclencheurs `PRODUIT`
--
DELIMITER $$
CREATE TRIGGER `trg_update_nouveaute_6derniers` BEFORE INSERT ON `PRODUIT` FOR EACH ROW BEGIN
    DECLARE limit_id BIGINT DEFAULT 0;
    DECLARE nb_produits INT;

    -- Compter le nombre de produits existants
    SELECT COUNT(*) INTO nb_produits FROM PRODUIT;

    -- Si on a déjà au moins 6 produits
    IF nb_produits >= 6 THEN
        -- Récupérer le 6e dernier produit
        SELECT idProduit INTO limit_id
        FROM PRODUIT
        ORDER BY idProduit DESC
        LIMIT 1 OFFSET 5;

        -- Si le nouveau produit fait partie des 6 derniers
        IF NEW.idProduit >= limit_id THEN
            SET NEW.idRegroupement = 1;
        END IF;
    ELSE
        -- Moins de 6 produits, donc c'est forcément une nouveauté
        SET NEW.idRegroupement = 1;
    END IF;
END
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Structure de la table `PRODUITS_APPARENTES`
--

CREATE TABLE `PRODUITS_APPARENTES` (
  `idProduit1` int NOT NULL,
  `idProduit2` int NOT NULL,
  `symetrie` tinyint(1) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Déchargement des données de la table `PRODUITS_APPARENTES`
--

INSERT INTO `PRODUITS_APPARENTES` (`idProduit1`, `idProduit2`, `symetrie`) VALUES
(1, 2, 1),
(1, 3, 1),
(1, 4, 1),
(1, 5, 1),
(2, 3, 1),
(2, 4, 1),
(2, 5, 1),
(3, 4, 1),
(3, 5, 1),
(4, 5, 1),
(7, 8, 1),
(9, 10, 1),
(11, 12, 1),
(13, 14, 1),
(15, 16, 1),
(17, 18, 1),
(19, 20, 1),
(20, 21, 1),
(21, 22, 1),
(22, 23, 1),
(23, 24, 1),
(24, 25, 1),
(26, 27, 1),
(26, 28, 1),
(27, 28, 1),
(29, 30, 1),
(29, 31, 1),
(29, 32, 1),
(30, 31, 1),
(30, 32, 1),
(31, 32, 1),
(33, 34, 1),
(33, 35, 1),
(34, 35, 1),
(36, 37, 1);

-- --------------------------------------------------------

--
-- Structure de la table `REGROUPEMENT`
--

CREATE TABLE `REGROUPEMENT` (
  `idRegroupement` int NOT NULL,
  `libelleRegroup` varchar(100) NOT NULL,
  `descriptionRegroup` text NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Déchargement des données de la table `REGROUPEMENT`
--

INSERT INTO `REGROUPEMENT` (`idRegroupement`, `libelleRegroup`, `descriptionRegroup`) VALUES
(1, 'Nouveautés', 'Produits récemment ajoutés au catalogue'),
(2, 'Objets de collection', 'Produits pour les collectionneurs'),
(3, 'Équipements d\'aventure', 'Produits fabriqués pour les aventuriers');

-- --------------------------------------------------------

--
-- Structure de la table `UTILISATEUR`
--

CREATE TABLE `UTILISATEUR` (
  `idUser` int NOT NULL,
  `mdpUser` varchar(500) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NOT NULL,
  `emailUser` varchar(100) NOT NULL,
  `roleUser` varchar(25) DEFAULT NULL,
  `dateCreationUser` date NOT NULL
) ;

--
-- Déchargement des données de la table `UTILISATEUR`
--

INSERT INTO `UTILISATEUR` (`idUser`, `mdpUser`, `emailUser`, `roleUser`, `dateCreationUser`) VALUES
(1, '$2y$10$Of4ctWTb0Anef.WfRx99T.Z7eoICqDvsh5.DeOAQKEmYVd0IuKCrS', '123', 'acheteur', '2025-12-10'),
(2, '$2y$10$bb2abcdefghijklmno', 'user2@example.com', 'acheteur', '2025-01-06'),
(3, '$2y$10$cc3abcdefghijklmno', 'user3@example.com', 'acheteur', '2025-01-07'),
(4, '$2y$10$dd4abcdefghijklmno', 'user4@example.com', 'acheteur', '2025-01-08'),
(5, '$2y$10$ee5abcdefghijklmno', 'user5@example.com', 'acheteur', '2025-01-08'),
(6, '$2y$10$ff6abcdefghijklmno', 'user6@example.com', 'acheteur', '2025-01-09'),
(7, '$2y$10$gg7abcdefghijklmno', 'user7@example.com', 'acheteur', '2025-01-09'),
(8, '$2y$10$hh8abcdefghijklmno', 'user8@example.com', 'acheteur', '2025-01-10'),
(9, '$2y$10$ii9abcdefghijklmno', 'user9@example.com', 'acheteur', '2025-01-11'),
(10, '$2y$10$jj0abcdefghijklmno', 'user10@example.com', 'acheteur', '2025-01-12'),
(11, '$2y$10$kk1abcdefghijklmno', 'user11@example.com', 'acheteur', '2025-01-12'),
(12, '$2y$10$ll2abcdefghijklmno', 'user12@example.com', 'acheteur', '2025-01-13'),
(13, '$2y$10$mm3abcdefghijklmno', 'user13@example.com', 'acheteur', '2025-01-14'),
(14, '$2y$10$nn4abcdefghijklmno', 'user14@example.com', 'acheteur', '2025-01-14'),
(15, '$2y$10$oo5abcdefghijklmno', 'user15@example.com', 'acheteur', '2025-01-15'),
(16, '$2y$10$pp6abcdefghijklmno', 'user16@example.com', 'acheteur', '2025-01-15'),
(17, '$2y$10$qq7abcdefghijklmno', 'user17@example.com', 'acheteur', '2025-01-15'),
(18, '$2y$10$rr8abcdefghijklmno', 'user18@example.com', 'acheteur', '2025-01-16'),
(19, '$2y$10$ss9abcdefghijklmno', 'user19@example.com', 'acheteur', '2025-01-16'),
(20, '$2y$10$tt0abcdefghijklmno', 'user20@example.com', 'acheteur', '2025-01-17'),
(21, '$2y$10$uu1abcdefghijklmno', 'user21@example.com', 'acheteur', '2025-01-17'),
(22, '$2y$10$vv2abcdefghijklmno', 'user22@example.com', 'acheteur', '2025-01-18'),
(23, '$2y$10$ww3abcdefghijklmno', 'user23@example.com', 'acheteur', '2025-01-19'),
(24, '$2y$10$xx4abcdefghijklmno', 'user24@example.com', 'acheteur', '2025-01-19'),
(25, '$2y$10$yy5abcdefghijklmno', 'user25@example.com', 'acheteur', '2025-01-20'),
(26, '$2y$10$zz6abcdefghijklmno', 'user26@example.com', 'acheteur', '2025-01-20'),
(27, '$2y$10$ab7abcdefghijklmno', 'user27@example.com', 'acheteur', '2025-01-21'),
(28, '$2y$10$cd8abcdefghijklmno', 'user28@example.com', 'acheteur', '2025-01-21'),
(29, '$2y$10$ef9abcdefghijklmno', 'user29@example.com', 'acheteur', '2025-01-22'),
(30, '$2y$10$gh0abcdefghijklmno', 'user30@example.com', 'acheteur', '2025-01-22'),
(31, '$2y$10$ij1abcdefghijklmno', 'user31@example.com', 'acheteur', '2025-01-23'),
(32, '$2y$10$kl2abcdefghijklmno', 'user32@example.com', 'acheteur', '2025-01-23'),
(33, '$2y$10$mn3abcdefghijklmno', 'user33@example.com', 'acheteur', '2025-01-24'),
(34, '$2y$10$op4abcdefghijklmno', 'user34@example.com', 'acheteur', '2025-01-25'),
(35, '$2y$10$qr5abcdefghijklmno', 'user35@example.com', 'acheteur', '2025-01-25'),
(36, '$2y$10$st6abcdefghijklmno', 'user36@example.com', 'acheteur', '2025-01-26'),
(37, '$2y$10$uv7abcdefghijklmno', 'user37@example.com', 'acheteur', '2025-01-26'),
(38, '$2y$10$wx8abcdefghijklmno', 'user38@example.com', 'acheteur', '2025-01-26'),
(39, '$2y$10$yz9abcdefghijklmno', 'user39@example.com', 'acheteur', '2025-01-27'),
(40, '$2y$10$aa0abcdefghijklmno', 'user40@example.com', 'acheteur', '2025-01-27'),
(41, '$2y$10$bb1abcdefghijklmno', 'user41@example.com', 'acheteur', '2025-01-28'),
(42, '$2y$10$cc2abcdefghijklmno', 'user42@example.com', 'acheteur', '2025-01-28'),
(43, '$2y$10$dd3abcdefghijklmno', 'user43@example.com', 'acheteur', '2025-01-28'),
(44, '$2y$10$ee4abcdefghijklmno', 'user44@example.com', 'acheteur', '2025-01-29'),
(45, '$2y$10$ff5abcdefghijklmno', 'user45@example.com', 'acheteur', '2025-01-29'),
(46, '$2y$10$admin1abcdefghijkl', 'admin1@testmodif.com', 'administrateur', '2025-01-30'),
(47, '$2y$10$admin2abcdefghijkl', 'admin2@example.com', 'administrateur', '2025-01-30'),
(48, '$2y$10$admin3abcdefghijkl', 'admin3@example.com', 'administrateur', '2025-01-30'),
(49, '$2y$10$admin4abcdefghijkl', 'admin4@example.com', 'administrateur', '2025-01-31'),
(51, '$2y$10$1duhR5bomwDNt/gKt5YIcuSZWigwyPGGpIIac4KNAQKFeABCKUBke', 'sae@gmail.com', 'acheteur', '2025-12-10'),
(52, '$2y$10$12SwREUrg4ac24P1hqWYHekFy.K/rS4FP.5gffNxuj8R7uvXkj3Ui', 'admin@admin.fr', 'administrateur', '2025-12-12'),
(53, '$2y$10$nKJgmavesKk91gl/FVkJVOvoBpmC/bVuSIUiHJaT.s11EBCIy0fY.', '456', 'acheteur', '2025-12-12'),
(54, '$2y$10$ZI8akkrtQR/gKbBESPUwIuxm8ckmE65DqIFyPQBvYeuS3iP67B.WO', 'Duolingo@hotmail.com', 'acheteur', '2025-12-12'),
(55, '$2y$10$rCwBUyqtUxftaFJzqUotAuUBEUeZy7tDDN5oE/qVHOH.arTXA0Umy', 'Peruere@orange.fr', 'acheteur', '2025-12-12'),
(56, '$2y$10$bxdQNoZde2fr/FmKWJHL0O0yRQ8NIwrL81zWtSIZ08l1MwjF9LTz2', 'Paradis@gmail.com', 'acheteur', '2025-12-12'),
(57, '$2y$10$jFoOI5MaIuymZhtz8GG55e5GyqJT90TmnFcXSrFHtONX1ifl5uDUi', 'Testor@mail.fr', 'acheteur', '2025-12-18'),
(58, '$2y$10$0OURPaAULJ6FbDUvPoi1seLfrfgoJSiPLkf5jpY7ckZ.d6rvPT8yi', 'martinguibert@test.fr', 'acheteur', '2025-12-30'),
(59, '$2y$10$WAXZTfCxBXMFbefd0QkZ/uLOC/4EK5fR6UR34luDXozXwq1eOBW/S', 'TeryAb@mail.fr', 'acheteur', '2026-01-04'),
(60, '$2y$10$oiW5/QCbkm2.yr7M6.Av9u1P6p8MCyw3HDWxpYJWmZ9DzbDlaoofu', 'bobotcraft@craft.fr', 'acheteur', '2026-01-06'),
(61, '$2y$10$Y.EvV6Kfh2LR3cV2WwEE8eyz2JzF36aZUAnRuknyFrn/wR3e64ZSa', 'test@test.test', 'acheteur', '2026-01-06'),
(62, '$2y$10$VxAQTG6K1AmMgmyb/kozUu3GoXVhhcI2j8NHnPkBwHgenu6hPk.Xi', 'Alexis@mail.fr', 'acheteur', '2026-01-06'),
(63, '$2y$10$e1CkaFSp4E8bGDCt18rEkuhVEwOasiG03695yQmTup40olv9t4SxC', 'Encore@mail.fr', 'acheteur', '2026-01-06'),
(64, '$2y$10$GHugbU2qA3biTv5liVkIIeYg1fO4V19tU75oAYG00015pIhXNdtW6', 'mercedesperrine@gmail.com', 'acheteur', '2026-01-06'),
(65, '$2y$10$smfoDpG8WpNhC6YeS2bAPOVlisnQZKuM0Z/nfDQnc1D/6OwQfsPrC', 'Redon@gmail.com', 'acheteur', '2026-01-07'),
(66, '$2y$10$eMNOBdztl6MVY/J./k7XPOQ8VDZmnHT/vD.O0BCZRlqzwgYzTN1aG', 'test@test.com', 'acheteur', '2026-01-07'),
(67, '$2y$10$tGrhWQYohtlxmJ6KZ/2x7.fAVO2JwZ6lAVdIVac61IEZ./80fkjKG', 'oral@123.123', 'acheteur', '2026-01-07'),
(68, '$2y$10$IuA.hSlwloRdGr1/VP8qnOqWY0cxAmWBhTlEke7Sfmbqbeh5fS7ry', 'admin@admin2.fr', 'administrateur', '2026-01-10'),
(69, '$2y$10$5gRZHXVuqzDp7dQ1497Wy.7lyRdEQS6p2dwB18pFlG0ONOoprdikm', 'pomtom@mail.fr', 'acheteur', '2026-01-10'),
(70, '$2y$10$kQe1NDxiMXyRi5C3q4piLOrxI44RqYRFZAW7bGO6R1EHHjagPzMr.', 'helene.lelardeux@mailo.com', 'acheteur', '2026-01-11');

--
-- Index pour les tables déchargées
--

--
-- Index pour la table `ADRESSE_LIVRAISON`
--
ALTER TABLE `ADRESSE_LIVRAISON`
  ADD PRIMARY KEY (`idAdresse`),
  ADD KEY `idClient` (`idClient`);

--
-- Index pour la table `AVIS`
--
ALTER TABLE `AVIS`
  ADD PRIMARY KEY (`idAvis`),
  ADD KEY `idProduit` (`idProduit`),
  ADD KEY `idClient` (`idClient`);

--
-- Index pour la table `CARTE_BANCAIRE`
--
ALTER TABLE `CARTE_BANCAIRE`
  ADD PRIMARY KEY (`idCarte`),
  ADD KEY `idClient` (`idClient`);

--
-- Index pour la table `CATEGORIE`
--
ALTER TABLE `CATEGORIE`
  ADD PRIMARY KEY (`idCategorie`),
  ADD KEY `idCategorieParent` (`idCategorieParent`);

--
-- Index pour la table `CLIENT`
--
ALTER TABLE `CLIENT`
  ADD PRIMARY KEY (`idClient`),
  ADD KEY `idUser` (`idUser`);

--
-- Index pour la table `COMMANDE`
--
ALTER TABLE `COMMANDE`
  ADD PRIMARY KEY (`idCommande`),
  ADD KEY `idClient` (`idClient`),
  ADD KEY `idPaiement` (`idPaiement`);

--
-- Index pour la table `COMPOSITION_PRODUIT`
--
ALTER TABLE `COMPOSITION_PRODUIT`
  ADD PRIMARY KEY (`idProduitParent`,`idProduitEnfant`),
  ADD KEY `idProduitEnfant` (`idProduitEnfant`);

--
-- Index pour la table `LIGNE_COMMANDE`
--
ALTER TABLE `LIGNE_COMMANDE`
  ADD PRIMARY KEY (`idLigneCommande`),
  ADD KEY `idCommande` (`idCommande`),
  ADD KEY `idProduit` (`idProduit`);

--
-- Index pour la table `LIVRAISON`
--
ALTER TABLE `LIVRAISON`
  ADD PRIMARY KEY (`idLivraison`),
  ADD KEY `idCommande` (`idCommande`),
  ADD KEY `idAdresse` (`idAdresse`);

--
-- Index pour la table `PAIEMENT`
--
ALTER TABLE `PAIEMENT`
  ADD PRIMARY KEY (`idPaiement`);

--
-- Index pour la table `PRODUIT`
--
ALTER TABLE `PRODUIT`
  ADD PRIMARY KEY (`idProduit`),
  ADD KEY `idCategorie` (`idCategorie`),
  ADD KEY `idx_regroupement` (`idRegroupement`);

--
-- Index pour la table `PRODUITS_APPARENTES`
--
ALTER TABLE `PRODUITS_APPARENTES`
  ADD PRIMARY KEY (`idProduit1`,`idProduit2`),
  ADD KEY `idProduit2` (`idProduit2`);

--
-- Index pour la table `REGROUPEMENT`
--
ALTER TABLE `REGROUPEMENT`
  ADD PRIMARY KEY (`idRegroupement`);

--
-- Index pour la table `UTILISATEUR`
--
ALTER TABLE `UTILISATEUR`
  ADD PRIMARY KEY (`idUser`),
  ADD UNIQUE KEY `emailUser` (`emailUser`);
ALTER TABLE `UTILISATEUR` ADD FULLTEXT KEY `roleUser` (`roleUser`);

--
-- AUTO_INCREMENT pour les tables déchargées
--

--
-- AUTO_INCREMENT pour la table `CARTE_BANCAIRE`
--
ALTER TABLE `CARTE_BANCAIRE`
  MODIFY `idCarte` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=23;

--
-- Contraintes pour les tables déchargées
--

--
-- Contraintes pour la table `ADRESSE_LIVRAISON`
--
ALTER TABLE `ADRESSE_LIVRAISON`
  ADD CONSTRAINT `ADRESSE_LIVRAISON_ibfk_1` FOREIGN KEY (`idClient`) REFERENCES `CLIENT` (`idClient`);

--
-- Contraintes pour la table `AVIS`
--
ALTER TABLE `AVIS`
  ADD CONSTRAINT `AVIS_ibfk_1` FOREIGN KEY (`idProduit`) REFERENCES `PRODUIT` (`idProduit`),
  ADD CONSTRAINT `AVIS_ibfk_2` FOREIGN KEY (`idClient`) REFERENCES `CLIENT` (`idClient`);

--
-- Contraintes pour la table `CARTE_BANCAIRE`
--
ALTER TABLE `CARTE_BANCAIRE`
  ADD CONSTRAINT `CARTE_BANCAIRE_ibfk_1` FOREIGN KEY (`idClient`) REFERENCES `CLIENT` (`idClient`);

--
-- Contraintes pour la table `CATEGORIE`
--
ALTER TABLE `CATEGORIE`
  ADD CONSTRAINT `CATEGORIE_ibfk_1` FOREIGN KEY (`idCategorieParent`) REFERENCES `CATEGORIE` (`idCategorie`);

--
-- Contraintes pour la table `CLIENT`
--
ALTER TABLE `CLIENT`
  ADD CONSTRAINT `CLIENT_ibfk_1` FOREIGN KEY (`idUser`) REFERENCES `UTILISATEUR` (`idUser`);

--
-- Contraintes pour la table `COMMANDE`
--
ALTER TABLE `COMMANDE`
  ADD CONSTRAINT `COMMANDE_ibfk_1` FOREIGN KEY (`idClient`) REFERENCES `CLIENT` (`idClient`),
  ADD CONSTRAINT `COMMANDE_ibfk_2` FOREIGN KEY (`idPaiement`) REFERENCES `PAIEMENT` (`idPaiement`);

--
-- Contraintes pour la table `COMPOSITION_PRODUIT`
--
ALTER TABLE `COMPOSITION_PRODUIT`
  ADD CONSTRAINT `COMPOSITION_PRODUIT_ibfk_1` FOREIGN KEY (`idProduitParent`) REFERENCES `PRODUIT` (`idProduit`),
  ADD CONSTRAINT `COMPOSITION_PRODUIT_ibfk_2` FOREIGN KEY (`idProduitEnfant`) REFERENCES `PRODUIT` (`idProduit`);

--
-- Contraintes pour la table `LIGNE_COMMANDE`
--
ALTER TABLE `LIGNE_COMMANDE`
  ADD CONSTRAINT `LIGNE_COMMANDE_ibfk_1` FOREIGN KEY (`idCommande`) REFERENCES `COMMANDE` (`idCommande`),
  ADD CONSTRAINT `LIGNE_COMMANDE_ibfk_2` FOREIGN KEY (`idProduit`) REFERENCES `PRODUIT` (`idProduit`);

--
-- Contraintes pour la table `LIVRAISON`
--
ALTER TABLE `LIVRAISON`
  ADD CONSTRAINT `LIVRAISON_ibfk_1` FOREIGN KEY (`idCommande`) REFERENCES `COMMANDE` (`idCommande`),
  ADD CONSTRAINT `LIVRAISON_ibfk_2` FOREIGN KEY (`idAdresse`) REFERENCES `ADRESSE_LIVRAISON` (`idAdresse`);

--
-- Contraintes pour la table `PRODUIT`
--
ALTER TABLE `PRODUIT`
  ADD CONSTRAINT `fk_produit_regroupement` FOREIGN KEY (`idRegroupement`) REFERENCES `REGROUPEMENT` (`idRegroupement`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `PRODUIT_ibfk_1` FOREIGN KEY (`idCategorie`) REFERENCES `CATEGORIE` (`idCategorie`);

--
-- Contraintes pour la table `PRODUITS_APPARENTES`
--
ALTER TABLE `PRODUITS_APPARENTES`
  ADD CONSTRAINT `PRODUITS_APPARENTES_ibfk_1` FOREIGN KEY (`idProduit1`) REFERENCES `PRODUIT` (`idProduit`),
  ADD CONSTRAINT `PRODUITS_APPARENTES_ibfk_2` FOREIGN KEY (`idProduit2`) REFERENCES `PRODUIT` (`idProduit`);

DELIMITER $$
--
-- Évènements
--
CREATE DEFINER=`R2025MYSAE3011`@`%` EVENT `maj_livraison_quotidienne` ON SCHEDULE EVERY 1 DAY STARTS '2026-01-04 07:00:00' ON COMPLETION NOT PRESERVE ENABLE DO BEGIN
    -- 1. Mettre en cours de livraison si expédié aujourd'hui
    UPDATE LIVRAISON
    SET statutLivraison = 'En cours de livraison'
    WHERE dateExpedition = CURRENT_DATE
      AND (statutLivraison IS NULL OR statutLivraison <> 'Livré');

    -- 2. Calcul de la date de livraison réelle (théorique) si encore NULL
    UPDATE LIVRAISON
    SET dateLivraisonReelle = 
        CASE 
            WHEN DAYOFWEEK(dateLivraisonPrevue - INTERVAL 1 DAY) = 1
                THEN dateLivraisonPrevue + INTERVAL 1 DAY
            ELSE dateLivraisonPrevue - INTERVAL 1 DAY
        END
    WHERE dateLivraisonReelle IS NULL
      AND (statutLivraison IS NULL OR statutLivraison <> 'Livré');

    -- 3. Si la date réelle est passée ou aujourd'hui → statut = Livré
    UPDATE LIVRAISON
    SET statutLivraison = 'Livré'
    WHERE dateLivraisonReelle IS NOT NULL
      AND dateLivraisonReelle <= CURRENT_DATE;

END$$

DELIMITER ;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
