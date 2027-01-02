<?php
// Modifie un compte agent (réservé à l'administrateur)
require_once __DIR__ . "/fonctions.php";
$user = verifierNiveau($pdo, 3);

$donnees = lireDonnees();
$id = (int) ($donnees["id"] ?? 0);
$nom = lireTexte($donnees, "nom", 100);
$prenom = lireTexte($donnees, "prenom", 100);
$email = lireTexte($donnees, "email", 100);
$mdp = $donnees["mdp"] ?? "";

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    erreur(400, "L'adresse mail n'est pas valide");
}
$requete = $pdo->prepare("SELECT COUNT(*) FROM users WHERE user_id = :id AND role_id = 2");
$requete->execute(["id" => $id]);
if ($requete->fetchColumn() == 0) {
    erreur(404, "Agent introuvable");
}
$requete = $pdo->prepare("SELECT COUNT(*) FROM users WHERE email = :email AND user_id <> :id");
$requete->execute(["email" => $email, "id" => $id]);
if ($requete->fetchColumn() > 0) {
    erreur(400, "Un compte existe déjà avec cette adresse mail");
}
// Le mot de passe change seulement si l'administrateur en a écrit un nouveau
if ($mdp != "") {
    verifierMdp($mdp, 12);
}

$requete = $pdo->prepare("UPDATE users SET last_name = :nom, first_name = :prenom, email = :email WHERE user_id = :id");
$requete->execute(["nom" => $nom, "prenom" => $prenom, "email" => $email, "id" => $id]);
if ($mdp != "") {
    $requete = $pdo->prepare("UPDATE users SET password_hash = :hash WHERE user_id = :id");
    $requete->execute(["hash" => password_hash($mdp, PASSWORD_DEFAULT), "id" => $id]);
}

ajouterJournal($pdo, $user, "modification", "Compte agent de " . $prenom . " " . $nom, "target_user_id", $id);
echo json_encode(["message" => "Compte modifié"]);
