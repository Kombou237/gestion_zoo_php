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
    $nom = trim($_POST['nom_visiteur']);
    $prenom = trim($_POST['prenom_visiteur']);
    $email = trim($_POST['email']);

    if (empty($nom) || empty($prenom)) {
        $message = "<div class='error'>Le nom et le prénom sont obligatoires.</div>";
    } else {
        $sql_max = "SELECT IFNULL(MAX(Id_Visiteur), 0) + 1 AS NEXT_ID FROM VISITEUR";
        $stmt_max = $conn->prepare($sql_max);
        $stmt_max->execute();
        $row = $stmt_max->fetch(PDO::FETCH_ASSOC);
        $nouvel_id = $row['NEXT_ID'];
        $stmt_max->closeCursor();

        // Insertion du visiteur
        if (empty($email)) {
            $email = null; 
        }

        $sql_insert = "INSERT INTO VISITEUR (Id_Visiteur, Nom_visiteur, Prenom_visiteur, Email) 
                       VALUES (:id, :nom, :prenom, :email)";
        
        $stmt_in = $conn->prepare($sql_insert);
        $stmt_in->bindParam(':id', $nouvel_id);
        $stmt_in->bindParam(':nom', $nom);
        $stmt_in->bindParam(':prenom', $prenom);
        $stmt_in->bindParam(':email', $email);

        $success = @$stmt_in->execute();

        if ($success) {
            // oci_commit removed (PDO auto-commits)
            $message = "<div class='success'>Le visiteur $prenom $nom a bien été enregistré (ID: $nouvel_id).</div>";
        } else {
            $e = ["message" => implode(" ", $stmt_in->errorInfo())];
            // On gère spécifiquement l'erreur si l'email existe déjà (car tu as mis UNIQUE dans ta table)
            if (strpos($e['message'], 'unique constraint') !== false || strpos($e['message'], 'ORA-00001') !== false || strpos($e['message'], 'Duplicate entry') !== false) {
                $message = "<div class='error'>Erreur : Cette adresse email est déjà utilisée par un autre visiteur !</div>";
            } else {
                $message = "<div class='error'>Erreur d'insertion : " . htmlentities($e['message'], ENT_QUOTES) . "</div>";
            }
        }
        $stmt_in->closeCursor();
    }
}
?>

<?php include 'header.php'; ?>

    <div class="container">
        <h2>🎟️ Inscrire un nouveau visiteur</h2>
        
        <?php echo $message; ?>

        <form action="ajouter_visiteur.php" method="POST">
            <div class="form-group">
                <label for="nom_visiteur">Nom de famille * :</label>
                <input type="text" id="nom_visiteur" name="nom_visiteur" required>
            </div>

            <div class="form-group">
                <label for="prenom_visiteur">Prénom * :</label>
                <input type="text" id="prenom_visiteur" name="prenom_visiteur" required>
            </div>

            <div class="form-group">
                <label for="email">Adresse Email (optionnelle) :</label>
                <input type="email" id="email" name="email" placeholder="exemple@mail.com">
                <p style="font-size: 0.8em; color: #666; margin-top: 5px;">Note : L'adresse email doit être unique.</p>
            </div>

            <button type="submit" class="btn btn-primary">Valider l'inscription</button>
        </form>
        
        <a href="dashboard.php" class="btn btn-secondary">← Retour au tableau de bord</a>
    </div>

<?php include 'footer.php'; ?>
