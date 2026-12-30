<?php
// Dit au site qui est connecté, utile quand on recharge la page
require_once __DIR__ . "/fonctions.php";

echo json_encode(utilisateurConnecte($pdo));
