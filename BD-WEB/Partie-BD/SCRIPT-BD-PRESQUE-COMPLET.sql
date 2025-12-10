/* ============================================================
   // LES DELETE TABLE
   ============================================================ */

SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS LIGNE_COMMANDE;
DROP TABLE IF EXISTS AVIS;
DROP TABLE IF EXISTS PRODUITS_APPARENTES;
DROP TABLE IF EXISTS COMPOSITION_PRODUIT;
DROP TABLE IF EXISTS PRODUIT;
DROP TABLE IF EXISTS REGROUPEMENT;
DROP TABLE IF EXISTS CATEGORIE;
DROP TABLE IF EXISTS LIVRAISON;
DROP TABLE IF EXISTS COMMANDE;
DROP TABLE IF EXISTS PAIEMENT;
DROP TABLE IF EXISTS CARTE_BANCAIRE;
DROP TABLE IF EXISTS ADRESSE_LIVRAISON;
DROP TABLE IF EXISTS CLIENT;
DROP TABLE IF EXISTS UTILISATEUR;

SET FOREIGN_KEY_CHECKS = 1;

/* ============================================================
   // LES CREATE : 
   ============================================================ */

/* TABLE UTILISATEUR */
CREATE TABLE UTILISATEUR (
    idUser INT PRIMARY KEY,
    mdpUser VARCHAR(25) NOT NULL,
    emailUser VARCHAR(100) NOT NULL UNIQUE,
    roleUser VARCHAR(25) CHECK (roleUser IN ('acheteur','administrateur')),
    dateCreationUser DATE NOT NULL
);

/* TABLE CLIENT */
CREATE TABLE CLIENT (
    idClient INT PRIMARY KEY,
    CivilitéClient VARCHAR(25),
    NomClient VARCHAR(50) NOT NULL,
    PrenomClient VARCHAR(50) NOT NULL,
    TelClient VARCHAR(20),
    DatenClient DATE,
    NumAdrClient INT,
    VoieAdrClient VARCHAR(100),
    CompAdrClient VARCHAR(100),
    CodePosteAdrClient VARCHAR(10),
    VilleClient VARCHAR(50),
    pointsFideliteClient INT DEFAULT 0,
    idUser INT,
    FOREIGN KEY (idUser) REFERENCES UTILISATEUR(idUser)
);

/* TABLE ADRESSE_LIVRAISON */
CREATE TABLE ADRESSE_LIVRAISON (
    idAdresse INT PRIMARY KEY,
    voie VARCHAR(200) NOT NULL,
    ville VARCHAR(100) NOT NULL,
    codePostal VARCHAR(25) NOT NULL,
    complement VARCHAR(200),
    nomDestinataire VARCHAR(100) NOT NULL,
    telephoneContact VARCHAR(20),
    emailContact VARCHAR(100),
    pointRelais VARCHAR(100),
    idClient INT,
    FOREIGN KEY (idClient) REFERENCES CLIENT(idClient)
);

/* TABLE PAIEMENT */
CREATE TABLE PAIEMENT (
    idPaiement INT PRIMARY KEY,
    typePaiement VARCHAR(50) CHECK (typePaiement IN ('Carte','Paypal','Virement','CarteToken','ApplePay')),
    montant DECIMAL(10,2) NOT NULL,
    datePaiement DATE NOT NULL
);

/* TABLE COMMANDE */
CREATE TABLE COMMANDE (
    idCommande INT PRIMARY KEY,
    dateCommande DATE NOT NULL,
    statutCommande VARCHAR(10) CHECK (statutCommande IN ('A payé','Payé')),
    modeLivraison VARCHAR(50) NOT NULL,
    montantHT DECIMAL(10,2) NOT NULL,
    montantTVA DECIMAL(10,2) NOT NULL,
    montantTotal DECIMAL(10,2) NOT NULL,
    tauxTVA DECIMAL(3,2) NOT NULL,
    remise DECIMAL(10,2) DEFAULT 0,
    idClient INT,
    idPaiement INT,
    FOREIGN KEY (idClient) REFERENCES CLIENT(idClient),
    FOREIGN KEY (idPaiement) REFERENCES PAIEMENT(idPaiement)
);

/* TABLE LIVRAISON */
CREATE TABLE LIVRAISON (
    idLivraison INT PRIMARY KEY,
    typeLivraison VARCHAR(50) CHECK (typeLivraison IN ('Domicile','PointRelais')),
    statutLivraison VARCHAR(50) CHECK (statutLivraison IN ('En préparation','En cours de livraison','Livré')),
    transporteur VARCHAR(50) NOT NULL,
    dateExpedition DATE NOT NULL,
    dateLivraisonPrevue DATE NOT NULL,
    dateLivraisonReelle DATE,
    idCommande INT,
    idAdresse INT,
    FOREIGN KEY (idCommande) REFERENCES COMMANDE(idCommande),
    FOREIGN KEY (idAdresse) REFERENCES ADRESSE_LIVRAISON(idAdresse)
);

/* TABLE CATEGORIE */
CREATE TABLE CATEGORIE (
    idCategorie INT PRIMARY KEY,
    libelleCate VARCHAR(100) NOT NULL,
    descriptionCate TEXT NOT NULL,
    idCategorieParent INT,
    FOREIGN KEY (idCategorieParent) REFERENCES CATEGORIE(idCategorie)
);

/* TABLE REGROUPEMENT */
CREATE TABLE REGROUPEMENT (
    idRegroupement INT PRIMARY KEY,
    libelleRegroup VARCHAR(100) NOT NULL,
    descriptionRegroup TEXT NOT NULL
);

/* TABLE PRODUIT */
CREATE TABLE PRODUIT (
    idProduit INT PRIMARY KEY,
    libelleProduit VARCHAR(100) NOT NULL,
    descriptionProduit TEXT NOT NULL,
    prixProduit DECIMAL(10,2) NOT NULL,
    stockProduit INT NOT NULL,
    poidsProduit DECIMAL(8,2) NOT NULL,
    tailleProduit VARCHAR(50) NOT NULL,
    regionOrigine VARCHAR(100) NOT NULL,
    photoProduit LONGBLOB NOT NULL,
    noteMoyenne DECIMAL(2,2) DEFAULT 0.00,
    idCategorie INT,
    FOREIGN KEY (idCategorie) REFERENCES CATEGORIE(idCategorie)
);

/* TABLE COMPOSITION_PRODUIT */
CREATE TABLE COMPOSITION_PRODUIT (
    idProduitParent INT,
    idProduitEnfant INT,
    quantiteComposition INT NOT NULL,
    PRIMARY KEY(idProduitParent, idProduitEnfant),
    FOREIGN KEY (idProduitParent) REFERENCES PRODUIT(idProduit),
    FOREIGN KEY (idProduitEnfant) REFERENCES PRODUIT(idProduit)
);

/* TABLE PRODUITS_APPARENTES */
CREATE TABLE PRODUITS_APPARENTES (
    idProduit1 INT,
    idProduit2 INT,
    symetrie BOOLEAN,
    PRIMARY KEY(idProduit1, idProduit2),
    FOREIGN KEY (idProduit1) REFERENCES PRODUIT(idProduit),
    FOREIGN KEY (idProduit2) REFERENCES PRODUIT(idProduit)
);

/* TABLE AVIS */
CREATE TABLE AVIS (
    idAvis INT PRIMARY KEY,
    note INT,
    commentaire TEXT,
    dateAvis DATE,
    reponse TEXT,
    dateReponse DATE,
    photoAvis LONGBLOB,
    idProduit INT,
    idClient INT,
    FOREIGN KEY (idProduit) REFERENCES PRODUIT(idProduit),
    FOREIGN KEY (idClient) REFERENCES CLIENT(idClient)
);

/* TABLE LIGNE_COMMANDE */
CREATE TABLE LIGNE_COMMANDE (
    idLigneCommande INT PRIMARY KEY,
    quantite INT NOT NULL,
    prixUnitaire DECIMAL(10,2) NOT NULL,
    sousTotal DECIMAL(10,2) NOT NULL,
    idCommande INT,
    idProduit INT,
    FOREIGN KEY (idCommande) REFERENCES COMMANDE(idCommande),
    FOREIGN KEY (idProduit) REFERENCES PRODUIT(idProduit)
);

/* TABLE CARTE_BANCAIRE
   Stocke des références tokenisées (sécurité : pas de CVV ni de numéros complets en clair) */
CREATE TABLE CARTE_BANCAIRE (
    idCarte INT PRIMARY KEY,
    cardToken VARCHAR(100) NOT NULL,    -- tokenisation / identifiant de paiement
    cardLast4 CHAR(4) NOT NULL,         -- 4 derniers chiffres visibles
    cardBrand VARCHAR(30) NOT NULL,     -- Visa, Mastercard, Amex, ...
    titulaireCarte VARCHAR(100) NOT NULL,
    dateExp VARCHAR(7) NOT NULL,        -- format MM/YYYY
    idClient INT,
    dateAjout DATE NOT NULL,
    isActive BOOLEAN DEFAULT TRUE,
    FOREIGN KEY (idClient) REFERENCES CLIENT(idClient)
);

/* ============================================================
   // LES INSERT
   ============================================================ */

/* ============================================================
   // INSERT CATEGORIE
   ============================================================ */

INSERT INTO CATEGORIE (idCategorie, libelleCate, descriptionCate, idCategorieParent) VALUES
-- Top-level (niveau 1)
(100, 'Armes & Armures', 'Toutes les armes, armures et équipements de combat', NULL),
(200, 'Magie & Grimoires', 'Livres, codex et supports magiques', NULL),
(300, 'Bijoux & Cristaux', 'Bijoux enchantés et pierres magiques', NULL),
(400, 'Potions & Élixirs', 'Consommables et breuvages magiques', NULL),
(500, 'Instruments & Musique', 'Instruments enchantés et accessoires', NULL),
(600, 'Baguettes & Sceptres', 'Baguettes, sceptres et bâtons magiques', NULL),
(700, 'Artéfacts Divins', 'Reliques et objets sacrés', NULL),
(800, 'Talismans & Amulettes', 'Talismans, amulettes et charms', NULL),
(900, 'Objets Maudits', 'Objets corrompus ou dangereux', NULL),
(1000, 'Accessoires & Matériaux', 'Accessoires, composants et matériaux', NULL),

-- Sous-catégories (niveau 2)
(1001, 'Épées Enchantées', 'Épées légendaires et enchantées', 100),
(1002, 'Arcs Mystiques', 'Arcs, arbalètes et équipements de tir', 100),
(1003, 'Armures Enchantées', 'Armures complètes, boucliers et protections', 100),

(1007, 'Tomes & Grimoires', 'Livres de sorts et grimoires anciens', 200),
(1008, 'Codex Élémentaires', 'Grimoires axés sur les éléments', 200),

(1005, 'Bijoux Mystiques', 'Anneaux, colliers et bagues magiques', 300),
(1011, 'Cristaux de Pouvoir', 'Gemmes et cristaux élémentaires', 300),

(1013, 'Potions de Guérison', 'Potions et élixirs restaurateurs', 400),
(1014, 'Potions de Pouvoir', 'Potions conférant bonus temporaires', 400),

(1015, 'Instruments à Vent', 'Flûtes, cors, ocarinas', 500),
(1016, 'Instruments à Cordes', 'Harpe, lyre, luth', 500),

(1017, 'Baguettes Magiques', 'Baguettes et baguettes spécialisées', 600),
(1018, 'Sceptres Royaux', 'Sceptres, bâtons de commandement', 600),

(1009, 'Reliques Sacrées', 'Objets sacrés et reliques', 700),
(1010, 'Objets Bénits', 'Objets consacrés et rituels', 700),

(1019, 'Amulettes Protectrices', 'Amulettes et talismans protecteurs', 800),
(1020, 'Charms Magiques', 'Petits charms et breloques enchantées', 800),

(1021, 'Objets Maudits', 'Objets imprégnés de malédictions', 900),
(1022, 'Artefacts Corrompus', 'Artefacts corrompus par magie noire', 900),

(1023, 'Accessoires d''Aventure', 'Sacs, outils et fournitures', 1000),
(1024, 'Composants & Matériaux', 'Ingrédients et matériaux de craft', 1000),

-- Sous-catégories de niveau inférieur (niveau 3) pour "Épées Enchantées"
(1101, 'Épées Légères', 'Épées rapides et maniables (épées courtes, rapières)', 1001),
(1102, 'Épées Lourdes', 'Épées à deux mains et lourdes (espadons, claymores)', 1001),
(1103, 'Fragments & Composants d''Épée', 'Fragments, gemmes et composants pour modifications', 1001);

-- ============================================================
-- ARMES LÉGENDAIRES - ÉPÉES ENCHANTÉES
-- ============================================================

INSERT INTO PRODUIT VALUES
(1,'Excalibur','Légendaire épée du Roi Arthur, forgée dans l''île d''Avalon par la Dame du Lac. Sa lame en acier céleste scintille d''une lumière divine et peut trancher n''importe quel métal terrestre. Le pommeau serti de saphirs confère à son porteur une force surhumaine et une protection contre les blessures mortelles. Gravures runiques anciennes sur la garde.',2850.00,100,3.80,'150 cm','Avalon, Angleterre','images/Armes_Légendaires/Épées_Enchantées/Excalibur.jpg',0.00,1001);
INSERT INTO PRODUIT VALUES
(2,'Durandal','Épée sacrée de Roland, paladin de Charlemagne. Indestructible et bénie par trois saints, elle contient dans son pommeau des reliques sacrées : une dent de Saint Pierre, du sang de Saint Basile et des cheveux de Saint Denis. Sa lame ne s''émousse jamais et brille d''un éclat doré au combat. Résiste à toute magie noire.',1950.00,100,4.20,'142 cm','Pyrénées, France','images/Armes_Légendaires/Épées_Enchantées/Durandal.jpg',0.00,1001);
INSERT INTO PRODUIT VALUES
(3,'Le baton du druide','Bâton ancestral taillé dans le bois du Chêne Millénaire de la forêt de Brocéliande. Orné de cristaux naturels et de symboles celtiques gravés à la main. Canalise l''énergie de la nature, permet de communiquer avec les esprits des arbres et d''invoquer des tempêtes. Peut se transformer en serpent de défense si menacé.',780.00,100,1.80,'180 cm','Brocéliande, France','images/Armes_Légendaires/Épées_Enchantées/Le_baton_du_druide.jpg',0.00,1001);
INSERT INTO PRODUIT VALUES
(4,'Lame de Glace','Épée forgée dans la glace éternelle du Mont Hverfjall par les géants du Nord. La lame d''un bleu cristallin reste froide en permanence (-50°C). Chaque coup inflige des dégâts de gel et peut geler instantanément l''eau. La poignée en os de mammouth est isolée thermiquement. Émet une brume glaciale constante.',1670.00,100,3.20,'135 cm','Hverfjall, Islande','images/Armes_Légendaires/Épées_Enchantées/Lame_de_Glace.jpg',0.00,1001);
INSERT INTO PRODUIT VALUES
(5,'Epee des Ames Perdues','Lame maudite forgée dans les forges des Enfers avec l''acier des âmes damnées. La lame noire absorbe la lumière et aspire l''énergie vitale des ennemis pour renforcer son porteur. Des visages tourmentés apparaissent sur le métal au combat. Murmure constamment dans une langue oubliée. Extrêmement dangereuse, réservée aux guerriers expérimentés.',3200.00,100,3.90,'145 cm','Monts Carpates, Roumanie','images/Armes_Légendaires/Épées_Enchantées/Epee_des_Ames_Perdues.jpg',0.00,1001);
INSERT INTO PRODUIT VALUES
(6,'Tranchant de Lumiere','Épée sacrée bénie par les anges des sept cieux. La lame émet une lumière pure qui repousse les ténèbres et détruit les créatures des ombres. Forgée en or blanc céleste, elle ne pèse presque rien malgré sa solidité. Incapable de blesser les innocents. La lumière s''intensifie en présence du mal.',2340.00,100,2.40,'138 cm','Jérusalem, Israël','images/Armes_Légendaires/Épées_Enchantées/Tranchant_de_Lumiere.jpg',0.00,1001);

