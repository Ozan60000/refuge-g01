<?php
// Ajoute ou enlève un centre des centres enregistrés
require_once __DIR__ . "/fonctions.php";
$user = verifierNiveau($pdo, 1);

$donnees = lireDonnees();
$valeurs = ["user" => $user["id"], "centre" => (int) ($donnees["centre_id"] ?? 0)];

// On enlève d'abord, comme ça il n'y a jamais de doublon
$pdo->prepare("DELETE FROM user_favorite_centers WHERE user_id = :user AND center_id = :centre")->execute($valeurs);
if (!empty($donnees["ajouter"])) {
    $pdo->prepare("INSERT INTO user_favorite_centers (user_id, center_id) VALUES (:user, :centre)")->execute($valeurs);
}
echo json_encode(["message" => "Enregistré"]);
