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

// Seuls les métiers animaliers (et le directeur) ont accès au carnet
$roles_autorises = ['Directeur', 'Soigneur Animalier', 'Vétérinaire'];
if (!in_array($poste, $roles_autorises)) {
    header("Location: dashboard.php");
    exit();
}

$message = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    
    if (isset($_POST['action']) && $_POST['action'] === 'doses') {
        $id_animal = $_POST['id_animal'];
        $dose_soins = trim($_POST['dose_soins']);
        $dose_nourriture = trim($_POST['dose_nourriture']);

        if (!empty($id_animal) && !empty($dose_soins) && !empty($dose_nourriture)) {
            // On vérifie si une ligne existe déjà pour ce duo (Animal + Ce Soigneur)
            $sql_check = "SELECT COUNT(*) AS NB FROM CHARGER WHERE Id_Animal = :ida AND Id_Personnel = :idp";
            $stmt_check = $conn->prepare($sql_check);
            $stmt_check->bindParam(':ida', $id_animal);
            $stmt_check->bindParam(':idp', $id_connecte);
            $stmt_check->execute();
            $existe = $stmt_check->fetch(PDO::FETCH_ASSOC)['NB'];
            $stmt_check->closeCursor();

            if ($existe > 0) {
                // UPDATE : Mise à jour de la ration existante
                $sql_upsert = "UPDATE CHARGER SET Dose_Journaliere_Soins = :ds, Dose_Journaliere_Nourriture = :dn 
                               WHERE Id_Animal = :ida AND Id_Personnel = :idp";
            } else {
                // INSERT : Création d'une nouvelle ration
                $sql_upsert = "INSERT INTO CHARGER (Id_Animal, Id_Personnel, Dose_Journaliere_Soins, Dose_Journaliere_Nourriture) 
                               VALUES (:ida, :idp, :ds, :dn)";
            }

            $stmt_up = $conn->prepare($sql_upsert);
            $stmt_up->bindParam(':ida', $id_animal);
            $stmt_up->bindParam(':idp', $id_connecte);
            $stmt_up->bindParam(':ds', $dose_soins);
            $stmt_up->bindParam(':dn', $dose_nourriture);

            if (@$stmt_up->execute()) {
                // oci_commit removed (PDO auto-commits)
                $message = "<div class='success'>🥩 Les doses journalières ont été enregistrées avec succès !</div>";
            } else {
                $e = ["message" => implode(" ", $stmt_up->errorInfo())];
                $message = "<div class='error'>Erreur d'enregistrement : " . htmlentities($e['message'], ENT_QUOTES) . "</div>";
            }
            $stmt_up->closeCursor();
        }
    }

    // Le soigneur/véto enregistre une intervention médicale
    if (isset($_POST['action']) && $_POST['action'] === 'intervention') {
        $id_animal_soin = $_POST['id_animal_soin'];
        $type_soin = trim($_POST['type_soin']);
        $date_soin = $_POST['date_soin'];

        if (!empty($id_animal_soin) && !empty($type_soin) && !empty($date_soin)) {
            // Auto-incrémentation de l'ID du soin
            $sql_max = "SELECT IFNULL(MAX(Id_Soins), 0) + 1 AS NEXT_ID FROM SOIN";
            $stmt_max = $conn->prepare($sql_max);
            $stmt_max->execute();
            $nouvel_id_soin = $stmt_max->fetch(PDO::FETCH_ASSOC)['NEXT_ID'];
            $stmt_max->closeCursor();

            $sql_insert_soin = "INSERT INTO SOIN (Id_Soins, Type_soins, Date_soin, Id_Personnel, Id_Animal) 
                                VALUES (:ids, :type, :dates, :idp, :ida)";
            $stmt_soin = $conn->prepare($sql_insert_soin);
            $stmt_soin->bindParam(':ids', $nouvel_id_soin);
            $stmt_soin->bindParam(':type', $type_soin);
            $stmt_soin->bindParam(':dates', $date_soin);
            $stmt_soin->bindParam(':idp', $id_connecte); // L'auteur du soin est celui qui est connecté
            $stmt_soin->bindParam(':ida', $id_animal_soin);

            if (@$stmt_soin->execute()) {
                // oci_commit removed (PDO auto-commits)
                $message = "<div class='success'>💉 L'intervention médicale a bien été ajoutée au carnet de santé !</div>";
            } else {
                $e = ["message" => implode(" ", $stmt_soin->errorInfo())];
                $message = "<div class='error'>Erreur lors de l'ajout du soin : " . htmlentities($e['message'], ENT_QUOTES) . "</div>";
            }
            $stmt_soin->closeCursor();
        }
    }
}

