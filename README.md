# Restowen

Application web de gestion de restaurant construite avec Laravel 13, Blade, Laravel Breeze et Spatie Laravel Permission. Le thème Babuka fourni est repris dans l’interface client et les espaces de travail.

## Démarrage sous Laragon

1. Créer une base MySQL vide appelée `restowen` dans phpMyAdmin.
2. Copier `.env.example` vers `.env` si `.env` n’existe pas, puis renseigner `DB_HOST`, `DB_DATABASE`, `DB_USERNAME` et `DB_PASSWORD`.
3. Dans le dossier du projet, lancer :

```powershell
composer install
npm install
php artisan key:generate
php artisan migrate --seed
php artisan storage:link
npm run build
php artisan serve --host=0.0.0.0 --port=8000
```

Ouvrir `http://127.0.0.1:8000`. Pour tester sur téléphone via le Wi-Fi local, mettre l’adresse IP du PC dans `APP_URL` et autoriser le port 8000 dans le pare-feu Windows. Les QR codes utilisent cette URL.

## Compte initial

- E-mail : `admin@restowen.local`
- Mot de passe : `Restowen2026!`

Ce compte sert à la première connexion locale. Le modifier avant une démonstration publique. Les comptes supplémentaires sont créés dans **Administration → Comptes de l’équipe**. Les rôles et accès sont gérés par Spatie Permission (`admin`, `serveur`, `cuisinier`).

## Parcours déjà câblés

- Menu et catalogue alimentés par la base, panier en session, commande QR avec commentaires, code privé de suivi et annulation permise par le cycle de statut.
- Tableau salle pour valider/refuser/transmettre/servir, écran cuisine pour démarrer et terminer la préparation, actualisation de suivi côté client.
- Paiements en plusieurs moyens, numéro de ticket séquentiel à l’encaissement complet.
- Administration du menu, disponibilité des plats, employés, tables et QR imprimables, ingrédients et mouvements de stock.
- Migrations et données de démonstration; historique des statuts, mouvements et journal d’audit.

Les photos importées par l’administration sont stockées sur le disque Laravel `public`. La configuration locale conserve les sessions en fichier et les e-mails de réinitialisation doivent être configurés via Mailpit dans `.env`.

## Commandes regroupées par table

Une personne peut envoyer un seul panier pour tout le groupe. Sinon, chaque convive scanne le QR de la table et envoie son propre panier. Tant que le serveur n’a pas transmis le lot, toutes les commandes envoyées par ce QR rejoignent le même groupe. Le serveur traite chaque demande puis clique sur **Transmettre le groupe**. Une demande encore en attente bloque la transmission.

La cuisine voit alors une carte par groupe et par table. **Commencer tout le groupe** démarre toutes ses commandes et débite les stocks dans une transaction unique. Si le stock manque pour une seule commande, rien ne démarre. **Tout le groupe est prêt** passe toutes les commandes du lot à l’état prêt ensemble. Chaque commande conserve son code de suivi et peut ensuite être servie et réglée séparément.

Après avoir copié cette version sur une installation Restowen existante, lancer `php artisan migrate` à la racine du projet pour créer `groupes_commandes` et relier les commandes en cours. Cette migration conserve les commandes existantes et rattache les commandes encore reçues ou en préparation à un groupe par table. Ne pas utiliser `migrate:fresh` sur une base contenant des données.

## Stack

- Laravel 13, PHP 8.3+, Blade, MySQL 8 / MariaDB.
- Laravel Breeze pour l’authentification du personnel et la récupération du mot de passe.
- Spatie Laravel Permission pour les rôles et les autorisations de routes.
- Bootstrap et les assets du template Babuka pour la présentation responsive.
