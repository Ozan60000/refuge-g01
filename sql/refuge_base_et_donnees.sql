-- ============================================================
-- SAE S3 - REFUGE : base de développement pour l'API
-- Tables + jeu de données, repris de refuge_complet.sql (dossier R3.7)
-- Les parties sécurité (rôles MySQL) et RGPD (procédures) ne sont pas ici :
-- elles sont écrites pour MySQL 8 et XAMPP utilise MariaDB
-- ============================================================
DROP DATABASE IF EXISTS refuge;
CREATE DATABASE refuge CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE refuge;

-- ---------- Rôles ----------
CREATE TABLE roles (
  role_id          INT           NOT NULL AUTO_INCREMENT,
  role_name        VARCHAR(100)  NOT NULL,
  permission_level INT           NOT NULL,
  CONSTRAINT pk_roles       PRIMARY KEY (role_id),
  CONSTRAINT uq_roles_name  UNIQUE (role_name),
  CONSTRAINT ck_roles_name  CHECK (role_name IN ('inscrit', 'agent', 'administrateur')),
  CONSTRAINT ck_roles_level CHECK (permission_level > 0)
);

-- ---------- Utilisateurs ----------
CREATE TABLE users (
  user_id        INT           NOT NULL AUTO_INCREMENT,
  last_name      VARCHAR(100)  NULL,
  first_name     VARCHAR(100)  NULL,
  username       VARCHAR(100)  NULL,
  email          VARCHAR(100)  NOT NULL,
  phone_number   VARCHAR(10)   NULL,
  password_hash  VARCHAR(255)  NOT NULL,
  created_at     DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  is_active      BOOLEAN       NOT NULL DEFAULT TRUE,
  last_login_at  DATETIME      NULL,
  alert_consent  BOOLEAN       NOT NULL DEFAULT FALSE,
  role_id        INT           NOT NULL,
  CONSTRAINT pk_users          PRIMARY KEY (user_id),
  CONSTRAINT uq_users_email    UNIQUE (email),
  CONSTRAINT uq_users_username UNIQUE (username),
  CONSTRAINT ck_users_email    CHECK (email LIKE '%_@_%._%'),
  CONSTRAINT ck_users_hash     CHECK (password_hash <> ''),
  CONSTRAINT fk_users_role     FOREIGN KEY (role_id)
    REFERENCES roles (role_id) ON DELETE RESTRICT
);

-- ---------- Communes ----------
CREATE TABLE cities (
  city_id     INT           NOT NULL AUTO_INCREMENT,
  city_name   VARCHAR(100)  NOT NULL,
  insee_code  CHAR(5)       NOT NULL,
  latitude    DECIMAL(9,6)  NOT NULL,
  longitude   DECIMAL(9,6)  NOT NULL,
  CONSTRAINT pk_cities       PRIMARY KEY (city_id),
  CONSTRAINT uq_cities_insee UNIQUE (insee_code),
  CONSTRAINT ck_cities_name  CHECK (city_name <> ''),
  CONSTRAINT ck_cities_lat   CHECK (latitude BETWEEN -90 AND 90),
  CONSTRAINT ck_cities_lon   CHECK (longitude BETWEEN -180 AND 180)
);

-- ---------- Centres d'accueil et d'hébergement ----------
CREATE TABLE centers (
  center_id        INT           NOT NULL AUTO_INCREMENT,
  center_name      VARCHAR(100)  NOT NULL,
  address          VARCHAR(100)  NOT NULL,
  postal_code      CHAR(5)       NOT NULL,
  latitude         DECIMAL(9,6)  NOT NULL,
  longitude        DECIMAL(9,6)  NOT NULL,
  center_type      VARCHAR(50)   NOT NULL,
  max_capacity     INT           NOT NULL,
  available_places INT           NOT NULL,
  status           VARCHAR(50)   NOT NULL DEFAULT 'fermé',
  updated_at       DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  city_id          INT           NOT NULL,
  manager_user_id  INT           NOT NULL,
  CONSTRAINT pk_centers         PRIMARY KEY (center_id),
  CONSTRAINT ck_centers_name    CHECK (center_name <> ''),
  CONSTRAINT ck_centers_address CHECK (address <> ''),
  CONSTRAINT ck_centers_type    CHECK (center_type <> ''),
  CONSTRAINT ck_centers_lat     CHECK (latitude BETWEEN -90 AND 90),
  CONSTRAINT ck_centers_lon     CHECK (longitude BETWEEN -180 AND 180),
  CONSTRAINT ck_centers_cap     CHECK (max_capacity > 0),
  CONSTRAINT ck_centers_places  CHECK (available_places BETWEEN 0 AND max_capacity),
  CONSTRAINT ck_centers_status  CHECK (status IN ('ouvert', 'fermé', 'complet')),
  CONSTRAINT ck_centers_full    CHECK (status <> 'complet' OR available_places = 0),
  CONSTRAINT fk_centers_city    FOREIGN KEY (city_id)
    REFERENCES cities (city_id) ON DELETE RESTRICT,
  CONSTRAINT fk_centers_manager FOREIGN KEY (manager_user_id)
    REFERENCES users (user_id) ON DELETE RESTRICT
);

