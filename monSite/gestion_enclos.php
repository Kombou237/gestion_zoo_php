<?php
session_start();

if (!isset($_SESSION['id_user'])) {
    header("Location: login.php");
    exit();
}

require_once 'db_connect.php';
require_once 'roles.inc.php';
exigerRole($conn, ['Directeur', 'Soigneur Animalier', 'Vétérinaire', 'Agent d\'entretien']);

$sql_enclos = "SELECT e.Num_Enclo, e.Surface, z.Nom_Zone, COUNT(a.Id_Animal) AS NB_ANIMAUX 
               FROM ENCLO e
               JOIN ZONE z ON e.Num_Zone = z.Num_Zone
               LEFT JOIN ANIMAL a ON e.Num_Enclo = a.Num_Enclo
               GROUP BY e.Num_Enclo, e.Surface, z.Nom_Zone
               ORDER BY z.Nom_Zone ASC, e.Num_Enclo ASC";

$stmt_enclos = $conn->prepare($sql_enclos);
@$stmt_enclos->execute();

//Si l'utilisateur a cliqué sur un enclos spécifique
$enclos_selectionne = $_GET['id'] ?? null;
$stmt_animaux = null;

if ($enclos_selectionne) {
    $sql_animaux = "SELECT a.Id_Animal, a.Nom_animal, e.Nom_Usuel 
                    FROM ANIMAL a
                    JOIN ESPECE e ON a.Id_Especes = e.Id_Especes
                    WHERE a.Num_Enclo = :id_enclos
                    ORDER BY a.Nom_animal ASC";
    $stmt_animaux = $conn->prepare($sql_animaux);
    $stmt_animaux->bindParam(':id_enclos', $enclos_selectionne);
    @$stmt_animaux->execute();
}
?>

<?php include 'header.php'; ?>

    <div class="container">
        <h2><i class="ph ph-house-line"></i> Carte des enclos du Zoo</h2>
        <p>Voici la liste de tous les habitats disponibles dans le parc.</p>

        <table>
            <thead>
                <tr>
                    <th>N° Enclos</th>
                    <th>Zone</th>
                    <th>Surface (m²)</th>
                    <th>Population</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php
                while ($row = $stmt_enclos->fetch(PDO::FETCH_ASSOC)) {
                    echo "<tr>";
                    echo "<td><strong>Enclos " . htmlspecialchars($row['NUM_ENCLO'], ENT_QUOTES) . "</strong></td>";
                    echo "<td>" . htmlspecialchars($row['NOM_ZONE'], ENT_QUOTES) . "</td>";
                    echo "<td>" . htmlspecialchars($row['SURFACE'], ENT_QUOTES) . "</td>";
                    
                    // On met un badge rouge si l'enclos est vide, gris sinon
                    $nb = $row['NB_ANIMAUX'];
                    $classe_badge = ($nb == 0) ? 'badge badge-vide' : 'badge';
                    echo "<td><span class='$classe_badge'>" . $nb . " animal(aux)</span></td>";
                    
                    // Le bouton pour voir les détails (recharge la page avec ?id=...)
                    echo "<td><a href='gestion_enclos.php?id=" . urlencode($row['NUM_ENCLO']) . "' class='btn btn-primary'>Voir habitants <i class='ph ph-eye'></i></a></td>";
                    echo "</tr>";
                }
                ?>
            </tbody>
        </table>
        <?php $stmt_enclos->closeCursor(); ?>

        <?php if ($enclos_selectionne && $stmt_animaux): ?>
            <div class="details-box">
                <h3 style="margin-top:0;"><i class="ph ph-paw-print"></i> Habitants de l'enclos n°<?php echo htmlspecialchars($enclos_selectionne, ENT_QUOTES); ?></h3>
                <ul>
                    <?php
                    $compteur = 0;
                    while ($animal = $stmt_animaux->fetch(PDO::FETCH_ASSOC)) {
                        $compteur++;
                        // Lien vers le profil de l'animal pour faire une navigation fluide !
                        echo "<li>";
                        echo "<a href='profil_animal.php?id=" . urlencode($animal['ID_ANIMAL']) . "' style='text-decoration:none; color:#007bff; font-weight:bold;'>";
                        echo htmlspecialchars($animal['NOM_ANIMAL'], ENT_QUOTES) . "</a> ";
                        echo " (" . htmlspecialchars($animal['NOM_USUEL'], ENT_QUOTES) . ")";
                        echo "</li>";
                    }

                    if ($compteur === 0) {
                        echo "<em>Cet enclos est actuellement inoccupé.</em>";
                    }
                    ?>
                </ul>
            </div>
            <?php $stmt_animaux->closeCursor(); ?>
        <?php endif; ?>

        <a href="dashboard.php" class="btn btn-secondary">← Retour au tableau de bord</a>
    </div>

<?php include 'footer.php'; ?>
