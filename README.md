# REFUGE - SAE S3 groupe 01

Application d'aide à l'orientation des habitants vers les centres d'accueil en cas d'incendie.
Prototype pédagogique, données fictives.

Membres : Aytac Ozan, Duriatti Valentin, Singer Timothée, Maruitte Maël, Boyenval Gauthier

## Lancer le site

```
npm install
npm run dev
```

Puis ouvrir l'adresse affichée (http://localhost:5173).

## Technologies

- Front-end : React + TypeScript, Bootstrap, Leaflet (carte)
- Back-end : PHP 8 (API qui renvoie du JSON)
- Base de données : MySQL

## Lancer l'API PHP (avec XAMPP)

1. Ouvrir XAMPP et démarrer **MySQL** (pas besoin d'Apache).
2. Dans phpMyAdmin (http://localhost/phpmyadmin), onglet **Importer** : choisir `sql/refuge_base_et_donnees.sql`.
3. Copier `api/config.exemple.php` en `api/config.php` (mettre son mot de passe si besoin).
4. Dans un terminal, à la racine du projet :

```
C:\xampp\php\php.exe -S localhost:8000
```

5. Tester : http://localhost:8000/api/test.php doit afficher le nombre de centres.
6. Pour tester la connexion, importer aussi `sql/comptes_test.sql`. Comptes : `c.dupont@amiens.example` (agent), `hugo.leroy@mail.example` (inscrit), `admin@refuge.example` (admin), mot de passe `Refuge2026!`.

Avec `npm run dev` lancé en même temps, le site peut appeler l'API avec `/api/...`.
