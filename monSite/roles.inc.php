<?php
// Contrôle d'accès : le menu masque les liens, ceci protège les pages elles-mêmes.
function posteConnecte($conn)
{
    $stmt = $conn->prepare("SELECT e.Libelle_emploi
        FROM OCCUPER o JOIN EMPLOI e ON o.Id_Emploi = e.Id_Emploi
        WHERE o.Id_Personnel = :id AND (o.Date_fin IS NULL OR o.Date_fin >= CURDATE())");
    $stmt->execute([':id' => $_SESSION['id_user'] ?? 0]);
    $ligne = $stmt->fetch(PDO::FETCH_ASSOC);
    return $ligne['LIBELLE_EMPLOI'] ?? '';
}

function exigerRole($conn, array $roles)
{
    if (!in_array(posteConnecte($conn), $roles, true)) {
        header("Location: dashboard.php");
        exit();
    }
}
