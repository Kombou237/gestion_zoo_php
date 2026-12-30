CREATE TABLE ESPECE (
    Id_Especes INT,
    Nom_Latin VARCHAR(100) NOT NULL,
    Nom_Usuel VARCHAR(100) NOT NULL,
    Menacee VARCHAR(3) CONSTRAINT chk_menacee CHECK (Menacee IN ('OUI', 'NON')),
    CONSTRAINT pk_espece PRIMARY KEY(Id_Especes)
);

CREATE TABLE EMPLOI (
    Id_Emploi INT,
    Libelle_emploi VARCHAR(50) NOT NULL,
    CONSTRAINT pk_emploi PRIMARY KEY(Id_Emploi)
);

CREATE TABLE ZONE (
    Num_Zone INT,
    Nom_Zone VARCHAR(50) NOT NULL,
    CONSTRAINT pk_zone PRIMARY KEY(Num_Zone)
);

CREATE TABLE PARTICULARITE (
    Num_Particularite INT,
    description VARCHAR(200) NOT NULL,
    CONSTRAINT pk_particularite PRIMARY KEY(Num_Particularite)
);

CREATE TABLE PRESTATAIRE (
    Id_prestataire INT, 
    Nom_Entreprise VARCHAR(100) NOT NULL,
    Telephone VARCHAR(20),
    Adresse VARCHAR(255),
    CONSTRAINT pk_prestataire PRIMARY KEY(Id_prestataire)
);

CREATE TABLE VISITEUR (
    Id_Visiteur INT,
    Nom_visiteur VARCHAR(50) NOT NULL,
    Prenom_visiteur VARCHAR(50) NOT NULL,
    Email VARCHAR(150) UNIQUE,
    CONSTRAINT pk_visiteur PRIMARY KEY(Id_Visiteur)
);

CREATE TABLE NIVEAU (
    Id_Niveau INT, 
    libelle_niveau VARCHAR(50) NOT NULL,
    CONSTRAINT pk_niveau PRIMARY KEY(Id_Niveau)
);

CREATE TABLE PRESTATION (
    Id_Prestation INT ,
    libelle_prestation VARCHAR(150) NOT NULL,
    CONSTRAINT pk_prestation PRIMARY KEY(Id_Prestation)
);
CREATE TABLE ENCLO (
    Num_Enclo INT, 
    Latitude DECIMAL(9,6),
    Longitude DECIMAL(9,6),
    Surface DECIMAL(7,2),
    Num_Zone INT,
    CONSTRAINT pk_enclo PRIMARY KEY(Num_Enclo),
    CONSTRAINT chk_surface CHECK (surface > 0),
    CONSTRAINT fk_enclo_zone FOREIGN KEY (Num_Zone) REFERENCES ZONE(Num_Zone) ON DELETE SET NULL
);

CREATE TABLE PERSONNEL (
    Id_Personnel INT, 
    Nom_personnel VARCHAR(50) NOT NULL,
    Prenom_personnel VARCHAR(50) NOT NULL,
    Mot_de_Passe VARCHAR(255) NOT NULL,
    Num_Zone INT,
    Id_Personnel_Soigneur_Chef INT,
    CONSTRAINT pk_personnel PRIMARY KEY(Id_Personnel),
    CONSTRAINT fk_perso_zone FOREIGN KEY (Num_Zone) REFERENCES ZONE(Num_Zone) ON DELETE SET NULL,
    CONSTRAINT fk_perso_Soigneur_Chef FOREIGN KEY (Id_Personnel_Soigneur_Chef) REFERENCES PERSONNEL(Id_Personnel) ON DELETE SET NULL
);