CREATE INDEX idx_centers_status ON centers (status);

CREATE TRIGGER trg_centers_updated_at
  BEFORE UPDATE ON centers
  FOR EACH ROW
  SET NEW.updated_at = NOW();

-- ---------- Incidents ----------
CREATE TABLE incidents (
  incident_id        INT           NOT NULL AUTO_INCREMENT,
  incident_code      VARCHAR(100)  NOT NULL,
  incident_type      VARCHAR(50)   NOT NULL,
  description        VARCHAR(500)  NULL,
  started_at         DATETIME      NOT NULL,
  updated_at         DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  ended_at           DATETIME      NULL,
  severity_level     VARCHAR(50)   NOT NULL,
  status             VARCHAR(50)   NOT NULL DEFAULT 'en cours',
  created_by_user_id INT           NOT NULL,
  CONSTRAINT pk_incidents        PRIMARY KEY (incident_id),
  CONSTRAINT uq_incidents_code   UNIQUE (incident_code),
  CONSTRAINT ck_incidents_code   CHECK (incident_code LIKE 'INC-____-___'),
  CONSTRAINT ck_incidents_type   CHECK (incident_type IN
    ('incendie', 'inondation', 'accident industriel', 'tempête', 'autre')),
  CONSTRAINT ck_incidents_sev    CHECK (severity_level IN
    ('faible', 'moyen', 'élevé', 'critique')),
  CONSTRAINT ck_incidents_status CHECK (status IN ('en cours', 'résolu')),
  CONSTRAINT ck_incidents_end    CHECK (ended_at IS NULL OR ended_at >= started_at),
  CONSTRAINT fk_incidents_user   FOREIGN KEY (created_by_user_id)
    REFERENCES users (user_id) ON DELETE RESTRICT
);

CREATE INDEX idx_incidents_status ON incidents (status);

CREATE TRIGGER trg_incidents_updated_at
  BEFORE UPDATE ON incidents
  FOR EACH ROW
  SET NEW.updated_at = NOW();

-- ---------- Zones ----------
CREATE TABLE zones (
  zone_id      INT           NOT NULL AUTO_INCREMENT,
  zone_name    VARCHAR(100)  NOT NULL,
  boundary_wkt TEXT          NOT NULL,
  CONSTRAINT pk_zones      PRIMARY KEY (zone_id),
  CONSTRAINT ck_zones_name CHECK (zone_name <> ''),
  CONSTRAINT ck_zones_wkt  CHECK (boundary_wkt LIKE 'POLYGON((%))')
);

-- ---------- Alertes ----------
CREATE TABLE alerts (
  alert_id           INT           NOT NULL AUTO_INCREMENT,
  title              VARCHAR(100)  NOT NULL,
  alert_type         VARCHAR(50)   NOT NULL,
  source             VARCHAR(50)   NOT NULL,
  message            VARCHAR(500)  NOT NULL,
  published_at       DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  expires_at         DATETIME      NOT NULL,
  created_by_user_id INT           NOT NULL,
  incident_id        INT           NULL,
  zone_id            INT           NULL,
  city_id            INT           NULL,
  CONSTRAINT pk_alerts          PRIMARY KEY (alert_id),
  CONSTRAINT ck_alerts_title    CHECK (title <> ''),
  CONSTRAINT ck_alerts_type     CHECK (alert_type IN
    ('information', 'recommandation', 'alerte', 'consigne')),
  CONSTRAINT ck_alerts_source   CHECK (source <> ''),
  CONSTRAINT ck_alerts_message  CHECK (message <> ''),
  CONSTRAINT ck_alerts_dates    CHECK (expires_at > published_at),
  CONSTRAINT fk_alerts_user     FOREIGN KEY (created_by_user_id)
    REFERENCES users (user_id) ON DELETE RESTRICT,
  CONSTRAINT fk_alerts_incident FOREIGN KEY (incident_id)
    REFERENCES incidents (incident_id) ON DELETE SET NULL,
  CONSTRAINT fk_alerts_zone     FOREIGN KEY (zone_id)
    REFERENCES zones (zone_id) ON DELETE SET NULL,
  CONSTRAINT fk_alerts_city     FOREIGN KEY (city_id)
    REFERENCES cities (city_id) ON DELETE SET NULL
);

