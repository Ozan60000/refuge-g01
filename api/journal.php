<?php
// Les 100 dernières actions des agents (réservé à l'administrateur)
require_once __DIR__ . "/fonctions.php";
verifierNiveau($pdo, 3);

$lignes = $pdo->query("SELECT a.log_id AS id,
                              a.created_at AS date,
                              a.action_type AS action,
                              a.description,
                              u.last_name AS nom,
                              u.first_name AS prenom
                         FROM audit_logs a
                         JOIN users u ON u.user_id = a.actor_user_id
                        ORDER BY a.created_at DESC, a.log_id DESC
                        LIMIT 100")->fetchAll();
echo json_encode($lignes);
