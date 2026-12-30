<?php
// Création d'un compte, on demande juste un mail et un mot de passe
require_once __DIR__ . "/fonctions.php";

$donnees = lireDonnees();
$email = lireTexte($donnees, "email", 100);
$mdp = $donnees["mdp"] ?? "";
$accord = !empty($donnees["accord_alertes"]) ? 1 : 0;

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    erreur(400, "L'adresse mail n'est pas valide");
}
verifierMdp($mdp, 8);

$requete = $pdo->prepare("SELECT COUNT(*) FROM users WHERE email = :email");
$requete->execute(["email" => $email]);
if ($requete->fetchColumn() > 0) {
    erreur(400, "Un compte existe déjà avec cette adresse mail");
}

// role_id 1 = inscrit
$requete = $pdo->prepare("INSERT INTO users (email, password_hash, alert_consent, last_login_at, role_id)
                          VALUES (:email, :hash, :accord, NOW(), 1)");
$requete->execute([
    "email" => $email,
    "hash" => password_hash($mdp, PASSWORD_DEFAULT),
    "accord" => $accord
]);

$id = $pdo->lastInsertId();
ouvrirSession($id);
echo json_encode(chercherUtilisateur($pdo, $id));