CREATE TABLE ANIMAL (
    Id_Animal VARCHAR(50),
    Nom_animal VARCHAR(50) NOT NULL,
    Date_de_naissance DATE,
    Poids DECIMAL(6,2),
    Regime_alimentaire VARCHAR(50),
    Id_Especes INT NOT NULL,
    Num_Enclo INT,
    Id_Personnel INT,
    CONSTRAINT pk_animal PRIMARY KEY(Id_Animal),
    CONSTRAINT fk_animal_espece FOREIGN KEY (Id_Especes) REFERENCES ESPECE(Id_Especes),
    CONSTRAINT fk_animal_enclo FOREIGN KEY (Num_Enclo) REFERENCES ENCLO(Num_Enclo) ON DELETE SET NULL,
    CONSTRAINT fk_animal_personnel FOREIGN KEY (Id_Personnel) REFERENCES PERSONNEL(Id_Personnel) ON DELETE SET NULL
);

CREATE TABLE BOUTIQUE (
    Num_Boutique INT,
    Nom_Boutique VARCHAR(100) NOT NULL,
    Type_Boutique VARCHAR(50),
    Num_Zone INT,
    Id_Personnel INT,
    CONSTRAINT pk_boutique PRIMARY KEY(Num_Boutique),
    CONSTRAINT fk_boutique_zone FOREIGN KEY (Num_Zone) REFERENCES ZONE(Num_Zone) ON DELETE SET NULL,
    CONSTRAINT fk_boutique_gerant FOREIGN KEY (Id_Personnel) REFERENCES PERSONNEL(Id_Personnel) ON DELETE SET NULL
);

CREATE TABLE REMPLACER (
    Id_Personnel INT,
    Id_Animal VARCHAR(50),
    Date_debut DATE,
    Date_fin DATE,
    CONSTRAINT pk_remplacer PRIMARY KEY (Id_Personnel,Id_Animal),
    CONSTRAINT fk_remp_perso FOREIGN KEY (Id_Personnel) REFERENCES PERSONNEL(Id_Personnel) ON DELETE CASCADE,
    CONSTRAINT fk_remp_animal FOREIGN KEY (Id_Animal) REFERENCES ANIMAL(Id_Animal) ON DELETE CASCADE
);

CREATE TABLE EST_PARENT_DE (
    Id_Animal_parent VARCHAR(50),
    Id_Animal_enfant VARCHAR(50),
    CONSTRAINT pk_est_parent PRIMARY KEY (Id_Animal_Parent,Id_Animal_Enfant),
    CONSTRAINT fk_parent FOREIGN KEY (Id_Animal_Parent) REFERENCES ANIMAL(Id_Animal) ON DELETE CASCADE,
    CONSTRAINT fk_enfant FOREIGN KEY (id_Animal_enfant) REFERENCES ANIMAL(id_Animal) ON DELETE CASCADE,
    CONSTRAINT chk_diff_parent CHECK (id_Animal_parent != id_Animal_enfant) -- Un animal ne peut pas être son propre parent !
);

CREATE TABLE ACCEDER (
    Id_Niveau INT,
    Id_Prestation INT,
    CONSTRAINT pk_acceder PRIMARY KEY (Id_Niveau,Id_Prestation),
    CONSTRAINT fk_acc_niveau FOREIGN KEY (Id_Niveau) REFERENCES NIVEAU(id_Niveau) ON DELETE CASCADE,
    CONSTRAINT fk_acc_prestation FOREIGN KEY (Id_Prestation) REFERENCES PRESTATION(Id_Prestation)
);

CREATE TABLE SPECIALISER (
    Id_Especes INT,
    Id_Personnel INT,
    CONSTRAINT pk_specialiser PRIMARY KEY (Id_Especes,Id_Personnel),
    CONSTRAINT fk_spec_espece FOREIGN KEY (Id_Especes) REFERENCES ESPECE(Id_Especes),
    CONSTRAINT fk_spec_perso FOREIGN KEY (Id_Personnel) REFERENCES PERSONNEL(Id_Personnel) ON DELETE CASCADE
);

