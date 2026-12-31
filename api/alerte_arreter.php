<?php
// Arrête une alerte avant sa date de fin (réservé aux agents)
require_once __DIR__ . "/fonctions.php";
$user = verifierNiveau($pdo, 2);

$donnees = lireDonnees();
$id = (int) ($donnees["id"] ?? 0);

$requete = $pdo->prepare("SELECT title FROM alerts WHERE alert_id = :id AND expires_at > NOW()");
$requete->execute(["id" => $id]);
$titre = $requete->fetchColumn();
if (!$titre) {
    erreur(404, "Alerte introuvable ou déjà terminée");
}

$requete = $pdo->prepare("UPDATE alerts SET expires_at = NOW() WHERE alert_id = :id");
$requete->execute(["id" => $id]);

ajouterJournal($pdo, $user, "modification", "Fin de l'alerte " . $titre, "target_alert_id", $id);
echo json_encode(["message" => "Alerte arrêtée"]);