-- ============================================================
-- ARMES LÉGENDAIRES - ARCS MYSTIQUES
-- ============================================================

INSERT INTO PRODUIT VALUES
(7,'Arc de la Lune d''Argent','Arc elfique légendaire sculpté dans le bois lunaire d''Elvendar. La corde tissée avec des rayons de lune solidifiés ne se rompt jamais. Les flèches tirées laissent une traînée argentée et ignorent l''armure physique. Frappe silencieusement. Précision parfaite même dans l''obscurité totale. Brille doucement la nuit.',1890.00,100,1.20,'165 cm','Forêt d''Elvendar, Écosse','images/Armes_Légendaires/Arcs_Mystiques/Arc_de_la_Lune_d''Argent.jpg',0.00,1002);
INSERT INTO PRODUIT VALUES
(8,'Arc du Chasseur Divin','Arc composite béni par Artémis elle-même. Fabriqué avec les cornes d''une licorne divine et du bois de frêne sacré. Les flèches tirées ne ratent jamais leur cible si l''intention est pure. Peut invoquer des flèches lumineuses infinies. Accorde une vision accrue et permet de traquer n''importe quelle proie.',2560.00,100,1.50,'170 cm','Mont Olympe, Grèce','images/Armes_Légendaires/Arcs_Mystiques/Arc_du_Chasseur_Divin.jpg',0.00,1002);
INSERT INTO PRODUIT VALUES
(9,'Arc des Vents','Arc élémentaire façonné par les esprits du vent dans les nuages des plus hautes montagnes. Les flèches tirées contrôlent les courants d''air, peuvent changer de trajectoire en plein vol et sont guidées par les vents. Aucune distance n''est trop grande. Peut créer des tourbillons de vent pour se défendre.',1430.00,100,0.90,'160 cm','Himalaya, Népal','images/Armes_Légendaires/Arcs_Mystiques/Arc_des_Vents.jpg',0.00,1002);
INSERT INTO PRODUIT VALUES
(10,'Arc de Feu','Arc de guerre nain forgé dans la lave du volcan Etna. Le bois renforcé de métal rouge incandescent est résistant à toute chaleur. Les flèches s''enflamment automatiquement au tir et explosent à l''impact. La corde en fils de feu élémentaire brûle sans se consumer. Laisse des empreintes brûlantes au sol.',1780.00,100,2.10,'155 cm','Mont Etna, Italie','images/Armes_Légendaires/Arcs_Mystiques/Arc_de_Feu.jpg',0.00,1002);

-- ============================================================
-- ARMURES ENCHANTÉES - ARMURES COMPLÈTES
-- ============================================================

INSERT INTO PRODUIT VALUES
(11,'Armure du Dragon Noir','Armure complète forgée à partir des écailles du légendaire dragon Svartalfar. Noire comme l''obsidienne avec des reflets pourpres, elle est pratiquement indestructible. Résiste au feu draconique (1500°C) et aux énergies magiques. Augmente la force du porteur de 300%. Les épaulières sont ornées de cornes de dragon. Émet une aura de terreur.',4850.00,100,35.00,'Armure complète','Montagnes de Dovah, Norvège','images/Armures_Enchantées/Armures_Complètes/Armure_du_Dragon_Noir.jpg',0.00,1003);
INSERT INTO PRODUIT VALUES
(12,'Harnois de Mithril','Armure elfique légendaire en mithril pur, le métal le plus léger et résistant de la Terre du Milieu. Plus résistante que l''acier mais légère comme une chemise. Scintille de mille feux sous la lune. Immunise contre les poisons et la plupart des sortilèges. Parfaitement silencieuse, ne gêne aucun mouvement. Inestimable et rarissime.',8900.00,100,8.50,'Armure complète','Fondcombe, Nouvelle-Zélande','images/Armures_Enchantées/Armures_Complètes/Harnois_de_Mithril.jpg',0.00,1003);
INSERT INTO PRODUIT VALUES
(13,'Cuirasse de l''Archange','Armure divine forgée dans les forges célestes par les anges gardiens. En or blanc céleste incrusté de diamants sacrés. Protège non seulement le corps mais aussi l''âme. Repousse automatiquement les énergies démoniaques et nécromanciennes. Confère la capacité de lévitation courte. Les ailes gravées brillent au combat.',6750.00,100,18.00,'Armure complète','Vatican, Italie','images/Armures_Enchantées/Armures_Complètes/Cuirasse_de_l''Archange.jpg',0.00,1003);
INSERT INTO PRODUIT VALUES
(14,'Armure des Ombres','Armure fabriquée avec des ombres solidifiées et de l''ébonite enchanté par des assassins légendaires. Permet au porteur de se fondre dans n''importe quelle ombre et de devenir quasi-invisible dans la pénombre. Absorbe les sons. Rend les mouvements fluides et silencieux. La matière vivante semble aspirer la lumière autour d''elle.',3420.00,100,12.00,'Armure complète','Prague, République tchèque','images/Armures_Enchantées/Armures_Complètes/Armure_des_Ombres.jpg',0.00,1003);
INSERT INTO PRODUIT VALUES
(15,'Plates du Paladin','Harnois sacré porté par les paladins de l''Ordre de la Lumière Éternelle. Acier béni gravé de prières anciennes et symboles saints. Brille d''une aura dorée en présence du mal. Soigne lentement les blessures du porteur. Augmente la résistance aux malédictions et maladies. Les épaulières arborent le lion héraldique de l''Ordre.',3980.00,100,28.00,'Armure complète','Canterbury, Angleterre','images/Armures_Enchantées/Armures_Complètes/Plates_du_Paladin.jpg',0.00,1003);

-- ============================================================
-- ARMURES ENCHANTÉES - BOUCLIERS MAGIQUES
-- ============================================================

INSERT INTO PRODUIT VALUES
(16,'Bouclier de l''Aube','Bouclier circulaire en or massif gravé du symbole du soleil levant. Au centre, un rubis géant capte et amplifie la lumière solaire. Peut projeter des rayons aveuglants ou créer un dôme de lumière protectrice. Réfléchit automatiquement les sorts de ténèbres. Devient incandescent face aux morts-vivants.',1680.00,100,8.50,'90 cm diamètre','Hélioupolis, Égypte','images/Armures_Enchantées/Boucliers_Magiques/Bouclier_de_l''Aube.jpg',0.00,0);
INSERT INTO PRODUIT VALUES
(17,'Ecu du Gardien','Bouclier rectangulaire massif des anciens gardiens des frontières. Forgé en acier runique titanesque renforcé de magie défensive. Peut s''étendre magiquement pour protéger plusieurs alliés. Absorbe et stocke l''énergie des attaques pour la libérer en contre-attaque. Inébranlable, peut servir d''ancrage.',2340.00,100,22.00,'120x80 cm','Hadrien, Écosse','images/Armures_Enchantées/Boucliers_Magiques/Ecu_du_Gardien.jpg',0.00,0);
INSERT INTO PRODUIT VALUES
(18,'Bouclier des Ancetres','Bouclier tribal ancestral transmis depuis 50 générations. Bois de baobab millénaire renforcé de bronze enchanté. Chaque gravure représente un ancêtre héroïque dont l''esprit veille et protège le porteur. Peut invoquer temporairement l''avatar d''un ancêtre guerrier. Immunise contre la peur et le doute.',890.00,100,6.80,'85 cm diamètre','Vallée des Rois, Kenya','images/Armures_Enchantées/Boucliers_Magiques/Bouclier_des_Ancetres.jpg',0.00,0);

-- ============================================================
-- BIJOUX MYSTIQUES - ANNEAUX DE POUVOIR
-- ============================================================

INSERT INTO PRODUIT VALUES
(19,'Anneau de Domination','L''Anneau Unique forgé dans les feux du Mont Doom. En or rouge maudit, gravé d''inscriptions en langue noire qui n''apparaissent qu''au feu. Confère un pouvoir immense : contrôle sur les autres anneaux, invisibilité, longévité. Corrompt lentement l''âme du porteur. Cherche constamment à retourner à son maître obscur. Extrêmement dangereux.',9999.00,100,0.05,'Ajustable','Mont Doom, Nouvelle-Zélande','images/Bijoux_Mystiques/Anneaux_de_Pouvoir/Anneau_de_Domination.jpg',0.00,1005);
INSERT INTO PRODUIT VALUES
(20,'Anneau d''Invisibilite','Anneau en argent lunaire serti d''une opale changeante. Rend le porteur complètement invisible à l''œil nu et aux détections magiques basiques. L''invisibilité peut être maintenue 3 heures par jour. Ne masque pas les sons ni l''odeur. Permet aussi de voir les créatures invisibles. Refroidit légèrement le doigt.',1450.00,100,0.02,'Ajustable','Forêt Noire, Allemagne','images/Bijoux_Mystiques/Anneaux_de_Pouvoir/Anneau_d''Invisibilite.jpg',0.00,1005);
INSERT INTO PRODUIT VALUES
(21,'Bague de Telepathie','Anneau élégant en platine avec un améthyste taillé en forme d''œil. Permet la communication télépathique dans un rayon de 10 km. Peut lire les pensées de surface avec concentration. Protège l''esprit contre les intrusions mentales. Le porteur peut partager des images mentales. Chauffe légèrement lors d''utilisation intense.',1890.00,100,0.03,'Ajustable','Delphes, Grèce','images/Bijoux_Mystiques/Anneaux_de_Pouvoir/Bague_de_Telepathie.jpg',0.00,1005);
INSERT INTO PRODUIT VALUES
(22,'Anneau du Temps','Bague mystérieuse en chronalium, métal temporel gris-bleuté. Serti d''un fragment de sablier éternel. Permet de ralentir le temps de 50% autour du porteur pendant de courts moments. Peut entrevoir des échos du passé récent (quelques heures). Vieillit physiquement très lentement. Fait tic-tac imperceptiblement. Usage limité pour éviter les paradoxes.',3670.00,100,0.04,'Ajustable','Stonehenge, Angleterre','images/Bijoux_Mystiques/Anneaux_de_Pouvoir/Anneau_du_Temps.jpg',0.00,1005);
INSERT INTO PRODUIT VALUES
(23,'Sceau du Mage','Chevalière en or blanc gravée de runes arcaniques complexes. Pierre centrale : alexandrite qui change de couleur selon la magie ambiante. Amplifie la puissance des sorts de 40%. Permet de sceller des contrats magiques inviolables. Stocke un sort d''urgence préprogrammé. Identifie la nature de la magie environnante.',2230.00,100,0.025,'Ajustable','Tolède, Espagne','images/Bijoux_Mystiques/Anneaux_de_Pouvoir/Sceau_du_Mage.jpg',0.00,1005);

-- ============================================================
-- BIJOUX MYSTIQUES - COLLIERS ENCHANTÉS
-- ============================================================

INSERT INTO PRODUIT VALUES
(24,'Collier de Protection','Collier en argent consacré serti de sept pierres correspondant aux chakras. Au centre, un pentacle protecteur gravé. Crée un bouclier énergétique invisible contre les malédictions, sorts hostiles et énergies négatives. Prévient automatiquement des dangers imminents par vibration. Purifie l''aura du porteur.',780.00,100,0.12,'45 cm','Salem, États-Unis','images/Bijoux_Mystiques/Colliers_Enchantés/Collier_de_Protection.jpg',0.00,0);
INSERT INTO PRODUIT VALUES
(25,'Torque du Druide','Collier rigide celtique en or torsadé avec terminaisons en forme de têtes de dragons. Porté par les druides de haut rang. Permet de communiquer avec les animaux et plantes. Augmente considérablement les capacités de guérison naturelle. Protège des métamorphoses forcées. Connecte le porteur aux lignes telluriques.',1340.00,100,0.25,'Ouverture variable','Tara, Irlande','images/Bijoux_Mystiques/Colliers_Enchantés/Torque_du_Druide.jpg',0.00,0);
INSERT INTO PRODUIT VALUES
(26,'Pendentif de Vie','Pendentif en forme d''Ankh égyptienne en or et turquoise. Au centre, une perle de phoenix luisant doucement. Régénère lentement les blessures et purifie le sang des toxines. Prolonge l''espérance de vie naturelle. Peut ressusciter une fois son porteur s''il meurt (puis le pendentif se brise). Émet une légère chaleur apaisante.',2890.00,100,0.08,'50 cm','Louxor, Égypte','images/Bijoux_Mystiques/Colliers_Enchantés/Pendentif_de_Vie.jpg',0.00,0);

-- ============================================================
-- GRIMOIRES ANCIENS - LIVRES DE MAGIE NOIRE
-- ============================================================