CREATE INDEX idx_alerts_expires ON alerts (expires_at);

-- ---------- Besoins ----------
CREATE TABLE needs (
  need_id    INT           NOT NULL AUTO_INCREMENT,
  need_name  VARCHAR(100)  NOT NULL,
  CONSTRAINT pk_needs      PRIMARY KEY (need_id),
  CONSTRAINT uq_needs_name UNIQUE (need_name)
);

-- ---------- Historique des actions ----------
CREATE TABLE audit_logs (
  log_id             INT           NOT NULL AUTO_INCREMENT,
  action_type        VARCHAR(50)   NOT NULL,
  description        VARCHAR(500)  NULL,
  created_at         DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  actor_user_id      INT           NOT NULL,
  target_user_id     INT           NULL,
  target_center_id   INT           NULL,
  target_incident_id INT           NULL,
  target_alert_id    INT           NULL,
  CONSTRAINT pk_audit_logs      PRIMARY KEY (log_id),
  CONSTRAINT ck_audit_type      CHECK (action_type IN
    ('création', 'modification', 'suppression', 'désactivation')),
  CONSTRAINT fk_audit_actor     FOREIGN KEY (actor_user_id)
    REFERENCES users (user_id) ON DELETE RESTRICT,
  CONSTRAINT fk_audit_tuser     FOREIGN KEY (target_user_id)
    REFERENCES users (user_id) ON DELETE SET NULL,
  CONSTRAINT fk_audit_tcenter   FOREIGN KEY (target_center_id)
    REFERENCES centers (center_id) ON DELETE SET NULL,
  CONSTRAINT fk_audit_tincident FOREIGN KEY (target_incident_id)
    REFERENCES incidents (incident_id) ON DELETE SET NULL,
  CONSTRAINT fk_audit_talert    FOREIGN KEY (target_alert_id)
    REFERENCES alerts (alert_id) ON DELETE SET NULL
);

CREATE INDEX idx_audit_created ON audit_logs (created_at);

-- ---------- Tables d'association (n-n) ----------
CREATE TABLE center_needs (
  center_id  INT  NOT NULL,
  need_id    INT  NOT NULL,
  CONSTRAINT pk_center_needs PRIMARY KEY (center_id, need_id),
  CONSTRAINT fk_cn_center    FOREIGN KEY (center_id)
    REFERENCES centers (center_id) ON DELETE CASCADE,
  CONSTRAINT fk_cn_need      FOREIGN KEY (need_id)
    REFERENCES needs (need_id) ON DELETE CASCADE
);

CREATE TABLE user_needs (
  user_id  INT  NOT NULL,
  need_id  INT  NOT NULL,
  CONSTRAINT pk_user_needs PRIMARY KEY (user_id, need_id),
  CONSTRAINT fk_un_user    FOREIGN KEY (user_id)
    REFERENCES users (user_id) ON DELETE CASCADE,
  CONSTRAINT fk_un_need    FOREIGN KEY (need_id)
    REFERENCES needs (need_id) ON DELETE CASCADE
);

CREATE TABLE user_favorite_centers (
  user_id    INT  NOT NULL,
  center_id  INT  NOT NULL,
  CONSTRAINT pk_user_fav  PRIMARY KEY (user_id, center_id),
  CONSTRAINT fk_uf_user   FOREIGN KEY (user_id)
    REFERENCES users (user_id) ON DELETE CASCADE,
  CONSTRAINT fk_uf_center FOREIGN KEY (center_id)
    REFERENCES centers (center_id) ON DELETE CASCADE
);

CREATE TABLE incident_zones (
  incident_id  INT  NOT NULL,
  zone_id      INT  NOT NULL,
  CONSTRAINT pk_incident_zones PRIMARY KEY (incident_id, zone_id),
  CONSTRAINT fk_iz_incident    FOREIGN KEY (incident_id)
    REFERENCES incidents (incident_id) ON DELETE CASCADE,
  CONSTRAINT fk_iz_zone        FOREIGN KEY (zone_id)
    REFERENCES zones (zone_id) ON DELETE CASCADE
);

