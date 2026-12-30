# Zoo Babentruk : application de gestion

Portail web pour le personnel d'un zoo : animaux, enclos, soins, employés, boutiques, visiteurs et parrainages.

**Technologies :** PHP, PDO, MySQL, HTML/CSS

## Fonctionnalités

- Connexion du personnel, mots de passe hachés
- Accès aux pages selon le métier (directeur, soigneur, vétérinaire, agent d'entretien, comptable, boutique)
- Fiches des animaux et carnet de soins
- Suivi du chiffre d'affaires des boutiques
- Base relationnelle de 26 tables

## Installation

1. Créer une base MySQL nommée `zoo_db`.
2. Y importer le schéma et les données : `mysql -u UTILISATEUR -p zoo_db < monSite/SQL/bd.sql`
3. Copier `ConfigurationBdWeb_PDO/myparam.example.inc.php` vers `myparam.inc.php` dans le même dossier, puis y mettre ses identifiants.
4. Depuis la racine du projet : `php -S localhost:8000`
5. Ouvrir <http://localhost:8000/monSite/login.php>
