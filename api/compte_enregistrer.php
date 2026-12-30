<?php
// Enregistre les besoins, les zones suivies et l'accord pour les alertes
require_once __DIR__ . "/fonctions.php";
$user = verifierNiveau($pdo, 1);

$donnees = lireDonnees();
$besoins = lireListe($donnees, "besoins");
$zones = lireListe($donnees, "zones");
$accord = !empty($donnees["accord_alertes"]) ? 1 : 0;

// On efface les anciens choix puis on remet les nouveaux
// La transaction évite de tout perdre si une requête plante au milieu
$pdo->beginTransaction();

$pdo->prepare("DELETE FROM user_needs WHERE user_id = :id")->execute(["id" => $user["id"]]);
$requete = $pdo->prepare("INSERT INTO user_needs (user_id, need_id) VALUES (:user, :besoin)");
foreach ($besoins as $besoin) {
    $requete->execute(["user" => $user["id"], "besoin" => $besoin]);
}

$pdo->prepare("DELETE FROM user_monitored_zones WHERE user_id = :id")->execute(["id" => $user["id"]]);
$requete = $pdo->prepare("INSERT INTO user_monitored_zones (user_id, zone_id) VALUES (:user, :zone)");
foreach ($zones as $zone) {
    $requete->execute(["user" => $user["id"], "zone" => $zone]);
}

$requete = $pdo->prepare("UPDATE users SET alert_consent = :accord WHERE user_id = :id");
$requete->execute(["accord" => $accord, "id" => $user["id"]]);

$pdo->commit();
echo json_encode(chercherUtilisateur($pdo, $user["id"]));
