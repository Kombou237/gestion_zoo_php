<?php
session_start();

if (!isset($_SESSION['id_user'])) {
    header("Location: login.php");
    exit();
}

require_once 'db_connect.php';
require_once 'roles.inc.php';
exigerRole($conn, ['Directeur', 'Soigneur Animalier', 'Vétérinaire']);

$message = "";


if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id_animal = trim($_POST['id_animal']); // C'est un VARCHAR(50) dans ta base
    $nom = trim($_POST['nom_animal']);
    $date_naissance = $_POST['date_naissance']; // Format YYYY-MM-DD renvoyé par le type="date"
    $poids = $_POST['poids'];
    $regime = trim($_POST['regime']);
    $id_espece = $_POST['id_espece'];
    $num_enclo = $_POST['num_enclo'];

    if (empty($id_animal) || empty($nom) || empty($id_espece)) {
        $message = "<div class='error'>Les champs ID, Nom et Espèce sont obligatoires.</div>";
    } else {
        // Préparation de la requête d'insertion (adaptée à tes colonnes)
        // On utilise TO_DATE pour convertir la date HTML (YYYY-MM-DD) au format Oracle
        $sql = "INSERT INTO ANIMAL (Id_Animal, Nom_animal, Date_de_naissance, Poids, Regime_alimentaire, Id_Especes, Num_Enclo) 
                VALUES (:id, :nom, :date_naiss, :poids, :regime, :espece, :enclo)";
        
        $stmt = $conn->prepare($sql);

        // Liaison des variables
        $stmt->bindParam(':id', $id_animal);
        $stmt->bindParam(':nom', $nom);
        $stmt->bindParam(':date_naiss', $date_naissance);
        $stmt->bindParam(':poids', $poids);
        $stmt->bindParam(':regime', $regime);
        $stmt->bindParam(':espece', $id_espece);
        
        // Si l'enclos est vide, on insère NULL
        if (empty($num_enclo)) {
            $num_enclo = null;
        }
        $stmt->bindParam(':enclo', $num_enclo);

        // Exécution de la requête
        $success = @$stmt->execute();

        if ($success) {
            // oci_commit removed (PDO auto-commits)
            $message = "<div class='success'>L'animal a bien été ajouté au zoo !</div>";
        } else {
            $e = ["message" => implode(" ", $stmt->errorInfo())];
            $message = "<div class='error'>Erreur d'insertion : " . htmlentities($e['message'], ENT_QUOTES) . "</div>";
        }
        $stmt->closeCursor();
    }
}


// Liste des espèces
$sql_especes = "SELECT Id_Especes, Nom_Usuel FROM ESPECE ORDER BY Nom_Usuel ASC";
$stmt_especes = $conn->prepare($sql_especes);
@$stmt_especes->execute();

// Liste des enclos
$sql_enclos = "SELECT Num_Enclo FROM ENCLO ORDER BY Num_Enclo ASC"; // Ta table n'a pas de nom d'enclos, juste le Num_Enclo
$stmt_enclos = $conn->prepare($sql_enclos);
@$stmt_enclos->execute();
?>

<?php include 'header.php'; ?>

    <div class="container">
        <h2>🦁 Ajouter un nouvel animal</h2>
        
        <?php echo $message; ?>

        <form action="ajouter_animal.php" method="POST">
            <div class="form-group">
                <label for="id_animal">Identifiant Animal (ex: LION-001) * :</label>
                <input type="text" id="id_animal" name="id_animal" required>
            </div>

            <div class="form-group">
                <label for="nom_animal">Nom * :</label>
                <input type="text" id="nom_animal" name="nom_animal" required>
            </div>
            
            <div class="form-group">
                <label for="id_espece">Espèce * :</label>
                <select id="id_espece" name="id_espece" required>
                    <option value="">-- Choisir l'espèce --</option>
                    <?php
                    while ($row = $stmt_especes->fetch(PDO::FETCH_ASSOC)) {
                        echo "<option value='" . $row['ID_ESPECES'] . "'>" . htmlspecialchars($row['NOM_USUEL']) . "</option>";
                    }
                    ?>
                </select>
            </div>

            <div class="form-group">
                <label for="date_naissance">Date de naissance :</label>
                <input type="date" id="date_naissance" name="date_naissance">
            </div>

            <div class="form-group">
                <label for="poids">Poids (en kg) :</label>
                <input type="number" step="0.01" id="poids" name="poids">
            </div>

            <div class="form-group">
                <label for="regime">Régime alimentaire :</label>
                <input type="text" id="regime" name="regime" placeholder="ex: Carnivore">
            </div>

            <div class="form-group">
                <label for="num_enclo">Affectation (Enclos) :</label>
                <select id="num_enclo" name="num_enclo">
                    <option value="">-- Aucun enclos pour le moment --</option>
                    <?php
                    while ($row = $stmt_enclos->fetch(PDO::FETCH_ASSOC)) {
                        echo "<option value='" . $row['NUM_ENCLO'] . "'>Enclos n°" . $row['NUM_ENCLO'] . "</option>";
                    }
                    ?>
                </select>
            </div>

            <p style="font-size: 0.8em; color: #666;">* Champs obligatoires</p>
            <button type="submit" class="btn btn-primary">Enregistrer l'animal</button>
        </form>
        
        <a href="dashboard.php" class="btn btn-secondary">← Retour au tableau de bord</a>
    </div>

<?php include 'footer.php'; ?>
<?php
// On libère les requêtes des menus déroulants
$stmt_especes->closeCursor();
$stmt_enclos->closeCursor();
?>
