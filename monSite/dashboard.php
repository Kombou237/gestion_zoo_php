<?php
session_start();
if (!isset($_SESSION['id_user'])) { header("Location: login.php"); exit(); }
require_once 'db_connect.php';
$id_connecte = $_SESSION['id_user'];

$sql_profil = "SELECT e.Libelle_emploi
               FROM PERSONNEL p
               LEFT JOIN OCCUPER o ON p.Id_Personnel = o.Id_Personnel AND (o.Date_fin IS NULL OR o.Date_fin >= CURDATE())
               LEFT JOIN EMPLOI e ON o.Id_Emploi = e.Id_Emploi
               WHERE p.Id_Personnel = :id";
$stmt_profil = $conn->prepare($sql_profil);
$stmt_profil->bindParam(':id', $id_connecte);
@$stmt_profil->execute();
$profil = $stmt_profil->fetch(PDO::FETCH_ASSOC);
$poste  = $profil['LIBELLE_EMPLOI'] ?? 'Poste non défini';
$stmt_profil->closeCursor();

$stmt_a = $conn->prepare("SELECT COUNT(*) AS TOTAL FROM ANIMAL");  @$stmt_a->execute();
$total_animaux = $stmt_a->fetch(PDO::FETCH_ASSOC)['TOTAL'] ?? 0;

$stmt_e = $conn->prepare("SELECT COUNT(*) AS TOTAL FROM ENCLO");   @$stmt_e->execute();
$total_enclos  = $stmt_e->fetch(PDO::FETCH_ASSOC)['TOTAL'] ?? 0;

$stmt_s = $conn->prepare("SELECT COUNT(*) AS TOTAL FROM PERSONNEL"); @$stmt_s->execute();
$total_staff   = $stmt_s->fetch(PDO::FETCH_ASSOC)['TOTAL'] ?? 0;

$stmt_a->closeCursor(); $stmt_e->closeCursor(); $stmt_s->closeCursor();