INSERT INTO PRODUIT VALUES
(27,'Necronomicon','Le livre maudit écrit par l''Arabe fou Abdul Alhazred. Relié en peau humaine avec des fermoirs en os. Contient les rituels interdits pour invoquer les Anciens Dieux, nécromancie avancée et secrets de l''au-delà. Les pages semblent vivantes. Lire trop longtemps provoque cauchemars et folie. Murmure dans l''obscurité. EXTRÊMEMENT DANGEREUX.',8500.00,100,4.50,'35x28 cm','Damas, Syrie','images/Grimoires_Anciens/Livres_de_Magie_Noire/Necronomicon.jpg',0.00,1007);
INSERT INTO PRODUIT VALUES
(28,'Livre des Ombres','Grimoire personnel d''une lignée de sorcières remontant au 13ème siècle. Couverture en cuir noir avec pentacle argenté. Contient sorts de protection, malédictions, potions et rituels lunaires. Les sorts s''écrivent eux-mêmes selon le propriétaire. L''encre brille faiblement la nuit. Protégé contre la lecture par les non-initiés.',1670.00,100,2.80,'30x22 cm','Forêt de Brocéliande, France','images/Grimoires_Anciens/Livres_de_Magie_Noire/Livre_des_Ombres.jpg',0.00,1007);
INSERT INTO PRODUIT VALUES
(29,'Grimoire des Maledictions','Recueil de malédictions compilé par des mages noirs sur trois siècles. Pages en parchemin sombre, encre de sang enchanté. Contient 666 malédictions différentes classées par puissance et domaine. Certaines pages sont scellées avec des avertissements. Toucher certaines malédictions sans protection peut les activer. Émet une aura malveillante palpable.',2340.00,100,3.20,'32x24 cm','Château de Vlad, Roumanie','images/Grimoires_Anciens/Livres_de_Magie_Noire/Grimoire_des_Maledictions.jpg',0.00,1007);

-- ============================================================
-- GRIMOIRES ANCIENS - CODEX ÉLÉMENTAIRES
-- ============================================================

INSERT INTO PRODUIT VALUES
(30,'Codex du Feu','Grimoire élémentaire en pierre de lave polie et métal résistant à la chaleur. Les pages en amiante magique ne brûlent jamais. Contient tous les sorts de pyrokinésie, invocations d''élémentaires de feu et rituels solaires. Le livre est chaud au toucher (60°C constant). Des flammes dansent parfois sur la couverture. Donne une affinité naturelle avec le feu.',1450.00,100,5.60,'28x20 cm','Pompéi, Italie','images/Grimoires_Anciens/Codex_Élémentaires/Codex_du_Feu.jpg',0.00,1008);
INSERT INTO PRODUIT VALUES
(31,'Codex de l''Eau','Grimoire aquatique dont la couverture est en écailles de dragon marin irisées. Les pages sont imperméables et peuvent être lues sous l''eau. Contient hydrokinésie, communication avec créatures marines, contrôle des marées et météo. Le livre suinte légèrement d''humidité. Un petit aquarium vivant est visible entre les pages de garde.',1280.00,100,3.40,'28x20 cm','Atlantide, Açores','images/Grimoires_Anciens/Codex_Élémentaires/Codex_de_l''Eau.jpg',0.00,1008);
INSERT INTO PRODUIT VALUES
(32,'Codex de la Terre','Grimoire tellurique avec couverture en pierre vivante recouverte de mousse. Extrêmement lourd mais solide. Pages en feuilles d''ardoise fine gravées. Contient géomancie, communication avec les esprits de la terre, contrôle de la roche et du métal. Des cristaux poussent lentement sur sa surface. Vibre légèrement lors de tremblements de terre.',1590.00,100,8.90,'28x20 cm','Machu Picchu, Pérou','images/Grimoires_Anciens/Codex_Élémentaires/Codex_de_la_Terre.jpg',0.00,1008);
INSERT INTO PRODUIT VALUES
(33,'Codex de l''Air','Grimoire aérien à la couverture en plumes de phoenix blanches. Étrangement léger, flotte légèrement si lâché. Pages en soie céleste translucide. Contient aérokinésie, vol, contrôle du climat et communication à distance. Les pages tournent toutes seules avec la brise. Émet un doux sifflement mélodieux quand ouvert.',1180.00,100,0.80,'28x20 cm','Tibet, Chine','images/Grimoires_Anciens/Codex_Élémentaires/Codex_de_l''Air.jpg',0.00,1008);
INSERT INTO PRODUIT VALUES
(34,'Livre des Invocations de glandalf le malheureux','Grimoire comique et tragique d''un mage incompétent légendaire. Contient des sorts d''invocation... qui tournent toujours mal. Couverture brûlée, tachée et recousue maintes fois. Chaque sort a des notes de bas de page hilarantes expliquant les catastrophes résultantes. Étonnamment, certains sorts fonctionnent... de façon imprévisible. Divertissant mais dangereux.',450.00,100,2.10,'26x18 cm','Tour penchée, Italie','images/Grimoires_Anciens/Codex_Élémentaires/Livre_des_Invocations_de_glandalf_le_malheureux.jpg',0.00,1008);

-- ============================================================
-- ARTÉFACTS DIVINS - RELIQUES SACRÉES
-- ============================================================

INSERT INTO PRODUIT VALUES
(35,'Graal Sacre','Le Saint Graal, calice ayant contenu le sang du Christ. Coupe en or pur incrusté d''émeraudes. Toute eau versée dedans devient eau sainte capable de guérir toute maladie. Accorde la vie éternelle à qui boit régulièrement. Émet une aura de paix divine. Brille d''une lumière dorée en présence des purs de cœur. Inestimable.',15000.00,100,0.60,'15 cm hauteur','Rosslyn, Écosse','images/Artéfacts_Divins/Reliques_Sacrées/Graal_Sacre.jpg',0.00,1009);
INSERT INTO PRODUIT VALUES
(36,'Arche d''Alliance','Coffre sacré recouvert d''or pur contenant les Tables de la Loi. Surmonté de deux chérubins. Émet un pouvoir divin dévastateur : foudroie les impurs qui la touchent, nivelle les murailles, provoque des fléaux. Protégée par un champ d''énergie visible. Nécessite une pureté rituelle pour l''approcher. Le plus puissant artéfact divin connu.',25000.00,100,45.00,'131x79x79 cm','Axoum, Éthiopie','images/Artéfacts_Divins/Reliques_Sacrées/Arche_d''Alliance.jpg',0.00,1009);
INSERT INTO PRODUIT VALUES
(37,'Sceptre Celeste','Sceptre papal forgé dans les Cieux. Bâton en cristal céleste surmonté d''une croix en diamant pur. Canalise directement le pouvoir divin. Peut bannir démons et créatures impures, bénir des armées entières, guérir en masse. Projette des rayons de lumière sainte. Seul un élu peut le manier sans être consumé.',8900.00,100,2.80,'150 cm','Cité du Vatican, Vatican','images/Artéfacts_Divins/Reliques_Sacrées/Sceptre_Celeste.jpg',0.00,1009);
INSERT INTO PRODUIT VALUES
(38,'Couronne Divine','Couronne portée par les rois et reines choisis par les dieux. Or céleste incrusté de 12 pierres précieuses représentant les vertus. Confère sagesse divine, charisme surhumain et légitimité incontestable. Le porteur peut discerner le vrai du faux instantanément. Protège contre la corruption et les complots. Brille selon la vertu du porteur.',12000.00,100,1.20,'25 cm diamètre','Aix-la-Chapelle, Allemagne','images/Artéfacts_Divins/Reliques_Sacrées/Couronne_Divine.jpg',0.00,1009);
INSERT INTO PRODUIT VALUES
(39,'Calice de Resurrection','Calice béni par les archanges, forgé dans l''argent des étoiles. Peut contenir l''Élixir de Résurrection qui ramène les morts à la vie (une fois par décennie). Les gravures représentent le cycle vie-mort-renaissance. Émet une douce lueur argentée. Doit être utilisé dans les trois jours suivant la mort. Réservé aux âmes méritantes.',9500.00,100,0.85,'20 cm hauteur','Mont Athos, Grèce','images/Artéfacts_Divins/Reliques_Sacrées/Calice_de_Resurrection.jpg',0.00,1009);

-- ============================================================
-- ARTÉFACTS DIVINS - OBJETS BÉNITS
-- ============================================================

INSERT INTO PRODUIT VALUES
(40,'Croix de Lumiere','Croix en bois de cèdre du Liban superposée d''argent consacré. Contient un fragment de la Vraie Croix. Repousse vampires, démons et créatures des ténèbres dans un rayon de 20m. Guérit les possessions démoniaques. Émet une lumière sainte visible uniquement par les êtres spirituels. Protège son porteur contre la corruption.',1890.00,100,0.45,'30 cm','Jérusalem, Israël','images/Artéfacts_Divins/Objets_Bénits/Croix_de_Lumiere.jpg',0.00,1010);
INSERT INTO PRODUIT VALUES
(41,'Encensoir Sacre','Encensoir en or fin richement décoré, utilisé lors des plus hautes cérémonies. L''encens brûlé à l''intérieur produit une fumée sacrée qui purifie un lieu des influences négatives, bénit les fidèles et permet de percevoir le monde spirituel. Les chaînes en argent sont indestructibles. La fumée forme parfois des formes angéliques.',2340.00,100,1.80,'25 cm + chaînes','Basilique Saint-Pierre, Vatican','images/Artéfacts_Divins/Objets_Bénits/Encensoir_Sacre.jpg',0.00,1010);
INSERT INTO PRODUIT VALUES
(42,'Reliquaire des Saints','Coffret en or et cristal contenant les reliques de 12 saints majeurs. Chaque relique confère une bénédiction spécifique : guérison, courage, protection, etc. Le coffret émet une aura de sainteté palpable. Les malades qui le touchent sont soulagés. Gravures détaillées de la vie des saints sur chaque face. Les cristaux brillent selon la relique active.',5670.00,100,3.50,'40x30x20 cm','Saint-Jacques-de-Compostelle, Espagne','images/Artéfacts_Divins/Objets_Bénits/Reliquaire_des_Saints.jpg',0.00,1010);

-- ============================================================
-- CRISTAUX DE POUVOIR - GEMMES ÉLÉMENTAIRES
-- ============================================================

INSERT INTO PRODUIT VALUES
(43,'Cristal de Feu Primordial','Cristal rubis géant extrait du cœur d''un volcan actif. Chaud au toucher (80°C), pulse comme un cœur vivant. Contient l''essence pure du feu primordial. Peut déclencher des éruptions volcaniques, créer des murs de flammes ou alimenter des forges magiques éternellement. Éclaire comme une torche vivante. Dangereux à manipuler sans protection.',3400.00,100,2.80,'12x8 cm','Kilauea, Hawaï','images/Cristaux_de_Pouvoir/Gemmes_Élémentaires/Cristal_de_Feu_Primordial.jpg',0.00,1011);
INSERT INTO PRODUIT VALUES
(44,'Gemme de Glace Eternelle','Diamant bleu glacé formé dans les profondeurs des glaciers millénaires. Froid intense constant (-100°C), ne fond jamais. Contient l''essence de l''hiver éternel. Peut déclencher des blizzards, geler des océans ou créer des forteresses de glace. Entoure d''un nuage de brume glaciale. Conserve parfaitement tout aliment ou corps.',3100.00,100,1.50,'10x10 cm','Antarctique, Pôle Sud','images/Cristaux_de_Pouvoir/Gemmes_Élémentaires/Gemme_de_Glace_Eternelle.jpg',0.00,1011);
INSERT INTO PRODUIT VALUES
(45,'Pierre de Foudre','Topaze électrique jaune-violet capturant l''essence d''un éclair ancestral. Crépite constamment d''électricité statique. Peut invoquer la foudre, alimenter des machines magiques ou électriques, créer des tempêtes. Éclaire violemment lors d''orages. Dangereux à toucher sans isolation. Les cheveux du porteur se dressent en permanence.',2890.00,100,0.90,'8x6 cm','Mont Olympe, Grèce','images/Cristaux_de_Pouvoir/Gemmes_Élémentaires/Pierre_de_Foudre.jpg',0.00,1011);
INSERT INTO PRODUIT VALUES
(46,'Cristal de Terre Mere','Émeraude brute géante imprégnée de l''essence de la Terre-Mère. Vibre au rythme de la planète. Peut provoquer ou arrêter des tremblements de terre, faire pousser la végétation instantanément, communiquer avec l''esprit de la Terre. Des racines et cristaux minuscules poussent lentement à sa surface. Ancre spirituellement son possesseur.',3250.00,100,4.20,'15x12 cm','Forêt Amazonienne, Brésil','images/Cristaux_de_Pouvoir/Gemmes_Élémentaires/Cristal_de_Terre_Mere.jpg',0.00,1011);
INSERT INTO PRODUIT VALUES
(47,'Perle d''Air Pur','Perle parfaite blanc nacré contenant l''air des sommets célestes. Légère comme une plume, lévite doucement. Permet de respirer n''importe où (sous l''eau, espace, gaz toxique). Contrôle les vents et courants aériens. Crée des bulles d''air pur. Le porteur ne ressent jamais le manque d''oxygène. Émet un doux sifflement cristallin.',2670.00,100,0.05,'5 cm diamètre','Everest, Népal','images/Cristaux_de_Pouvoir/Gemmes_Élémentaires/Perle_d''Air_Pur.jpg',0.00,1011);

-- ============================================================
-- CRISTAUX DE POUVOIR - PIERRES PRÉCIEUSES
-- ============================================================

INSERT INTO PRODUIT VALUES
(48,'Diamant de Vie','Diamant rose parfait concentrant l''essence de la vie. Pulse d''une douce lumière rosée. Soigne instantanément toute blessure non-mortelle, neutralise poisons et maladies, régénère membres perdus sur plusieurs jours. Peut ranimer quelqu''un au bord de la mort. Augmente l''espérance de vie. Émet une chaleur vitale apaisante.',8900.00,100,0.80,'6x6 cm','Mines de Golconde, Inde','images/Cristaux_de_Pouvoir/Pierres_Précieuses/Diamant_de_Vie.jpg',0.00,1012);
INSERT INTO PRODUIT VALUES
(49,'Rubis du Phoenix','Rubis flamboyant contenant l''âme d''un phoenix. Change de température selon son humeur (froid à brûlant). Confère la résurrection une fois par siècle : le porteur renaît de ses cendres en cas de mort. Immunise contre le feu. Fait vieillir très lentement. Des flammes dansent dans ses profondeurs. Chante doucement au lever du soleil.',7800.00,100,0.65,'7x5 cm','Nid du Phoenix, Myanmar','images/Cristaux_de_Pouvoir/Pierres_Précieuses/Rubis_du_Phoenix.jpg',0.00,1012);
INSERT INTO PRODUIT VALUES
(50,'Saphir des Profondeurs','Saphir bleu océan contenant l''esprit des abysses. Froid et humide au toucher. Permet de respirer sous l''eau, communiquer avec les créatures marines, contrôler les courants océaniques. Résiste à toute pression. Révèle les trésors engloutis. Des vagues miniatures se meuvent dans la pierre. Appelle la pluie en cas de besoin.',6750.00,100,0.70,'8x6 cm','Fosse des Mariannes, Océan Pacifique','images/Cristaux_de_Pouvoir/Pierres_Précieuses/Saphir_des_Profondeurs.jpg',0.00,1012);

