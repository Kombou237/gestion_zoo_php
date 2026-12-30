<?php
session_start();

if (!isset($_SESSION['id_user'])) {
    header("Location: login.php");
    exit();
}

require_once 'db_connect.php';
$id_connecte = $_SESSION['id_user'];

$sql_role = "SELECT p.Num_Zone, e.Libelle_emploi 
             FROM PERSONNEL p
             LEFT JOIN OCCUPER o ON p.Id_Personnel = o.Id_Personnel AND (o.Date_fin IS NULL OR o.Date_fin >= CURDATE())
             LEFT JOIN EMPLOI e ON o.Id_Emploi = e.Id_Emploi
             WHERE p.Id_Personnel = :id";
$stmt_role = $conn->prepare($sql_role);
$stmt_role->bindParam(':id', $id_connecte);
@$stmt_role->execute();
$profil = $stmt_role->fetch(PDO::FETCH_ASSOC);

$poste = $profil['LIBELLE_EMPLOI'] ?? '';
$zone_employe = $profil['NUM_ZONE']; // La fameuse zone !
$stmt_role->closeCursor();

$roles_autorises = ['Directeur', 'Comptable', 'Personnel de boutique'];
if (!in_array($poste, $roles_autorises)) {
    header("Location: dashboard.php");
    exit();
}

$message = "";

//AJOUT D'UN RELEVÉ
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $num_boutique = $_POST['num_boutique'];
    $date_releve = $_POST['date_releve'];
    $montant_brut = str_replace(',', '.', $_POST['montant']);
    $montant = (float) $montant_brut;

    if (!empty($num_boutique) && !empty($date_releve) && $montant > 0) {
        $sql_max = "SELECT IFNULL(MAX(Num_Releve), 0) + 1 AS NEXT_ID FROM RELEVER_CHIFFRE_AFFAIRE";
        $stmt_max = $conn->prepare($sql_max); $stmt_max->execute();
        $nouvel_id = $stmt_max->fetch(PDO::FETCH_ASSOC)['NEXT_ID']; $stmt_max->closeCursor();

        $sql_insert = "INSERT INTO RELEVER_CHIFFRE_AFFAIRE (Num_Releve, Date_releve, Montant, Num_Boutique) 
                       VALUES (:id, :date_r, :montant, :boutique)";
        $stmt_in = $conn->prepare($sql_insert);
        $stmt_in->bindParam(':id', $nouvel_id);
        $stmt_in->bindParam(':date_r', $date_releve);
        $stmt_in->bindParam(':montant', $montant);
        $stmt_in->bindParam(':boutique', $num_boutique);

        if (@$stmt_in->execute()) {
            // oci_commit removed (PDO auto-commits)
            $message = "<div class='success'>💰 La recette de " . number_format($montant, 2, ',', ' ') . " € a bien été enregistrée !</div>";
        } else {
            $e = ["message" => implode(" ", $stmt_in->errorInfo())];
            $message = "<div class='error'>Erreur d'insertion : " . htmlentities($e['message'], ENT_QUOTES) . "</div>";
        }
        $stmt_in->closeCursor();
    } else {
        $message = "<div class='error'>Veuillez remplir tous les champs avec un montant valide.</div>";
    }
}


if ($poste === 'Directeur' || $poste === 'Comptable') {
    // Les grands manitous voient toutes les boutiques
    $sql_boutiques = "SELECT Num_Boutique, Nom_Boutique FROM BOUTIQUE ORDER BY Nom_Boutique ASC";
    $stmt_boutiques = $conn->prepare($sql_boutiques);
} else {

    $zone_securisee = $zone_employe ? $zone_employe : -1; 
    $sql_boutiques = "SELECT Num_Boutique, Nom_Boutique FROM BOUTIQUE WHERE Num_Zone = :zone ORDER BY Nom_Boutique ASC";
    $stmt_boutiques = $conn->prepare($sql_boutiques);
    $stmt_boutiques->bindParam(':zone', $zone_securisee);
}
@$stmt_boutiques->execute();