CREATE TABLE user_monitored_zones (
  user_id  INT  NOT NULL,
  zone_id  INT  NOT NULL,
  CONSTRAINT pk_user_zones PRIMARY KEY (user_id, zone_id),
  CONSTRAINT fk_uz_user    FOREIGN KEY (user_id)
    REFERENCES users (user_id) ON DELETE CASCADE,
  CONSTRAINT fk_uz_zone    FOREIGN KEY (zone_id)
    REFERENCES zones (zone_id) ON DELETE CASCADE
);

-- ============================================================
-- Jeu de données (valeurs fictives, communes réelles de la Somme)
-- ============================================================
START TRANSACTION;

INSERT INTO roles (role_id, role_name, permission_level) VALUES
  (1, 'inscrit', 1),
  (2, 'agent', 2),
  (3, 'administrateur', 3);

INSERT INTO needs (need_id, need_name) VALUES
  (1, 'Accès PMR'),
  (2, 'Accueil des animaux'),
  (3, 'Accueil des enfants'),
  (4, 'Sanitaires'),
  (5, 'Restauration');

INSERT INTO cities (city_id, city_name, insee_code, latitude, longitude) VALUES
  ( 1, 'Amiens', '80021', 49.894067, 2.295753),
  ( 2, 'Abbeville', '80001', 50.106000, 1.836000),
  ( 3, 'Albert', '80016', 49.999000, 2.651000),
  ( 4, 'Péronne', '80620', 49.932000, 2.934000),
  ( 5, 'Longueau', '80489', 49.871700, 2.359400),
  ( 6, 'Cagny', '80160', 49.850800, 2.341900),
  ( 7, 'Ailly-sur-Noye', '80010', 49.756700, 2.365000),
  ( 8, 'Doullens', '80253', 50.156900, 2.340600),
  ( 9, 'Montdidier', '80561', 49.648100, 2.570000),
  (10, 'Corbie', '80212', 49.908900, 2.509700),
  (11, 'Ham', '80410', 49.747200, 3.073300),
  (12, 'Roye', '80685', 49.699700, 2.790000),
  (13, 'Rue', '80688', 50.271700, 1.668900),
  (14, 'Camon', '80164', 49.887800, 2.342800),
  (15, 'Boves', '80131', 49.846400, 2.391700),
  (16, 'Villers-Bretonneux', '80799', 49.868300, 2.518100),
  (17, 'Poix-de-Picardie', '80630', 49.779200, 1.980600),
  (18, 'Saint-Valery-sur-Somme', '80721', 50.186400, 1.630300),
  (19, 'Moreuil', '80570', 49.774700, 2.483600),
  (20, 'Flixecourt', '80318', 50.012800, 2.081100);

INSERT INTO users (user_id, last_name, first_name, username, email, phone_number,
                   password_hash, created_at, is_active, last_login_at,
                   alert_consent, role_id) VALUES
  (1, 'Admin', 'Système', 'admin', 'admin@refuge.example', '0322000001',
      'FAUX_HASH_admin', NOW() - INTERVAL 90 DAY, TRUE, NOW() - INTERVAL 1 DAY, FALSE, 3),
  (2, 'Dupont', 'Claire', 'cdupont', 'c.dupont@amiens.example', '0322000002',
      'FAUX_HASH_agent2', NOW() - INTERVAL 85 DAY, TRUE, NOW() - INTERVAL 2 HOUR, FALSE, 2),
  (3, 'Martin', 'Paul', 'pmartin', 'p.martin@albert.example', '0322000003',
      'FAUX_HASH_agent3', NOW() - INTERVAL 84 DAY, TRUE, NOW() - INTERVAL 1 HOUR, FALSE, 2),
  (4, 'Bernard', 'Sophie', 'sbernard', 's.bernard@abbeville.example', '0322000004',
      'FAUX_HASH_agent4', NOW() - INTERVAL 80 DAY, TRUE, NOW() - INTERVAL 3 HOUR, FALSE, 2),
  (5, 'Petit', 'Julien', 'jpetit', 'j.petit@montdidier.example', '0322000005',
      'FAUX_HASH_agent5', NOW() - INTERVAL 80 DAY, TRUE, NOW() - INTERVAL 5 HOUR, FALSE, 2),
  (6, NULL, NULL, 'lea80', 'lea@mail.example', NULL,
      'FAUX_HASH_user6', NOW() - INTERVAL 40 DAY, TRUE, NOW() - INTERVAL 4 DAY, TRUE, 1),
  (7, 'Leroy', 'Hugo', NULL, 'hugo.leroy@mail.example', '0611223344',
      'FAUX_HASH_user7', NOW() - INTERVAL 30 DAY, TRUE, NOW() - INTERVAL 6 DAY, TRUE, 1),
  (8, NULL, NULL, 'ancien_compte', 'ancien@mail.example', NULL,
      'FAUX_HASH_user8', NOW() - INTERVAL 5 YEAR, FALSE, NOW() - INTERVAL 4 YEAR, FALSE, 1);