CREATE TABLE CHARGER (
    Id_Animal VARCHAR(50),
    Id_Personnel INT,
    Dose_Journaliere_Soins VARCHAR(255),
    Dose_Journaliere_Nourriture VARCHAR(255),
    CONSTRAINT pk_charger PRIMARY KEY (Id_Animal,Id_Personnel),
    CONSTRAINT fk_char_animal FOREIGN KEY (Id_Animal) REFERENCES ANIMAL(Id_Animal) ON DELETE CASCADE,
    CONSTRAINT fk_char_perso FOREIGN KEY (Id_Personnel) REFERENCES PERSONNEL(Id_Personnel)
);

CREATE TABLE EST_ENTRETENU (
    Num_Enclo INT,
    Id_Personnel INT,
    CONSTRAINT pk_est_entretenu PRIMARY KEY (Num_Enclo,Id_Personnel),
    CONSTRAINT fk_entr_enclo FOREIGN KEY (Num_Enclo) REFERENCES ENCLO(Num_Enclo) ON DELETE CASCADE,
    CONSTRAINT fk_entr_perso FOREIGN KEY (Id_Personnel) REFERENCES PERSONNEL(Id_Personnel) ON DELETE CASCADE
);

CREATE TABLE TRAVAUX (
    Id_Travaux INT,
    Reparation VARCHAR(255) NOT NULL,
    Nature VARCHAR(100),
    Num_Enclo INT NOT NULL,
    CONSTRAINT pk_travaux PRIMARY KEY(Id_Travaux),
    CONSTRAINT fk_travaux_enclo FOREIGN KEY (Num_Enclo) REFERENCES ENCLO(Num_Enclo) ON DELETE CASCADE
);

CREATE TABLE REALISER (
    Id_Travaux INT,
    Id_Prestataire INT,
    CONSTRAINT pk_realiser PRIMARY KEY (Id_Travaux, Id_Prestataire),
    CONSTRAINT fk_real_travaux FOREIGN KEY (id_Travaux) REFERENCES TRAVAUX(id_Travaux) ON DELETE CASCADE,
    CONSTRAINT fk_real_prestataire FOREIGN KEY (Id_Prestataire) REFERENCES PRESTATAIRE(Id_prestataire) ON DELETE CASCADE
);

CREATE TABLE POSSEDER (
    Num_Enclo INT,
    Num_Particularite INT,
    CONSTRAINT fk_poss_enclo FOREIGN KEY (Num_Enclo) REFERENCES ENCLO(Num_Enclo) ON DELETE CASCADE,
    CONSTRAINT fk_poss_part FOREIGN KEY (Num_Particularite) REFERENCES PARTICULARITE(Num_Particularite),
    CONSTRAINT pk_posseder PRIMARY KEY (Num_Enclo,Num_Particularite)
);

CREATE TABLE OCCUPER (
    Id_Personnel INT,
    Id_Emploi INT,
    Date_debut DATE,
    Date_fin DATE,
    Salaire DECIMAL(7,2) CONSTRAINT chk_salaire CHECK (Salaire > 0),
    CONSTRAINT pk_occuper PRIMARY KEY (id_Personnel, id_Emploi, Date_debut),
    CONSTRAINT fk_occuper_perso FOREIGN KEY (id_Personnel) REFERENCES PERSONNEL(id_Personnel),
    CONSTRAINT fk_occuper_emploi FOREIGN KEY (id_Emploi) REFERENCES EMPLOI(id_Emploi),
    CONSTRAINT chk_dates CHECK (Date_fin IS NULL OR Date_fin >= Date_debut)
);

CREATE TABLE SOIN (
    Id_Soins INT CONSTRAINT pk_soin PRIMARY KEY,
    Type_soins VARCHAR(50) NOT NULL,
    Date_soin DATE NOT NULL,
    Id_Personnel INT NOT NULL,
    Id_Animal VARCHAR(50) NOT NULL,
    CONSTRAINT fk_soin_perso FOREIGN KEY (Id_Personnel) REFERENCES PERSONNEL(Id_Personnel) ON DELETE CASCADE,
    CONSTRAINT fk_soin_animal FOREIGN KEY (Id_Animal) REFERENCES ANIMAL(Id_Animal) ON DELETE CASCADE
);

