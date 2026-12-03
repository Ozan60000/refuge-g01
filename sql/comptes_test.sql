-- Comptes de test pour la connexion (à lancer APRÈS refuge_base_et_donnees.sql)
-- Le jeu de données a de faux hachés : on met un vrai haché pour 3 comptes.
-- Mot de passe des 3 comptes : Refuge2026!
-- (haché généré avec password_hash("Refuge2026!", PASSWORD_DEFAULT) en PHP)
USE refuge;

UPDATE users SET password_hash = '$2y$10$6AOT.eDbClR.HIZ3IiPvpu4J0MvXLlk9Ve.M9vSVY/JrDCoZmoSnW'
 WHERE email IN ('admin@refuge.example', 'c.dupont@amiens.example', 'hugo.leroy@mail.example');
