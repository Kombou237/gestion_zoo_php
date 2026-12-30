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

$sql_liste = "SELECT p.Id_Personnel, p.Nom_personnel, p.Prenom_personnel, e.Libelle_emploi
              FROM PERSONNEL p
              LEFT JOIN OCCUPER o ON p.Id_Personnel = o.Id_Personnel AND (o.Date_fin IS NULL OR o.Date_fin >= CURDATE())
              LEFT JOIN EMPLOI e ON o.Id_Emploi = e.Id_Emploi
              ORDER BY p.Id_Personnel ASC";
$stmt_liste = $conn->prepare($sql_liste);
@$stmt_liste->execute();
?>

<?php include 'header.php'; ?>

    <div class="container">
        <h2>
            👨‍💼 Annuaire du Personnel
            <a href="ajouter_employe.php" class="btn-add">➕ Recruter</a>
        </h2>
        
        <table>
            <thead>
                <tr>
                    <th style="text-align: center;">Identifiant (Login)</th>
                    <th>Nom & Prénom</th>
                    <th>Poste actuel</th>
                </tr>
            </thead>
            <tbody>
                <?php
                while ($row = $stmt_liste->fetch(PDO::FETCH_ASSOC)) {
                    echo "<tr>";
                    // L'ID bien mis en évidence pour que le directeur ne le rate pas !
                    echo "<td style='text-align: center;'><span class='badge-id'>" . htmlspecialchars($row['ID_PERSONNEL'], ENT_QUOTES) . "</span></td>";
                    
                    echo "<td><strong>" . htmlspecialchars($row['NOM_PERSONNEL'] . " " . $row['PRENOM_PERSONNEL'], ENT_QUOTES) . "</strong></td>";
                    
                    $poste = $row['LIBELLE_EMPLOI'] ?? 'Aucun poste actif';
                    echo "<td><span class='badge-poste'>" . htmlspecialchars($poste, ENT_QUOTES) . "</span></td>";
                    echo "</tr>";
                }
                ?>
            </tbody>
        </table>
        
        <a href="dashboard.php" class="btn btn-secondary">← Retour au tableau de bord</a>
    </div>

<?php include 'footer.php'; ?>
<?php $stmt_liste->closeCursor(); ?>
