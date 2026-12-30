<?php
session_start();

if (!isset($_SESSION['id_user'])) {
    header("Location: login.php");
    exit();
}

require_once 'db_connect.php';
require_once 'roles.inc.php';
exigerRole($conn, ['Directeur', 'Soigneur Animalier', 'Vétérinaire', 'Agent d\'entretien', 'Comptable']);

$resultats = null;
$message = "";

if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['q'])) {
    $recherche = trim($_GET['q']);

    if (!empty($recherche)) {
        $sql = "SELECT a.Id_Animal, a.Nom_animal, a.Poids, e.Nom_Usuel, a.Num_Enclo 
                FROM ANIMAL a
                JOIN ESPECE e ON a.Id_Especes = e.Id_Especes
                WHERE LOWER(a.Nom_animal) LIKE LOWER(:mot_cle) 
                   OR LOWER(e.Nom_Usuel) LIKE LOWER(:mot_cle)
                ORDER BY a.Nom_animal ASC";
        
        $stmt = $conn->prepare($sql);

        // On ajoute les % pour dire "qui contient ce mot" (ex: %simba%)
        $mot_cle_sql = '%' . $recherche . '%';
        $stmt->bindParam(':mot_cle', $mot_cle_sql);

        $success = @$stmt->execute();

        if ($success) {
            $resultats = $stmt; // On garde le statement pour l'afficher plus bas
        } else {
            $e = ["message" => implode(" ", $stmt->errorInfo())];
            $message = "<div class='error'>Erreur de recherche : " . htmlentities($e['message'], ENT_QUOTES) . "</div>";
        }
    }
}
?>

<?php include 'header.php'; ?>

    <div class="container">
        <h2><i class="ph ph-magnifying-glass"></i> Rechercher un pensionnaire</h2>
        
        <?php echo $message; ?>

        <form action="recherche_animal.php" method="GET" style="display: flex; gap: 1rem; margin-bottom: 2rem; align-items: flex-start;">
            <div class="form-group" style="flex: 1; margin: 0;">
                <input type="text" name="q" placeholder="Nom de l'animal ou espèce..." value="<?php echo isset($_GET['q']) ? htmlspecialchars($_GET['q'], ENT_QUOTES) : ''; ?>">
            </div>
            <button type="submit" class="btn btn-primary">Chercher</button>
        </form>

        <?php if ($resultats): ?>
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Nom</th>
                        <th>Espèce</th>
                        <th>Poids (kg)</th>
                        <th>Enclos n°</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    $compteur = 0;
                    // On lit chaque ligne renvoyée par Oracle
                    while ($row = $resultats->fetch(PDO::FETCH_ASSOC)) {
                        $compteur++;
                        echo "<tr>";
                        echo "<td>" . htmlspecialchars($row['ID_ANIMAL'] ?? '', ENT_QUOTES) . "</td>";
                        // On crée un lien vers profil_animal.php en passant l'ID de l'animal dans l'URL (méthode GET)
$url_profil = "profil_animal.php?id=" . urlencode($row['ID_ANIMAL']);
echo "<td><a href='" . $url_profil . "' style='font-weight:bold; color:#007bff; text-decoration:none;'>🔗 " . htmlspecialchars($row['NOM_ANIMAL'] ?? '', ENT_QUOTES) . "</a></td>";
                        echo "<td>" . htmlspecialchars($row['NOM_USUEL'] ?? '', ENT_QUOTES) . "</td>";
                        echo "<td>" . htmlspecialchars($row['POIDS'] ?? '-', ENT_QUOTES) . "</td>";
                        echo "<td>" . htmlspecialchars($row['NUM_ENCLO'] ?? 'Non assigné', ENT_QUOTES) . "</td>";
                        echo "</tr>";
                    }

                    if ($compteur === 0) {
                        echo "<tr><td colspan='5' class='no-result'>Aucun animal trouvé pour cette recherche.</td></tr>";
                    }
                    ?>
                </tbody>
            </table>
            <?php $resultats->closeCursor(); ?>
        <?php endif; ?>
        
        <a href="dashboard.php" class="btn btn-secondary">← Retour au tableau de bord</a>
    </div>

<?php include 'footer.php'; ?>
