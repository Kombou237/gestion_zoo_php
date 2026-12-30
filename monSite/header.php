<?php
// On s'assure que la session est démarrée
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$current_page = basename($_SERVER['PHP_SELF']);

// Si on n'est pas sur login.php et qu'on n'est pas connecté, on redirige
if (!isset($_SESSION['id_user']) && $current_page !== 'login.php') {
    header("Location: login.php");
    exit();
}

$poste = "";
$initiale = "U";
$nom_user = "Employé";

if (isset($_SESSION['id_user'])) {
    require_once 'db_connect.php';
    $id_connecte = $_SESSION['id_user'];
    
    // Récupération du poste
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

    $nom_user = htmlspecialchars($_SESSION['nom_user'] ?? 'Employé', ENT_QUOTES, 'UTF-8');
    $initiale = mb_strtoupper(mb_substr($_SESSION['nom_user'] ?? 'U', 0, 1, 'UTF-8'));
}

$poste_safe = htmlspecialchars($poste, ENT_QUOTES, 'UTF-8');

// Déduction du titre de la page
$titles = [
    'dashboard.php' => 'Tableau de bord',
    'gestion_finances.php' => 'Gestion Financière',
    'gestion_enclos.php' => 'Gestion des Enclos',
    'recherche_animal.php' => 'Recherche Animal',
    'ajouter_animal.php' => 'Ajouter un Animal',
    'carnet_soins.php' => 'Carnet de Soins',
    'gestion_remplacants.php' => 'Gestion des Remplaçants',
    'gestion_travaux.php' => 'Travaux & Maintenance',
    'liste_employes.php' => 'Annuaire Personnel',
    'ajouter_employe.php' => 'Ajouter un Employé',
    'historique_employes.php' => 'Historique RH',
    'ajouter_boutique.php' => 'Nouvelle Boutique',
    'gestion_visiteurs.php' => 'Statistiques Visiteurs',
    'parrainer_animal.php' => 'Nouveau Parrainage',
    'liste_parrainages.php' => 'Liste des Donateurs',
    'login.php' => 'Connexion'
];
$page_title = $titles[$current_page] ?? 'Portail de gestion';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $page_title; ?> — Zoo Babentruk</title>
    
    <!-- Phosphor Icons: Icônes professionnelles style Apple -->
    <script src="https://unpkg.com/@phosphor-icons/web"></script>
    
    <link rel="stylesheet" href="style.css">
</head>
<body <?php if ($current_page === 'login.php') echo 'class="login-body"'; ?>>

