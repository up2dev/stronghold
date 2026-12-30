# Notifications

[English](NOTIFICATIONS.md) | Français

Une notification est enregistrée en base, affichée dans la cloche du front, et envoyée aux appareils où
l'utilisateur l'a accepté (Web Push), même application fermée. C'est gratuit et sans compte : le message, chiffré,
passe par le service du navigateur (Google, Apple, Mozilla ou Microsoft).

Notification fournie : `TwoFactorReset`, envoyée à un utilisateur quand un administrateur retire sa double
authentification.

## Ajouter une notification

1. Copier `app/Notifications/TwoFactorReset.php`. `databaseType()` donne la clé des textes. Au besoin, ajouter
   `toArray()` pour les valeurs à y insérer :

   ```php
   class RoleChanged extends Notification
   {
       public function __construct(private string $role) {}

       public function databaseType(): string
       {
           return 'role_changed';
       }

       public function toArray(): array
       {
           return ['role' => $this->role];
       }
   }
   ```

2. Ajouter les textes dans `lang/fr/notification.php` et `lang/en/notification.php` :

   ```php
   'role_changed' => [
       'title' => 'Rôle modifié',
       'message' => 'Votre rôle est maintenant : :role.',
   ],
   ```

3. L'envoyer : `$user->notify(new RoleChanged('Éditeur'));`

La cloche traduit les textes à la lecture. Sur un appareil, ils sont dans la langue du front au moment de
l'abonnement.

## Routes

Elles concernent l'utilisateur connecté et ne demandent pas de permission.

| Route | Rôle |
|---|---|
| `GET /api/auth/notification` | Les 50 dernières |
| `PUT /api/auth/notification/read` | Tout marquer comme lu |
| `DELETE /api/auth/notification/{id}` | En supprimer une |
| `DELETE /api/auth/notification` | Tout supprimer |
| `GET /api/auth/notification/push` | Clé publique, `null` si le Web Push n'est pas configuré |
| `POST /api/auth/notification/push` | Abonner l'appareil |

## Clés

`make install` crée `VAPID_PUBLIC_KEY` et `VAPID_PRIVATE_KEY` dans `.env`. Sur une installation existante :

```bash
docker compose exec api php artisan webpush:vapid
```

Chaque projet et chaque environnement a les siennes. **Les changer oblige chaque appareil à se réabonner.** Sans
clés, la cloche fonctionne et le front ne propose pas l'abonnement.

## Tester en local

Il faut un build du front : il n'y a pas de service worker avec `make dev`.

1. Dans le `.env` de l'API, `FRONTEND_URL=http://localhost:4173`, puis `docker compose restart api`.
2. Dans le conteneur du front (`make bash`), `npx vite build --mode development`, puis `make preview` hors du
   conteneur.
3. Sur http://localhost:4173, cloche, puis « Recevoir sur cet appareil ».
4. Dans `make sh`, avec l'id de l'utilisateur connecté :

   ```bash
   php artisan tinker --execute='App\Data\Models\Auth\User::find(1)->notify(new App\Notifications\TwoFactorReset);'
   ```

Remettre ensuite `FRONTEND_URL=http://localhost:5173`.

## Production

1. Créer les clés une seule fois, avec `php artisan webpush:vapid --show`, et les fournir à l'API avec ses autres
   variables.
2. Servir l'API et le front en HTTPS. `APP_URL` et `FRONTEND_URL` sont leurs adresses publiques.
3. Autoriser le serveur à sortir sur Internet, vers les services des navigateurs.

| Appareil | Notifications | Pastille sur l'icône |
|---|---|---|
| Windows, macOS | Chrome, Edge, Firefox, Safari (macOS) | Application installée depuis Chrome ou Edge |
| Android | Oui | Un point, géré par le système |
| iPhone, iPad (16.4 ou plus) | Application ajoutée à l'écran d'accueil | Nombre de non lues |

## Rien n'arrive

- **Pas de bouton « Recevoir sur cet appareil ».** Clés absentes, front sans HTTPS ou lancé avec `make dev`,
  application non ajoutée à l'écran d'accueil sur iPhone, ou choix déjà fait : il se modifie dans les réglages du
  site du navigateur.
- **Appareil non abonné.** `User::find(1)->pushSubscriptions()->count()` doit valoir au moins 1. La déconnexion
  désabonne l'appareil.
- **Notification dans la cloche seulement.** Vérifier que le système autorise les notifications du navigateur et que
  « Ne pas déranger » est désactivé.
- **Avertissement `GMP or BCMath`.** L'envoi a échoué : l'extension `bcmath` manque. Reconstruire l'image avec
  `make up`.