CREATE TABLE COHABITER (
    Id_Espece_A INT,
    Id_Espece_B INT,
    CONSTRAINT pk_cohabiter PRIMARY KEY (Id_Espece_A, Id_Espece_B),
    CONSTRAINT fk_cohab_esp_A FOREIGN KEY (Id_Espece_A) REFERENCES ESPECE(Id_Especes) ON DELETE CASCADE,
    CONSTRAINT fk_cohab_esp_B FOREIGN KEY (Id_Espece_B) REFERENCES ESPECE(Id_Especes) ON DELETE CASCADE
);

CREATE TABLE PARRAINER (
    Id_Visiteur INT,
    Id_Animal VARCHAR(50),
    Id_Niveau INT,
    CONSTRAINT pk_parrainer PRIMARY KEY (Id_Visiteur, Id_Animal, Id_Niveau),
    CONSTRAINT fk_parr_visiteur FOREIGN KEY (Id_Visiteur) REFERENCES VISITEUR(Id_Visiteur) ON DELETE CASCADE,
    CONSTRAINT fk_parr_animal FOREIGN KEY (Id_Animal) REFERENCES ANIMAL(Id_Animal) ON DELETE CASCADE,
    CONSTRAINT fk_parr_niveau FOREIGN KEY (Id_Niveau) REFERENCES NIVEAU(Id_Niveau)
);

CREATE TABLE RELEVER_CHIFFRE_AFFAIRE (
    Num_Releve INT,
    Date_releve DATE NOT NULL,
    Montant DECIMAL(9,2) CONSTRAINT chk_montant CHECK (Montant >= 0),
    Num_Boutique INT NOT NULL,
    CONSTRAINT pk_releve PRIMARY KEY(Num_Releve),
    CONSTRAINT fk_releve_boutique FOREIGN KEY (Num_Boutique) REFERENCES BOUTIQUE(Num_Boutique)
);

INSERT INTO ESPECE (Id_Especes, Nom_Latin, Nom_Usuel, Menacee) VALUES (1, 'Panthera leo', 'Lion d''Afrique', 'OUI');
INSERT INTO ESPECE (Id_Especes, Nom_Latin, Nom_Usuel, Menacee) VALUES (2, 'Giraffa camelopardalis', 'Girafe', 'NON');
INSERT INTO ESPECE (Id_Especes, Nom_Latin, Nom_Usuel, Menacee) VALUES (3, 'Panthera tigris', 'Tigre', 'OUI');
INSERT INTO ESPECE (Id_Especes, Nom_Latin, Nom_Usuel, Menacee) VALUES (4, 'Loxodonta africana', 'Éléphant d''Afrique', 'OUI');
INSERT INTO ESPECE (Id_Especes, Nom_Latin, Nom_Usuel, Menacee) VALUES (5, 'Ailuropoda melanoleuca', 'Panda géant', 'OUI');
INSERT INTO ESPECE (Id_Especes, Nom_Latin, Nom_Usuel, Menacee) VALUES (6, 'Hippopotamus amphibius', 'Hippopotame', 'NON');
INSERT INTO ESPECE (Id_Especes, Nom_Latin, Nom_Usuel, Menacee) VALUES (7, 'Equus quagga', 'Zèbre', 'NON');
INSERT INTO ESPECE (Id_Especes, Nom_Latin, Nom_Usuel, Menacee) VALUES (8, 'Crocodylus niloticus', 'Crocodile du Nil', 'NON');
INSERT INTO ESPECE (Id_Especes, Nom_Latin, Nom_Usuel, Menacee) VALUES (9, 'Gorilla beringei', 'Gorille des montagnes', 'OUI');
INSERT INTO ESPECE (Id_Especes, Nom_Latin, Nom_Usuel, Menacee) VALUES (10, 'Spheniscus demersus', 'Manchot du Cap', 'OUI');

