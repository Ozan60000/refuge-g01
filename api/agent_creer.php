<?php
// Crée un compte agent (réservé à l'administrateur)
require_once __DIR__ . "/fonctions.php";
$user = verifierNiveau($pdo, 3);

$donnees = lireDonnees();
$nom = lireTexte($donnees, "nom", 100);
$prenom = lireTexte($donnees, "prenom", 100);
$email = lireTexte($donnees, "email", 100);
$mdp = $donnees["mdp"] ?? "";

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    erreur(400, "L'adresse mail n'est pas valide");
}
verifierMdp($mdp, 12);

$requete = $pdo->prepare("SELECT COUNT(*) FROM users WHERE email = :email");
$requete->execute(["email" => $email]);
if ($requete->fetchColumn() > 0) {
    erreur(400, "Un compte existe déjà avec cette adresse mail");
}

// role_id 2 = agent
$requete = $pdo->prepare("INSERT INTO users (last_name, first_name, email, password_hash, role_id)
                          VALUES (:nom, :prenom, :email, :hash, 2)");
$requete->execute([
    "nom" => $nom,
    "prenom" => $prenom,
    "email" => $email,
    "hash" => password_hash($mdp, PASSWORD_DEFAULT)
]);
$id = $pdo->lastInsertId();

ajouterJournal($pdo, $user, "création", "Compte agent de " . $prenom . " " . $nom, "target_user_id", $id);
echo json_encode(["id" => (int) $id]);
