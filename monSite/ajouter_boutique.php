<?php
session_start();

if (!isset($_SESSION['id_user'])) {
    header("Location: login.php");
    exit();
}

require_once 'db_connect.php';
$id_connecte = $_SESSION['id_user'];

// SÉCURITÉ : VÉRIFICATION DU RÔLE
$sql_role = "SELECT e.Libelle_emploi 
             FROM PERSONNEL p
             LEFT JOIN OCCUPER o ON p.Id_Personnel = o.Id_Personnel AND (o.Date_fin IS NULL OR o.Date_fin >= CURDATE())
             LEFT JOIN EMPLOI e ON o.Id_Emploi = e.Id_Emploi
             WHERE p.Id_Personnel = :id";
$stmt_role = $conn->prepare($sql_role);
$stmt_role->bindParam(':id', $id_connecte);
@$stmt_role->execute();
$poste = $stmt_role->fetch(PDO::FETCH_ASSOC)['LIBELLE_EMPLOI'] ?? '';
$stmt_role->closeCursor();

if ($poste !== 'Directeur') {
    header("Location: dashboard.php");
    exit();
}

$message = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nom_boutique = trim($_POST['nom_boutique']);
    $type_boutique = $_POST['type_boutique'];
    $num_zone = $_POST['num_zone'];

    if (!empty($nom_boutique) && !empty($type_boutique) && !empty($num_zone)) {
        
        // Calcul automatique de l'ID de la nouvelle boutique
        $sql_max = "SELECT IFNULL(MAX(Num_Boutique), 0) + 1 AS NEXT_ID FROM BOUTIQUE";
        $stmt_max = $conn->prepare($sql_max);
        $stmt_max->execute();
        $nouvel_id = $stmt_max->fetch(PDO::FETCH_ASSOC)['NEXT_ID'];
        $stmt_max->closeCursor();

        // Insertion parfaite respectant ta structure de base de données
        $sql_insert = "INSERT INTO BOUTIQUE (Num_Boutique, Nom_Boutique, Type_Boutique, Num_Zone) 
                       VALUES (:id, :nom, :type, :zone)";
        $stmt_insert = $conn->prepare($sql_insert);
        
        $stmt_insert->bindParam(':id', $nouvel_id);
        $stmt_insert->bindParam(':nom', $nom_boutique);
        $stmt_insert->bindParam(':type', $type_boutique);
        $stmt_insert->bindParam(':zone', $num_zone);

        if (@$stmt_insert->execute()) {
            // oci_commit removed (PDO auto-commits)
            $message = "<div class='success'>✅ La boutique \"$nom_boutique\" a été ouverte avec succès dans la Zone $num_zone !</div>";
        } else {
            $e = ["message" => implode(" ", $stmt_insert->errorInfo())];
            $message = "<div class='error'>Erreur lors de la création : " . htmlentities($e['message'], ENT_QUOTES) . "</div>";
        }
        $stmt_insert->closeCursor();
    } else {
        $message = "<div class='error'>Veuillez remplir tous les champs.</div>";
    }
}
?>

<?php include 'header.php'; ?>

    <div class="container">
        <a href="dashboard.php" class="btn btn-secondary">← Retour au tableau de bord</a>
        
        <h2>🏪 Ouvrir une nouvelle boutique</h2>
        
        <?php echo $message; ?>

        <form action="ajouter_boutique.php" method="POST">
            <div class="form-group">
                <label>Nom de la boutique :</label>
                <input type="text" name="nom_boutique" placeholder="ex: La Cabane des Singes" required>
            </div>

            <div class="form-group">
                <label>Type de commerce (selon l'énoncé) :</label>
                <select name="type_boutique" required>
                    <option value="">-- Choisir le type --</option>
                    <option value="Cadeaux">Boutique de souvenirs (Cadeaux)</option>
                    <option value="Restauration">Snack (Restauration)</option>
                </select>
            </div>

            <div class="form-group">
                <label>Numéro de la Zone :</label>
                <input type="number" name="num_zone" min="1" placeholder="ex: 1, 2, 3..." required>
            </div>

            <button type="submit" class="btn btn-primary">Créer la boutique</button>
        </form>
    </div>

<?php include 'footer.php'; ?>
