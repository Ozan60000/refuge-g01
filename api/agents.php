<?php
// Liste des comptes agents (réservé à l'administrateur)
require_once __DIR__ . "/fonctions.php";
verifierNiveau($pdo, 3);

$agents = $pdo->query("SELECT user_id AS id,
                              last_name AS nom,
                              first_name AS prenom,
                              email,
                              is_active AS actif,
                              last_login_at AS derniere_connexion
                         FROM users
                        WHERE role_id = 2
                        ORDER BY last_name, first_name")->fetchAll();
echo json_encode($agents);