INSERT INTO centers (center_id, center_name, address, postal_code, latitude, longitude,
                     center_type, max_capacity, available_places, status,
                     updated_at, city_id, manager_user_id) VALUES
  ( 1, 'Gymnase Jean Bouin', '12 rue des Sports', '80000', 49.898067, 2.289753,
       'Gymnase', 200, 150, 'ouvert', NOW() - INTERVAL 1 HOUR, 1, 2),
  ( 2, 'Complexe sportif Coliseum', '25 avenue du Stade', '80000', 49.889067, 2.299753,
       'Complexe sportif', 300, 300, 'fermé', NOW() - INTERVAL 30 HOUR, 1, 2),
  ( 3, 'Salle polyvalente du Pigeonnier', '4 rue des Lilas', '80080', 49.900067, 2.302753,
       'Salle polyvalente', 150, 42, 'ouvert', NOW() - INTERVAL 12 MINUTE, 1, 2),
  ( 4, 'Collège Jules Ferry', '8 rue de l''École', '80090', 49.891067, 2.287753,
       'Collège', 180, 0, 'complet', NOW() - INTERVAL 3 HOUR, 1, 2),
  ( 5, 'Maison des associations', '17 rue Victor Hugo', '80000', 49.902067, 2.297753,
       'Salle polyvalente', 90, 60, 'ouvert', NOW() - INTERVAL 22 HOUR, 1, 2),
  ( 6, 'Gymnase du Parc', '3 allée du Parc', '80000', 49.887067, 2.292753,
       'Gymnase', 220, 95, 'ouvert', NOW() - INTERVAL 5 HOUR, 1, 2),
  ( 7, 'Complexe sportif', '1 chemin du Stade', '80100', 50.110000, 1.830000,
       'Complexe sportif', 300, 220, 'ouvert', NOW() - INTERVAL 2 HOUR, 2, 4),
  ( 8, 'Salle des fêtes', '6 place de l''Hôtel de Ville', '80100', 50.101000, 1.840000,
       'Salle des fêtes', 150, 70, 'ouvert', NOW() - INTERVAL 4 HOUR, 2, 4),
  ( 9, 'École Jean Jaurès', '22 rue Jean Jaurès', '80100', 50.112000, 1.843000,
       'École', 80, 80, 'fermé', NOW() - INTERVAL 40 HOUR, 2, 4),
  (10, 'Gymnase des Prés', '9 rue des Prés', '80100', 50.103000, 1.828000,
       'Gymnase', 180, 0, 'complet', NOW() - INTERVAL 7 HOUR, 2, 4),
  (11, 'Salle des fêtes', '3 place du Marché', '80300', 50.003000, 2.645000,
       'Salle des fêtes', 120, 0, 'complet', NOW() - INTERVAL 2 HOUR, 3, 3),
  (12, 'Gymnase municipal', '14 rue du Moulin', '80300', 49.994000, 2.655000,
       'Gymnase', 200, 85, 'ouvert', NOW() - INTERVAL 1 HOUR, 3, 3),
  (13, 'Collège Pierre et Marie Curie', '2 rue Curie', '80300', 50.005000, 2.658000,
       'Collège', 160, 120, 'ouvert', NOW() - INTERVAL 9 HOUR, 3, 3),
  (14, 'Espace culturel', '8 avenue de la Gare', '80200', 49.936000, 2.928000,
       'Salle polyvalente', 80, 80, 'fermé', NOW() - INTERVAL 50 HOUR, 4, 3),
  (15, 'Gymnase des Remparts', '5 rue des Remparts', '80200', 49.927000, 2.938000,
       'Gymnase', 150, 64, 'ouvert', NOW() - INTERVAL 3 HOUR, 4, 3),
  (16, 'Salle des fêtes', '1 place du Château', '80200', 49.938000, 2.941000,
       'Salle des fêtes', 110, 30, 'ouvert', NOW() - INTERVAL 26 HOUR, 4, 3),
  (17, 'Salle des fêtes', '2 rue de la Gare', '80330', 49.875700, 2.353400,
       'Salle des fêtes', 120, 23, 'ouvert', NOW() - INTERVAL 2 HOUR, 5, 2),
  (18, 'Gymnase municipal', '11 rue Jules Ferry', '80330', 49.866700, 2.363400,
       'Gymnase', 140, 90, 'ouvert', NOW() - INTERVAL 7 HOUR, 5, 2),
  (19, 'Gymnase', '4 rue de Boves', '80330', 49.854800, 2.335900,
       'Gymnase', 250, 110, 'ouvert', NOW() - INTERVAL 3 HOUR, 6, 2),
  (20, 'École Zola', '7 rue Émile Zola', '80330', 49.845800, 2.345900,
       'École', 60, 60, 'fermé', NOW() - INTERVAL 30 HOUR, 6, 2),
  (21, 'Salle des fêtes', '1 rue de la Mairie', '80250', 49.760700, 2.359000,
       'Salle des fêtes', 100, 12, 'ouvert', NOW() - INTERVAL 30 MINUTE, 7, 5),
  (22, 'Gymnase intercommunal', '3 rue du Stade', '80250', 49.751700, 2.369000,
       'Gymnase', 160, 75, 'ouvert', NOW() - INTERVAL 2 HOUR, 7, 5),
  (23, 'Gymnase municipal', '10 rue du Bourg', '80600', 50.160900, 2.334600,
       'Gymnase', 180, 140, 'ouvert', NOW() - INTERVAL 5 HOUR, 8, 4),
  (24, 'Salle des fêtes', '2 place de la Mairie', '80600', 50.151900, 2.344600,
       'Salle des fêtes', 120, 120, 'fermé', NOW() - INTERVAL 72 HOUR, 8, 4),
  (25, 'Collège', '6 rue des Écoles', '80600', 50.162900, 2.347600,
       'Collège', 150, 100, 'ouvert', NOW() - INTERVAL 12 HOUR, 8, 4),
  (26, 'Complexe sportif', '1 route de Roye', '80500', 49.652100, 2.564000,
       'Complexe sportif', 250, 180, 'ouvert', NOW() - INTERVAL 4 HOUR, 9, 5),
  (27, 'Salle des fêtes', '5 place du Marché', '80500', 49.643100, 2.574000,
       'Salle des fêtes', 130, 0, 'complet', NOW() - INTERVAL 1 HOUR, 9, 5),
  (28, 'Lycée', '20 rue de la République', '80500', 49.654100, 2.577000,
       'Lycée', 200, 150, 'ouvert', NOW() - INTERVAL 8 HOUR, 9, 5),
  (29, 'Gymnase municipal', '3 rue de l''Abbaye', '80800', 49.912900, 2.503700,
       'Gymnase', 170, 70, 'ouvert', NOW() - INTERVAL 2 HOUR, 10, 3),
  (30, 'Salle des fêtes', '1 place de la République', '80800', 49.903900, 2.513700,
       'Salle des fêtes', 110, 110, 'fermé', NOW() - INTERVAL 48 HOUR, 10, 3),
  (31, 'Salle polyvalente', '9 rue du Château', '80400', 49.751200, 3.067300,
       'Salle polyvalente', 140, 55, 'ouvert', NOW() - INTERVAL 3 HOUR, 11, 3),
  (32, 'Gymnase municipal', '4 avenue de la Gare', '80400', 49.742200, 3.077300,
       'Gymnase', 160, 0, 'complet', NOW() - INTERVAL 10 HOUR, 11, 3),
  (33, 'Salle des fêtes', '2 place de l''Hôtel de Ville', '80700', 49.703700, 2.784000,
       'Salle des fêtes', 120, 45, 'ouvert', NOW() - INTERVAL 1 HOUR, 12, 5),
  (34, 'Collège', '15 rue de Paris', '80700', 49.694700, 2.794000,
       'Collège', 150, 150, 'fermé', NOW() - INTERVAL 30 HOUR, 12, 5),
  (35, 'Salle des fêtes', '1 place de l''Église', '80120', 50.275700, 1.662900,
       'Salle des fêtes', 90, 35, 'ouvert', NOW() - INTERVAL 5 HOUR, 13, 4),
  (36, 'Gymnase', '8 rue du Marais', '80120', 50.266700, 1.672900,
       'Gymnase', 130, 80, 'ouvert', NOW() - INTERVAL 20 HOUR, 13, 4),
  (37, 'Salle des fêtes', '3 rue de la Mairie', '80450', 49.891800, 2.336800,
       'Salle des fêtes', 100, 60, 'ouvert', NOW() - INTERVAL 2 HOUR, 14, 2),
  (38, 'Gymnase municipal', '12 rue du Stade', '80450', 49.882800, 2.346800,
       'Gymnase', 150, 0, 'complet', NOW() - INTERVAL 4 HOUR, 14, 2),
  (39, 'Gymnase municipal', '6 rue du Château', '80440', 49.850400, 2.385700,
       'Gymnase', 180, 120, 'ouvert', NOW() - INTERVAL 1 HOUR, 15, 2),
  (40, 'Salle des fêtes', '2 place de la Mairie', '80440', 49.841400, 2.395700,
       'Salle des fêtes', 100, 100, 'fermé', NOW() - INTERVAL 60 HOUR, 15, 2),
  (41, 'Salle des fêtes', '4 rue de la Gare', '80800', 49.872300, 2.512100,
       'Salle des fêtes', 120, 50, 'ouvert', NOW() - INTERVAL 3 HOUR, 16, 3),
  (42, 'École Victor Hugo', '7 rue Victor Hugo', '80800', 49.863300, 2.522100,
       'École', 70, 70, 'fermé', NOW() - INTERVAL 36 HOUR, 16, 3),
  (43, 'Gymnase intercommunal', '1 rue du Stade', '80290', 49.783200, 1.974600,
       'Gymnase', 160, 95, 'ouvert', NOW() - INTERVAL 9 HOUR, 17, 4),
  (44, 'Salle des fêtes', '3 place de la République', '80290', 49.774200, 1.984600,
       'Salle des fêtes', 100, 40, 'ouvert', NOW() - INTERVAL 2 HOUR, 17, 4),
  (45, 'Salle polyvalente', '5 rue du Port', '80230', 50.190400, 1.624300,
       'Salle polyvalente', 150, 20, 'ouvert', NOW() - INTERVAL 1 HOUR, 18, 4),
  (46, 'Gymnase municipal', '2 rue des Écoles', '80230', 50.181400, 1.634300,
       'Gymnase', 140, 0, 'complet', NOW() - INTERVAL 3 HOUR, 18, 4),
  (47, 'Gymnase municipal', '8 rue du Stade', '80110', 49.778700, 2.477600,
       'Gymnase', 170, 130, 'ouvert', NOW() - INTERVAL 4 HOUR, 19, 5),
  (48, 'Salle des fêtes', '1 place de la Mairie', '80110', 49.769700, 2.487600,
       'Salle des fêtes', 110, 110, 'fermé', NOW() - INTERVAL 80 HOUR, 19, 5),
  (49, 'Salle des fêtes', '4 rue de la Libération', '80420', 50.016800, 2.075100,
       'Salle des fêtes', 120, 65, 'ouvert', NOW() - INTERVAL 7 HOUR, 20, 4),
  (50, 'Gymnase municipal', '6 rue du Stade', '80420', 50.007800, 2.085100,
       'Gymnase', 150, 150, 'fermé', NOW() - INTERVAL 30 HOUR, 20, 4);

