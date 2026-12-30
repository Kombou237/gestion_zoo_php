<?php
session_start();

if (!isset($_SESSION['id_user'])) {
    header("Location: login.php");
    exit();
}

require_once 'db_connect.php';
require_once 'roles.inc.php';
exigerRole($conn, ['Directeur', 'Agent d\'entretien']);

$message = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $num_enclo = $_POST['num_enclo'];
    $reparation = trim($_POST['reparation']);
    $nature = trim($_POST['nature']);
    $id_prestataire = $_POST['id_prestataire'];

    if (!empty($num_enclo) && !empty($reparation) && !empty($id_prestataire)) {
        // A. Générer le prochain numéro de travaux
        $sql_max = "SELECT IFNULL(MAX(Id_Travaux), 0) + 1 AS NEXT_ID FROM TRAVAUX";
        $stmt_max = $conn->prepare($sql_max);
        $stmt_max->execute();
        $nouvel_id_travaux = $stmt_max->fetch(PDO::FETCH_ASSOC)['NEXT_ID'];
        $stmt_max->closeCursor();

        $sql_travaux = "INSERT INTO TRAVAUX (Id_Travaux, Reparation, Nature, Num_Enclo) 
                        VALUES (:id, :rep, :nat, :enclo)";
        $stmt_t = $conn->prepare($sql_travaux);
        $stmt_t->bindParam(':id', $nouvel_id_travaux);
        $stmt_t->bindParam(':rep', $reparation);
        $stmt_t->bindParam(':nat', $nature);
        $stmt_t->bindParam(':enclo', $num_enclo);
        $success_t = @$stmt_t->execute();

        if ($success_t) {
            $sql_realiser = "INSERT INTO REALISER (Id_Travaux, Id_Prestataire) 
                             VALUES (:id_trav, :id_prest)";
            $stmt_r = $conn->prepare($sql_realiser);
            $stmt_r->bindParam(':id_trav', $nouvel_id_travaux);
            $stmt_r->bindParam(':id_prest', $id_prestataire);
            $success_r = @$stmt_r->execute();

            if ($success_r) {
                // oci_commit removed (PDO auto-commits) // On valide les DEUX insertions d'un coup !
                $message = "<div class='success'><i class='ph ph-barrier'></i> La demande de travaux a bien été envoyée au prestataire !</div>";
            } else {
                // oci_rollback removed // En cas d'erreur sur la table 2, on annule la table 1 (Sécurité)
                $e = ["message" => implode(" ", $stmt_r->errorInfo())];
                $message = "<div class='error'>Erreur de liaison prestataire : " . htmlentities($e['message'], ENT_QUOTES) . "</div>";
            }
            $stmt_r->closeCursor();
        } else {
            $e = ["message" => implode(" ", $stmt_t->errorInfo())];
            $message = "<div class='error'>Erreur d'insertion travaux : " . htmlentities($e['message'], ENT_QUOTES) . "</div>";
        }
        $stmt_t->closeCursor();
    } else {
        $message = "<div class='error'>Veuillez remplir les champs obligatoires.</div>";
    }
}

$sql_enclos = "SELECT Num_Enclo FROM ENCLO ORDER BY Num_Enclo ASC";
$stmt_enclos = $conn->prepare($sql_enclos);
@$stmt_enclos->execute();

$sql_prestataires = "SELECT Id_prestataire, Nom_Entreprise FROM PRESTATAIRE ORDER BY Nom_Entreprise ASC";
$stmt_prestataires = $conn->prepare($sql_prestataires);
@$stmt_prestataires->execute();

$sql_liste = "SELECT t.Id_Travaux, t.Num_Enclo, t.Reparation, t.Nature, p.Nom_Entreprise 
              FROM TRAVAUX t
              JOIN REALISER r ON t.Id_Travaux = r.Id_Travaux
              JOIN PRESTATAIRE p ON r.Id_Prestataire = p.Id_prestataire
              ORDER BY t.Id_Travaux DESC";
$stmt_liste = $conn->prepare($sql_liste);
@$stmt_liste->execute();
?>

<?php include 'header.php'; ?>

    <div class="container">
        <h2><i class="ph ph-barrier"></i> Carnet de Maintenance et Travaux</h2>
        
        <?php echo $message; ?>

        <div class="grid-layout">
            <div class="form-section">
                <h3 style="margin-top:0; color:#d35400;">Déclarer un incident</h3>
                <form action="gestion_travaux.php" method="POST">
                    <div class="form-group">
                        <label>Numéro de l'enclos * :</label>
                        <select name="num_enclo" required>
                            <option value="">-- Quel enclos ? --</option>
                            <?php
                            while ($row = $stmt_enclos->fetch(PDO::FETCH_ASSOC)) {
                                echo "<option value='" . $row['NUM_ENCLO'] . "'>Enclos n°" . $row['NUM_ENCLO'] . "</option>";
                            }
                            ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Description (Problème) * :</label>
                        <input type="text" name="reparation" placeholder="ex: Clôture électrifiée cassée" required>
                    </div>
                    <div class="form-group">
                        <label>Nature des travaux :</label>
                        <input type="text" name="nature" placeholder="ex: Électricité / Maçonnerie">
                    </div>
                    <div class="form-group">
                        <label>Prestataire assigné * :</label>
                        <select name="id_prestataire" required>
                            <option value="">-- Choisissez l'entreprise --</option>
                            <?php
                            while ($row = $stmt_prestataires->fetch(PDO::FETCH_ASSOC)) {
                                echo "<option value='" . $row['ID_PRESTATAIRE'] . "'>" . htmlspecialchars($row['NOM_ENTREPRISE'], ENT_QUOTES) . "</option>";
                            }
                            ?>
                        </select>
                    </div>
                    <button type="submit" class="btn btn-primary">Valider l'intervention</button>
                </form>
            </div>

            <div class="table-section">
                <h3 style="margin-top:0; color:#d35400;">Interventions en cours</h3>
                <table>
                    <thead>
                        <tr>
                            <th>N° Enclos</th>
                            <th>Problème à réparer</th>
                            <th>Domaine</th>
                            <th>Entreprise en charge</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $compteur = 0;
                        while ($row = $stmt_liste->fetch(PDO::FETCH_ASSOC)) {
                            $compteur++;
                            echo "<tr>";
                            echo "<td><strong>" . htmlspecialchars($row['NUM_ENCLO'], ENT_QUOTES) . "</strong></td>";
                            echo "<td>" . htmlspecialchars($row['REPARATION'], ENT_QUOTES) . "</td>";
                            echo "<td><span class='badge-nature'>" . htmlspecialchars($row['NATURE'] ?? 'Général', ENT_QUOTES) . "</span></td>";
                            echo "<td>" . htmlspecialchars($row['NOM_ENTREPRISE'], ENT_QUOTES) . "</td>";
                            echo "</tr>";
                        }

                        if ($compteur === 0) {
                            echo "<tr><td colspan='4' style='text-align:center; color:#999;'>Aucune réparation prévue. Le zoo est en parfait état !</td></tr>";
                        }
                        ?>
                    </tbody>
                </table>
            </div>
        </div>
        
        <a href="dashboard.php" class="btn btn-secondary">← Retour au tableau de bord</a>
    </div>

<?php include 'footer.php'; ?>

<?php 
$stmt_enclos->closeCursor();
$stmt_prestataires->closeCursor(); 
$stmt_liste->closeCursor(); 
?>
