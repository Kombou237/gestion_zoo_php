<?php
session_start();

if (!isset($_SESSION['id_user'])) {
    header("Location: login.php");
    exit();
}

require_once 'db_connect.php';
require_once 'roles.inc.php';
exigerRole($conn, ['Directeur']);

$sql = "SELECT 
            v.Prenom_visiteur, 
            v.Nom_visiteur, 
            a.Nom_animal, 
            e.Nom_Usuel,
            n.libelle_niveau
        FROM PARRAINER p
        JOIN VISITEUR v ON p.Id_Visiteur = v.Id_Visiteur
        JOIN ANIMAL a ON p.Id_Animal = a.Id_Animal
        JOIN ESPECE e ON a.Id_Especes = e.Id_Especes
        JOIN NIVEAU n ON p.Id_Niveau = n.Id_Niveau
        ORDER BY v.Nom_visiteur ASC, a.Nom_animal ASC";

$stmt = $conn->prepare($sql);
@$stmt->execute();
?>

<?php include 'header.php'; ?>

    <div class="container">
        <h2>🏆 Le Mur des Donateurs</h2>
        <p>Retrouvez ici la liste de nos généreux visiteurs qui soutiennent financièrement les animaux du zoo.</p>

        <table>
            <thead>
                <tr>
                    <th>Bienfaiteur</th>
                    <th>Animal parrainé</th>
                    <th>Espèce</th>
                    <th>Niveau de soutien</th>
                </tr>
            </thead>
            <tbody>
                <?php 
                $compteur = 0;
                while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                    $compteur++;
                    echo "<tr>";
                    echo "<td><strong>" . htmlspecialchars($row['PRENOM_VISITEUR'] . " " . $row['NOM_VISITEUR'], ENT_QUOTES) . "</strong></td>";
                    echo "<td>" . htmlspecialchars($row['NOM_ANIMAL'], ENT_QUOTES) . "</td>";
                    echo "<td>" . htmlspecialchars($row['NOM_USUEL'], ENT_QUOTES) . "</td>";
                    echo "<td><span class='badge-niveau'>" . htmlspecialchars($row['LIBELLE_NIVEAU'], ENT_QUOTES) . "</span></td>";
                    echo "</tr>";
                }

                if ($compteur === 0) {
                    echo "<tr><td colspan='4' class='no-data'>Il n'y a aucun parrainage enregistré pour le moment.</td></tr>";
                }
                ?>
            </tbody>
        </table>
        
        <a href="dashboard.php" class="btn btn-secondary">← Retour au tableau de bord</a>
    </div>

<?php include 'footer.php'; ?>

<?php $stmt->closeCursor(); ?>
