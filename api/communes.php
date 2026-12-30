<?php
// Liste des communes, pour la recherche et les formulaires
require_once __DIR__ . "/connexion.php";

$communes = $pdo->query("SELECT city_id AS id, city_name AS nom, latitude, longitude
                           FROM cities
                          ORDER BY city_name")->fetchAll();
echo json_encode($communes);