-- ============================================================
-- POTIONS ET ÉLIXIRS - POTIONS DE GUÉRISON
-- ============================================================

INSERT INTO PRODUIT VALUES
(51,'Potion de Vie Majeure','Fiole de cristal contenant un liquide rouge écarlate luminescent. Élaborée avec sang de licorne, larmes de phoenix et essence de mandragore. Soigne instantanément toutes blessures physiques (sauf membres perdus), neutralise poisons et maladies. Effet immédiat. Goût sucré de fruits d''été. Une fiole suffit pour sauver une vie. Très demandée.',450.00,100,0.15,'50 ml','Apothicaire, Suisse','images/Potions_et_Élixirs/Potions_de_Guérison/Potion_de_Vie_Majeure.jpg',0.00,1013);
INSERT INTO PRODUIT VALUES
(52,'Elixir de Regeneration','Flacon d''or contenant un liquide vert émeraude scintillant. Préparé avec sève d''Arbre-Monde, écailles de salamandre et rosée lunaire. Régénère lentement les membres perdus sur 3 jours, referme les pires cicatrices, restaure organes endommagés. Doit être bu quotidiennement pendant la régénération. Goût amer de plantes médicinales.',780.00,100,0.20,'100 ml','Jardin des Guérisseurs, Irlande','images/Potions_et_Élixirs/Potions_de_Guérison/Elixir_de_Regeneration.jpg',0.00,1013);
INSERT INTO PRODUIT VALUES
(53,'Breuvage de Resurrection','Ampoule en platine du plus rare élixir existant. Liquide doré opalescent fait d''essence d''ange, larmes divines et poudre de phoenix. Peut ramener un mort à la vie s''il est mort depuis moins d''une heure. Usage unique. Extrêmement rare et coûteux. Le revenant perd ses souvenirs des dernières minutes avant sa mort. Goût de miel céleste.',5500.00,100,0.10,'30 ml','Monastère Céleste, Tibet','images/Potions_et_Élixirs/Potions_de_Guérison/Breuvage_de_Resurrection.jpg',0.00,1013);

-- ============================================================
-- POTIONS ET ÉLIXIRS - POTIONS DE POUVOIR
-- ============================================================

INSERT INTO PRODUIT VALUES
(54,'Elixir de Force','Fiole robuste contenant un liquide rouge sombre épais. Fait de sang de géant, poudre d''os de dragon et racines de chêne millénaire. Multiplie la force physique par 5 pendant 2 heures. Muscles gonflent visiblement. Permet exploits surhumains (soulever voitures, briser murs). Fatigue intense après effet. Goût métallique puissant.',320.00,100,0.18,'50 ml','Forge des Titans, Norvège','images/Potions_et_Élixirs/Potions_de_Pouvoir/Elixir_de_Force.jpg',0.00,1014);
INSERT INTO PRODUIT VALUES
(55,'Philtre d''Invisibilite','Flacon de verre sombre avec liquide transparent argenté. Distillé de poudre de fée, essence d''ombre et larmes de fantôme. Rend complètement invisible pendant 1 heure. N''affecte pas sons ni odeur. Vêtements et objets portés deviennent invisibles aussi. Sensation de froid pendant l''effet. Goût de brume matinale.',680.00,100,0.12,'40 ml','Tour des Ombres, Écosse','images/Potions_et_Élixirs/Potions_de_Pouvoir/Philtre_d''Invisibilite.jpg',0.00,1014);
INSERT INTO PRODUIT VALUES
(56,'Potion de Sagesse','Fiole élégante avec liquide bleu profond parsemé d''étincelles dorées. Composée d''encre de poulpe millénaire, essence de hibou et extrait de lotus bleu. Augmente drastiquement intelligence et mémoire pendant 3 heures. Permet de résoudre énigmes complexes, apprendre rapidement. Les yeux brillent d''une lueur bleue. Goût de menthe et eucalyptus.',540.00,100,0.14,'50 ml','Bibliothèque d''Alexandrie, Égypte','images/Potions_et_Élixirs/Potions_de_Pouvoir/Potion_de_Sagesse.jpg',0.00,1014);
INSERT INTO PRODUIT VALUES
(57,'Breuvage de Courage','Flacon rouge vif contenant un liquide doré effervescent. Préparé avec cœur de lion, plumes d''aigle et herbes de bravoure. Élimine toute peur, donne courage absolu pendant 4 heures. Permet d''affronter n''importe quelle situation terrifiante. Augmente la détermination. Possibles actions irréfléchies. Goût épicé chaleureux.',280.00,100,0.16,'50 ml','Colisée, Italie','images/Potions_et_Élixirs/Potions_de_Pouvoir/Breuvage_de_Courage.jpg',0.00,1014);
INSERT INTO PRODUIT VALUES
(58,'Potion de Vitesse','Fiole aérodynamique avec liquide jaune citron pétillant. Mélange d''essence de guépard, ailes de faucon broyées et herbe de célérité. Multiplie vitesse de mouvement par 3 pendant 30 minutes. Réflexes surhumains. Le monde semble ralentir autour du buveur. Épuisement modéré après. Goût acidulé énergisant.',390.00,100,0.13,'40 ml','Savane du Serengeti, Kenya','images/Potions_et_Élixirs/Potions_de_Pouvoir/Potion_de_Vitesse.jpg',0.00,1014);

-- ============================================================
-- INSTRUMENTS ENCHANTÉS - INSTRUMENTS À VENT
-- ============================================================

INSERT INTO PRODUIT VALUES
(59,'Flute du Vent Eternel','Flûte traversière en cristal de vent solidifié, transparente et irisée. Fabriquée par les esprits de l''air. Chaque note jouée contrôle les vents : peut créer brises, bourrasques ou tornades selon la mélodie. Les oiseaux sont attirés par sa musique. Permet de voler brièvement en jouant une certaine mélodie. Son cristallin porte à des kilomètres.',2100.00,100,0.35,'65 cm','Monts Célestes, Kazakhstan','images/Instruments_Enchantés/Instruments_a_Vent/Flute_du_Vent_Eternel.jpg',0.00,1015);
INSERT INTO PRODUIT VALUES
(60,'Cor de Convocation','Cor de guerre en ivoire de mammouth gravé de runes d''appel. Utilisé autrefois pour convoquer les armées. Un souffle convoque instantanément tous les alliés dans un rayon de 50 km qui l''entendent. Peut aussi appeler des créatures spécifiques (aigles géants, chevaux mystiques). Son grave porte sur des distances extraordinaires. Insufflé avec puissance, fait trembler la terre.',1560.00,100,2.40,'80 cm','Plaines de Rohan, Islande','images/Instruments_Enchantés/Instruments_a_Vent/Cor_de_Convocation.jpg',0.00,1015);
INSERT INTO PRODUIT VALUES
(61,'Ocarina du Temps','Ocarina bleu céruléen fait de pierre temporelle polie. Chaque mélodie joué manipule le temps : accélérer jour/nuit, téléportation vers lieux visités, ralentir le temps localement. Douze mélodies principales gravées sur un parchemin accompagnateur. Créé par les Sages du Temps. Tintement cristallin unique. Extrêmement puissant et recherché.',4800.00,100,0.25,'15 cm','Temple du Temps, Finlande','images/Instruments_Enchantés/Instruments_a_Vent/Ocarina_du_Temps.jpg',0.00,1015);

-- ============================================================
-- INSTRUMENTS ENCHANTÉS - INSTRUMENTS À CORDES
-- ============================================================

INSERT INTO PRODUIT VALUES
(62,'Harpe des Anges','Harpe majestueuse en bois de cèdre blanc et cordes tissées de rayons lunaires. Chaque note guérit les blessures spirituelles, apaise les tourments, calme la rage. Une mélodie complète peut guérir une foule entière. Les anges pleurent de joie en l''entendant. Émet une lumière douce quand jouée. Seuls les cœurs purs peuvent en tirer de beaux sons.',3400.00,100,5.80,'180 cm','Cathédrale de Chartres, France','images/Instruments_Enchantés/Instruments_a_Cordes/Harpe_des_Anges.jpg',0.00,1016);
INSERT INTO PRODUIT VALUES
(63,'Lyre Hypnotique','Lyre grecque en bois de laurier doré avec cordes en cheveux de sirène. Toute créature entendant sa musique tombe sous le charme du musicien : hypnose, suggestion, contrôle émotionnel. Peut endormir Cerbère lui-même. Les notes semblent onduler dans l''air. Dangereux entre de mauvaises mains. Orphée en possédait une similaire.',2890.00,100,1.20,'70 cm','Île des Sirènes, Grèce','images/Instruments_Enchantés/Instruments_a_Cordes/Lyre_Hypnotique.jpg',0.00,1016);
INSERT INTO PRODUIT VALUES
(64,'Luth du Barde','Luth magnifiquement ouvragé en bois d''ébène et nacre, cordes d''argent enchanté. Amplifie le pouvoir de toute musique magique. Les ballades jouées deviennent réalité (invoquer courage, peur, illusions visuelles). Chaque accord résonne avec les émotions des auditeurs. Les bardes légendaires se battaient pour le posséder. Ne se désaccorde jamais.',1780.00,100,2.10,'90 cm','Collège des Bardes, Pays de Galles','images/Instruments_Enchantés/Instruments_a_Cordes/Luth_du_Barde.jpg',0.00,1016);

-- ============================================================
-- BAGUETTES ET SCEPTRES - BAGUETTES MAGIQUES
-- ============================================================

INSERT INTO PRODUIT VALUES
(65,'Baguette d''Etoiles','Baguette élancée en bois de sureau blanc, noyau de poussière d''étoile. L''extrémité est sertie d''une minuscule étoile capturée qui scintille doucement. Spécialisée en magie lumineuse et céleste : projectiles stellaires, création de lumière, navigation astrale. Brille comme une étoile en action. Choisit son sorcier. Très rare.',1890.00,100,0.18,'35 cm','Observatoire de Tycho, Danemark','images/Baguettes_et_Sceptres/Baguettes_Magiques/Baguette_d''Etoiles.jpg',0.00,1017);
INSERT INTO PRODUIT VALUES
(66,'Baguette de Sureau','La Baguette de la Mort, l''une des Reliques de la Mort. Bois de sureau ancien, noyau de crin de Sombral. La baguette la plus puissante jamais créée. Invincible en duel, amplifie drastiquement la magie. Loyale seulement au vainqueur de son ancien maître. Maudite - attire la violence. Histoire sanglante. Pour sorciers exceptionnels uniquement.',8900.00,100,0.20,'38 cm','Godric''s Hollow, Angleterre','images/Baguettes_et_Sceptres/Baguettes_Magiques/Baguette_de_Sureau.jpg',0.00,1017);
INSERT INTO PRODUIT VALUES
(67,'Baguette de Phoenix','Baguette en bois de houx rouge, noyau de plume de phoenix. Extrêmement fidèle à son sorcier. Spécialisée en défense et sorts de protection. Peut ressusciter une fois son porteur en cas de mort (puis perd ce pouvoir). Réagit à la loyauté et au courage. Chaude au toucher. Émet occasionnellement des étincelles dorées.',2340.00,100,0.19,'32 cm','Nid du Phoenix, Égypte','images/Baguettes_et_Sceptres/Baguettes_Magiques/Baguette_de_Phoenix.jpg',0.00,1017);
INSERT INTO PRODUIT VALUES
(68,'Baguette de Foudre','Baguette en bois pétrifié foudroyé, noyau de nerf de dragon électrique. Électricité statique constante. Spécialisée en sorts électriques : éclairs, chaînes de foudre, boucliers électriques. Crépite durant les orages. Potentiellement dangereuse pour son porteur si mal contrôlée. Laisse une odeur d''ozone.',1560.00,100,0.22,'34 cm','Mont Olympe, Grèce','images/Baguettes_et_Sceptres/Baguettes_Magiques/Baguette_de_Foudre.jpg',0.00,1017);

-- ============================================================
-- BAGUETTES ET SCEPTRES - SCEPTRES ROYAUX
-- ============================================================

INSERT INTO PRODUIT VALUES
(69,'Sceptre de Pouvoir','Sceptre royal en or massif et platine, surmonté d''un orbe cristallin. Symbole d''autorité absolue. Augmente le charisme et l''aura de commandement du porteur. Les ordres donnés en le brandissant sont presque impossibles à refuser. Amplifie les sorts de domination. Gravures de conquêtes glorieuses sur le manche.',3450.00,100,2.80,'120 cm','Palais de Versailles, France','images/Baguettes_et_Sceptres/Sceptres_Royaux/Sceptre_de_Pouvoir.jpg',0.00,0);
INSERT INTO PRODUIT VALUES
(70,'Sceptre Royal','Sceptre cérémoniel incrusté de rubis, émeraudes et saphirs. Transmis de génération en génération dans les lignées royales. Confère légitimité divine au souverain. Renforce les décisions justes, expose les trahisons. Peut projeter un rayon d''autorité paralysant les rebelles. Symbole vivant du droit de régner.',2890.00,100,2.50,'110 cm','Tour de Londres, Angleterre','images/Baguettes_et_Sceptres/Sceptres_Royaux/Sceptre_Royal.jpg',0.00,0);
INSERT INTO PRODUIT VALUES
(71,'Baton de Sagesse','Bâton de pouvoir en bois ancien noué naturellement, sommet ornés de cristaux de connaissance. Porté par les conseillers et sages royaux. Améliore drastiquement la mémoire et la réflexion stratégique. Permet de voir les conséquences futures des décisions importantes. Émet une aura de sérénité. Chauffe en présence de mensonges.',1980.00,100,1.60,'180 cm','Bibliothèque d''Alexandrie reconstituée, Égypte','images/Baguettes_et_Sceptres/Sceptres_Royaux/Baton_de_Sagesse.jpg',0.00,0);
INSERT INTO PRODUIT VALUES
(72,'Sceptre de Controle','Sceptre intimidant en obsidienne noire gravée de runes de domination, surmonté d''une griffe de dragon tenant un œil de démon. Permet de contrôler mentalement les créatures faibles d''esprit. Brise la volonté des prisonniers. Amplifie les sorts de contrôle mental. Corrompt lentement son utilisateur. Usage déconseillé par les autorités magiques.',2670.00,100,3.20,'100 cm','Château de Dracula, Roumanie','images/Baguettes_et_Sceptres/Sceptres_Royaux/Sceptre_de_Controle.jpg',0.00,0);

