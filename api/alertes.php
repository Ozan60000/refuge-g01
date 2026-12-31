<?php
// Alertes, les plus récentes en premier
//   /api/alertes.php               donne toutes les alertes
//   /api/alertes.php?incident=1    donne les alertes d'un incident
//   /api/alertes.php?mes_zones=1   donne les alertes en cours sur les zones suivies par l'utilisateur
require_once __DIR__ . "/fonctions.php";

$sql = "SELECT a.alert_id AS id,
               a.title AS titre,
               a.alert_type AS type,
               a.source,
               a.message,
               a.published_at AS date_publication,
               a.expires_at AS date_expiration,
               a.expires_at > NOW() AS en_cours,
               a.incident_id,
               i.incident_code,
               a.city_id AS commune_id,
               ci.city_name AS commune_nom,
               z.zone_name AS zone_nom
          FROM alerts a
          LEFT JOIN incidents i ON i.incident_id = a.incident_id
          LEFT JOIN cities ci ON ci.city_id = a.city_id
          LEFT JOIN zones z ON z.zone_id = a.zone_id";
$tri = " ORDER BY a.published_at DESC";

if (isset($_GET["incident"])) {
    $requete = $pdo->prepare($sql . " WHERE a.incident_id = :id" . $tri);
    $requete->execute(["id" => (int) $_GET["incident"]]);
} else if (isset($_GET["mes_zones"])) {
    $user = verifierNiveau($pdo, 1);
    // L'alerte vise une zone suivie, ou un incident qui touche une zone suivie
    $requete = $pdo->prepare($sql . "
         WHERE a.expires_at > NOW()
           AND EXISTS ( SELECT NULL
                          FROM user_monitored_zones umz
                          JOIN users u ON u.user_id = umz.user_id
                         WHERE umz.user_id = :id
                           AND u.alert_consent = TRUE
                           AND ( umz.zone_id = a.zone_id
                              OR umz.zone_id IN ( SELECT iz.zone_id
                                                    FROM incident_zones iz
                                                   WHERE iz.incident_id = a.incident_id ) ) )" . $tri);
    $requete->execute(["id" => $user["id"]]);
} else {
    $requete = $pdo->query($sql . $tri);
}
echo json_encode($requete->fetchAll());
