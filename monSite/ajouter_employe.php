<?php
session_start();
if (!isset($_SESSION['id_user'])) {
    header("Location: login.php");
    exit();
}

require_once 'db_connect.php';
require_once 'roles.inc.php';
exigerRole($conn, ['Directeur']);

$message = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nom = $_POST['nom'];
    $prenom = $_POST['prenom'];
    $mdp_clair = $_POST['mot_de_passe'];
    $id_emploi = $_POST['id_emploi'];
    $salaire = $_POST['salaire'];

    if (empty($nom) || empty($prenom) || empty($mdp_clair) || empty($id_emploi) || empty($salaire)) {
        $message = "<div class='error'>Veuillez remplir tous les champs.</div>";
    } else {
        $mdp_hash = password_hash($mdp_clair, PASSWORD_DEFAULT);

        $sql_max = "SELECT IFNULL(MAX(Id_Personnel), 0) + 1 AS NEXT_ID FROM PERSONNEL";
        $stmt_max = $conn->prepare($sql_max);
        $stmt_max->execute();
        $nouvel_id = $stmt_max->fetch(PDO::FETCH_ASSOC)['NEXT_ID'];
        $stmt_max->closeCursor();

        $sql_perso = "INSERT INTO PERSONNEL (Id_Personnel, Nom_personnel, Prenom_personnel, Mot_de_passe) 
                      VALUES (:id, :nom, :prenom, :mdp)";
        $stmt_perso = $conn->prepare($sql_perso);
        $stmt_perso->bindParam(':id', $nouvel_id);
        $stmt_perso->bindParam(':nom', $nom);
        $stmt_perso->bindParam(':prenom', $prenom);
        $stmt_perso->bindParam(':mdp', $mdp_hash);
        
        $success_perso = @$stmt_perso->execute();

        if ($success_perso) {
            // 2. Si le compte est créé, on insère le contrat dans OCCUPER
            $sql_occuper = "INSERT INTO OCCUPER (Id_Personnel, Id_Emploi, Date_debut, Date_fin, Salaire) 
                            VALUES (:id_perso, :id_emp, CURDATE(), NULL, :salaire)";
            $stmt_occuper = $conn->prepare($sql_occuper);
            $stmt_occuper->bindParam(':id_perso', $nouvel_id);
            $stmt_occuper->bindParam(':id_emp', $id_emploi);
            $stmt_occuper->bindParam(':salaire', $salaire);

            $success_occuper = @$stmt_occuper->execute();

            if ($success_occuper) {
                // oci_commit removed (PDO auto-commits) 
                // Message de succès avec le fameux ID !
                $message = "<div class='success'>✅ Employé ajouté avec succès ! <br>Son identifiant de connexion est le : <strong>" . $nouvel_id . "</strong></div>";
            } else {
                // oci_rollback removed 
                $e = ["message" => implode(" ", $stmt_occuper->errorInfo())];
                $message = "<div class='error'>Erreur lors de l'affectation du poste : " . htmlentities($e['message'], ENT_QUOTES) . "</div>";
            }
            $stmt_occuper->closeCursor();
        } else {
            $e = ["message" => implode(" ", $stmt_perso->errorInfo())];
            $message = "<div class='error'>Erreur lors de la création du compte : " . htmlentities($e['message'], ENT_QUOTES) . "</div>";
        }
        $stmt_perso->closeCursor();
    }
}

$sql_emplois = "SELECT Id_Emploi, Libelle_emploi FROM EMPLOI ORDER BY Libelle_emploi ASC";
$stmt_emplois = $conn->prepare($sql_emplois);
@$stmt_emplois->execute();
?>

<?php include 'header.php'; ?>

    <div class="container">
        <h2>Ajouter un nouveau membre du personnel</h2>
        
        <?php echo $message; ?>

        <form action="ajouter_employe.php" method="POST">
            <div class="form-group">
                <label for="nom">Nom :</label>
                <input type="text" id="nom" name="nom" required>
            </div>

            <div class="form-group">
                <label for="prenom">Prénom :</label>
                <input type="text" id="prenom" name="prenom" required>
            </div>

            <div class="form-group">
                <label for="mot_de_passe">Mot de passe provisoire :</label>
                <input type="password" id="mot_de_passe" name="mot_de_passe" required>
            </div>

            <hr>

            <div class="form-group">
                <label for="id_emploi">Poste attribué :</label>
                <select id="id_emploi" name="id_emploi" required>
                    <option value="">-- Sélectionnez un poste --</option>
                    <?php
                    while ($row = $stmt_emplois->fetch(PDO::FETCH_ASSOC)) {
                        echo "<option value='" . $row['ID_EMPLOI'] . "'>" . htmlspecialchars($row['LIBELLE_EMPLOI'], ENT_QUOTES) . "</option>";
                    }
                    ?>
                </select>
            </div>

            <div class="form-group">
                <label for="salaire">Salaire mensuel (€) :</label>
                <input type="number" step="0.01" id="salaire" name="salaire" required>
            </div>

            <button type="submit" class="btn btn-primary">Créer l'employé et le contrat</button>
        </form>
        
        <a href="dashboard.php" class="btn btn-secondary">← Retour au tableau de bord</a>
    </div>

<?php include 'footer.php'; ?>
<?php $stmt_emplois->closeCursor(); ?>
