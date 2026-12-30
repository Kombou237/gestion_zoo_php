<?php
session_start();

if (!isset($_SESSION['id_user'])) {
    header("Location: login.php");
    exit();
}

require_once 'db_connect.php';
$id_connecte = $_SESSION['id_user'];
$message = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $ancien_mdp = $_POST['ancien_mdp'];
    $nouveau_mdp = $_POST['nouveau_mdp'];
    $confirm_mdp = $_POST['confirm_mdp'];

    if (!empty($ancien_mdp) && !empty($nouveau_mdp) && !empty($confirm_mdp)) {
        
        if ($nouveau_mdp === $confirm_mdp) {
            
            $sql_verif = "SELECT Mot_de_Passe FROM PERSONNEL WHERE Id_Personnel = :id";
            $stmt_verif = $conn->prepare($sql_verif);
            $stmt_verif->bindParam(':id', $id_connecte);
            @$stmt_verif->execute();
            $user_data = $stmt_verif->fetch(PDO::FETCH_ASSOC);
            
            if ($user_data && password_verify($ancien_mdp, $user_data['MOT_DE_PASSE'])) {
                
                $nouveau_hash = password_hash($nouveau_mdp, PASSWORD_DEFAULT);
                
                $sql_update = "UPDATE PERSONNEL SET Mot_de_Passe = :new_mdp WHERE Id_Personnel = :id";
                $stmt_update = $conn->prepare($sql_update);
                $stmt_update->bindParam(':new_mdp', $nouveau_hash);
                $stmt_update->bindParam(':id', $id_connecte);
                
                if (@$stmt_update->execute()) {
                    // oci_commit removed (PDO auto-commits)
                    $message = "<div class='success'>✅ Votre mot de passe a été modifié avec succès !</div>";
                } else {
                    $e = ["message" => implode(" ", $stmt_update->errorInfo())];
                    $message = "<div class='error'>Erreur lors de la mise à jour : " . htmlentities($e['message'], ENT_QUOTES) . "</div>";
                }
                $stmt_update->closeCursor();
            } else {
                $message = "<div class='error'>❌ L'ancien mot de passe est incorrect.</div>";
            }
            $stmt_verif->closeCursor();
        } else {
            $message = "<div class='error'>⚠️ Les nouveaux mots de passe ne sont pas identiques.</div>";
        }
    } else {
        $message = "<div class='error'>Veuillez remplir tous les champs.</div>";
    }
}
?>

<?php include 'header.php'; ?>

    <div class="container">
        <h2>🔒 Modifier mon mot de passe</h2>
        
        <?php echo $message; ?>

        <form action="modifier_mdp.php" method="POST">
            <div class="form-group">
                <label>Ancien mot de passe :</label>
                <input type="password" name="ancien_mdp" required>
            </div>
            
            <hr>

            <div class="form-group">
                <label>Nouveau mot de passe :</label>
                <input type="password" name="nouveau_mdp" required>
            </div>

            <div class="form-group">
                <label>Confirmer le nouveau mot de passe :</label>
                <input type="password" name="confirm_mdp" required>
            </div>

            <button type="submit" class="btn btn-primary">Mettre à jour</button>
        </form>
        
        <a href="dashboard.php" class="btn btn-secondary">← Retour au tableau de bord</a>
    </div>

<?php include 'footer.php'; ?>
