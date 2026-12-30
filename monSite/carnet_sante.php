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

$id_animal = $_GET['id'] ?? ($_POST['id_animal'] ?? null);

if (!$id_animal) {
    die("Erreur : Aucun animal sélectionné.");
}

//TRAITEMENT DE L'AJOUT D'UN NOUVEAU SOIN
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['type_soin'])) {
    $type_soin = trim($_POST['type_soin']);
    $date_soin = $_POST['date_soin']; // Format YYYY-MM-DD
    $id_soigneur = $_SESSION['id_user']; // On récupère l'ID du connecté !

    if (!empty($type_soin) && !empty($date_soin)) {
        // A. Génération automatique du prochain Id_Soins (MAX + 1)
        $sql_max_id = "SELECT IFNULL(MAX(Id_Soins), 0) + 1 AS NEXT_ID FROM SOIN";
        $stmt_max = $conn->prepare($sql_max_id);
        $stmt_max->execute();
        $row_max = $stmt_max->fetch(PDO::FETCH_ASSOC);
        $nouvel_id_soin = $row_max['NEXT_ID'];
        $stmt_max->closeCursor();

        // Insertion du nouveau soin
        $sql_insert = "INSERT INTO SOIN (Id_Soins, Type_soins, Date_soin, Id_Personnel, Id_Animal) 
                       VALUES (:id_soin, :type, :date_s, :id_perso, :id_anim)";
        
        $stmt_in = $conn->prepare($sql_insert);
        $stmt_in->bindParam(':id_soin', $nouvel_id_soin);
        $stmt_in->bindParam(':type', $type_soin);
        $stmt_in->bindParam(':date_s', $date_soin);
        $stmt_in->bindParam(':id_perso', $id_soigneur);
        $stmt_in->bindParam(':id_anim', $id_animal);

        $success = @$stmt_in->execute();

        if ($success) {
            // oci_commit removed (PDO auto-commits)
            $message = "<div class='success'>Le soin a été ajouté au carnet avec succès !</div>";
        } else {
            $e = ["message" => implode(" ", $stmt_in->errorInfo())];
            $message = "<div class='error'>Erreur d'insertion : " . htmlentities($e['message'], ENT_QUOTES) . "</div>";
        }
        $stmt_in->closeCursor();
    } else {
        $message = "<div class='error'>Veuillez remplir le type de soin et la date.</div>";
    }
}

$sql_anim = "SELECT Nom_animal FROM ANIMAL WHERE Id_Animal = :id";
$stmt_anim = $conn->prepare($sql_anim);
$stmt_anim->bindParam(':id', $id_animal);
$stmt_anim->execute();
$info_animal = $stmt_anim->fetch(PDO::FETCH_ASSOC);
$nom_animal = $info_animal ? $info_animal['NOM_ANIMAL'] : "Animal inconnu";
$stmt_anim->closeCursor();

// RÉCUPÉRATION DE L'HISTORIQUE DES SOINS (+ jointure pour le nom du soigneur)
$sql_historique = "SELECT s.Date_soin, s.Type_soins, p.Nom_personnel, p.Prenom_personnel 
                   FROM SOIN s
                   JOIN PERSONNEL p ON s.Id_Personnel = p.Id_Personnel
                   WHERE s.Id_Animal = :id
                   ORDER BY s.Date_soin DESC";
$stmt_hist = $conn->prepare($sql_historique);
$stmt_hist->bindParam(':id', $id_animal);
$stmt_hist->execute();
?>

<?php include 'header.php'; ?>

    <div class="container">
        <h2>🩺 Carnet de santé : <?php echo htmlspecialchars($nom_animal, ENT_QUOTES); ?></h2>
        
        <?php echo $message; ?>

        <div class="form-ajout">
            <h3 style="margin-top: 0; color: #333;">Ajouter un nouveau soin</h3>
            <form action="carnet_sante.php" method="POST">
                <input type="hidden" name="id_animal" value="<?php echo htmlspecialchars($id_animal, ENT_QUOTES); ?>">
                
                <div class="form-group">
                    <label for="type_soin">Description du soin (ex: Vaccin, Pesée, Traitement plaie) :</label>
                    <input type="text" id="type_soin" name="type_soin" required>
                </div>
                
                <div class="form-group">
                    <label for="date_soin">Date de l'intervention :</label>
                    <input type="date" id="date_soin" name="date_soin" value="<?php echo date('Y-m-d'); ?>" required>
                </div>

                <button type="submit" class="btn btn-primary">+ Enregistrer le soin</button>
            </form>
        </div>

        <h3>Historique médical</h3>
        <table>
            <thead>
                <tr>
                    <th>Date</th>
                    <th>Type d'intervention</th>
                    <th>Soigneur responsable</th>
                </tr>
            </thead>
            <tbody>
                <?php
                $compteur = 0;
                while ($row = $stmt_hist->fetch(PDO::FETCH_ASSOC)) {
                    $compteur++;
                    echo "<tr>";
                    echo "<td>" . htmlspecialchars($row['DATE_SOIN'], ENT_QUOTES) . "</td>";
                    echo "<td><strong>" . htmlspecialchars($row['TYPE_SOINS'], ENT_QUOTES) . "</strong></td>";
                    // On affiche le nom et prénom du soigneur
                    echo "<td>" . htmlspecialchars($row['PRENOM_PERSONNEL'] . " " . $row['NOM_PERSONNEL'], ENT_QUOTES) . "</td>";
                    echo "</tr>";
                }

                if ($compteur === 0) {
                    echo "<tr><td colspan='3' class='no-data'>Aucun soin enregistré pour le moment. L'animal est en pleine forme !</td></tr>";
                }
                ?>
            </tbody>
        </table>
        
        <a href="profil_animal.php?id=<?php echo urlencode($id_animal); ?>" class="btn btn-secondary">← Retour au dossier de l'animal</a>
    </div>

<?php include 'footer.php'; ?>
<?php $stmt_hist->closeCursor(); ?>