INSERT INTO center_needs (center_id, need_id) VALUES
  (1,1), (1,3), (1,4), (1,5), (2,1), (2,4), (3,1), (3,2), (3,3), (3,4),
  (4,3), (4,4), (4,5), (5,4), (6,1), (6,2), (6,3), (6,4), (7,1), (7,2),
  (7,4), (7,5), (8,1), (8,3), (8,4), (9,3), (9,4), (10,2), (10,4), (11,1),
  (11,4), (12,1), (12,2), (12,3), (12,4), (12,5), (13,3), (13,4), (13,5), (14,4),
  (15,1), (15,2), (15,4), (16,3), (16,4), (16,5), (17,1), (17,4), (18,2), (18,3),
  (18,4), (19,4), (20,4), (21,1), (21,2), (21,3), (21,4), (21,5), (22,1), (22,3),
  (22,4), (23,1), (23,4), (23,5), (24,1), (24,4), (25,2), (25,3), (25,4), (26,1),
  (26,2), (26,3), (26,4), (26,5), (27,1), (27,4), (28,3), (28,4), (28,5), (29,1),
  (29,2), (29,4), (30,4), (31,1), (31,3), (31,4), (32,2), (32,4), (33,1), (33,4),
  (33,5), (34,3), (34,4), (35,1), (35,2), (35,4), (36,3), (36,4), (37,1), (37,3),
  (37,4), (37,5), (38,1), (38,4), (39,1), (39,2), (39,3), (39,4), (40,4), (40,5),
  (41,1), (41,4), (41,5), (42,3), (42,4), (43,1), (43,2), (43,4), (44,3), (44,4),
  (44,5), (45,1), (45,2), (45,3), (45,4), (45,5), (46,4), (47,1), (47,3), (47,4),
  (48,4), (49,1), (49,2), (49,4), (49,5), (50,3), (50,4);

