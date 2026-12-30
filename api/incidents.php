<?php
// Incidents avec leurs zones
//   /api/incidents.php        donne tous les incidents
//   /api/incidents.php?id=1   donne un seul incident
require_once __DIR__ . "/connexion.php";
require_once __DIR__ . "/zones_fonctions.php";

$sql = "SELECT i.incident_id AS id,
               i.incident_code AS code,
               i.incident_type AS type,
               i.description,
               i.started_at AS date_debut,
               i.ended_at AS date_fin,
               i.severity_level AS niveau,
               i.status AS etat,
               TIMESTAMPDIFF(MINUTE, i.updated_at, NOW()) AS minutes_maj
          FROM incidents i";

if (isset($_GET["id"])) {
    $requete = $pdo->prepare($sql . " WHERE i.incident_id = :id");
    $requete->execute(["id" => (int) $_GET["id"]]);
    $incident = $requete->fetch();

    if (!$incident) {
        http_response_code(404);
        echo json_encode(["erreur" => "Incident introuvable"]);
        exit;
    }
    $incident["zones"] = zonesIncident($pdo, $incident["id"]);
    echo json_encode($incident);
} else {
    // Les incidents en cours d'abord, puis les plus récents
    $incidents = $pdo->query($sql . " ORDER BY i.status = 'en cours' DESC, i.started_at DESC")->fetchAll();
    foreach ($incidents as $i => $incident) {
        $incidents[$i]["zones"] = zonesIncident($pdo, $incident["id"]);
    }
    echo json_encode($incidents);
}
