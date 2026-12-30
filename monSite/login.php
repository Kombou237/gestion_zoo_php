<?php
session_start();
if (isset($_SESSION['id_user'])) { header("Location: dashboard.php"); exit(); }
require_once 'db_connect.php';
$erreur = "";
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id_saisi  = trim($_POST['id_user']);
    $mdp_saisi = $_POST['mdp'];
    if (!empty($id_saisi) && !empty($mdp_saisi)) {
        $sql  = "SELECT Id_Personnel, Nom_personnel, Mot_de_Passe FROM PERSONNEL WHERE Id_Personnel = :id";
        $stmt = $conn->prepare($sql);
        $stmt->bindParam(':id', $id_saisi);
        @$stmt->execute();
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($user && password_verify($mdp_saisi, $user['MOT_DE_PASSE'])) {
            $_SESSION['id_user']  = $user['ID_PERSONNEL'];
            $_SESSION['nom_user'] = $user['NOM_PERSONNEL'];
            header("Location: dashboard.php"); exit();
        } else {
            $erreur = "Identifiant ou mot de passe incorrect.";
        }
        $stmt->closeCursor();
    } else {
        $erreur = "Veuillez remplir tous les champs.";
    }
}
?>
<?php include 'header.php'; ?>

<div class="login-card">

    <div class="login-brand">
        <span class="apple-logo"><i class="ph-fill ph-paw-print"></i></span>
        <h1>Zoo Babentruk</h1>
        <p>Portail de gestion — Accès personnel</p>
    </div>

    <?php if ($erreur): ?>
        <div class="error-msg">⚠️ <?php echo htmlspecialchars($erreur, ENT_QUOTES, 'UTF-8'); ?></div>
    <?php endif; ?>

    <form action="login.php" method="POST">
        <div class="form-group">
            <label for="id_user">Numéro d'identifiant</label>
            <input type="number" id="id_user" name="id_user"
                   placeholder="Ex : 1" required autocomplete="username">
        </div>
        <div class="form-group" style="margin-bottom:1.5rem">
            <label for="mdp">Mot de passe</label>
            <input type="password" id="mdp" name="mdp"
                   placeholder="••••••••" required autocomplete="current-password">
        </div>
        <button type="submit" class="btn-login">Se connecter</button>
    </form>

    <p style="text-align:center; margin-top:1.5rem; font-size:.78rem; color:var(--text-tertiary);">
        Accès réservé au personnel autorisé du Zoo Babentruk.
    </p>
</div>

<?php include 'footer.php'; ?>
