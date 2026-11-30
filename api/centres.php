<?php
// API des centres d'accueil
//   /api/centres.php        -> tous les centres
//   /api/centres.php?id=3   -> un seul centre

require_once __DIR__ . "/connexion.php";

// Requête commune aux deux cas.
// Pour chaque besoin (1 = PMR, 2 = animaux, 4 = sanitaires, 5 = restauration)
// on compte s'il est dans center_needs : 1 = oui, 0 = non
$sql = "SELECT c.center_id AS id,
               c.center_name AS nom,
               c.address AS adresse,
               c.postal_code AS code_postal,
               c.latitude,
               c.longitude,
               c.center_type AS type,
               c.max_capacity AS capacite_max,
               c.available_places AS places_dispo,
               c.status AS etat,
               c.updated_at AS date_maj,
               ci.city_id AS commune_id,
               ci.city_name AS commune_nom,
               ci.insee_code AS commune_insee,
               u.last_name AS responsable_nom,
               u.first_name AS responsable_prenom,
               (SELECT COUNT(*) FROM center_needs cn WHERE cn.center_id = c.center_id AND cn.need_id = 1) AS acces_pmr,
               (SELECT COUNT(*) FROM center_needs cn WHERE cn.center_id = c.center_id AND cn.need_id = 2) AS accueil_animaux,
               (SELECT COUNT(*) FROM center_needs cn WHERE cn.center_id = c.center_id AND cn.need_id = 4) AS sanitaire,
               (SELECT COUNT(*) FROM center_needs cn WHERE cn.center_id = c.center_id AND cn.need_id = 5) AS restauration
          FROM centers c
          JOIN cities ci ON ci.city_id = c.city_id
          JOIN users u ON u.user_id = c.manager_user_id";

if (isset($_GET["id"])) {
    // Un seul centre : requête préparée pour éviter les injections SQL
    $requete = $pdo->prepare($sql . " WHERE c.center_id = :id");
    $requete->execute(["id" => (int) $_GET["id"]]);
    $centre = $requete->fetch();

    if (!$centre) {
        http_response_code(404);
        echo json_encode(["erreur" => "Centre introuvable"]);
        exit;
    }
    echo json_encode($centre);
} else {
    // Tous les centres, triés par nom
    $centres = $pdo->query($sql . " ORDER BY c.center_name")->fetchAll();
    echo json_encode($centres);
}
