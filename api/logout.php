<?php
// Déconnexion, on vide et on détruit la session
require_once __DIR__ . "/fonctions.php";

$_SESSION = [];
session_destroy();

echo json_encode(["message" => "Déconnecté"]);