INSERT INTO ZONE (Num_Zone, Nom_Zone) VALUES (1, 'Savane Africaine');
INSERT INTO ZONE (Num_Zone, Nom_Zone) VALUES (2, 'Royaume des Félins');
INSERT INTO ZONE (Num_Zone, Nom_Zone) VALUES (3, 'Zone Polaire (En construction)');
INSERT INTO ZONE (Num_Zone, Nom_Zone) VALUES (4, 'Forêt Tropicale');
INSERT INTO ZONE (Num_Zone, Nom_Zone) VALUES (5, 'Aquatique');
INSERT INTO ZONE (Num_Zone, Nom_Zone) VALUES (6, 'Zone Polaire');

INSERT INTO PARTICULARITE (Num_Particularite, description) VALUES (1, 'Bassin d''eau douce');
INSERT INTO PARTICULARITE (Num_Particularite, description) VALUES (2, 'Rochers chauffants');
INSERT INTO PARTICULARITE (Num_Particularite, description) VALUES (3, 'Végétation dense artificielle');
INSERT INTO PARTICULARITE (Num_Particularite, description) VALUES (4, 'Système de brumisation');
INSERT INTO PARTICULARITE (Num_Particularite, description) VALUES (5, 'Piscine chauffée');
INSERT INTO PARTICULARITE (Num_Particularite, description) VALUES (6, 'Fossé de sécurité');

INSERT INTO EMPLOI (Id_Emploi, Libelle_emploi) VALUES (1, 'Directeur');
INSERT INTO EMPLOI (Id_Emploi, Libelle_emploi) VALUES (2, 'Soigneur Animalier');
INSERT INTO EMPLOI (Id_Emploi, Libelle_emploi) VALUES (3, 'Vétérinaire');
INSERT INTO EMPLOI (Id_Emploi, Libelle_emploi) VALUES (4, 'Agent d''entretien');
INSERT INTO EMPLOI (Id_Emploi, Libelle_emploi) VALUES (5, 'Comptable');
INSERT INTO EMPLOI (Id_Emploi, Libelle_emploi) VALUES (6, 'Personnel de boutique');

INSERT INTO PRESTATAIRE (Id_prestataire, Nom_Entreprise, Telephone, Adresse) VALUES (1, 'ZooTech Pro', '0102030405', '123 avenue de la Faune, Paris');
INSERT INTO PRESTATAIRE (Id_prestataire, Nom_Entreprise, Telephone, Adresse) VALUES (2, 'ClôturePlus', '0600000001', '45 rue des Grilles, Lyon');
INSERT INTO PRESTATAIRE (Id_prestataire, Nom_Entreprise, Telephone, Adresse) VALUES (3, 'AquaPro Services', '0700000002', '12 boulevard du Lac, Bordeaux');
INSERT INTO PRESTATAIRE (Id_prestataire, Nom_Entreprise, Telephone, Adresse) VALUES (4, 'VertBio Paysage', '0600000003', '8 allée des Arbres, Nantes');

INSERT INTO VISITEUR (Id_Visiteur, Nom_visiteur, Prenom_visiteur, Email) VALUES (1, 'Dupont', 'Jean', 'jean.dupont@email.com');
INSERT INTO VISITEUR (Id_Visiteur, Nom_visiteur, Prenom_visiteur, Email) VALUES (2, 'Moreau', 'Lucie', 'lucie.moreau@email.com');
INSERT INTO VISITEUR (Id_Visiteur, Nom_visiteur, Prenom_visiteur, Email) VALUES (3, 'Leroy', 'Thomas', 'thomas.leroy@email.com');
INSERT INTO VISITEUR (Id_Visiteur, Nom_visiteur, Prenom_visiteur, Email) VALUES (4, 'Petit', 'Emma', 'emma.petit@email.com');
INSERT INTO VISITEUR (Id_Visiteur, Nom_visiteur, Prenom_visiteur, Email) VALUES (5, 'Durand', 'Antoine', 'antoine.durand@email.com');

