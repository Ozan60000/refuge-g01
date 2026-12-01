<?php
// API des alertes
//   /api/alertes.php             -> toutes les alertes
//   /api/alertes.php?en_cours=1  -> seulement celles qui ne sont pas expirées

require_once __DIR__ . "/connexion.php";

$sql = "SELECT a.alert_id AS id,
               a.title AS titre,
               a.alert_type AS type,
               a.source,
               a.message,
               a.published_at AS date_publication,
               a.expires_at AS date_expiration,
               a.incident_id,
               ci.city_name AS commune_nom
          FROM alerts a
          LEFT JOIN cities ci ON ci.city_id = a.city_id";

if (isset($_GET["en_cours"])) {
    $sql = $sql . " WHERE NOW() BETWEEN a.published_at AND a.expires_at";
}

// Les plus récentes en premier
$alertes = $pdo->query($sql . " ORDER BY a.published_at DESC")->fetchAll();
echo json_encode($alertes);