$nom_user = htmlspecialchars($_SESSION['nom_user'] ?? 'Employé', ENT_QUOTES, 'UTF-8');
$initiale = mb_strtoupper(mb_substr($_SESSION['nom_user'] ?? 'U', 0, 1, 'UTF-8'));
$poste_safe = htmlspecialchars($poste, ENT_QUOTES, 'UTF-8');
$id_safe    = htmlspecialchars($_SESSION['id_user'], ENT_QUOTES, 'UTF-8');
?>
<?php include 'header.php'; ?>

        <!-- Welcome -->
        <div class="welcome-box">
            <div>
                <h1>Bonjour, <?php echo $nom_user; ?> <i class="ph-fill ph-hand-waving" style="color:#fbbf24;"></i></h1>
                <p>
                    Identifiant <strong><?php echo $id_safe; ?></strong> ·
                    <span class="badge"><?php echo $poste_safe; ?></span>
                </p>
            </div>
            <div class="welcome-actions">
                <a href="modifier_mdp.php" class="btn btn-secondary"><i class="ph ph-gear"></i> Mon compte</a>
                <?php if (in_array($poste, ['Directeur','Soigneur Animalier','Vétérinaire','Agent d\'entretien','Comptable'])): ?>
                <a href="recherche_animal.php" class="btn btn-primary"><i class="ph ph-magnifying-glass"></i> Chercher un animal</a>
                <?php endif; ?>
            </div>
        </div>

        <!-- Stats -->
        <div class="stats-grid">
            <div class="stat-card">
                <span class="stat-emoji"><i class="ph-fill ph-paw-print" style="color:var(--apple-blue);"></i></span>
                <div class="stat-value"><?php echo $total_animaux; ?></div>
                <div class="stat-label">Animaux</div>
            </div>
            <div class="stat-card">
                <span class="stat-emoji"><i class="ph-fill ph-house-line" style="color:#10b981;"></i></span>
                <div class="stat-value"><?php echo $total_enclos; ?></div>
                <div class="stat-label">Enclos</div>
            </div>
            <div class="stat-card">
                <span class="stat-emoji"><i class="ph-fill ph-users" style="color:#8b5cf6;"></i></span>
                <div class="stat-value"><?php echo $total_staff; ?></div>
                <div class="stat-label">Personnel</div>
            </div>
        </div>

        <!-- Shortcuts -->
        <div class="card">
            <div class="card-header">
                <div class="card-title">Raccourcis</div>
            </div>
            <div class="card-inner">

                <?php if (in_array($poste, ['Directeur','Soigneur Animalier','Vétérinaire','Agent d\'entretien','Comptable'])): ?>
                <div class="panel-section">
                    <div class="panel-section-title">Consultation</div>
                    <div class="menu-grid">
                        <a href="recherche_animal.php" class="btn-menu">
                            <span class="menu-icon icon-bg-blue"><i class="ph ph-magnifying-glass"></i></span> Chercher un animal
                        </a>
                    </div>
                </div>
                <?php endif; ?>

                <?php if (in_array($poste, ['Directeur','Soigneur Animalier','Vétérinaire','Agent d\'entretien'])): ?>
                <div class="panel-section">
                    <div class="panel-section-title">Espaces & Enclos</div>
                    <div class="menu-grid">
                        <a href="gestion_enclos.php" class="btn-menu">
                            <span class="menu-icon icon-bg-green"><i class="ph ph-house-line"></i></span> Gérer les enclos
                        </a>
                    </div>
                </div>
                <?php endif; ?>

                <?php if (in_array($poste, ['Directeur','Soigneur Animalier','Vétérinaire'])): ?>
                <div class="panel-section">
                    <div class="panel-section-title">Soins & Santé</div>
                    <div class="menu-grid">
                        <a href="carnet_soins.php"        class="btn-menu"><span class="menu-icon icon-bg-cyan"><i class="ph ph-clipboard-text"></i></span> Carnet de soins</a>
                        <a href="gestion_remplacants.php" class="btn-menu"><span class="menu-icon icon-bg-orange"><i class="ph ph-arrows-left-right"></i></span> Remplaçants</a>
                        <a href="ajouter_animal.php"      class="btn-menu"><span class="menu-icon icon-bg-green"><i class="ph ph-plus-circle"></i></span> Ajouter un animal</a>
                    </div>
                </div>
                <?php endif; ?>

                <?php if (in_array($poste, ['Directeur','Agent d\'entretien'])): ?>
                <div class="panel-section">
                    <div class="panel-section-title">Maintenance</div>
                    <div class="menu-grid">
                        <a href="gestion_travaux.php" class="btn-menu"><span class="menu-icon icon-bg-red"><i class="ph ph-barrier"></i></span> Travaux & Maintenance</a>
                    </div>
                </div>
                <?php endif; ?>

                <?php if (in_array($poste, ['Directeur','Comptable','Personnel de boutique'])): ?>
                <div class="panel-section">
                    <div class="panel-section-title">Finances</div>
                    <div class="menu-grid">
                        <a href="gestion_finances.php" class="btn-menu"><span class="menu-icon icon-bg-orange"><i class="ph ph-coins"></i></span> Gestion financière</a>
                    </div>
                </div>
                <?php endif; ?>

                <?php if ($poste === 'Directeur'): ?>
                <div class="panel-section">
                    <div class="panel-section-title">Direction & Ressources Humaines</div>
                    <div class="menu-grid">
                        <a href="liste_employes.php"      class="btn-menu"><span class="menu-icon icon-bg-gray"><i class="ph ph-users"></i></span> Annuaire personnel</a>
                        <a href="ajouter_employe.php"     class="btn-menu"><span class="menu-icon icon-bg-gray"><i class="ph ph-user-plus"></i></span> Ajouter un employé</a>
                        <a href="historique_employes.php" class="btn-menu"><span class="menu-icon icon-bg-gray"><i class="ph ph-folders"></i></span> Historique RH</a>
                        <a href="ajouter_boutique.php"    class="btn-menu"><span class="menu-icon icon-bg-orange"><i class="ph ph-storefront"></i></span> Ouvrir une boutique</a>
                        <a href="gestion_visiteurs.php"   class="btn-menu"><span class="menu-icon icon-bg-purple"><i class="ph ph-ticket"></i></span> Visiteurs</a>
                        <a href="parrainer_animal.php"    class="btn-menu"><span class="menu-icon icon-bg-pink"><i class="ph ph-heart"></i></span> Parrainages</a>
                        <a href="liste_parrainages.php"   class="btn-menu"><span class="menu-icon icon-bg-pink"><i class="ph ph-medal"></i></span> Mur des donateurs</a>
                    </div>
                </div>
                <?php endif; ?>

            </div>
        </div>

    <?php include 'footer.php'; ?>