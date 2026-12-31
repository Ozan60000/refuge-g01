<?php
// Publie une alerte (réservé aux agents)
require_once __DIR__ . "/fonctions.php";
$user = verifierNiveau($pdo, 2);

$donnees = lireDonnees();
$type = $donnees["type"] ?? "";
$duree = (int) ($donnees["duree"] ?? 0);

if (!in_array($type, ["information", "recommandation", "alerte", "consigne"], true)) {
    erreur(400, "Le type d'alerte est invalide");
}
if ($duree < 1 || $duree > 168) {
    erreur(400, "La durée doit être entre 1 et 168 heures");
}

// 0 veut dire que rien n'est choisi, dans ce cas on met NULL dans la base
$commune = (int) ($donnees["commune_id"] ?? 0);
$zone = (int) ($donnees["zone_id"] ?? 0);
$incident = (int) ($donnees["incident_id"] ?? 0);
if ($commune == 0 && $zone == 0 && $incident == 0) {
    erreur(400, "Il faut choisir une commune, une zone ou un incident");
}

$titre = lireTexte($donnees, "titre", 100);
$requete = $pdo->prepare("INSERT INTO alerts (title, alert_type, source, message, expires_at,
                                              created_by_user_id, incident_id, zone_id, city_id)
                          VALUES (:titre, :type, :source, :message, NOW() + INTERVAL :duree HOUR,
                                  :auteur, :incident, :zone, :commune)");
$requete->execute([
    "titre" => $titre,
    "type" => $type,
    "source" => lireTexte($donnees, "source", 50),
    "message" => lireTexte($donnees, "message", 500),
    "duree" => $duree,
    "auteur" => $user["id"],
    "incident" => $incident > 0 ? $incident : null,
    "zone" => $zone > 0 ? $zone : null,
    "commune" => $commune > 0 ? $commune : null
]);
$id = $pdo->lastInsertId();

ajouterJournal($pdo, $user, "création", "Alerte " . $titre, "target_alert_id", $id);
echo json_encode(["id" => (int) $id]);