INSERT INTO NIVEAU (Id_Niveau, libelle_niveau) VALUES (1, 'Bronze');
INSERT INTO NIVEAU (Id_Niveau, libelle_niveau) VALUES (2, 'Argent');
INSERT INTO NIVEAU (Id_Niveau, libelle_niveau) VALUES (3, 'Or');

INSERT INTO PRESTATION (Id_Prestation, libelle_prestation) VALUES (1, 'Visite VIP des coulisses');
INSERT INTO PRESTATION (Id_Prestation, libelle_prestation) VALUES (2, 'Nourrissage accompagné');
INSERT INTO PRESTATION (Id_Prestation, libelle_prestation) VALUES (3, 'Photo souvenir avec soigneur');
INSERT INTO PRESTATION (Id_Prestation, libelle_prestation) VALUES (4, 'Conférence vétérinaire privée');

INSERT INTO ENCLO (Num_Enclo, Latitude, Longitude, Surface, Num_Zone) VALUES (101, 46.123456, 1.987654, 5000.00, 1);
INSERT INTO ENCLO (Num_Enclo, Latitude, Longitude, Surface, Num_Zone) VALUES (102, 46.123800, 1.987100, 1200.50, 2);
INSERT INTO ENCLO (Num_Enclo, Latitude, Longitude, Surface, Num_Zone) VALUES (103, 46.124100, 1.986900, 8000.00, 1);
INSERT INTO ENCLO (Num_Enclo, Latitude, Longitude, Surface, Num_Zone) VALUES (104, 46.124400, 1.986600, 3000.00, 4);
INSERT INTO ENCLO (Num_Enclo, Latitude, Longitude, Surface, Num_Zone) VALUES (105, 46.124700, 1.986300, 2500.00, 5);
INSERT INTO ENCLO (Num_Enclo, Latitude, Longitude, Surface, Num_Zone) VALUES (106, 46.125000, 1.986000, 600.00, 6);
INSERT INTO ENCLO (Num_Enclo, Latitude, Longitude, Surface, Num_Zone) VALUES (107, 46.125300, 1.985700, 4500.00, 1);

INSERT INTO PERSONNEL (Id_Personnel, Nom_personnel, Prenom_personnel, Mot_de_Passe, Num_Zone, Id_Personnel_Soigneur_Chef) VALUES (1, 'Directeur', 'Marc', '$2y$10$3L0vmx5zpsf9RobGJm/H5.Q8bzMfGi9UOv.FVj/PmDQQ0MT8fY7wG', NULL, NULL);
INSERT INTO PERSONNEL (Id_Personnel, Nom_personnel, Prenom_personnel, Mot_de_Passe, Num_Zone, Id_Personnel_Soigneur_Chef) VALUES (2, 'Martin', 'Sophie', '$2y$10$DTAAcDwr1dX9QNMQhRjH7e0fuOv7yIsWhEm0KuDuDvZX0Y2ixkNzC', NULL, 1);
INSERT INTO PERSONNEL (Id_Personnel, Nom_personnel, Prenom_personnel, Mot_de_Passe, Num_Zone, Id_Personnel_Soigneur_Chef) VALUES (3, 'Bernard', 'Luc', '$2y$10$CG0ivlQCcgQz8K8siZmDOOujnGqkl4SvxtDhInge76rL6DPCuOOwm', NULL, NULL);
INSERT INTO PERSONNEL (Id_Personnel, Nom_personnel, Prenom_personnel, Mot_de_Passe, Num_Zone, Id_Personnel_Soigneur_Chef) VALUES (4, 'Fontaine', 'Claire', '$2y$10$KeAT3jhiNKbjQkgSrt.JtOIopUgQVOFsPAf6hOmAN8YPhBkoV6cPC', NULL, NULL);
INSERT INTO PERSONNEL (Id_Personnel, Nom_personnel, Prenom_personnel, Mot_de_Passe, Num_Zone, Id_Personnel_Soigneur_Chef) VALUES (5, 'Renard', 'Pierre', '$2y$10$4GQQDEwv/bi4BYpG3V6k.eFscfpQUgeckKGM87AFWdeSRgJhkeTAu', NULL, NULL);
INSERT INTO PERSONNEL (Id_Personnel, Nom_personnel, Prenom_personnel, Mot_de_Passe, Num_Zone, Id_Personnel_Soigneur_Chef) VALUES (6, 'Garnier', 'Isabelle', '$2y$10$VsOexFLiFDUvciDIw4YznOrWP.FYYznE23GkT4KQA/RYw3H274sHC', NULL, NULL);

