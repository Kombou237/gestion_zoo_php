<?php
function connexpdo($base, $param)
{
    // 1. Inclusion du fichier de configuration
    include_once($param . ".inc.php");

    // 2. Ajout de "charset=utf8mb4" dans le DSN
    $dsn = "mysql:host=" . MYHOST . ";dbname=" . $base . ";charset=utf8mb4";
    $user = MYUSER;
    $pass = MYPASS;

    try {
        // 3. Création de la connexion
        $idcom = new PDO($dsn, $user, $pass);

        // 4. LES DEUX LIGNES MAGIQUES À AJOUTER
        // Force PDO à afficher les vraies erreurs SQL pour vous aider à coder
        $idcom->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        // Demande à PDO de formater les données sous forme de tableau simple
        $idcom->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        // Force le renvoi des colonnes en MAJUSCULES pour la compatibilité avec le code Oracle existant
        $idcom->setAttribute(PDO::ATTR_CASE, PDO::CASE_UPPER);

        return $idcom;

    } catch (PDOException $except) {
        die('Erreur de connexion : ' . $except->getMessage());
    }               
}
?>
