<?php
session_start();

if (!isset($_SESSION['id_user'])) {
    header("Location: login.php");
    exit();
}

require_once 'db_connect.php';
require_once 'roles.inc.php';
exigerRole($conn, ['Directeur']);

$message = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id_visiteur = $_POST['id_visiteur'];
    $id_animal = $_POST['id_animal'];
    $id_niveau = $_POST['id_niveau'];

    if (empty($id_visiteur) || empty($id_animal) || empty($id_niveau)) {
        $message = "<div class='error'>Veuillez sélectionner tous les champs.</div>";
    } else {
        $sql_insert = "INSERT INTO PARRAINER (Id_Visiteur, Id_Animal, Id_Niveau) 
                       VALUES (:visiteur, :animal, :niveau)";
        
        $stmt_in = $conn->prepare($sql_insert);
        $stmt_in->bindParam(':visiteur', $id_visiteur);
        $stmt_in->bindParam(':animal', $id_animal);
        $stmt_in->bindParam(':niveau', $id_niveau);

        $success = @$stmt_in->execute();

        if ($success) {
            // oci_commit removed (PDO auto-commits)
            $message = "<div class='success'>Le parrainage a été enregistré avec succès ! 🎉</div>";
        } else {
            $e = ["message" => implode(" ", $stmt_in->errorInfo())];
            if (strpos($e['message'], 'unique constraint') !== false || strpos($e['message'], 'ORA-00001') !== false || strpos($e['message'], 'Duplicate entry') !== false) {
                $message = "<div class='error'>Ce visiteur parraine déjà cet animal !</div>";
            } else {
                $message = "<div class='error'>Erreur : " . htmlentities($e['message'], ENT_QUOTES) . "</div>";
            }
        }
        $stmt_in->closeCursor();
    }
}

$sql_visiteurs = "SELECT Id_Visiteur, Nom_visiteur, Prenom_visiteur FROM VISITEUR ORDER BY Nom_visiteur ASC";
$stmt_visiteurs = $conn->prepare($sql_visiteurs);
@$stmt_visiteurs->execute();

$sql_animaux = "SELECT Id_Animal, Nom_animal FROM ANIMAL ORDER BY Nom_animal ASC";
$stmt_animaux = $conn->prepare($sql_animaux);
@$stmt_animaux->execute();

$sql_niveaux = "SELECT Id_Niveau, libelle_niveau FROM NIVEAU ORDER BY Id_Niveau ASC";
$stmt_niveaux = $conn->prepare($sql_niveaux);
@$stmt_niveaux->execute();
?>

<?php include 'header.php'; ?>

    <div class="container">
        <h2>💖 Enregistrer un parrainage</h2>
        
        <?php echo $message; ?>

        <form action="parrainer_animal.php" method="POST">
            
            <div class="form-group">
                <label for="id_visiteur">1. Choisir le visiteur (Bienfaiteur) :</label>
                <select id="id_visiteur" name="id_visiteur" required>
                    <option value="">-- Sélectionnez un visiteur --</option>
                    <?php
                    while ($row = $stmt_visiteurs->fetch(PDO::FETCH_ASSOC)) {
                        echo "<option value='" . $row['ID_VISITEUR'] . "'>" . htmlspecialchars($row['NOM_VISITEUR'] . " " . $row['PRENOM_VISITEUR'], ENT_QUOTES) . "</option>";
                    }
                    ?>
                </select>
            </div>

            <div class="form-group">
                <label for="id_animal">2. Choisir l'animal à parrainer :</label>
                <select id="id_animal" name="id_animal" required>
                    <option value="">-- Sélectionnez un animal --</option>
                    <?php
                    while ($row = $stmt_animaux->fetch(PDO::FETCH_ASSOC)) {
                        echo "<option value='" . htmlspecialchars($row['ID_ANIMAL'], ENT_QUOTES) . "'>" . htmlspecialchars($row['NOM_ANIMAL'], ENT_QUOTES) . " (ID: " . htmlspecialchars($row['ID_ANIMAL'], ENT_QUOTES) . ")</option>";
                    }
                    ?>
                </select>
            </div>

            <div class="form-group">
                <label for="id_niveau">3. Niveau de soutien :</label>
                <select id="id_niveau" name="id_niveau" required>
                    <option value="">-- Choisissez le niveau --</option>
                    <?php
                    while ($row = $stmt_niveaux->fetch(PDO::FETCH_ASSOC)) {
                        echo "<option value='" . $row['ID_NIVEAU'] . "'>" . htmlspecialchars($row['LIBELLE_NIVEAU'], ENT_QUOTES) . "</option>";
                    }
                    ?>
                </select>
            </div>

            <button type="submit" class="btn btn-primary">Valider le parrainage</button>
        </form>
        
        <a href="dashboard.php" class="btn btn-secondary">← Retour au tableau de bord</a>
    </div>

<?php include 'footer.php'; ?>

<?php
$stmt_visiteurs->closeCursor();
$stmt_animaux->closeCursor();
$stmt_niveaux->closeCursor();
?>
