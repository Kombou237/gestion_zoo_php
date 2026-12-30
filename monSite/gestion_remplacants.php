<?php
session_start();

if (!isset($_SESSION['id_user'])) {
    header("Location: login.php");
    exit();
}

require_once 'db_connect.php';
$id_connecte = $_SESSION['id_user'];

$sql_role = "SELECT e.Libelle_emploi 
             FROM PERSONNEL p
             LEFT JOIN OCCUPER o ON p.Id_Personnel = o.Id_Personnel AND (o.Date_fin IS NULL OR o.Date_fin >= CURDATE())
             LEFT JOIN EMPLOI e ON o.Id_Emploi = e.Id_Emploi
             WHERE p.Id_Personnel = :id";
$stmt_role = $conn->prepare($sql_role);
$stmt_role->bindParam(':id', $id_connecte);
@$stmt_role->execute();
$poste = $stmt_role->fetch(PDO::FETCH_ASSOC)['LIBELLE_EMPLOI'] ?? '';
$stmt_role->closeCursor();

if (!in_array($poste, ['Directeur', 'Soigneur Animalier'])) {
    header("Location: dashboard.php");
    exit();
}

$message = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id_animal = $_POST['id_animal'];
    $id_remplacant = $_POST['id_remplacant'];
    $date_debut = $_POST['date_debut'];
    $date_fin = $_POST['date_fin'];

    if (!empty($id_animal) && !empty($id_remplacant) && !empty($date_debut) && !empty($date_fin)) {
        
        $sql_insert = "INSERT INTO REMPLACER (Id_Personnel, Id_Animal, Date_debut, Date_fin) 
                       VALUES (:idp, :ida, :dd, :df)";
        $stmt_insert = $conn->prepare($sql_insert);
        
        $stmt_insert->bindParam(':idp', $id_remplacant);
        $stmt_insert->bindParam(':ida', $id_animal);
        $stmt_insert->bindParam(':dd', $date_debut);
        $stmt_insert->bindParam(':df', $date_fin);

        if (@$stmt_insert->execute()) {
            // oci_commit removed (PDO auto-commits)
            $message = "<div class='success'>✅ Le soigneur remplaçant a bien été assigné !</div>";
        } else {
            $e = ["message" => implode(" ", $stmt_insert->errorInfo())];
            $message = "<div class='error'>Erreur d'affectation : " . htmlentities($e['message'], ENT_QUOTES) . "</div>";
        }
        $stmt_insert->closeCursor();
    } else {
        $message = "<div class='error'>Veuillez remplir toutes les dates et choisir les concernés.</div>";
    }
}

$sql_animaux = "SELECT Id_Animal, Nom_animal FROM ANIMAL ORDER BY Nom_animal ASC";
$stmt_animaux = $conn->prepare($sql_animaux);
@$stmt_animaux->execute();


$sql_soigneurs = "SELECT p.Id_Personnel, p.Nom_personnel, p.Prenom_personnel 
                  FROM PERSONNEL p
                  JOIN OCCUPER o ON p.Id_Personnel = o.Id_Personnel 
                  JOIN EMPLOI e ON o.Id_Emploi = e.Id_Emploi
                  WHERE e.Libelle_emploi = 'Soigneur Animalier' AND (o.Date_fin IS NULL OR o.Date_fin >= CURDATE())";
$stmt_soigneurs = $conn->prepare($sql_soigneurs);
@$stmt_soigneurs->execute();

//Historique des remplacements
$sql_histo = "SELECT a.Nom_animal, p.Nom_personnel, p.Prenom_personnel, r.Date_debut, r.Date_fin 
              FROM REMPLACER r
              JOIN ANIMAL a ON r.Id_Animal = a.Id_Animal
              JOIN PERSONNEL p ON r.Id_Personnel = p.Id_Personnel
              ORDER BY r.Date_debut DESC";
$stmt_histo = $conn->prepare($sql_histo);
@$stmt_histo->execute();
?>

<?php include 'header.php'; ?>

    <div style="max-width: 900px; margin: 0 auto;">
        <a href="dashboard.php" class="btn btn-secondary">← Retour au tableau de bord</a>
        
        <div class="container">
            <div class="panel panel-form">
                <h2>🔄 Affecter un Remplaçant</h2>
                <?php echo $message; ?>
                <form action="gestion_remplacants.php" method="POST">
                    <div class="form-group">
                        <label>Animal concerné :</label>
                        <select name="id_animal" required>
                            <option value="">-- Choisir --</option>
                            <?php while ($a = $stmt_animaux->fetch(PDO::FETCH_ASSOC)) echo "<option value='".$a['ID_ANIMAL']."'>".$a['NOM_ANIMAL']."</option>"; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Soigneur Remplaçant :</label>
                        <select name="id_remplacant" required>
                            <option value="">-- Choisir --</option>
                            <?php while ($s = $stmt_soigneurs->fetch(PDO::FETCH_ASSOC)) echo "<option value='".$s['ID_PERSONNEL']."'>".$s['NOM_PERSONNEL']." ".$s['PRENOM_PERSONNEL']."</option>"; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Date de début :</label>
                        <input type="date" name="date_debut" required>
                    </div>
                    <div class="form-group">
                        <label>Date de fin :</label>
                        <input type="date" name="date_fin" required>
                    </div>
                    <button type="submit" class="btn btn-primary">Valider le remplacement</button>
                </form>
            </div>

            <div class="panel panel-list">
                <h3>📅 Planning des Remplacements</h3>
                <table>
                    <thead>
                        <tr>
                            <th>Animal</th>
                            <th>Remplaçant</th>
                            <th>Du</th>
                            <th>Au</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $count = 0;
                        while ($r = $stmt_histo->fetch(PDO::FETCH_ASSOC)) {
                            $count++;
                            echo "<tr>";
                            echo "<td><strong>" . htmlspecialchars($r['NOM_ANIMAL'], ENT_QUOTES) . "</strong></td>";
                            echo "<td>" . htmlspecialchars($r['NOM_PERSONNEL'] . " " . $r['PRENOM_PERSONNEL'], ENT_QUOTES) . "</td>";
                            echo "<td>" . htmlspecialchars($r['DATE_DEBUT'], ENT_QUOTES) . "</td>";
                            echo "<td>" . htmlspecialchars($r['DATE_FIN'], ENT_QUOTES) . "</td>";
                            echo "</tr>";
                        }
                        if ($count == 0) echo "<tr><td colspan='4'>Aucun remplacement prévu.</td></tr>";
                        ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

<?php include 'footer.php'; ?>
<?php 
$stmt_animaux->closeCursor();
$stmt_soigneurs->closeCursor();
$stmt_histo->closeCursor();
?>