// TABLEAU DE BORD FINANCIER
$sql_stats = "SELECT b.Nom_Boutique, b.Type_Boutique, SUM(r.Montant) AS TOTAL_CA 
              FROM BOUTIQUE b
              LEFT JOIN RELEVER_CHIFFRE_AFFAIRE r ON b.Num_Boutique = r.Num_Boutique
              GROUP BY b.Nom_Boutique, b.Type_Boutique
              ORDER BY TOTAL_CA DESC"; 
$stmt_stats = $conn->prepare($sql_stats);
@$stmt_stats->execute();
?>

<?php include 'header.php'; ?>

        <?php echo $message; ?>

        <div class="grid-layout">

            <!-- ─── Formulaire ─── -->
            <div class="card">
                <div class="card-header">
                    <div class="card-title">Enregistrer une recette</div>
                </div>
                <div class="card-inner">
                    <form action="gestion_finances.php" method="POST">
                        <div class="form-group">
                            <label>Boutique</label>
                            <select name="num_boutique" required>
                                <option value="">— Sélectionner —</option>
                                <?php
                                $nb_boutiques = 0;
                                while ($row = $stmt_boutiques->fetch(PDO::FETCH_ASSOC)) {
                                    $nb_boutiques++;
                                    echo "<option value='" . $row['NUM_BOUTIQUE'] . "'>"
                                       . htmlspecialchars($row['NOM_BOUTIQUE'], ENT_QUOTES)
                                       . "</option>";
                                }
                                if ($nb_boutiques == 0)
                                    echo "<option value='' disabled>Aucune boutique dans votre zone</option>";
                                ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Date du relevé</label>
                            <input type="date" name="date_releve"
                                   value="<?php echo date('Y-m-d'); ?>" required>
                        </div>
                        <div class="form-group" style="margin-bottom:1.5rem">
                            <label>Montant (€)</label>
                            <input type="number" step="0.01" name="montant"
                                   placeholder="ex : 1 250,50" required>
                        </div>
                        <button type="submit" class="btn btn-primary w-full">
                            Valider la recette
                        </button>
                    </form>
                </div>
            </div>

            <!-- ─── Tableau CA ─── -->
            <div class="card">
                <div class="card-header">
                    <div class="card-title">Chiffre d'Affaires Global</div>
                </div>
                <div class="table-responsive">
                    <table>
                        <thead>
                            <tr>
                                <th>Boutique</th>
                                <th>Type</th>
                                <th style="text-align:right">Total généré</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $grand_total = 0;
                            while ($stat = $stmt_stats->fetch(PDO::FETCH_ASSOC)) {
                                echo "<tr>";
                                echo "<td>" . htmlspecialchars($stat['NOM_BOUTIQUE'], ENT_QUOTES) . "</td>";
                                echo "<td style='color:var(--text-secondary)'>" . htmlspecialchars($stat['TYPE_BOUTIQUE'] ?? '—', ENT_QUOTES) . "</td>";
                                if ($stat['TOTAL_CA'] !== null) {
                                    echo "<td class='montant' style='text-align:right'>" . number_format($stat['TOTAL_CA'], 2, ',', ' ') . " €</td>";
                                    $grand_total += $stat['TOTAL_CA'];
                                } else {
                                    echo "<td class='montant-muted' style='text-align:right'>0,00 €</td>";
                                }
                                echo "</tr>";
                            }
                            ?>
                        </tbody>
                        <tfoot>
                            <tr>
                                <td colspan="2" style="text-align:right;font-weight:700;">Total Zoo</td>
                                <td class="montant" style="text-align:right;font-size:1.05rem">
                                    <?php echo number_format($grand_total, 2, ',', ' '); ?> €
                                </td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>

        </div>
    <?php include 'footer.php'; ?>