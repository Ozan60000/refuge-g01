<?php
// Page pour vérifier que l'API arrive bien à lire la base
require_once __DIR__ . "/connexion.php";

$nb = $pdo->query("SELECT COUNT(*) FROM centers")->fetchColumn();

echo json_encode([
    "message" => "L'API fonctionne",
    "nombre_de_centres" => (int) $nb
]);
