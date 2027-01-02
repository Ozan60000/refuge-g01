<?php
// Active ou désactive un compte agent (réservé à l'administrateur)
// On ne supprime pas le compte, sinon on perd l'auteur des actions dans le journal
require_once __DIR__ . "/fonctions.php";
$user = verifierNiveau($pdo, 3);

$donnees = lireDonnees();
$id = (int) ($donnees["id"] ?? 0);
$actif = !empty($donnees["actif"]) ? 1 : 0;

$requete = $pdo->prepare("SELECT email FROM users WHERE user_id = :id AND role_id = 2");
$requete->execute(["id" => $id]);
$email = $requete->fetchColumn();
if (!$email) {
    erreur(404, "Agent introuvable");
}

$requete = $pdo->prepare("UPDATE users SET is_active = :actif WHERE user_id = :id");
$requete->execute(["actif" => $actif, "id" => $id]);

ajouterJournal($pdo, $user, $actif ? "modification" : "désactivation",
    ($actif ? "Compte réactivé, " : "Compte désactivé, ") . $email, "target_user_id", $id);
echo json_encode(["message" => "Compte modifié"]);
