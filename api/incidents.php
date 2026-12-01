<?php
// API des incidents
//   /api/incidents.php        -> tous les incidents
//   /api/incidents.php?id=1   -> un incident avec ses zones

require_once __DIR__ . "/connexion.php";

// Transforme "POLYGON((2.62 50.01, 2.68 50.01, ...))" en [[50.01, 2.62], [50.01, 2.68], ...]
// Attention : dans le WKT c'est longitude puis latitude, Leaflet veut latitude puis longitude
function wktVersPoints($wkt) {
    $texte = str_replace(["POLYGON((", "))"], "", $wkt);
    $points = [];
    foreach (explode(",", $texte) as $couple) {
        $valeurs = explode(" ", trim($couple));
        $points[] = [(float) $valeurs[1], (float) $valeurs[0]];
    }
    return $points;
}

$sql = "SELECT i.incident_id AS id,
               i.incident_code AS titre,
               i.incident_type AS type,
               i.description,
               i.started_at AS date_debut,
               i.ended_at AS date_fin,
               i.severity_level AS niveau,
               i.status AS etat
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

    // On ajoute les zones de l'incident
    $requete = $pdo->prepare("SELECT z.zone_id AS id, z.zone_name AS nom, z.boundary_wkt
                                FROM zones z
                                JOIN incident_zones iz ON iz.zone_id = z.zone_id
                               WHERE iz.incident_id = :id");
    $requete->execute(["id" => $incident["id"]]);
    $zones = [];
    foreach ($requete->fetchAll() as $zone) {
        $zones[] = [
            "id" => $zone["id"],
            "nom" => $zone["nom"],
            "perimetre" => wktVersPoints($zone["boundary_wkt"])
        ];
    }
    $incident["zones"] = $zones;

    echo json_encode($incident);
} else {
    // Les incidents en cours d'abord, puis les plus récents
    $incidents = $pdo->query($sql . " ORDER BY i.status = 'en cours' DESC, i.started_at DESC")->fetchAll();
    echo json_encode($incidents);
}