-- ============================================================
-- TALISMANS ET AMULETTES - AMULETTES PROTECTRICES
-- ============================================================

INSERT INTO PRODUIT VALUES
(73,'Amulette de Protection','Médaillon circulaire en argent béni gravé d''un pentacle protecteur, serti d''une agate noire. Crée un bouclier invisible contre les attaques magiques basiques, malédictions mineures et mauvais œil. Vibre en présence de danger magique. Doit être rechargée mensuellement lors de la pleine lune. Portée par les aventuriers prudents.',340.00,100,0.08,'5 cm diamètre','Salem, États-Unis','images/Talismans_et_Amulettes/Amulettes_Protéctrices/Amulette_de_Protection.jpg',0.00,1019);
INSERT INTO PRODUIT VALUES
(74,'Talisman de Chance','Trèfle à quatre feuilles en jade véritable serti dans l''or. Augmente significativement la chance du porteur : découvertes fortuites, éviter dangers par hasard, gains inattendus. Les probabilités se plient légèrement en sa faveur. L''effet est subtil mais réel. Brille faiblement lors de coups de chance. Très recherché par les aventuriers et joueurs.',890.00,100,0.06,'4 cm','Dublin, Irlande','images/Talismans_et_Amulettes/Amulettes_Protéctrices/Talisman_de_Chance.jpg',0.00,1019);
INSERT INTO PRODUIT VALUES
(75,'Medaillon de Guerison','Pendentif en forme de caducée en or rose, serti d''une émeraude de guérison. Accélère naturellement la guérison des blessures (x3), purifie le sang des toxines légères, renforce le système immunitaire. Émet une douce chaleur apaisante. La pierre brille d''un vert vif en présence de maladies. Populaire chez les clercs et guérisseurs.',780.00,100,0.09,'6 cm','Temple d''Asclépios, Grèce','images/Talismans_et_Amulettes/Amulettes_Protéctrices/Medaillon_de_Guerison.jpg',0.00,1019);
INSERT INTO PRODUIT VALUES
(76,'Pendentif de Force','Amulette représentant un poing serré en acier trempé magiquement, chaîne en titane. Augmente la force physique de 50% en permanence (sans effet secondaire). Améliore l''endurance et la résistance à la fatigue. Les muscles du porteur deviennent plus denses. Pratique pour guerriers et travailleurs de force.',560.00,100,0.12,'5x4 cm','Sparte, Grèce','images/Talismans_et_Amulettes/Amulettes_Protéctrices/Pendentif_de_Force.jpg',0.00,1019);

-- ============================================================
-- TALISMANS ET AMULETTES - CHARMES MAGIQUES
-- ============================================================

INSERT INTO PRODUIT VALUES
(77,'Charme de Resistance','Petit bouclier miniature en mithril gravé de runes défensives. Augmente la résistance à tous types de dégâts élémentaires (feu, glace, foudre, etc.) de 40%. Réduit aussi l''impact des sorts offensifs. Forme une seconde peau énergétique invisible. Indispensable pour les explorateurs de donjons dangereux.',670.00,100,0.07,'4 cm','Forteresse Naine, Allemagne','images/Talismans_et_Amulettes/Charmes_Magiques/Charme_de_Resistance.jpg',0.00,1020);
INSERT INTO PRODUIT VALUES
(78,'Talisman du Voyageur','Boussole enchantée en bronze antique dans un boîtier protecteur. Pointe toujours vers la destination désirée par le porteur. Ne se perd jamais, trouve toujours un chemin. Protège contre la désorientation magique. Augmente l''endurance en voyage. Les voyageurs expérimentés ne partent jamais sans. Gravé de cartes anciennes sur le dos.',520.00,100,0.15,'7 cm diamètre','Route de la Soie, Ouzbékistan','images/Talismans_et_Amulettes/Charmes_Magiques/Talisman_du_Voyageur.jpg',0.00,1020);
INSERT INTO PRODUIT VALUES
(79,'Amulette des Ombres','Camée en onyx noir représentant un corbeau, monture en argent noirci. Permet au porteur de se fondre dans les ombres, réduit drastiquement les bruits de pas, rend la détection difficile. Ne fonctionne que dans la pénombre ou l''obscurité. Les yeux du corbeau brillent faiblement la nuit. Prisé par les voleurs et espions.',1120.00,100,0.06,'5 cm','Venise, Italie','images/Talismans_et_Amulettes/Charmes_Magiques/Amulette_des_Ombres.jpg',0.00,1020);
INSERT INTO PRODUIT VALUES
(80,'Charme de Clairvoyance','Œil de cristal enchâssé dans un triangle d''argent. Développe le sixième sens : prémonitions de danger imminent, intuitions renforcées, capacité de sentir les intentions. Permet occasionnellement de brèves visions du futur proche. Clignote rapidement en cas de danger mortel. Les devins et oracles en portent systématiquement.',1450.00,100,0.05,'4 cm','Oracle de Delphes, Grèce','images/Talismans_et_Amulettes/Charmes_Magiques/Charme_de_Clairvoyance.jpg',0.00,1020);


/* ============================================================
   // LES INSERT : PRODUITS_APPARENTES
   ============================================================ */
/*
   Relations logiques entre produits similaires/recommandés
*/
-- Épées Enchantées (1001)
INSERT INTO PRODUITS_APPARENTES VALUES
(2001, 2002, TRUE),
(2001, 2003, TRUE),
(2001, 2004, TRUE),
(2001, 2005, TRUE),
(2002, 2003, TRUE),
(2002, 2004, TRUE),
(2002, 2005, TRUE),
(2003, 2004, TRUE),
(2003, 2005, TRUE),
(2004, 2005, TRUE);

-- Armures (1003–1004)
INSERT INTO PRODUITS_APPARENTES VALUES
(2006, 2007, TRUE),
(2008, 2009, TRUE);

-- Artéfacts Divins (1005)
INSERT INTO PRODUITS_APPARENTES VALUES
(2010, 2011, TRUE);

-- Arcs (1007–1008)
INSERT INTO PRODUITS_APPARENTES VALUES
(2012, 2013, TRUE),
(2013, 2014, TRUE),
(2012, 2014, TRUE);

-- Potions (1009–1010)
INSERT INTO PRODUITS_APPARENTES VALUES
(2015, 2016, TRUE),
(2017, 2018, TRUE);

-- Tomes / Grimoires (1011–1012)
INSERT INTO PRODUITS_APPARENTES VALUES
(2019, 2020, TRUE),
(2021, 2020, TRUE),
(2019, 2021, TRUE);

-- Instruments (1013–1014)
INSERT INTO PRODUITS_APPARENTES VALUES
(2022, 2023, TRUE),
(2022, 2024, TRUE),
(2022, 2025, TRUE),
(2023, 2024, TRUE),
(2023, 2025, TRUE),
(2024, 2025, TRUE);

-- Baguettes & Sceptres (1015–1016)
INSERT INTO PRODUITS_APPARENTES VALUES
(2026, 2027, TRUE),
(2026, 2028, TRUE),
(2026, 2029, TRUE),
(2027, 2028, TRUE),
(2027, 2029, TRUE),
(2028, 2029, TRUE),

(2030, 2031, TRUE),
(2030, 2032, TRUE),
(2030, 2033, TRUE),
(2031, 2032, TRUE),
(2031, 2033, TRUE),
(2032, 2033, TRUE);

-- Talismans & Amulettes (1017–1018)
INSERT INTO PRODUITS_APPARENTES VALUES
(2034, 2035, TRUE),
(2034, 2036, TRUE),
(2035, 2036, TRUE);

-- Objets Maudits (1019–1020)
INSERT INTO PRODUITS_APPARENTES VALUES
(2037, 2038, TRUE);



/* ============================================================
   INSERT : COMPOSITION_PRODUIT
   ============================================================ */
/*
   Définition des produits composés d'autres produits
*/
-- Armes Légendaires : chaque épée contient un fragment d'une autre
INSERT INTO COMPOSITION_PRODUIT VALUES
(2001, 2002, 1),
(2002, 2003, 1),
(2003, 2004, 1),
(2004, 2005, 1);

-- Armures
INSERT INTO COMPOSITION_PRODUIT VALUES
(2006, 2008, 1),
(2007, 2009, 1);

-- Artéfacts Divins
INSERT INTO COMPOSITION_PRODUIT VALUES
(2010, 2011, 1);

-- Arcs mystiques
INSERT INTO COMPOSITION_PRODUIT VALUES
(2012, 2013, 1),
(2013, 2014, 1);

-- Potions
INSERT INTO COMPOSITION_PRODUIT VALUES
(2016, 2015, 1),
(2017, 2018, 1);

-- Tomes / Grimoires
INSERT INTO COMPOSITION_PRODUIT VALUES
(2019, 2021, 1),
(2020, 2021, 1);

-- Instruments enchantés
INSERT INTO COMPOSITION_PRODUIT VALUES
(2023, 2022, 1),
(2024, 2022, 1),
(2025, 2022, 1);

-- Baguettes et Sceptres
INSERT INTO COMPOSITION_PRODUIT VALUES
(2030, 2026, 1),
(2031, 2027, 1),
(2032, 2028, 1),
(2033, 2029, 1);

-- Amulettes / Talismans
INSERT INTO COMPOSITION_PRODUIT VALUES
(2034, 2036, 1),
(2035, 2036, 1);

-- Objets Maudits
INSERT INTO COMPOSITION_PRODUIT VALUES
(2037, 2038, 1);

/* ============================================================
   INSERT : REGROUPEMENT (exemples) A VALIDER
   ============================================================ */
INSERT INTO REGROUPEMENT VALUES
(1001, 'Nouveautés', 'Produits récemment ajoutés au catalogue'),
(1002, 'Soldes', 'Produits actuellement en promotion / remisés'),
(1003, 'Made in France', 'Produits fabriqués en France'),
(1004, 'Épées Enchantées', 'Regroupement d''épées légendaires'),
(1005, 'Arcs Mystiques', 'Regroupement d''arcs mystiques'),
(1006, 'Armures Enchantées', 'Regroupement d''armures et protections'),
(1007, 'Potions & Élixirs', 'Regroupement de potions et élixirs'),
(1008, 'Tomes et Grimoires', 'Regroupement de livres magiques');

/* ============================================================
   INSERT : UTILISATEURS ( 5 admins et les autres acheteurs)  hash tronqués avec LEFT(...,25)
   ============================================================ */

INSERT INTO UTILISATEUR (idUser, mdpUser, emailUser, roleUser, dateCreationUser) VALUES
(1, LEFT('$2y$10$aa1abcdefghijklmnopqrstuv',25), 'user1@example.com', 'acheteur', '2025-01-05'),
(2, LEFT('$2y$10$bb2abcdefghijklmnopqrstuv',25), 'user2@example.com', 'acheteur', '2025-01-06'),
(3, LEFT('$2y$10$cc3abcdefghijklmnopqrstuv',25), 'user3@example.com', 'acheteur', '2025-01-07'),
(4, LEFT('$2y$10$dd4abcdefghijklmnopqrstuv',25), 'user4@example.com', 'acheteur', '2025-01-08'),
(5, LEFT('$2y$10$ee5abcdefghijklmnopqrstuv',25), 'user5@example.com', 'acheteur', '2025-01-08'),
(6, LEFT('$2y$10$ff6abcdefghijklmnopqrstuv',25), 'user6@example.com', 'acheteur', '2025-01-09'),
(7, LEFT('$2y$10$gg7abcdefghijklmnopqrstuv',25), 'user7@example.com', 'acheteur', '2025-01-09'),
(8, LEFT('$2y$10$hh8abcdefghijklmnopqrstuv',25), 'user8@example.com', 'acheteur', '2025-01-10'),
(9, LEFT('$2y$10$ii9abcdefghijklmnopqrstuv',25), 'user9@example.com', 'acheteur', '2025-01-11'),
(10, LEFT('$2y$10$jj0abcdefghijklmnopqrstuv',25), 'user10@example.com', 'acheteur', '2025-01-12'),

(11, LEFT('$2y$10$kk1abcdefghijklmnopqrstuv',25), 'user11@example.com', 'acheteur', '2025-01-12'),
(12, LEFT('$2y$10$ll2abcdefghijklmnopqrstuv',25), 'user12@example.com', 'acheteur', '2025-01-13'),
(13, LEFT('$2y$10$mm3abcdefghijklmnopqrstuv',25), 'user13@example.com', 'acheteur', '2025-01-14'),
(14, LEFT('$2y$10$nn4abcdefghijklmnopqrstuv',25), 'user14@example.com', 'acheteur', '2025-01-14'),
(15, LEFT('$2y$10$oo5abcdefghijklmnopqrstuv',25), 'user15@example.com', 'acheteur', '2025-01-15'),
(16, LEFT('$2y$10$pp6abcdefghijklmnopqrstuv',25), 'user16@example.com', 'acheteur', '2025-01-15'),
(17, LEFT('$2y$10$qq7abcdefghijklmnopqrstuv',25), 'user17@example.com', 'acheteur', '2025-01-15'),
(18, LEFT('$2y$10$rr8abcdefghijklmnopqrstuv',25), 'user18@example.com', 'acheteur', '2025-01-16'),
(19, LEFT('$2y$10$ss9abcdefghijklmnopqrstuv',25), 'user19@example.com', 'acheteur', '2025-01-16'),
(20, LEFT('$2y$10$tt0abcdefghijklmnopqrstuv',25), 'user20@example.com', 'acheteur', '2025-01-17'),