INSERT INTO OCCUPER (Id_Personnel, Id_Emploi, Date_debut, Date_fin, Salaire) VALUES (1, 1, '2020-01-01', NULL, 3000.00);
INSERT INTO OCCUPER (Id_Personnel, Id_Emploi, Date_debut, Date_fin, Salaire) VALUES (2, 2, '2021-06-15', NULL, 2800.00);
INSERT INTO OCCUPER (Id_Personnel, Id_Emploi, Date_debut, Date_fin, Salaire) VALUES (3, 3, '2022-03-01', NULL, 2200.00);
INSERT INTO OCCUPER (Id_Personnel, Id_Emploi, Date_debut, Date_fin, Salaire) VALUES (4, 4, '2023-09-01', NULL, 2000.00);
INSERT INTO OCCUPER (Id_Personnel, Id_Emploi, Date_debut, Date_fin, Salaire) VALUES (5, 5, '2019-11-20', NULL, 3500.00);
INSERT INTO OCCUPER (Id_Personnel, Id_Emploi, Date_debut, Date_fin, Salaire) VALUES (6, 6, '2020-05-10', NULL, 2100.00);


INSERT INTO ANIMAL (Id_Animal, Nom_animal, Date_de_naissance, Poids, Regime_alimentaire, Id_Especes, Num_Enclo, Id_Personnel) VALUES ('RFID_LION_01', 'Simba', '2018-06-15', 195.50, 'Carnivore', 1, 102, 1);
INSERT INTO ANIMAL (Id_Animal, Nom_animal, Date_de_naissance, Poids, Regime_alimentaire, Id_Especes, Num_Enclo, Id_Personnel) VALUES ('RFID_LION_02', 'Kion', '2025-08-10', 45.00, 'Carnivore', 1, 102, 1);
INSERT INTO ANIMAL (Id_Animal, Nom_animal, Date_de_naissance, Poids, Regime_alimentaire, Id_Especes, Num_Enclo, Id_Personnel) VALUES ('RFID_GIRA_01', 'Melman', '2020-02-20', 850.00, 'Herbivore', 2, 101, 2);
INSERT INTO ANIMAL (Id_Animal, Nom_animal, Date_de_naissance, Poids, Regime_alimentaire, Id_Especes, Num_Enclo, Id_Personnel) VALUES ('RFID_GIRA_02', 'Nour', '2021-12-01', 650.00, 'Herbivore', 2, 101, 2);
INSERT INTO ANIMAL (Id_Animal, Nom_animal, Date_de_naissance, Poids, Regime_alimentaire, Id_Especes, Num_Enclo, Id_Personnel) VALUES ('RFID_GIRA_03', 'Spots', '2023-03-18', 210.00, 'Herbivore', 2, 101, 2);
INSERT INTO ANIMAL (Id_Animal, Nom_animal, Date_de_naissance, Poids, Regime_alimentaire, Id_Especes, Num_Enclo, Id_Personnel) VALUES ('RFID_ELEP_01', 'Dumbo', '2015-04-10', 4200.00, 'Herbivore', 4, 103, 4);
INSERT INTO ANIMAL (Id_Animal, Nom_animal, Date_de_naissance, Poids, Regime_alimentaire, Id_Especes, Num_Enclo, Id_Personnel) VALUES ('RFID_ELEP_02', 'Jumbo', '2019-11-03', 3100.00, 'Herbivore', 4, 103, 4);
INSERT INTO ANIMAL (Id_Animal, Nom_animal, Date_de_naissance, Poids, Regime_alimentaire, Id_Especes, Num_Enclo, Id_Personnel) VALUES ('RFID_ELEP_03', 'Nala', '2022-07-19', 980.00, 'Herbivore', 4, 103, 8);

