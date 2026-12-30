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
$profil = $stmt_role->fetch(PDO::FETCH_ASSOC);
$poste = $profil['LIBELLE_EMPLOI'] ?? '';
$stmt_role->closeCursor();

if ($poste !== 'Directeur') {
    header("Location: dashboard.php");
    exit();
}

$message = "";

if (isset($_GET['supprimer']) && is_numeric($_GET['supprimer'])) {
    $id_a_supprimer = $_GET['supprimer'];

    $sql_delete = "DELETE FROM VISITEUR WHERE Id_Visiteur = :id";
    $stmt_del = $conn->prepare($sql_delete);
    $stmt_del->bindParam(':id', $id_a_supprimer);

    if (@$stmt_del->execute()) {
        // oci_commit removed (PDO auto-commits)
        $message = "<div class='success'>✅ Le visiteur a été supprimé définitivement.Ses parrainages ont aussi été nettoyés !</div>";
    } else {
        // oci_rollback removed
        $e = ["message" => implode(" ", $stmt_del->errorInfo())];
        $message = "<div class='error'>Erreur lors de la suppression : " . htmlentities($e['message'], ENT_QUOTES) . "</div>";
    }
    $stmt_del->closeCursor();
}

$sql_visiteurs = "SELECT Id_Visiteur, Nom_visiteur, Prenom_visiteur, Email FROM VISITEUR ORDER BY Nom_visiteur ASC";
$stmt_visiteurs = $conn->prepare($sql_visiteurs);
@$stmt_visiteurs->execute();
?>

<?php include 'header.php'; ?>

    <div class="container">
        <h2>
            🎟️ Annuaire des Visiteurs
            <a href="ajouter_visiteur.php" class="btn-add">➕ Nouveau visiteur</a>
        </h2>
        
        <?php echo $message; ?>

        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Nom & Prénom</th>
                    <th>Email</th>
                    <th style="text-align: center;">Action</th>
                </tr>
            </thead>
            <tbody>
                <?php
                $compteur = 0;
                while ($row = $stmt_visiteurs->fetch(PDO::FETCH_ASSOC)) {
                    $compteur++;
                    echo "<tr>";
                    echo "<td>#" . htmlspecialchars($row['ID_VISITEUR'], ENT_QUOTES) . "</td>";
                    echo "<td><strong>" . htmlspecialchars($row['NOM_VISITEUR'] . " " . $row['PRENOM_VISITEUR'], ENT_QUOTES) . "</strong></td>";
                    echo "<td>" . htmlspecialchars($row['EMAIL'] ?? 'Non renseigné', ENT_QUOTES) . "</td>";
                    
                    // Le bouton de suppression avec une alerte JavaScript de confirmation
                    echo "<td style='text-align: center;'>";
                    echo "<a href='gestion_visiteurs.php?supprimer=" . $row['ID_VISITEUR'] . "' class='btn-delete' onclick='return confirm(\"Êtes-vous sûr de vouloir supprimer ce visiteur ? Cela effacera aussi ses parrainages.\");'>🗑️ Supprimer</a>";
                    echo "</td>";
                    
                    echo "</tr>";
                }

                if ($compteur === 0) {
                    echo "<tr><td colspan='4' style='text-align:center; color:#999;'>Aucun visiteur enregistré dans la base.</td></tr>";
                }
                ?>
            </tbody>
        </table>
        
        <a href="dashboard.php" class="btn btn-secondary">← Retour au tableau de bord</a>
    </div>

<?php include 'footer.php'; ?>
<?php $stmt_visiteurs->closeCursor(); ?>