(21, LEFT('$2y$10$uu1abcdefghijklmnopqrstuv',25), 'user21@example.com', 'acheteur', '2025-01-17'),
(22, LEFT('$2y$10$vv2abcdefghijklmnopqrstuv',25), 'user22@example.com', 'acheteur', '2025-01-18'),
(23, LEFT('$2y$10$ww3abcdefghijklmnopqrstuv',25), 'user23@example.com', 'acheteur', '2025-01-19'),
(24, LEFT('$2y$10$xx4abcdefghijklmnopqrstuv',25), 'user24@example.com', 'acheteur', '2025-01-19'),
(25, LEFT('$2y$10$yy5abcdefghijklmnopqrstuv',25), 'user25@example.com', 'acheteur', '2025-01-20'),
(26, LEFT('$2y$10$zz6abcdefghijklmnopqrstuv',25), 'user26@example.com', 'acheteur', '2025-01-20'),
(27, LEFT('$2y$10$ab7abcdefghijklmnopqrstuv',25), 'user27@example.com', 'acheteur', '2025-01-21'),
(28, LEFT('$2y$10$cd8abcdefghijklmnopqrstuv',25), 'user28@example.com', 'acheteur', '2025-01-21'),
(29, LEFT('$2y$10$ef9abcdefghijklmnopqrstuv',25), 'user29@example.com', 'acheteur', '2025-01-22'),
(30, LEFT('$2y$10$gh0abcdefghijklmnopqrstuv',25), 'user30@example.com', 'acheteur', '2025-01-22'),

(31, LEFT('$2y$10$ij1abcdefghijklmnopqrstuv',25), 'user31@example.com', 'acheteur', '2025-01-23'),
(32, LEFT('$2y$10$kl2abcdefghijklmnopqrstuv',25), 'user32@example.com', 'acheteur', '2025-01-23'),
(33, LEFT('$2y$10$mn3abcdefghijklmnopqrstuv',25), 'user33@example.com', 'acheteur', '2025-01-24'),
(34, LEFT('$2y$10$op4abcdefghijklmnopqrstuv',25), 'user34@example.com', 'acheteur', '2025-01-25'),
(35, LEFT('$2y$10$qr5abcdefghijklmnopqrstuv',25), 'user35@example.com', 'acheteur', '2025-01-25'),
(36, LEFT('$2y$10$st6abcdefghijklmnopqrstuv',25), 'user36@example.com', 'acheteur', '2025-01-26'),
(37, LEFT('$2y$10$uv7abcdefghijklmnopqrstuv',25), 'user37@example.com', 'acheteur', '2025-01-26'),
(38, LEFT('$2y$10$wx8abcdefghijklmnopqrstuv',25), 'user38@example.com', 'acheteur', '2025-01-26'),
(39, LEFT('$2y$10$yz9abcdefghijklmnopqrstuv',25), 'user39@example.com', 'acheteur', '2025-01-27'),
(40, LEFT('$2y$10$aa0abcdefghijklmnopqrstuv',25), 'user40@example.com', 'acheteur', '2025-01-27'),

(41, LEFT('$2y$10$bb1abcdefghijklmnopqrstuv',25), 'user41@example.com', 'acheteur', '2025-01-28'),
(42, LEFT('$2y$10$cc2abcdefghijklmnopqrstuv',25), 'user42@example.com', 'acheteur', '2025-01-28'),
(43, LEFT('$2y$10$dd3abcdefghijklmnopqrstuv',25), 'user43@example.com', 'acheteur', '2025-01-28'),
(44, LEFT('$2y$10$ee4abcdefghijklmnopqrstuv',25), 'user44@example.com', 'acheteur', '2025-01-29'),
(45, LEFT('$2y$10$ff5abcdefghijklmnopqrstuv',25), 'user45@example.com', 'acheteur', '2025-01-29'),

-- ======= ADMINS =======
(46, LEFT('$2y$10$admin1abcdefghijklmnopqr',25), 'admin1@example.com', 'administrateur', '2025-01-30'),
(47, LEFT('$2y$10$admin2abcdefghijklmnopqr',25), 'admin2@example.com', 'administrateur', '2025-01-30'),
(48, LEFT('$2y$10$admin3abcdefghijklmnopqr',25), 'admin3@example.com', 'administrateur', '2025-01-30'),
(49, LEFT('$2y$10$admin4abcdefghijklmnopqr',25), 'admin4@example.com', 'administrateur', '2025-01-31'),
(50, LEFT('$2y$10$admin5abcdefghijklmnopqr',25), 'admin5@example.com', 'administrateur', '2025-01-31');

/* ============================================================
   // LES INSERT : CLIENT
   ============================================================ */

INSERT INTO CLIENT 
(idClient, CivilitéClient, NomClient, PrenomClient, TelClient, DatenClient, NumAdrClient, VoieAdrClient, CompAdrClient, CodePosteAdrClient, VilleClient, pointsFideliteClient, idUser)
VALUES
(1, 'M.', 'Dupont', 'Jean', '0612345678', '1985-03-12', 12, 'Rue de la Paix', NULL, '75001', 'Paris', 34, 1),
(2, 'Mme', 'Martin', 'Sophie', '0623456789', '1990-07-22', 8, 'Avenue Victor Hugo', 'Appt 3', '75116', 'Paris', 12, 2),
(3, 'M.', 'Bernard', 'Luc', '0634567890', '1978-11-05', 15, 'Boulevard Saint-Germain', NULL, '75005', 'Paris', 56, 3),
(4, 'Mme', 'Petit', 'Claire', '0645678901', '1995-02-17', 22, 'Rue de la République', NULL, '69001', 'Lyon', 20, 4),
(5, 'M.', 'Durand', 'Pierre', '0656789012', '1982-08-30', 3, 'Rue de la Liberté', NULL, '13001', 'Marseille', 45, 5),
(6, 'Mme', 'Lefevre', 'Emma', '0667890123', '1993-12-11', 7, 'Rue Lafayette', NULL, '69002', 'Lyon', 5, 6),
(7, 'M.', 'Moreau', 'Antoine', '0678901234', '1980-06-25', 18, 'Rue Nationale', NULL, '59000', 'Lille', 60, 7),
(8, 'Mme', 'Simon', 'Julie', '0689012345', '1992-09-10', 5, 'Rue de la Gare', NULL, '44000', 'Nantes', 22, 8),
(9, 'M.', 'Michel', 'Julien', '0690123456', '1987-04-03', 10, 'Avenue de la République', NULL, '31000', 'Toulouse', 15, 9),
(10, 'Mme', 'Thomas', 'Laura', '0601234567', '1991-01-20', 14, 'Rue Victor Hugo', NULL, '67000', 'Strasbourg', 8, 10),
(11, 'M.', 'Robert', 'Alexandre', '0612345670', '1984-10-14', 11, 'Boulevard Voltaire', NULL, '75011', 'Paris', 50, 11),
(12, 'Mme', 'Richard', 'Camille', '0623456781', '1996-05-29', 6, 'Rue de Lille', NULL, '59000', 'Lille', 30, 12),
(13, 'M.', 'Petit', 'Hugo', '0634567892', '1988-07-12', 9, 'Avenue Jean Jaurès', NULL, '75019', 'Paris', 12, 13),
(14, 'Mme', 'Durand', 'Manon', '0645678903', '1994-03-03', 4, 'Rue des Fleurs', NULL, '13002', 'Marseille', 27, 14),
(15, 'M.', 'Lemoine', 'Thomas', '0656789014', '1983-12-18', 2, 'Rue Carnot', NULL, '69003', 'Lyon', 42, 15),
(16, 'Mme', 'Faure', 'Chloé', '0667890125', '1997-09-07', 13, 'Rue de la Paix', NULL, '75002', 'Paris', 7, 16),
(17, 'M.', 'Mercier', 'David', '0678901236', '1981-11-21', 17, 'Boulevard de la République', NULL, '13003', 'Marseille', 35, 17),
(18, 'Mme', 'Garnier', 'Marie', '0689012347', '1995-06-02', 19, 'Rue des Lilas', NULL, '44000', 'Nantes', 18, 18),
(19, 'M.', 'Chevalier', 'Nicolas', '0690123458', '1986-08-14', 20, 'Avenue du Général Leclerc', NULL, '75014', 'Paris', 40, 19),
(20, 'Mme', 'François', 'Sarah', '0601234569', '1993-04-26', 16, 'Rue de l’Église', NULL, '69004', 'Lyon', 11, 20),
(21, 'M.', 'Blanc', 'Maxime', '0612345671', '1982-02-09', 12, 'Rue des Champs', NULL, '31000', 'Toulouse', 28, 21),
(22, 'Mme', 'Gauthier', 'Elodie', '0623456782', '1990-07-15', 8, 'Boulevard Saint-Michel', NULL, '75006', 'Paris', 22, 22),
(23, 'M.', 'Garcia', 'Vincent', '0634567893', '1989-01-30', 21, 'Rue du Château', NULL, '13004', 'Marseille', 16, 23),
(24, 'Mme', 'Roux', 'Julie', '0645678904', '1992-10-10', 23, 'Rue des Acacias', NULL, '69005', 'Lyon', 9, 24),
(25, 'M.', 'David', 'Kevin', '0656789015', '1985-05-05', 24, 'Rue Pasteur', NULL, '59001', 'Lille', 33, 25),
(26, 'Mme', 'Bertrand', 'Inès', '0667890126', '1991-11-19', 25, 'Rue Victor Hugo', NULL, '67001', 'Strasbourg', 14, 26),
(27, 'M.', 'Morel', 'Julien', '0678901237', '1983-03-22', 26, 'Rue de Lyon', NULL, '44001', 'Nantes', 20, 27),
(28, 'Mme', 'Laurent', 'Camille', '0689012348', '1994-12-28', 27, 'Boulevard de l’Indépendance', NULL, '75020', 'Paris', 31, 28),
(29, 'M.', 'Simon', 'Romain', '0690123459', '1987-06-11', 28, 'Rue de la Gare', NULL, '31001', 'Toulouse', 19, 29),
(30, 'Mme', 'Michel', 'Lucie', '0601234570', '1996-09-04', 29, 'Rue des Jardins', NULL, '13005', 'Marseille', 25, 30),
(31, 'M.', 'Lefevre', 'Paul', '0612345672', '1980-01-18', 30, 'Avenue des Champs-Élysées', NULL, '75008', 'Paris', 37, 31),
(32, 'Mme', 'Moreau', 'Alice', '0623456783', '1993-07-23', 31, 'Rue du Moulin', NULL, '69006', 'Lyon', 13, 32),
(33, 'M.', 'Girard', 'Marc', '0634567894', '1988-11-01', 32, 'Boulevard de la Liberté', NULL, '59002', 'Lille', 21, 33),
(34, 'Mme', 'Andre', 'Léa', '0645678905', '1995-03-14', 33, 'Rue de Paris', NULL, '44002', 'Nantes', 7, 34),
(35, 'M.', 'Lemoine', 'Damien', '0656789016', '1984-08-20', 34, 'Rue Jean Jaurès', NULL, '13006', 'Marseille', 29, 35),
(36, 'Mme', 'Fabre', 'Julie', '0667890127', '1992-05-07', 35, 'Rue Victor Hugo', NULL, '67002', 'Strasbourg', 5, 36),
(37, 'M.', 'Gautier', 'Sébastien', '0678901238', '1986-12-12', 36, 'Rue Lafayette', NULL, '69007', 'Lyon', 18, 37),
(38, 'Mme', 'Perrin', 'Émilie', '0689012349', '1994-09-17', 37, 'Rue des Fleurs', NULL, '75003', 'Paris', 27, 38),
(39, 'M.', 'Renaud', 'Olivier', '0690123460', '1989-02-02', 38, 'Rue de la Paix', NULL, '31002', 'Toulouse', 10, 39),
(40, 'Mme', 'Blanchard', 'Julie', '0601234571', '1991-06-29', 39, 'Rue de l’Église', NULL, '13007', 'Marseille', 22, 40),
(41, 'M.', 'Carre', 'Julien', '0612345673', '1983-09-09', 40, 'Boulevard Voltaire', NULL, '75010', 'Paris', 38, 41),
(42, 'Mme', 'Chevalier', 'Clara', '0623456784', '1990-12-21', 41, 'Rue de Lyon', NULL, '69008', 'Lyon', 16, 42),
(43, 'M.', 'Garnier', 'Alexis', '0634567895', '1987-04-30', 42, 'Rue de la République', NULL, '13008', 'Marseille', 24, 43),
(44, 'Mme', 'Fernandez', 'Camille', '0645678906', '1995-08-12', 43, 'Rue des Lilas', NULL, '44003', 'Nantes', 19, 44),
(45, 'M.', 'Dupuis', 'Mathieu', '0656789017', '1985-11-27', 44, 'Rue Pasteur', NULL, '59003', 'Lille', 32, 45);


/* ============================================================
   // LES INSERT : COMMANDES (100) — placées après les INSERT UTILISATEURS
   Certains clients peuvent ne pas avoir de commande (ex. idClient 3,7,15)
   ============================================================ */
