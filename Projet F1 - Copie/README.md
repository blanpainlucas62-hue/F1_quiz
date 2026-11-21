# F1 Quiz — socle du projet

## Installation (WampServer)
1. Importer `127_0_0_1.sql` dans phpMyAdmin (crée la base `f1`).
2. Importer ensuite `sql/site_schema.sql` (tables du site : utilisateur, quiz, résultats, contributions).
3. Copier ce dossier dans `C:\wamp64\www\f1quiz`, puis ouvrir http://localhost/f1quiz/
4. Adapter `config/config.php` si votre utilisateur MySQL n'est pas `root` sans mot de passe.

## Créer un administrateur
S'inscrire normalement, puis dans phpMyAdmin :
`UPDATE utilisateur SET role = 'admin' WHERE pseudo = 'votre_pseudo';`

## Déjà fait
Inscription / connexion (password_hash, requêtes préparées, CSRF), rôles, gabarit responsive,
liste + fiche Pilote dynamiques, recherche.

## Reste à faire
constructeur.php, circuit.php, grand-prix, saison, course ; quiz.php ; classement.php ; profil.php ;
contribuer.php ; admin.php.