INSERT INTO user_needs (user_id, need_id) VALUES (6, 1), (7, 2), (7, 3);
INSERT INTO user_favorite_centers (user_id, center_id) VALUES (6, 3), (7, 39);

INSERT INTO incidents (incident_id, incident_code, incident_type, description,
                       started_at, ended_at, severity_level, status, created_by_user_id) VALUES
  (1, 'INC-2026-001', 'incendie', 'Feu de forêt au nord d''Albert.',
      NOW() - INTERVAL 2 DAY, NULL, 'élevé', 'en cours', 3),
  (2, 'INC-2026-002', 'inondation', 'Crue de la Somme, routes coupées.',
      NOW() - INTERVAL 20 DAY, NOW() - INTERVAL 15 DAY, 'moyen', 'résolu', 2),
  (3, 'INC-2026-003', 'incendie', 'Incendie de forêt dans le bois d''Ailly-sur-Noye.',
      NOW() - INTERVAL 6 HOUR, NULL, 'élevé', 'en cours', 5);

INSERT INTO zones (zone_id, zone_name, boundary_wkt) VALUES
  (1, 'Forêt nord d''Albert',
      'POLYGON((2.620 50.010, 2.680 50.010, 2.680 50.040, 2.620 50.040, 2.620 50.010))'),
  (2, 'Quartier Saint-Leu (Amiens)',
      'POLYGON((2.295 49.895, 2.310 49.895, 2.310 49.905, 2.295 49.905, 2.295 49.895))'),
  (3, 'Vallée de la Somme - Abbeville',
      'POLYGON((1.820 50.095, 1.860 50.095, 1.860 50.115, 1.820 50.115, 1.820 50.095))'),
  (4, 'Bois d''Ailly-sur-Noye',
      'POLYGON((2.340 49.745, 2.390 49.745, 2.390 49.770, 2.340 49.770, 2.340 49.745))'),
  (5, 'Secteur Boves - Cagny',
      'POLYGON((2.330 49.840, 2.400 49.840, 2.400 49.860, 2.330 49.860, 2.330 49.840))');