INSERT INTO COMMANDE (idCommande, dateCommande, statutCommande, modeLivraison, montantHT, montantTVA, montantTotal, tauxTVA, remise, idClient, idPaiement)
SELECT 1,'2025-11-01','A payé','Domicile',19.99,19.99*0.20,19.99 + 19.99*0.20 - 0.00,0.20,0.00,1,NULL
UNION ALL SELECT 2,'2025-11-01','Payé','PointRelais',49.90,49.90*0.20,49.90 + 49.90*0.20 - 0.00,0.20,0.00,2,NULL
UNION ALL SELECT 3,'2025-11-02','A payé','Domicile',120.00,120.00*0.20,120.00 + 120.00*0.20 - 0.00,0.20,0.00,4,NULL
UNION ALL SELECT 4,'2025-11-02','Payé','Domicile',320.00,320.00*0.20,320.00 + 320.00*0.20 - 10.00,0.20,10.00,5,NULL
UNION ALL SELECT 5,'2025-11-03','A payé','PointRelais',780.00,780.00*0.20,780.00 + 780.00*0.20 - 0.00,0.20,0.00,6,NULL
UNION ALL SELECT 6,'2025-11-03','Payé','Domicile',1450.00,1450.00*0.20,1450.00 + 1450.00*0.20 - 25.00,0.20,25.00,8,NULL
UNION ALL SELECT 7,'2025-11-04','A payé','PointRelais',2340.00,2340.00*0.20,2340.00 + 2340.00*0.20 - 0.00,0.20,0.00,9,NULL
UNION ALL SELECT 8,'2025-11-04','Payé','Domicile',890.00,890.00*0.20,890.00 + 890.00*0.20 - 0.00,0.20,0.00,10,NULL
UNION ALL SELECT 9,'2025-11-05','A payé','PointRelais',389.99,389.99*0.20,389.99 + 389.99*0.20 - 5.00,0.20,5.00,11,NULL
UNION ALL SELECT 10,'2025-11-05','Payé','Domicile',15.00,15.00*0.20,15.00 + 15.00*0.20 - 0.00,0.20,0.00,12,NULL
UNION ALL SELECT 11,'2025-11-06','A payé','Domicile',19.99,19.99*0.20,19.99 + 19.99*0.20 - 0.00,0.20,0.00,13,NULL
UNION ALL SELECT 12,'2025-11-06','Payé','PointRelais',49.90,49.90*0.20,49.90 + 49.90*0.20 - 0.00,0.20,0.00,14,NULL
UNION ALL SELECT 13,'2025-11-07','A payé','Domicile',120.00,120.00*0.20,120.00 + 120.00*0.20 - 0.00,0.20,0.00,16,NULL
UNION ALL SELECT 14,'2025-11-07','Payé','PointRelais',320.00,320.00*0.20,320.00 + 320.00*0.20 - 10.00,0.20,10.00,17,NULL
UNION ALL SELECT 15,'2025-11-08','A payé','Domicile',780.00,780.00*0.20,780.00 + 780.00*0.20 - 0.00,0.20,0.00,18,NULL
UNION ALL SELECT 16,'2025-11-08','Payé','PointRelais',1450.00,1450.00*0.20,1450.00 + 1450.00*0.20 - 25.00,0.20,25.00,19,NULL
UNION ALL SELECT 17,'2025-11-09','A payé','Domicile',2340.00,2340.00*0.20,2340.00 + 2340.00*0.20 - 0.00,0.20,0.00,20,NULL
UNION ALL SELECT 18,'2025-11-09','Payé','PointRelais',890.00,890.00*0.20,890.00 + 890.00*0.20 - 0.00,0.20,0.00,21,NULL
UNION ALL SELECT 19,'2025-11-10','A payé','Domicile',389.99,389.99*0.20,389.99 + 389.99*0.20 - 5.00,0.20,5.00,1,NULL
UNION ALL SELECT 20,'2025-11-10','Payé','PointRelais',15.00,15.00*0.20,15.00 + 15.00*0.20 - 0.00,0.20,0.00,2,NULL
UNION ALL SELECT 21,'2025-11-11','A payé','Domicile',19.99,19.99*0.20,19.99 + 19.99*0.20 - 0.00,0.20,0.00,4,NULL
UNION ALL SELECT 22,'2025-11-11','Payé','PointRelais',49.90,49.90*0.20,49.90 + 49.90*0.20 - 0.00,0.20,0.00,5,NULL
UNION ALL SELECT 23,'2025-11-12','A payé','Domicile',120.00,120.00*0.20,120.00 + 120.00*0.20 - 0.00,0.20,0.00,6,NULL
UNION ALL SELECT 24,'2025-11-12','Payé','Domicile',320.00,320.00*0.20,320.00 + 320.00*0.20 - 10.00,0.20,10.00,8,NULL
UNION ALL SELECT 25,'2025-11-13','A payé','PointRelais',780.00,780.00*0.20,780.00 + 780.00*0.20 - 0.00,0.20,0.00,9,NULL
UNION ALL SELECT 26,'2025-11-13','Payé','Domicile',1450.00,1450.00*0.20,1450.00 + 1450.00*0.20 - 25.00,0.20,25.00,10,NULL
UNION ALL SELECT 27,'2025-11-14','A payé','PointRelais',2340.00,2340.00*0.20,2340.00 + 2340.00*0.20 - 0.00,0.20,0.00,11,NULL
UNION ALL SELECT 28,'2025-11-14','Payé','Domicile',890.00,890.00*0.20,890.00 + 890.00*0.20 - 0.00,0.20,0.00,12,NULL
UNION ALL SELECT 29,'2025-11-15','A payé','PointRelais',389.99,389.99*0.20,389.99 + 389.99*0.20 - 5.00,0.20,5.00,13,NULL
UNION ALL SELECT 30,'2025-11-15','Payé','Domicile',15.00,15.00*0.20,15.00 + 15.00*0.20 - 0.00,0.20,0.00,14,NULL
UNION ALL SELECT 31,'2025-11-16','A payé','Domicile',19.99,19.99*0.20,19.99 + 19.99*0.20 - 0.00,0.20,0.00,16,NULL
UNION ALL SELECT 32,'2025-11-16','Payé','PointRelais',49.90,49.90*0.20,49.90 + 49.90*0.20 - 0.00,0.20,0.00,17,NULL
UNION ALL SELECT 33,'2025-11-17','A payé','Domicile',120.00,120.00*0.20,120.00 + 120.00*0.20 - 0.00,0.20,0.00,18,NULL
UNION ALL SELECT 34,'2025-11-17','Payé','PointRelais',320.00,320.00*0.20,320.00 + 320.00*0.20 - 10.00,0.20,10.00,19,NULL
UNION ALL SELECT 35,'2025-11-18','A payé','Domicile',780.00,780.00*0.20,780.00 + 780.00*0.20 - 0.00,0.20,0.00,20,NULL
UNION ALL SELECT 36,'2025-11-18','Payé','Domicile',1450.00,1450.00*0.20,1450.00 + 1450.00*0.20 - 25.00,0.20,25.00,21,NULL
UNION ALL SELECT 37,'2025-11-19','A payé','PointRelais',2340.00,2340.00*0.20,2340.00 + 2340.00*0.20 - 0.00,0.20,0.00,1,NULL
UNION ALL SELECT 38,'2025-11-19','Payé','Domicile',890.00,890.00*0.20,890.00 + 890.00*0.20 - 0.00,0.20,0.00,2,NULL
UNION ALL SELECT 39,'2025-11-20','A payé','PointRelais',389.99,389.99*0.20,389.99 + 389.99*0.20 - 5.00,0.20,5.00,4,NULL
UNION ALL SELECT 40,'2025-11-20','Payé','Domicile',15.00,15.00*0.20,15.00 + 15.00*0.20 - 0.00,0.20,0.00,5,NULL
UNION ALL SELECT 41,'2025-11-21','A payé','Domicile',19.99,19.99*0.20,19.99 + 19.99*0.20 - 0.00,0.20,0.00,6,NULL
UNION ALL SELECT 42,'2025-11-21','Payé','PointRelais',49.90,49.90*0.20,49.90 + 49.90*0.20 - 0.00,0.20,0.00,8,NULL
UNION ALL SELECT 43,'2025-11-22','A payé','Domicile',120.00,120.00*0.20,120.00 + 120.00*0.20 - 0.00,0.20,0.00,9,NULL
UNION ALL SELECT 44,'2025-11-22','Payé','PointRelais',320.00,320.00*0.20,320.00 + 320.00*0.20 - 10.00,0.20,10.00,10,NULL
UNION ALL SELECT 45,'2025-11-23','A payé','Domicile',780.00,780.00*0.20,780.00 + 780.00*0.20 - 0.00,0.20,0.00,11,NULL
UNION ALL SELECT 46,'2025-11-23','Payé','Domicile',1450.00,1450.00*0.20,1450.00 + 1450.00*0.20 - 25.00,0.20,25.00,12,NULL
UNION ALL SELECT 47,'2025-11-24','A payé','PointRelais',2340.00,2340.00*0.20,2340.00 + 2340.00*0.20 - 0.00,0.20,0.00,13,NULL
UNION ALL SELECT 48,'2025-11-24','Payé','Domicile',890.00,890.00*0.20,890.00 + 890.00*0.20 - 0.00,0.20,0.00,14,NULL
UNION ALL SELECT 49,'2025-11-25','A payé','PointRelais',389.99,389.99*0.20,389.99 + 389.99*0.20 - 5.00,0.20,5.00,16,NULL
UNION ALL SELECT 50,'2025-11-25','Payé','Domicile',15.00,15.00*0.20,15.00 + 15.00*0.20 - 0.00,0.20,0.00,17,NULL
UNION ALL SELECT 51,'2025-11-26','A payé','Domicile',19.99,19.99*0.20,19.99 + 19.99*0.20 - 0.00,0.20,0.00,18,NULL
UNION ALL SELECT 52,'2025-11-26','Payé','PointRelais',49.90,49.90*0.20,49.90 + 49.90*0.20 - 0.00,0.20,0.00,19,NULL
UNION ALL SELECT 53,'2025-11-27','A payé','Domicile',120.00,120.00*0.20,120.00 + 120.00*0.20 - 0.00,0.20,0.00,20,NULL
UNION ALL SELECT 54,'2025-11-27','Payé','Domicile',320.00,320.00*0.20,320.00 + 320.00*0.20 - 10.00,0.20,10.00,21,NULL
UNION ALL SELECT 55,'2025-11-28','A payé','PointRelais',780.00,780.00*0.20,780.00 + 780.00*0.20 - 0.00,0.20,0.00,1,NULL
UNION ALL SELECT 56,'2025-11-28','Payé','Domicile',1450.00,1450.00*0.20,1450.00 + 1450.00*0.20 - 25.00,0.20,25.00,2,NULL
UNION ALL SELECT 57,'2025-11-29','A payé','PointRelais',2340.00,2340.00*0.20,2340.00 + 2340.00*0.20 - 0.00,0.20,0.00,4,NULL
UNION ALL SELECT 58,'2025-11-29','Payé','Domicile',890.00,890.00*0.20,890.00 + 890.00*0.20 - 0.00,0.20,0.00,5,NULL
UNION ALL SELECT 59,'2025-11-30','A payé','PointRelais',389.99,389.99*0.20,389.99 + 389.99*0.20 - 5.00,0.20,5.00,6,NULL
UNION ALL SELECT 60,'2025-11-30','Payé','Domicile',15.00,15.00*0.20,15.00 + 15.00*0.20 - 0.00,0.20,0.00,8,NULL
UNION ALL SELECT 61,'2025-12-01','A payé','Domicile',19.99,19.99*0.20,19.99 + 19.99*0.20 - 0.00,0.20,0.00,9,NULL
UNION ALL SELECT 62,'2025-12-01','Payé','PointRelais',49.90,49.90*0.20,49.90 + 49.90*0.20 - 0.00,0.20,0.00,10,NULL
UNION ALL SELECT 63,'2025-12-02','A payé','Domicile',120.00,120.00*0.20,120.00 + 120.00*0.20 - 0.00,0.20,0.00,11,NULL
UNION ALL SELECT 64,'2025-12-02','Payé','PointRelais',320.00,320.00*0.20,320.00 + 320.00*0.20 - 10.00,0.20,10.00,12,NULL
UNION ALL SELECT 65,'2025-12-03','A payé','Domicile',780.00,780.00*0.20,780.00 + 780.00*0.20 - 0.00,0.20,0.00,13,NULL
UNION ALL SELECT 66,'2025-12-03','Payé','Domicile',1450.00,1450.00*0.20,1450.00 + 1450.00*0.20 - 25.00,0.20,25.00,14,NULL
UNION ALL SELECT 67,'2025-12-04','A payé','PointRelais',2340.00,2340.00*0.20,2340.00 + 2340.00*0.20 - 0.00,0.20,0.00,16,NULL
UNION ALL SELECT 68,'2025-12-04','Payé','Domicile',890.00,890.00*0.20,890.00 + 890.00*0.20 - 0.00,0.20,0.00,17,NULL
UNION ALL SELECT 69,'2025-12-05','A payé','PointRelais',389.99,389.99*0.20,389.99 + 389.99*0.20 - 5.00,0.20,5.00,18,NULL
UNION ALL SELECT 70,'2025-12-05','Payé','Domicile',15.00,15.00*0.20,15.00 + 15.00*0.20 - 0.00,0.20,0.00,19,NULL
UNION ALL SELECT 71,'2025-12-06','A payé','Domicile',19.99,19.99*0.20,19.99 + 19.99*0.20 - 0.00,0.20,0.00,20,NULL
UNION ALL SELECT 72,'2025-12-06','Payé','PointRelais',49.90,49.90*0.20,49.90 + 49.90*0.20 - 0.00,0.20,0.00,21,NULL
UNION ALL SELECT 73,'2025-12-07','A payé','Domicile',120.00,120.00*0.20,120.00 + 120.00*0.20 - 0.00,0.20,0.00,1,NULL
UNION ALL SELECT 74,'2025-12-07','Payé','Domicile',320.00,320.00*0.20,320.00 + 320.00*0.20 - 10.00,0.20,10.00,2,NULL
UNION ALL SELECT 75,'2025-12-07','A payé','PointRelais',780.00,780.00*0.20,780.00 + 780.00*0.20 - 0.00,0.20,0.00,4,NULL
UNION ALL SELECT 76,'2025-12-07','Payé','Domicile',1450.00,1450.00*0.20,1450.00 + 1450.00*0.20 - 25.00,0.20,25.00,5,NULL
UNION ALL SELECT 77,'2025-12-08','A payé','PointRelais',2340.00,2340.00*0.20,2340.00 + 2340.00*0.20 - 0.00,0.20,0.00,6,NULL
UNION ALL SELECT 78,'2025-12-08','Payé','Domicile',890.00,890.00*0.20,890.00 + 890.00*0.20 - 0.00,0.20,0.00,8,NULL
UNION ALL SELECT 79,'2025-12-08','A payé','PointRelais',389.99,389.99*0.20,389.99 + 389.99*0.20 - 5.00,0.20,5.00,9,NULL
UNION ALL SELECT 80,'2025-12-08','Payé','Domicile',15.00,15.00*0.20,15.00 + 15.00*0.20 - 0.00,0.20,0.00,10,NULL
UNION ALL SELECT 81,'2025-12-08','A payé','Domicile',19.99,19.99*0.20,19.99 + 19.99*0.20 - 0.00,0.20,0.00,11,NULL
UNION ALL SELECT 82,'2025-12-08','Payé','PointRelais',49.90,49.90*0.20,49.90 + 49.90*0.20 - 0.00,0.20,0.00,12,NULL
UNION ALL SELECT 83,'2025-12-08','A payé','Domicile',120.00,120.00*0.20,120.00 + 120.00*0.20 - 0.00,0.20,0.00,13,NULL
UNION ALL SELECT 84,'2025-12-08','Payé','PointRelais',320.00,320.00*0.20,320.00 + 320.00*0.20 - 10.00,0.20,10.00,14,NULL
UNION ALL SELECT 85,'2025-12-08','A payé','Domicile',780.00,780.00*0.20,780.00 + 780.00*0.20 - 0.00,0.20,0.00,16,NULL
UNION ALL SELECT 86,'2025-12-08','Payé','Domicile',1450.00,1450.00*0.20,1450.00 + 1450.00*0.20 - 25.00,0.20,25.00,17,NULL
UNION ALL SELECT 87,'2025-12-08','A payé','PointRelais',2340.00,2340.00*0.20,2340.00 + 2340.00*0.20 - 0.00,0.20,0.00,18,NULL
UNION ALL SELECT 88,'2025-12-08','Payé','Domicile',890.00,890.00*0.20,890.00 + 890.00*0.20 - 0.00,0.20,0.00,19,NULL
UNION ALL SELECT 89,'2025-12-08','A payé','PointRelais',389.99,389.99*0.20,389.99 + 389.99*0.20 - 5.00,0.20,5.00,20,NULL
UNION ALL SELECT 90,'2025-12-08','Payé','Domicile',15.00,15.00*0.20,15.00 + 15.00*0.20 - 0.00,0.20,0.00,21,NULL
UNION ALL SELECT 91,'2025-12-08','A payé','Domicile',19.99,19.99*0.20,19.99 + 19.99*0.20 - 0.00,0.20,0.00,1,NULL
UNION ALL SELECT 92,'2025-12-08','Payé','PointRelais',49.90,49.90*0.20,49.90 + 49.90*0.20 - 0.00,0.20,0.00,2,NULL
UNION ALL SELECT 93,'2025-12-08','A payé','Domicile',120.00,120.00*0.20,120.00 + 120.00*0.20 - 0.00,0.20,0.00,4,NULL
UNION ALL SELECT 94,'2025-12-08','Payé','Domicile',320.00,320.00*0.20,320.00 + 320.00*0.20 - 10.00,0.20,10.00,5,NULL
UNION ALL SELECT 95,'2025-12-08','A payé','PointRelais',780.00,780.00*0.20,780.00 + 780.00*0.20 - 0.00,0.20,0.00,6,NULL
UNION ALL SELECT 96,'2025-12-08','Payé','Domicile',1450.00,1450.00*0.20,1450.00 + 1450.00*0.20 - 25.00,0.20,25.00,8,NULL
UNION ALL SELECT 97,'2025-12-08','A payé','PointRelais',2340.00,2340.00*0.20,2340.00 + 2340.00*0.20 - 0.00,0.20,0.00,9,NULL
UNION ALL SELECT 98,'2025-12-08','Payé','Domicile',890.00,890.00*0.20,890.00 + 890.00*0.20 - 0.00,0.20,0.00,10,NULL
UNION ALL SELECT 99,'2025-12-08','A payé','PointRelais',389.99,389.99*0.20,389.99 + 389.99*0.20 - 5.00,0.20,5.00,11,NULL
UNION ALL SELECT 100,'2025-12-08','Payé','Domicile',15.00,15.00*0.20,15.00 + 15.00*0.20 - 0.00,0.20,0.00,12,NULL
;
















