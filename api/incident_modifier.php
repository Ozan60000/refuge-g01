<?php
// Modifie un incident, sa zone, ou le clôture (réservé aux agents)
require_once __DIR__ . "/fonctions.php";
require_once __DIR__ . "/zones_fonctions.php";
$user = verifierNiveau($pdo, 2);

$donnees = lireDonnees();
$id = (int) ($donnees["id"] ?? 0);

$requete = $pdo->prepare("SELECT incident_code, status FROM incidents WHERE incident_id = :id");
$requete->execute(["id" => $id]);
$incident = $requete->fetch();
if (!$incident) {
    erreur(404, "Incident introuvable");
}
if ($incident["status"] == "résolu") {
    erreur(400, "Cet incident est déjà clôturé");
}

if (!empty($donnees["cloturer"])) {
    $requete = $pdo->prepare("UPDATE incidents SET status = 'résolu', ended_at = NOW() WHERE incident_id = :id");
    $requete->execute(["id" => $id]);
    ajouterJournal($pdo, $user, "modification", "Clôture de l'incident " . $incident["incident_code"],
        "target_incident_id", $id);
    echo json_encode(["message" => "Incident clôturé"]);
    exit;
}

$niveau = $donnees["niveau"] ?? "";
$description = lireTexte($donnees, "description", 500);
if (!in_array($niveau, ["faible", "moyen", "élevé", "critique"], true)) {
    erreur(400, "Le niveau est invalide");
}

$pdo->beginTransaction();
$requete = $pdo->prepare("UPDATE incidents SET description = :description, severity_level = :niveau WHERE incident_id = :id");
$requete->execute(["description" => $description, "niveau" => $niveau, "id" => $id]);

// Si l'agent a redessiné la zone, on remplace l'ancien contour
if (!empty($donnees["points"])) {
    $zones = zonesIncident($pdo, $id);
    $requete = $pdo->prepare("UPDATE zones SET boundary_wkt = :wkt WHERE zone_id = :zone");
    $requete->execute(["wkt" => pointsVersWkt($donnees["points"]), "zone" => $zones[0]["id"]]);
}

ajouterJournal($pdo, $user, "modification", "Incident " . $incident["incident_code"] . ", niveau " . $niveau,
    "target_incident_id", $id);
$pdo->commit();
echo json_encode(["message" => "Incident modifié"]);