INSERT INTO BOUTIQUE (Num_Boutique, Nom_Boutique, Type_Boutique, Num_Zone, Id_Personnel) VALUES (1, 'Souvenirs Sauvages', 'Cadeaux', 4, 1);
INSERT INTO BOUTIQUE (Num_Boutique, Nom_Boutique, Type_Boutique, Num_Zone, Id_Personnel) VALUES (2, 'La Pause Safari', 'Restauration', 5, 2);


INSERT INTO TRAVAUX (Id_Travaux, Reparation, Nature, Num_Enclo) VALUES (1, 'Réparation clôture Nord', 'Maintenance', 101);
INSERT INTO TRAVAUX (Id_Travaux, Reparation, Nature, Num_Enclo) VALUES (2, 'Nettoyage bassin principal', 'Entretien', 105);


INSERT INTO REMPLACER (Id_Personnel, Id_Animal, Date_debut, Date_fin) VALUES (2, 'RFID_LION_01', '2026-04-01', '2026-04-15');
INSERT INTO REMPLACER (Id_Personnel, Id_Animal, Date_debut, Date_fin) VALUES (7, 'RFID_ELEP_01', '2026-04-10', '2026-04-20');

INSERT INTO EST_PARENT_DE (Id_Animal_parent, Id_Animal_enfant) VALUES ('RFID_LION_01', 'RFID_LION_02');
INSERT INTO EST_PARENT_DE (Id_Animal_parent, Id_Animal_enfant) VALUES ('RFID_ELEP_01', 'RFID_ELEP_03');
INSERT INTO EST_PARENT_DE (Id_Animal_parent, Id_Animal_enfant) VALUES ('RFID_GIRA_01', 'RFID_GIRA_03');

INSERT INTO ACCEDER (Id_Niveau, Id_Prestation) VALUES (2, 1);
INSERT INTO ACCEDER (Id_Niveau, Id_Prestation) VALUES (3, 1);
INSERT INTO ACCEDER (Id_Niveau, Id_Prestation) VALUES (3, 2);

INSERT INTO EST_ENTRETENU (Num_Enclo, Id_Personnel) VALUES (101, 6);
INSERT INTO EST_ENTRETENU (Num_Enclo, Id_Personnel) VALUES (105, 5);

INSERT INTO REALISER (Id_Travaux, Id_Prestataire) VALUES (1, 1);
INSERT INTO REALISER (Id_Travaux, Id_Prestataire) VALUES (2, 2);

INSERT INTO POSSEDER (Num_Enclo, Num_Particularite) VALUES (101, 1);
INSERT INTO POSSEDER (Num_Enclo, Num_Particularite) VALUES (102, 2);
INSERT INTO POSSEDER (Num_Enclo, Num_Particularite) VALUES (103, 3);
INSERT INTO POSSEDER (Num_Enclo, Num_Particularite) VALUES (104, 4);
INSERT INTO POSSEDER (Num_Enclo, Num_Particularite) VALUES (105, 5);
INSERT INTO POSSEDER (Num_Enclo, Num_Particularite) VALUES (106, 6);

INSERT INTO PARRAINER (Id_Visiteur, Id_Animal, Id_Niveau) VALUES (1, 'RFID_LION_01', 2);
INSERT INTO PARRAINER (Id_Visiteur, Id_Animal, Id_Niveau) VALUES (2, 'RFID_GIRA_01', 1);
INSERT INTO PARRAINER (Id_Visiteur, Id_Animal, Id_Niveau) VALUES (3, 'RFID_ELEP_01', 3);

