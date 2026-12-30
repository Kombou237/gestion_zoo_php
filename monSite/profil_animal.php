<?php
session_start();

if (!isset($_SESSION['id_user'])) {
    header("Location: login.php");
    exit();
}

require_once 'db_connect.php';
require_once 'roles.inc.php';
exigerRole($conn, ['Directeur', 'Soigneur Animalier', 'Vétérinaire', 'Agent d\'entretien', 'Comptable']);
// La modification est réservée aux métiers animaliers
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    exigerRole($conn, ['Directeur', 'Soigneur Animalier', 'Vétérinaire']);
}

$message = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id_animal = $_POST['id_animal'];
    $nouveau_poids = $_POST['poids'];
    $nouvel_enclos = $_POST['num_enclo'];

    $sql_update = "UPDATE ANIMAL SET Poids = :poids, Num_Enclo = :enclo WHERE Id_Animal = :id";
    $stmt_up = $conn->prepare($sql_update);

    $stmt_up->bindParam(':id', $id_animal);
    $stmt_up->bindParam(':poids', $nouveau_poids);
    
    // Gestion de l'enclos vide (NULL)
    if (empty($nouvel_enclos)) {
        $nouvel_enclos = null;
    }
    $stmt_up->bindParam(':enclo', $nouvel_enclos);

    $success = @$stmt_up->execute();

    if ($success) {
        // oci_commit removed (PDO auto-commits) // On valide l'UPDATE dans Oracle
        $message = "<div class='success'>Le dossier de l'animal a été mis à jour avec succès !</div>";
    } else {
        $e = ["message" => implode(" ", $stmt_up->errorInfo())];
        $message = "<div class='error'>Erreur de mise à jour : " . htmlentities($e['message'], ENT_QUOTES) . "</div>";
    }
    $stmt_up->closeCursor();
}

$id_animal_a_charger = $_GET['id'] ?? ($_POST['id_animal'] ?? null);

if (!$id_animal_a_charger) {
    die("Erreur : Aucun animal sélectionné.");
}

$sql_animal = "SELECT a.*, e.Nom_Usuel 
               FROM ANIMAL a 
               JOIN ESPECE e ON a.Id_Especes = e.Id_Especes 
               WHERE a.Id_Animal = :id";
$stmt_animal = $conn->prepare($sql_animal);
$stmt_animal->bindParam(':id', $id_animal_a_charger);
@$stmt_animal->execute();
$animal = $stmt_animal->fetch(PDO::FETCH_ASSOC);

if (!$animal) {
    die("Erreur : Cet animal n'existe pas dans la base.");
}
$stmt_animal->closeCursor();

$sql_enclos = "SELECT Num_Enclo FROM ENCLO ORDER BY Num_Enclo ASC";
$stmt_enclos = $conn->prepare($sql_enclos);
@$stmt_enclos->execute();
?>

<?php include 'header.php'; ?>

    <div class="container">
        <div class="header-profil">
            <h2>📝 Dossier de <?php echo htmlspecialchars($animal['NOM_ANIMAL'], ENT_QUOTES); ?></h2>
            <span>Espèce : <?php echo htmlspecialchars($animal['NOM_USUEL'], ENT_QUOTES); ?></span>
        </div>
        <div style="text-align: center; margin-bottom: 20px;">
    <a href="carnet_sante.php?id=<?php echo urlencode($animal['ID_ANIMAL']); ?>" 
       style="display: inline-block; padding: 10px 20px; background-color: #17a2b8; color: white; text-decoration: none; border-radius: 4px; font-weight: bold;">
       🩺 Voir le Carnet de Santé
    </a>
</div>
        <?php echo $message; ?>

        <form action="profil_animal.php" method="POST">
            <input type="hidden" name="id_animal" value="<?php echo htmlspecialchars($animal['ID_ANIMAL'], ENT_QUOTES); ?>">

            <div class="form-group">
                <label>Identifiant (Non modifiable) :</label>
                <input type="text" value="<?php echo htmlspecialchars($animal['ID_ANIMAL'], ENT_QUOTES); ?>" readonly>
            </div>

            <div class="form-group">
                <label for="poids">Poids actuel (kg) :</label>
                <input type="number" step="0.01" id="poids" name="poids" value="<?php echo htmlspecialchars($animal['POIDS'], ENT_QUOTES); ?>">
            </div>

            <div class="form-group">
                <label for="num_enclo">Changer d'enclos :</label>
                <select id="num_enclo" name="num_enclo">
                    <option value="">-- Aucun enclos --</option>
                    <?php
                    while ($row = $stmt_enclos->fetch(PDO::FETCH_ASSOC)) {
                        // On sélectionne automatiquement l'enclos actuel de l'animal dans la liste !
                        $selected = ($row['NUM_ENCLO'] == $animal['NUM_ENCLO']) ? "selected" : "";
                        echo "<option value='" . $row['NUM_ENCLO'] . "' $selected>Enclos n°" . $row['NUM_ENCLO'] . "</option>";
                    }
                    $stmt_enclos->closeCursor();
                    ?>
                </select>
            </div>

            <button type="submit" class="btn btn-primary">Mettre à jour le dossier</button>
        </form>
        <div style="margin-top: 40px; border-top: 2px dashed #ccc; padding-top: 20px;">
            <h3 style="color: #dc3545; margin-top: 0;">Zone de danger</h3>
            <form action="supprimer_animal.php" method="POST" onsubmit="return confirm('⚠️ Attention ! Êtes-vous vraiment sûr de vouloir supprimer définitivement cet animal ? Cette action est irréversible.');">
                <input type="hidden" name="id_animal_suppr" value="<?php echo htmlspecialchars($animal['ID_ANIMAL'], ENT_QUOTES); ?>">
                <button type="submit" style="width: 100%; padding: 10px; background-color: #dc3545; color: white; border: none; border-radius: 4px; cursor: pointer; font-size: 16px; font-weight: bold;">
                    🗑️ Supprimer définitivement
                </button>
            </form>
        </div>
        
        <a href="recherche_animal.php" class="btn btn-secondary">← Retour à la recherche</a>
    </div>

<?php include 'footer.php'; ?>
        <a href="recherche_animal.php" class="btn btn-secondary">← Retour à la recherche</a>
    </div>

<?php include 'footer.php'; ?>
