<?php

require_once '../ConfigurationBdWeb_PDO/connexpdo.inc.php';

$conn = connexpdo('zoo_db', '../ConfigurationBdWeb_PDO/myparam');

if (!$conn) {
    die("Erreur critique : Impossible de se connecter à la base de données MySQL.");
}

?>