$sql_animaux = "SELECT Id_Animal, Nom_animal FROM ANIMAL ORDER BY Nom_animal ASC";
$stmt_animaux = $conn->prepare($sql_animaux);
@$stmt_animaux->execute();


$liste_animaux = [];
while ($row = $stmt_animaux->fetch(PDO::FETCH_ASSOC)) {
    $liste_animaux[] = $row;
}
$stmt_animaux->closeCursor();
?>

<?php include 'header.php'; ?>

    <div class="container">
        <a href="dashboard.php" class="btn btn-secondary">← Retour au tableau de bord</a>

        <div class="header-carnet">
            <h2><i class="ph ph-clipboard-text"></i> Carnet de bord : Alimentation & Santé</h2>
            <span class="badge-role"><?php echo htmlspecialchars($poste, ENT_QUOTES); ?></span>
        </div>

        <?php echo $message; ?>

        <div class="grid-layout">
            
            <div class="panel">
                <h3 class="title-nourriture">🥩 Doses Journalières</h3>
                <p style="color: #666; font-size: 14px; margin-bottom: 20px;">Mettez à jour les rations quotidiennes dont vous avez la charge.</p>
                
                <form action="carnet_soins.php" method="POST">
                    <input type="hidden" name="action" value="doses">
                    
                    <div class="form-group">
                        <label>Sélectionner l'animal :</label>
                        <select name="id_animal" required>
                            <option value="">-- Choisir un animal --</option>
                            <?php foreach ($liste_animaux as $animal): ?>
                                <option value="<?php echo htmlspecialchars($animal['ID_ANIMAL'], ENT_QUOTES); ?>">
                                    <?php echo htmlspecialchars($animal['NOM_ANIMAL'], ENT_QUOTES); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label>Dose de nourriture par jour :</label>
                        <input type="text" name="dose_nourriture" placeholder="ex: 5 kg de viande rouge" required>
                    </div>

                    <div class="form-group">
                        <label>Consignes de soins basiques :</label>
                        <textarea name="dose_soins" rows="3" placeholder="ex: Brossage quotidien du pelage, nettoyage des sabots..." required></textarea>
                    </div>

                    <button type="submit" class="btn btn-primary-green">Enregistrer les rations</button>
                </form>
            </div>

            <div class="panel">
                <h3 class="title-soin">💉 Intervention Médicale</h3>
                <p style="color: #666; font-size: 14px; margin-bottom: 20px;">Enregistrez un acte médical spécifique (soin de bobo ou soin complexe).</p>
                
                <form action="carnet_soins.php" method="POST">
                    <input type="hidden" name="action" value="intervention">
                    
                    <div class="form-group">
                        <label>Sélectionner le patient :</label>
                        <select name="id_animal_soin" required>
                            <option value="">-- Choisir un animal --</option>
                            <?php foreach ($liste_animaux as $animal): ?>
                                <option value="<?php echo htmlspecialchars($animal['ID_ANIMAL'], ENT_QUOTES); ?>">
                                    <?php echo htmlspecialchars($animal['NOM_ANIMAL'], ENT_QUOTES); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label>Date de l'intervention :</label>
                        <input type="date" name="date_soin" value="<?php echo date('Y-m-d'); ?>" required>
                    </div>

                    <div class="form-group">
                        <label>Type de soin réalisé :</label>
                        <input type="text" name="type_soin" placeholder="ex: Vaccin annuel, Désinfection plaie patte gauche..." required>
                    </div>

                    <button type="submit" class="btn btn-primary-red">Valider l'intervention</button>
                </form>
            </div>

        </div>
    </div>

<?php include 'footer.php'; ?>