/* CONSIGNE : Pour chaque commande une moyenne d’environ 5 produits différents et pour certains une
quantité supérieure à 1*/

/* J'ai ajouté l'INSERT automatique pour 500 lignes (100 commandes × ~5 lignes chacune) 
juste après les INSERT de COMMANDE. Le script utilise une CTE récursive et récupère les 
prix depuis la table PRODUIT pour calculer prixUnitaire et sousTotal ; 
quelques quantités >1 sont réparties aléatoirement par règle (n%7 => 3, n%5 => 2). 
Colle ce bloc dans ton fichier actif juste après la section INSERT des COMMANDES et 
avant la section "LES CONTRAINTES CHECK".*/

/* ============================================================
   INSERT : LIGNE_COMMANDE (≈500 lignes — ~5 produits par commande)
   Généré par CTE récursive : idLigneCommande 1..500, idCommande 1..100
   Quantité = 3 si n%7=0, 2 si n%5=0, sinon 1
   PrixUnitaire et sousTotal récupérés depuis PRODUIT
   ============================================================ */
WITH RECURSIVE seq AS (
  SELECT 1 AS n
  UNION ALL
  SELECT n + 1 FROM seq WHERE n < 500
)
INSERT INTO LIGNE_COMMANDE (idLigneCommande, quantite, prixUnitaire, sousTotal, idCommande, idProduit)
SELECT
  n AS idLigneCommande,
  CASE WHEN (n % 7) = 0 THEN 3 WHEN (n % 5) = 0 THEN 2 ELSE 1 END AS quantite,
  p.prixProduit AS prixUnitaire,
  (CASE WHEN (n % 7) = 0 THEN 3 WHEN (n % 5) = 0 THEN 2 ELSE 1 END) * p.prixProduit AS sousTotal,
  FLOOR((n - 1) / 5) + 1 AS idCommande,
  MOD(n - 1, 80) + 1 AS idProduit
FROM seq
JOIN PRODUIT p ON p.idProduit = MOD(seq.n - 1, 80) + 1
ORDER BY n;

-- OU ALORS
/*
Je fournis un petit script Python qui génère 500 INSERT explicites (100 commandes × ~5 lignes) et les insère juste avant la section "LES CONTRAINTES CHECK" de ton fichier actif. Exécute-le depuis le terminal Linux de ton projet.*/

/* # Génère des INSERT explicites pour LIGNE_COMMANDE et les insère dans Script-SQL-V3.txt
# Usage : python3 generate_ligne_commande.py
# Placez ce fichier n'importe où et lancez-le; il modifie directement le fichier actif.
import re
from decimal import Decimal
from pathlib import Path

SRC = Path("/home/etudiant/Téléchargements/sae-3-01-devapp-2025-2026-g2b_2/BD-WEB/Partie-BD/Script-SQL-V3.txt")
txt = SRC.read_text(encoding="utf-8")

# Récupère prix des produits depuis les lignes INSERT INTO PRODUIT VALUES(...)
pat = re.compile(
    r"INSERT INTO PRODUIT VALUES\s*\(\s*(\d+)\s*,\s*'(?:[^']|'')*'\s*,\s*'(?:[^']|'')*'\s*,\s*([0-9]+\.[0-9]{2})",
    re.MULTILINE
)
prices = {int(m.group(1)): Decimal(m.group(2)) for m in pat.finditer(txt)}

# Génère 500 INSERTs explicites
lines = []
lines.append("/* ============================================================\n   INSERT : LIGNE_COMMANDE (500 lignes explicites)\n   Généré automatiquement\n   ============================================================ */\n")
for n in range(1, 501):
    quantite = 3 if (n % 7) == 0 else 2 if (n % 5) == 0 else 1
    idCommande = ((n - 1) // 5) + 1
    idProduit = ((n - 1) % 80) + 1
    prix = prices.get(idProduit, Decimal("0.00"))
    sous = prix * quantite
    lines.append(
        f"INSERT INTO LIGNE_COMMANDE (idLigneCommande, quantite, prixUnitaire, sousTotal, idCommande, idProduit) VALUES "
        f"({n}, {quantite}, {prix:.2f}, {sous:.2f}, {idCommande}, {idProduit});\n"
    )

insertion_block = "".join(lines) + "\n"

# Insère avant la section LES CONTRAINTES CHECK si trouvée, sinon ajoute à la fin
marker = "/* ============================================================\n   // LES CONTRAINTES CHECK"
pos = txt.find(marker)
if pos != -1:
    new_txt = txt[:pos] + insertion_block + txt[pos:]
else:
    new_txt = txt + "\n" + insertion_block

SRC.write_text(new_txt, encoding="utf-8")
print("OK: 500 INSERTs générés et insérés dans", SRC)*/


/* CONSIGNE : J'ai oublé de le préciser mais Il sera nécessaire pour les commandes de conserver les règlements (paiements)*/
/* Ceci est un bloc qui crée les paiements à partir des commandes insérées puis lie chaque commande à son paiement. Colle/merge ce patch dans ton fichier actif (après le bloc INSERT INTO COMMANDE et avant l'INSERT des LIGNE_COMMANDE).*/
/* ============================================================
   -- GENERER LES PAIEMENTS ET LIER AUX COMMANDES
   ============================================================ */

-- Insère un enregistrement de paiement par commande (idPaiement = idCommande)
INSERT INTO PAIEMENT (idPaiement, typePaiement, montant, datePaiement)
SELECT
  idCommande AS idPaiement,
  CASE WHEN (idCommande % 3) = 1 THEN 'Carte' WHEN (idCommande % 3) = 2 THEN 'Paypal' ELSE 'Virement' END AS typePaiement,
  montantTotal AS montant,
  -- si commande déjà "Payé" on met la dateCommande, sinon dateCommande+1 (ex: règlement en attente)
  CASE WHEN statutCommande = 'Payé' THEN dateCommande ELSE DATE_ADD(dateCommande, INTERVAL 1 DAY) END AS datePaiement
FROM COMMANDE;

-- Lie les commandes à leur paiement (idPaiement = idCommande)
UPDATE COMMANDE
SET idPaiement = idCommande
WHERE idPaiement IS NULL;














/* ============================================================
   // LES CONTRAINTES CHECK
   ============================================================ */

ALTER TABLE UTILISATEUR
ADD CONSTRAINT chk_roleUser
CHECK (roleUser IN ('acheteur', 'administrateur'));

ALTER TABLE LIVRAISON
ADD CONSTRAINT chk_typeLivraison
CHECK (typeLivraison IN ('Domicile','PointRelais'));

ALTER TABLE LIVRAISON
ADD CONSTRAINT chk_statutLivraison
CHECK (statutLivraison IN ('En préparation','En cours de livraison','Livré'));

ALTER TABLE PAIEMENT
ADD CONSTRAINT chk_typePaiement
CHECK (typePaiement IN ('Carte','Paypal','Virement'));

ALTER TABLE COMMANDE
ADD CONSTRAINT chk_statutCommande
CHECK (statutCommande IN ('A payé','Payé'));

ALTER TABLE COMMANDE
ADD CONSTRAINT chk_montantTotal
CHECK (montantTotal >= 0);

ALTER TABLE COMPOSITION_PRODUIT
ADD CONSTRAINT chk_produit_diff
CHECK (idProduitParent <> idProduitEnfant);



/* ============================================================
   INSERT : AVIS (20) — chaque avis a une réponse (est-ce que chaque avis principal ne devrait pas avoir genre 20 réponses de réaction à l'avis ?) 
   ============================================================ */
INSERT INTO AVIS (idAvis, note, commentaire, dateAvis, reponse, dateReponse, photoAvis, idProduit, idClient) VALUES
(1, 5, 'Excalibur est incroyable, tranchant parfait et très réactive.', '2025-11-10', 'Merci pour votre retour ! Heureux que l''épée vous plaise.', '2025-11-11', NULL, 1, 1),
(2, 4, 'Durandal est solide mais un peu lourde pour moi.', '2025-11-11', 'Nous prenons note du poids, merci pour le commentaire.', '2025-11-12', NULL, 2, 2),
(3, 5, 'Le baton du druide est magnifique et très efficace pour mes rituels.', '2025-11-12', 'Ravi que le bâton convienne à vos rituels.', '2025-11-12', NULL, 3, 3),
(4, 3, 'Lame de Glace super esthétique, attention au froid (livraison bien emballée).', '2025-11-13', 'Merci, nous avons renforcé le packaging pour les articles sensibles.', '2025-11-14', NULL, 4, 4),
(5, 1, 'Epee des Ames Perdues a des effets étranges, ne recommande pas.', '2025-11-13', 'Désolé pour l''expérience — contactez le support pour échange.', '2025-11-14', NULL, 5, 5),
(6, 5, 'Tranchant de Lumiere a sauvé ma partie, performance exceptionnelle.', '2025-11-14', 'Merci pour ce retour lumineux !', '2025-11-15', NULL, 6, 6),
(7, 4, 'Arc de la Lune d''Argent très précis, portée excellente.', '2025-11-15', 'Merci, la précision est un point fort de ce modèle.', '2025-11-16', NULL, 7, 7),
(8, 5, 'Arc du Chasseur Divin : tir parfait et design sublime.', '2025-11-15', 'Content que tout fonctionne bien pour vous.', '2025-11-16', NULL, 8, 8),
(9, 2, 'Arc des Vents glisse et corde fragile, à renforcer.', '2025-11-16', 'Nous transmettons votre remarque au fabricant.', '2025-11-17', NULL, 9, 9),
(10, 4, 'Armure du Dragon Noir très protectrice mais chère.', '2025-11-17', 'Valeur et protection sont élevées — merci pour l''avis.', '2025-11-18', NULL, 11, 10),
(11, 5, 'Harnois de Mithril ultra léger, inoubliable.', '2025-11-18', 'Merci, c''est un produit rare.', '2025-11-19', NULL, 12, 11),
(12, 4, 'Bouclier de l''Aube protège bien et bel effet lumineux.', '2025-11-19', 'Heureux que le bouclier vous convienne.', '2025-11-20', NULL, 16, 12),
(13, 5, 'Anneau de Domination : esthétique et puissant (usage responsable).', '2025-11-20', 'Merci pour votre retour — usage responsable conseillé.', '2025-11-20', NULL, 19, 13),
(14, 3, 'Anneau d''Invisibilite fonctionne mais durée courte.', '2025-11-21', 'Nous travaillons sur l''équilibrage de la durée.', '2025-11-22', NULL, 20, 14),
(15, 5, 'Collier de Protection m''a évité plusieurs malus, parfait.', '2025-11-22', 'Très heureux d''entendre cela, bon usage.', '2025-11-23', NULL, 24, 15),
(16, 4, 'Necronomicon effrayant mais fascinant, attention contenu.', '2025-11-23', 'Avertissement important affiché, merci pour la vigilance.', '2025-11-24', NULL, 27, 16),
(17, 5, 'Codex du Feu : sorts puissants et livre de qualité.', '2025-11-24', 'Merci, profitez bien des incantations.', '2025-11-25', NULL, 30, 17),
(18, 2, 'Graal Sacre reçu endommagé (emballage insuffisant).', '2025-11-25', 'Désolé — merci de contacter le support pour réexpédition.', '2025-11-26', NULL, 35, 18),
(19, 5, 'Potion de Vie Majeure a sauvé mon groupe, efficacité top.', '2025-11-26', 'Heureux d''avoir pu aider !', '2025-11-27', NULL, 51, 19),
(20, 4, 'Flute du Vent Eternel son cristallin impressionnant.', '2025-11-27', 'Merci pour cet excellent retour.', '2025-11-28', NULL, 59, 20;

