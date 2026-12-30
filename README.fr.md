<p align="center">
  <picture>
    <source media="(prefers-color-scheme: dark)" srcset="docs/assets/logo-wordmark-dark.svg">
    <img src="docs/assets/logo-wordmark.svg" alt="Stronghold" width="320">
  </picture>
</p>

# Stronghold

[English](README.md) | Français

Starter d'API Laravel prêt à l'emploi, basé sur [Rivet](https://github.com/up2dev/rivet) : connexion avec double
authentification, utilisateurs, rôles et permissions, fichiers, emails.

PHP 8.4 ou plus (image Docker en 8.6), Laravel 13, PostgreSQL.

## Installation

```bash
make install
make admin email=moi@exemple.fr
```

`make help` affiche toutes les commandes.

| Service | Adresse |
|---|---|
| API | http://localhost:8000/api |
| État de l'API et de la base | http://localhost:8000/health |
| Emails de développement (Mailpit) | http://localhost:8025 |
| Documentation des routes, toujours à jour | http://localhost:8000/docs/api |

La documentation permet d'essayer les routes. Elle retient les jetons reçus : après la connexion, il
suffit de saisir le code du second facteur, les autres routes utilisent ensuite le `token` toutes seules.

## Ce que contient Stronghold

| Routes | Rôle |
|---|---|
| `/api/auth` | Connexion, profil, mot de passe oublié, double authentification (fournies par Rivet) |
| `/api/auth/notification` | Notifications de l'utilisateur connecté : liste, lecture (`PUT read`), suppression |
| `/api/user` | Utilisateurs. `PUT {id}/pwd/renew` envoie un lien de mot de passe, `DELETE {id}/2fa` retire la double authentification |
| `/api/role`, `/api/permission` | Rôles et permissions |
| `/api/route` | Routes de l'API et leur permission |
| `/api/storage/media`, `/api/storage/file` | Types de fichiers acceptés, et fichiers |

Les filtres, le tri, les relations et le détail de chaque route sont dans la
[référence de Rivet](https://github.com/up2dev/rivet/blob/main/docs/USAGE.fr.md).

Par rapport à Rivet seul :

- l'email sert d'identifiant, et l'utilisateur a un nom, un prénom et une date de dernière connexion
  (`logged_at`, vide après une déconnexion) ;
- les messages et les emails suivent l'en-tête `Accept-Language`, en français ou en anglais ;
- la double authentification est obligatoire (`TWO_FACTOR_FORCE_ENROLLMENT`) ;
- les fichiers sont sur un disque privé.

## Ajouter une ressource

Créer la table, puis générer les classes :

```bash
make migrate
make crud table=articles
```

La commande affiche les routes à copier dans le groupe `rivet.auth:sanctum` de `routes/api.php`. Puis :

```bash
make seed
```

`make seed` crée les permissions des nouvelles routes et les donne au rôle `ADMIN`. **Sans permission,
une route est ouverte à tout utilisateur connecté** : relancer cette commande après chaque ajout de
route, en production aussi. `AccessTest` vérifie qu'aucune route n'est publique par oubli.

## Notifications

`$user->notify(new TwoFactorReset);` affiche une notification dans la cloche du front et sur les appareils de
l'utilisateur, même application fermée. En ajouter une, tester et mettre en production :
[docs/NOTIFICATIONS.fr.md](docs/NOTIFICATIONS.fr.md).

## Règles à respecter avec Rivet

- **Nommage.** `ArticleController`, `ArticleRepository`, `ArticleValidator` et `Article` se trouvent par
  leur nom, dans le même sous-dossier.
- **Relations.** Une relation doit déclarer son type de retour (`: BelongsTo`), sinon `?with=` la refuse.
- **Écriture.** Seules les colonnes de `$fillable` sont enregistrées.
- **Propriétaire.** Avec une colonne `user_id`, chacun ne voit et ne modifie que ses lignes. Pour une
  gestion par un administrateur, voir `$AUTH_UNLIMITED` dans la référence.
- **Table `users`.** Elle est créée par Rivet : la modifier par une migration, comme
  `add_names_to_users_table`.
- **Permissions sans route.** Les pages du front (`DUMMY_*`) sont déclarées dans
  `config/permissions.php`.

## Configuration

`.env.example` contient les réglages utiles, `config/` seulement ce qui diffère de Laravel et de Rivet.
Pour modifier un autre fichier : `php artisan config:publish`.

**Logo et couleur.** Pour ceux de votre application, remplacer `public/images/logo.png` (PNG carré) et
modifier `MAIL_BRAND_COLOR`. Ils servent aux emails, à la documentation des routes et aux applications
TOTP qui affichent les logos.

**Journal des modifications.** Il enregistre dans MongoDB les créations, modifications et suppressions.
Dans `.env` :

```
IS_LOGGED=true
JOURNAL=1
COMPOSE_PROFILES=journal
```

Puis `make up`, et `composer require mongodb/laravel-mongodb` dans `make sh`.

## Tests

```bash
make test    # base SQLite en mémoire
make lint    # style du code
make audit   # CVE connues des dépendances
```

La CI lance ces contrôles à chaque push, sur SQLite et PostgreSQL, et chaque lundi pour les nouvelles
CVE.

## Production

```bash
docker build --target prod -t stronghold .
```

L'image sert l'API avec Apache sur le port 80, derrière un reverse proxy HTTPS. Lui fournir les variables
de `.env.example`, avec au minimum :

| Variable | Valeur |
|---|---|
| `APP_ENV`, `APP_DEBUG` | `production`, `false` |
| `APP_KEY` | `php artisan key:generate --show`. À conserver : la changer oblige à refaire les inscriptions TOTP |
| `APP_URL`, `FRONTEND_URL` | Adresses de l'API et du front |
| `DB_*`, `MAIL_*` | Base de données et serveur d'email |
| `VAPID_*` | `php artisan webpush:vapid --show`. Vide : pas de notification sur les appareils |

Garder `storage/app` sur un volume. À chaque mise à jour, lancer `php artisan migrate --seed --force`. Les
tâches planifiées ont besoin d'un second conteneur, avec la commande `php artisan schedule:work`.

## Licence

MIT
