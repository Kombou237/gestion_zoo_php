<?php
session_start();

if (!isset($_SESSION['id_user'])) {
    header("Location: login.php");
    exit();
}

require_once 'db_connect.php';
require_once 'roles.inc.php';
exigerRole($conn, ['Directeur']);

$sql_personnel = "SELECT Id_Personnel, Nom_personnel, Prenom_personnel FROM PERSONNEL ORDER BY Nom_personnel ASC";
$stmt_personnel = $conn->prepare($sql_personnel);
@$stmt_personnel->execute();

$employe_selectionne = $_GET['id_employe'] ?? null;
$stmt_historique = null;
$info_employe = null;

if ($employe_selectionne) {
    // A. Récupérer le nom de l'employé pour le titre
    $sql_info = "SELECT Nom_personnel, Prenom_personnel FROM PERSONNEL WHERE Id_Personnel = :id";
    $stmt_info = $conn->prepare($sql_info);
    $stmt_info->bindParam(':id', $employe_selectionne);
    @$stmt_info->execute();
    $info_employe = $stmt_info->fetch(PDO::FETCH_ASSOC);
    $stmt_info->closeCursor();

    // B. Récupérer l'historique complet (Jointure entre OCCUPER et EMPLOI)
    $sql_historique = "SELECT e.Libelle_emploi, o.Date_debut, o.Date_fin, o.Salaire 
                       FROM OCCUPER o
                       JOIN EMPLOI e ON o.Id_Emploi = e.Id_Emploi
                       WHERE o.Id_Personnel = :id
                       ORDER BY o.Date_debut DESC"; // Du plus récent au plus ancien
    $stmt_historique = $conn->prepare($sql_historique);
    $stmt_historique->bindParam(':id', $employe_selectionne);
    @$stmt_historique->execute();
}
?>

<?php include 'header.php'; ?>

    <div class="container">
        <h2>💼 Historique des carrières du personnel</h2>

        <div class="search-box">
            <form action="historique_employes.php" method="GET" class="form-group">
                <label for="id_employe" style="font-weight:bold;">Employé :</label>
                <select name="id_employe" id="id_employe" required>
                    <option value="">-- Sélectionnez un membre du personnel --</option>
                    <?php
                    while ($row = $stmt_personnel->fetch(PDO::FETCH_ASSOC)) {
                        $selected = ($employe_selectionne == $row['ID_PERSONNEL']) ? "selected" : "";
                        echo "<option value='" . $row['ID_PERSONNEL'] . "' $selected>";
                        echo htmlspecialchars($row['NOM_PERSONNEL'] . " " . $row['PRENOM_PERSONNEL'], ENT_QUOTES);
                        echo "</option>";
                    }
                    ?>
                </select>
                <button type="submit" class="btn-search">Voir le dossier</button>
            </form>
        </div>

        <?php if ($employe_selectionne && $info_employe): ?>
            <h3 style="color: #333;">Dossier de : <?php echo htmlspecialchars($info_employe['PRENOM_PERSONNEL'] . " " . $info_employe['NOM_PERSONNEL'], ENT_QUOTES); ?></h3>
            
            <table>
                <thead>
                    <tr>
                        <th>Poste occupé</th>
                        <th>Date de début</th>
                        <th>Date de fin</th>
                        <th>Salaire mensuel</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $compteur = 0;
                    while ($poste = $stmt_historique->fetch(PDO::FETCH_ASSOC)) {
                        $compteur++;
                        echo "<tr>";
                        echo "<td><strong>" . htmlspecialchars($poste['LIBELLE_EMPLOI'], ENT_QUOTES) . "</strong></td>";
                        echo "<td>" . htmlspecialchars($poste['DATE_DEBUT'], ENT_QUOTES) . "</td>";
                        
                        // Si la date de fin est vide (NULL), ça veut dire qu'il est toujours en poste !
                        if (empty($poste['DATE_FIN'])) {
                            echo "<td><span class='badge-actif'>Poste actuel</span></td>";
                        } else {
                            echo "<td>" . htmlspecialchars($poste['DATE_FIN'], ENT_QUOTES) . "</td>";
                        }
                        
                        echo "<td>" . htmlspecialchars($poste['SALAIRE'], ENT_QUOTES) . " €</td>";
                        echo "</tr>";
                    }

                    if ($compteur === 0) {
                        echo "<tr><td colspan='4' style='text-align:center; color:#999; font-style:italic;'>Aucun contrat enregistré pour cet employé.</td></tr>";
                    }
                    ?>
                </tbody>
            </table>
            <?php $stmt_historique->closeCursor(); ?>
        <?php endif; ?>
        
        <a href="dashboard.php" class="btn btn-secondary">← Retour au tableau de bord</a>
    </div>

<?php include 'footer.php'; ?>
<?php $stmt_personnel->closeCursor(); ?>
