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
    $nom = trim($_POST['nom']);
    $prenom = trim($_POST['prenom']);
    $mdp_clair = $_POST['mdp'];
    $id_emploi = $_POST['id_emploi'];
    $salaire = $_POST['salaire'];
    
    $num_zone = !empty($_POST['num_zone']) ? $_POST['num_zone'] : null;

    if (!empty($nom) && !empty($prenom) && !empty($mdp_clair) && !empty($id_emploi) && !empty($salaire)) {
        
        $mdp_hash = password_hash($mdp_clair, PASSWORD_DEFAULT);

        $sql_max = "SELECT IFNULL(MAX(Id_Personnel), 0) + 1 AS NEXT_ID FROM PERSONNEL";
        $stmt_max = $conn->prepare($sql_max);
        $stmt_max->execute();
        $nouvel_id = $stmt_max->fetch(PDO::FETCH_ASSOC)['NEXT_ID'];
        $stmt_max->closeCursor();

        // C. Insérer dans PERSONNEL (Attention à l'orthographe Mot_de_Passe)
        $sql_perso = "INSERT INTO PERSONNEL (Id_Personnel, Nom_personnel, Prenom_personnel, Mot_de_Passe, Num_Zone) 
                      VALUES (:id, :nom, :pre, :mdp, :zone)";
        $stmt_p = $conn->prepare($sql_perso);
        $stmt_p->bindParam(':id', $nouvel_id);
        $stmt_p->bindParam(':nom', $nom);
        $stmt_p->bindParam(':pre', $prenom);
        $stmt_p->bindParam(':mdp', $mdp_hash);
        $stmt_p->bindParam(':zone', $num_zone);

        $success_p = @$stmt_p->execute();

        if ($success_p) {
            $sql_occuper = "INSERT INTO OCCUPER (Id_Personnel, Id_Emploi, Date_debut, Date_fin, Salaire) 
                            VALUES (:id, :emp, :date_d, NULL, :sal)";
            $stmt_o = $conn->prepare($sql_occuper);
            $date_aujourdhui = date('Y-m-d'); // Date du jour formatée pour Oracle
            
            $stmt_o->bindParam(':id', $nouvel_id);
            $stmt_o->bindParam(':emp', $id_emploi);
            $stmt_o->bindParam(':date_d', $date_aujourdhui);
            $stmt_o->bindParam(':sal', $salaire);
            
            $success_o = @$stmt_o->execute();

            if ($success_o) {
                // oci_commit removed (PDO auto-commits) // On valide les DEUX tables !
                $message = "<div class='success'>✅ Employé recruté ! Son identifiant de connexion est : <strong>$nouvel_id</strong></div>";
            } else {
                $e_occ = ["message" => implode(" ", $stmt_o->errorInfo())];
                // oci_rollback removed // On annule la création du compte si le contrat échoue
                $message = "<div class='error'>Erreur lors de la création du contrat : " . htmlentities($e_occ['message'], ENT_QUOTES) . "</div>";
            }
            $stmt_o->closeCursor();
        } else {
            $e_perso = ["message" => implode(" ", $stmt_p->errorInfo())];
            $message = "<div class='error'>Erreur lors de la création du compte : " . htmlentities($e_perso['message'], ENT_QUOTES) . "</div>";
        }
        $stmt_p->closeCursor();
    } else {
        $message = "<div class='error'>Veuillez remplir tous les champs obligatoires.</div>";
    }
}

$stmt_e = $conn->prepare("SELECT Id_Emploi, Libelle_emploi FROM EMPLOI ORDER BY Libelle_emploi ASC"); 
@$stmt_e->execute();

$stmt_z = $conn->prepare("SELECT Num_Zone, Nom_Zone FROM ZONE ORDER BY Nom_Zone ASC"); 
@$stmt_z->execute();
?>

<?php include 'header.php'; ?>

    <div class="container">
        <h2>🤝 Recruter un nouveau membre</h2>
        
        <?php echo $message; ?>

        <form action="recruter_employe.php" method="POST">
            <div class="form-group">
                <label>Nom de famille * :</label>
                <input type="text" name="nom" required>
            </div>
            <div class="form-group">
                <label>Prénom * :</label>
                <input type="text" name="prenom" required>
            </div>
            <div class="form-group">
                <label>Mot de passe (pour sa connexion) * :</label>
                <input type="password" name="mdp" placeholder="Créez un mot de passe temporaire" required>
            </div>
            
            <h3 style="color: #666; margin-top: 25px;">Son affectation</h3>
            
            <div class="form-group">
                <label>Poste occupé * :</label>
                <select name="id_emploi" required>
                    <option value="">-- Choisissez un métier --</option>
                    <?php
                    while ($row = $stmt_e->fetch(PDO::FETCH_ASSOC)) {
                        echo "<option value='" . $row['ID_EMPLOI'] . "'>" . htmlspecialchars($row['LIBELLE_EMPLOI'], ENT_QUOTES) . "</option>";
                    }
                    ?>
                </select>
            </div>
            
            <div class="form-group">
                <label>Zone d'affectation (Optionnelle) :</label>
                <select name="num_zone">
                    <option value="">-- Aucune zone spécifique --</option>
                    <?php
                    while ($row = $stmt_z->fetch(PDO::FETCH_ASSOC)) {
                        echo "<option value='" . $row['NUM_ZONE'] . "'>" . htmlspecialchars($row['NOM_ZONE'], ENT_QUOTES) . "</option>";
                    }
                    ?>
                </select>
            </div>

            <div class="form-group">
                <label>Salaire mensuel (€) * :</label>
                <input type="number" step="0.01" name="salaire" placeholder="ex: 2000" required>
            </div>

            <button type="submit" class="btn btn-primary">Valider l'embauche</button>
        </form>
        
        <a href="dashboard.php" class="btn btn-secondary">← Retour au tableau de bord</a>
    </div>

<?php include 'footer.php'; ?>

<?php 
$stmt_e->closeCursor(); 
$stmt_z->closeCursor(); 
?>
