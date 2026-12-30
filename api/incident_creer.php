<?php
// Déclare un incident (réservé aux agents)
require_once __DIR__ . "/fonctions.php";
require_once __DIR__ . "/zones_fonctions.php";
$user = verifierNiveau($pdo, 2);

$donnees = lireDonnees();
$type = $donnees["type"] ?? "";
$niveau = $donnees["niveau"] ?? "";
$description = lireTexte($donnees, "description", 500);
$zoneId = (int) ($donnees["zone_id"] ?? 0);

if (!in_array($type, ["incendie", "inondation", "accident industriel", "tempête", "autre"], true)) {
    erreur(400, "Le type d'incident est invalide");
}
if (!in_array($niveau, ["faible", "moyen", "élevé", "critique"], true)) {
    erreur(400, "Le niveau est invalide");
}
// Le site envoie la date sous la forme 2026-12-30T15:00
$debut = strtotime(is_string($donnees["date_debut"] ?? null) ? $donnees["date_debut"] : "");
if (!$debut || $debut > time() + 60) {
    erreur(400, "La date de début est invalide ou dans le futur");
}

// Zone déjà dans la base, ou nouvelle zone dessinée par l'agent
if ($zoneId > 0) {
    $requete = $pdo->prepare("SELECT boundary_wkt FROM zones WHERE zone_id = :id");
    $requete->execute(["id" => $zoneId]);
    $wkt = $requete->fetchColumn();
    if (!$wkt) {
        erreur(400, "Zone introuvable");
    }
} else {
    $nomZone = lireTexte($donnees, "zone_nom", 100);
    $wkt = pointsVersWkt($donnees["points"] ?? []);
}

// Doublon possible si un incident du même type est en cours à moins de 5 km
// Dans ce cas on prévient l'agent, et il peut confirmer que c'est un autre incident
if (empty($donnees["confirmer"])) {
    $milieu = milieuZone(wktVersPoints($wkt));
    $requete = $pdo->prepare("SELECT incident_id, incident_code FROM incidents
                               WHERE incident_type = :type AND status = 'en cours'");
    $requete->execute(["type" => $type]);
    foreach ($requete->fetchAll() as $incident) {
        foreach (zonesIncident($pdo, $incident["incident_id"]) as $zone) {
            if (distanceKm($milieu, milieuZone($zone["perimetre"])) < 5) {
                echo json_encode(["doublon" => $incident["incident_code"], "doublon_id" => $incident["incident_id"]]);
                exit;
            }
        }
    }
}

$pdo->beginTransaction();

// Numéro suivant pour l'année, par exemple INC-2026-004
$annee = date("Y");
$requete = $pdo->prepare("SELECT MAX(incident_code) FROM incidents WHERE incident_code LIKE :debut");
$requete->execute(["debut" => "INC-" . $annee . "-%"]);
$numero = (int) substr((string) $requete->fetchColumn(), -3) + 1;
$code = sprintf("INC-%s-%03d", $annee, $numero);

if ($zoneId == 0) {
    $requete = $pdo->prepare("INSERT INTO zones (zone_name, boundary_wkt) VALUES (:nom, :wkt)");
    $requete->execute(["nom" => $nomZone, "wkt" => $wkt]);
    $zoneId = $pdo->lastInsertId();
}

$requete = $pdo->prepare("INSERT INTO incidents (incident_code, incident_type, description, started_at,
                                                 severity_level, created_by_user_id)
                          VALUES (:code, :type, :description, :debut, :niveau, :auteur)");
$requete->execute([
    "code" => $code,
    "type" => $type,
    "description" => $description,
    "debut" => date("Y-m-d H:i:s", $debut),
    "niveau" => $niveau,
    "auteur" => $user["id"]
]);
$id = $pdo->lastInsertId();

$requete = $pdo->prepare("INSERT INTO incident_zones (incident_id, zone_id) VALUES (:incident, :zone)");
$requete->execute(["incident" => $id, "zone" => $zoneId]);

ajouterJournal($pdo, $user, "création", "Incident " . $code . ", " . $type . ", niveau " . $niveau,
    "target_incident_id", $id);
$pdo->commit();
echo json_encode(["id" => (int) $id, "code" => $code]);