<?php if ($current_page !== 'login.php'): ?>
<div class="app-layout">

    <!-- ═══════════ SIDEBAR ═══════════ -->
    <aside class="sidebar">
        <div class="sidebar-logo">
            <div class="logo-icon"><i class="ph-fill ph-paw-print"></i></div>
            <div>
                <div class="logo-text">Zoo Babentruk</div>
                <div class="logo-sub">Portail de gestion</div>
            </div>
        </div>
        
        <nav class="sidebar-nav">
            <a href="dashboard.php" class="nav-item <?php echo $current_page == 'dashboard.php' ? 'active' : ''; ?>">
                <span class="nav-icon"><i class="ph ph-squares-four"></i></span> Tableau de bord
            </a>

            <?php if (in_array($poste, ['Directeur','Soigneur Animalier','Vétérinaire','Agent d\'entretien','Comptable'])): ?>
            <div class="nav-section-label">Animaux</div>
            <a href="recherche_animal.php" class="nav-item <?php echo $current_page == 'recherche_animal.php' ? 'active' : ''; ?>"><span class="nav-icon"><i class="ph ph-magnifying-glass"></i></span> Chercher un animal</a>
            <?php endif; ?>

            <?php if (in_array($poste, ['Directeur','Soigneur Animalier','Vétérinaire','Agent d\'entretien'])): ?>
            <a href="gestion_enclos.php" class="nav-item <?php echo $current_page == 'gestion_enclos.php' ? 'active' : ''; ?>"><span class="nav-icon"><i class="ph ph-house-line"></i></span> Enclos</a>
            <?php endif; ?>

            <?php if (in_array($poste, ['Directeur','Soigneur Animalier','Vétérinaire'])): ?>
            <div class="nav-section-label">Soins & Santé</div>
            <a href="carnet_soins.php"        class="nav-item <?php echo $current_page == 'carnet_soins.php' ? 'active' : ''; ?>"><span class="nav-icon"><i class="ph ph-clipboard-text"></i></span> Carnet de soins</a>
            <a href="gestion_remplacants.php" class="nav-item <?php echo $current_page == 'gestion_remplacants.php' ? 'active' : ''; ?>"><span class="nav-icon"><i class="ph ph-arrows-left-right"></i></span> Remplaçants</a>
            <a href="ajouter_animal.php"      class="nav-item <?php echo $current_page == 'ajouter_animal.php' ? 'active' : ''; ?>"><span class="nav-icon"><i class="ph ph-plus-circle"></i></span> Ajouter un animal</a>
            <?php endif; ?>

            <?php if (in_array($poste, ['Directeur','Agent d\'entretien'])): ?>
            <div class="nav-section-label">Infrastructure</div>
            <a href="gestion_travaux.php" class="nav-item <?php echo $current_page == 'gestion_travaux.php' ? 'active' : ''; ?>"><span class="nav-icon"><i class="ph ph-barrier"></i></span> Travaux</a>
            <?php endif; ?>

            <?php if (in_array($poste, ['Directeur','Comptable','Personnel de boutique'])): ?>
            <div class="nav-section-label">Finances</div>
            <a href="gestion_finances.php" class="nav-item <?php echo $current_page == 'gestion_finances.php' ? 'active' : ''; ?>"><span class="nav-icon"><i class="ph ph-coins"></i></span> Gestion financière</a>
            <?php endif; ?>

            <?php if ($poste === 'Directeur'): ?>
            <div class="nav-section-label">Direction & RH</div>
            <a href="liste_employes.php"      class="nav-item <?php echo $current_page == 'liste_employes.php' ? 'active' : ''; ?>"><span class="nav-icon"><i class="ph ph-users"></i></span> Annuaire</a>
            <a href="ajouter_employe.php"     class="nav-item <?php echo $current_page == 'ajouter_employe.php' ? 'active' : ''; ?>"><span class="nav-icon"><i class="ph ph-user-plus"></i></span> Ajouter un employé</a>
            <a href="historique_employes.php" class="nav-item <?php echo $current_page == 'historique_employes.php' ? 'active' : ''; ?>"><span class="nav-icon"><i class="ph ph-folders"></i></span> Historique RH</a>
            <a href="ajouter_boutique.php"    class="nav-item <?php echo $current_page == 'ajouter_boutique.php' ? 'active' : ''; ?>"><span class="nav-icon"><i class="ph ph-storefront"></i></span> Boutiques</a>
            <a href="gestion_visiteurs.php"   class="nav-item <?php echo $current_page == 'gestion_visiteurs.php' ? 'active' : ''; ?>"><span class="nav-icon"><i class="ph ph-ticket"></i></span> Visiteurs</a>
            <a href="parrainer_animal.php"    class="nav-item <?php echo $current_page == 'parrainer_animal.php' ? 'active' : ''; ?>"><span class="nav-icon"><i class="ph ph-heart"></i></span> Parrainages</a>
            <a href="liste_parrainages.php"   class="nav-item <?php echo $current_page == 'liste_parrainages.php' ? 'active' : ''; ?>"><span class="nav-icon"><i class="ph ph-medal"></i></span> Donateurs</a>
            <?php endif; ?>
        </nav>
        
        <div class="sidebar-footer">
            <div class="user-pill">
                <div class="user-avatar"><?php echo $initiale; ?></div>
                <div>
                    <div class="user-name"><?php echo $nom_user; ?></div>
                    <div class="user-role"><?php echo $poste_safe; ?></div>
                </div>
            </div>
        </div>
    </aside>

    <!-- ═══════════ MAIN ═══════════ -->
    <div class="main-content">
        <header class="topbar">
            <div>
                <div class="topbar-title"><?php echo $page_title; ?></div>
                <div class="topbar-subtitle">Zoo Babentruk</div>
            </div>
            <div class="topbar-actions">
                <?php if ($current_page !== 'dashboard.php'): ?>
                <a href="dashboard.php" class="btn btn-outline"><i class="ph ph-arrow-left" style="margin-right:4px;"></i> Retour</a>
                <?php endif; ?>
                <a href="modifier_mdp.php" class="btn btn-ghost"><i class="ph ph-gear"></i></a>
                <a href="logout.php" class="btn btn-logout"><i class="ph ph-sign-out" style="margin-right:4px;"></i> Déconnexion</a>
            </div>
        </header>

        <main class="page-body">
<?php endif; ?>
