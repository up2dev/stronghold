# Notifications

English | [Français](NOTIFICATIONS.fr.md)

A notification is saved in the database, shown in the bell of the front, and sent to the devices where the user
accepted it (Web Push), even with the application closed. It is free and needs no account: the encrypted message goes
through the service of the browser (Google, Apple, Mozilla or Microsoft).

Notification provided: `TwoFactorReset`, sent to a user when an administrator removes their two-factor
authentication.

## Adding a notification

1. Copy `app/Notifications/TwoFactorReset.php`. `databaseType()` gives the key of the texts. If needed, add
   `toArray()` for the values to insert in them:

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

2. Add the texts in `lang/fr/notification.php` and `lang/en/notification.php`:

   ```php
   'role_changed' => [
       'title' => 'Role changed',
       'message' => 'Your role is now: :role.',
   ],
   ```

3. Send it: `$user->notify(new RoleChanged('Editor'));`

The bell translates the texts when they are read. On a device, they are in the language of the front at the time of
the subscription.

## Routes

They concern the logged-in user and need no permission.

| Route | Purpose |
|---|---|
| `GET /api/auth/notification` | The latest 50 |
| `PUT /api/auth/notification/read` | Mark all as read |
| `DELETE /api/auth/notification/{id}` | Delete one |
| `DELETE /api/auth/notification` | Delete all |
| `GET /api/auth/notification/push` | Public key, `null` when Web Push is not configured |
| `POST /api/auth/notification/push` | Subscribe the device |

## Keys

`make install` creates `VAPID_PUBLIC_KEY` and `VAPID_PRIVATE_KEY` in `.env`. On an existing installation:

```bash
docker compose exec api php artisan webpush:vapid
```

Each project and each environment has its own. **Changing them forces every device to subscribe again.** Without keys,
the bell works and the front does not offer the subscription.

## Testing locally

A build of the front is needed: there is no service worker with `make dev`.

1. In the `.env` of the API, `FRONTEND_URL=http://localhost:4173`, then `docker compose restart api`.
2. In the container of the front (`make bash`), `npx vite build --mode development`, then `make preview` outside the
   container.
3. On http://localhost:4173, bell, then "Receive on this device".
4. In `make sh`, with the id of the logged-in user:

   ```bash
   php artisan tinker --execute='App\Data\Models\Auth\User::find(1)->notify(new App\Notifications\TwoFactorReset);'
   ```

Then set `FRONTEND_URL=http://localhost:5173` back.

## Production

1. Create the keys once, with `php artisan webpush:vapid --show`, and give them to the API with its other variables.
2. Serve the API and the front over HTTPS. `APP_URL` and `FRONTEND_URL` are their public addresses.
3. Let the server reach the Internet, for the services of the browsers.

| Device | Notifications | Badge on the icon |
|---|---|---|
| Windows, macOS | Chrome, Edge, Firefox, Safari (macOS) | Application installed from Chrome or Edge |
| Android | Yes | A dot, managed by the system |
| iPhone, iPad (16.4 or later) | Application added to the home screen | Number of unread notifications |

## Nothing arrives

- **No "Receive on this device" button.** Missing keys, front without HTTPS or started with `make dev`, application
  not added to the home screen on iPhone, or choice already made: it can be changed in the site settings of the
  browser.
- **Device not subscribed.** `User::find(1)->pushSubscriptions()->count()` must be at least 1. Logging out
  unsubscribes the device.
- **Notification in the bell only.** Check that the system allows the notifications of the browser and that "Do not
  disturb" is off.
- **`GMP or BCMath` warning.** The sending failed: the `bcmath` extension is missing. Rebuild the image with
  `make up`.
