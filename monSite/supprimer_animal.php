<?php

session_start();

if (!isset($_SESSION['id_user'])) {
    header("Location: login.php");
    exit();
}

require_once 'db_connect.php';
require_once 'roles.inc.php';
exigerRole($conn, ['Directeur', 'Soigneur Animalier', 'Vétérinaire']);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['id_animal_suppr'])) {
    
    $id_animal = $_POST['id_animal_suppr'];

    $sql = "DELETE FROM ANIMAL WHERE Id_Animal = :id";
    $stmt = $conn->prepare($sql);
    $stmt->bindParam(':id', $id_animal);

    $success = @$stmt->execute();

    if ($success) {
        // oci_commit removed (PDO auto-commits) 
        
        echo "<script>
                alert('L\'animal a été supprimé avec succès de la base de données.');
                window.location.href = 'recherche_animal.php';
              </script>";
    } else {
        $e = ["message" => implode(" ", $stmt->errorInfo())];
        echo "<script>
                alert('Erreur lors de la suppression : " . addslashes(htmlentities($e['message'], ENT_QUOTES)) . "');
                window.history.back();
              </script>";
    }

    $stmt->closeCursor();
} else {
    // Si quelqu'un accède à la page sans cliquer sur le bouton rouge, on le renvoie au menu
    header("Location: dashboard.php");
    exit();
}
?>
