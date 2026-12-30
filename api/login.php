<?php
// Connexion, le site envoie le mail et le mot de passe
require_once __DIR__ . "/fonctions.php";

$donnees = lireDonnees();
$email = lireTexte($donnees, "email", 100);
$mdp = $donnees["mdp"] ?? "";

$requete = $pdo->prepare("SELECT user_id, password_hash FROM users WHERE email = :email AND is_active = TRUE");
$requete->execute(["email" => $email]);
$compte = $requete->fetch();

// Même message dans les deux cas pour ne pas dire si le mail existe
if (!$compte || !is_string($mdp) || !password_verify($mdp, $compte["password_hash"])) {
    // On attend une seconde pour ralentir quelqu'un qui essaie plein de mots de passe
    sleep(1);
    erreur(401, "Mail ou mot de passe incorrect");
}

ouvrirSession($compte["user_id"]);

$requete = $pdo->prepare("UPDATE users SET last_login_at = NOW() WHERE user_id = :id");
$requete->execute(["id" => $compte["user_id"]]);

echo json_encode(chercherUtilisateur($pdo, $compte["user_id"]));