INSERT INTO incident_zones (incident_id, zone_id) VALUES (1, 1), (2, 2), (2, 3), (3, 4);
INSERT INTO user_monitored_zones (user_id, zone_id) VALUES (6, 2), (7, 1), (7, 5);

INSERT INTO alerts (alert_id, title, alert_type, source, message,
                    published_at, expires_at, created_by_user_id,
                    incident_id, zone_id, city_id) VALUES
  (1, 'Feu de forêt à Albert', 'alerte', 'Préfecture de la Somme',
      'Évitez la zone nord de la forêt et suivez les consignes des secours.',
      NOW() - INTERVAL 47 HOUR, NOW() + INTERVAL 5 DAY, 3, 1, 1, 3),
  (2, 'Évacuation conseillée', 'consigne', 'Mairie d''Albert',
      'Les habitants du secteur nord sont invités à rejoindre un centre d''accueil.',
      NOW() - INTERVAL 46 HOUR, NOW() + INTERVAL 4 DAY, 3, 1, 1, 3),
  (3, 'Fin de la crue', 'information', 'Mairie d''Amiens',
      'Le niveau de la Somme est redescendu, la circulation reprend.',
      NOW() - INTERVAL 15 DAY, NOW() - INTERVAL 8 DAY, 2, 2, NULL, 1),
  (4, 'Fumées près du bois', 'recommandation', 'Mairie d''Ailly-sur-Noye',
      'Fermez les fenêtres et limitez vos déplacements autour du bois.',
      NOW() - INTERVAL 5 HOUR, NOW() + INTERVAL 2 DAY, 5, 3, 4, 7);

COMMIT;
