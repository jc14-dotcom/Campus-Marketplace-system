# Campus Cart

Campus Cart is a campus-focused second-hand marketplace built for students to discover listings, contact sellers, and arrange transactions locally. The application supports the marketplace workflow through listing and seller discovery, saved products, following, reviews, and in-app messaging. Payments and meetups are intentionally handled outside the platform.

## Features

- Product listings with images, categories, prices, conditions, availability, search, and filtering
- Seller directory and seller profiles with listing filters and follow/unfollow actions
- Saved items and personal listing management
- Buyer–seller conversations with unread counts, realtime updates, replies, reactions, forwarding, reporting, blocking, and attachments
- Seller reviews submitted from a conversation
- Registration, login, password reset, email verification, profile management, and notifications
- Role and permission support through Spatie Laravel Permission
- PWA assets, service-worker registration in production, and switchable brand themes

## Stack

| Layer | Technology |
| --- | --- |
| Backend | PHP 8.2+, Laravel 12 |
| Frontend | Vue 3, Inertia.js 2, Vite 7 |
| Styling | Tailwind CSS, Flowbite |
| Database | SQLite by default; MySQL supported |
| Authentication | Laravel Breeze, Sanctum |
| Authorization | Laravel policies and Spatie Laravel Permission |
| Realtime | Laravel Reverb, Laravel Echo, Pusher JS |
| Testing | PHPUnit 11 through Laravel's test runner |

## Architecture

The application is a server-driven SPA. Laravel controllers return Inertia responses, and Vue page components render the client interface without a separate API application.

```text
Browser
  └─ Vue pages and components
       └─ Inertia router / Axios
            └─ Laravel routes and controllers
                 ├─ Form Requests       validation
                 ├─ Policies             authorization
                 ├─ Services             domain logic
                 ├─ Eloquent Models      persistence
                 └─ Events + Reverb      realtime chat updates
```

Important application areas are organized as follows:

- `app/Http/Controllers` — request orchestration and Inertia responses
- `app/Services` — reusable seller and follow domain operations
- `app/Policies` — product, seller, and conversation authorization
- `app/Models` — marketplace, messaging, follow, review, and user entities
- `resources/js/Pages` — Inertia page components
- `resources/js/Components` — shared UI, layout, marketplace, and chat components
- `database/migrations` — schema history and indexes
- `database/seeders` — development and preview datasets
- `routes/web.php` — authenticated marketplace, seller, chat, profile, and notification routes
- `routes/channels.php` — private and presence channel authorization

## Requirements

- PHP 8.2 or newer with Composer
- Node.js and npm
- SQLite with the PHP SQLite extension, or MySQL 8+
- A browser with WebSocket support for realtime chat

## Local setup

1. Install PHP dependencies:

   ```powershell
   composer install
   ```

2. Create the environment file and application key:

   ```powershell
   Copy-Item .env.example .env
   php artisan key:generate
   ```

3. Configure the database in `.env`.

   The example configuration uses SQLite:

   ```dotenv
   DB_CONNECTION=sqlite
   ```

   Create `database/database.sqlite` if it does not already exist. For MySQL, set `DB_CONNECTION=mysql` and provide `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, and `DB_PASSWORD`.

4. Install frontend dependencies and build assets:

   ```powershell
   npm install
   npm run build
   ```

5. Create the schema and seed the basic development data:

   ```powershell
   php artisan migrate --seed
   ```

6. Link public storage when working with uploaded product or chat media:

   ```powershell
   php artisan storage:link
   ```

## Development

For the normal development workflow, start Laravel and Vite in separate terminals:

```powershell
# Terminal 1
php artisan serve

# Terminal 2
npm run dev
```

The application is served at `http://127.0.0.1:8000` by default. The frontend uses the Vite development server for hot module replacement.

The Composer development script starts the application server, queue listener, log viewer, and Vite together:

```powershell
composer run dev
```

Queued database work is configured through `QUEUE_CONNECTION=database`. If you do not use `composer run dev`, run a queue worker when testing queued behavior:

```powershell
php artisan queue:listen --tries=1 --timeout=0
```

### Realtime chat

The local environment is configured for Laravel Reverb on `127.0.0.1:8080`. Start the WebSocket server in another terminal:

```powershell
php artisan reverb:start
```

The corresponding `REVERB_*` and `VITE_REVERB_*` values live in `.env`. Update the host, port, scheme, and allowed origins when running the application across different hosts or behind HTTPS.

## Preview dataset

The repository includes a repeatable dataset for local screenshots and demonstrations. Use a separate database so it cannot overwrite normal development data.

```powershell
# Configure DB_* for the preview database first
php artisan migrate:fresh --force
php artisan preview:seed
```

The preview seeder creates the account documented in [`docs/operations/PREVIEW_DATA_RUNBOOK.md`](docs/operations/PREVIEW_DATA_RUNBOOK.md). Remove the preview records and copied media with:

```powershell
php artisan preview:purge
```

## Testing and quality checks

Run the automated test suite with:

```powershell
php artisan test
```

Or use the Composer wrapper, which clears configuration before testing:

```powershell
composer test
```

Run the production frontend build with:

```powershell
npm run build
```

Feature tests are in `tests/Feature`, including authentication, profile, seller, and follow flows. Unit tests are in `tests/Unit`. Tests use Laravel's database refresh support, so configure a disposable test database before running them.

## Useful commands

```powershell
php artisan optimize:clear       # Clear config, route, view, and application caches
php artisan migrate              # Apply pending migrations
php artisan migrate:status       # Inspect migration state
php artisan route:list            # Inspect registered routes and middleware
php artisan storage:link          # Expose the public storage directory
```

If the application appears to use the wrong database, clear cached configuration and inspect the active `DB_*` environment variables in the same terminal session:

```powershell
php artisan optimize:clear
php artisan migrate:status
```

## Database domains

The schema includes users and permissions, categories, products and product images, wishlists, follows, reviews, conversations, messages, attachments, reactions, blocks, notifications, sessions, cache, and queue tables. Conversation access is participant-based: private chat channels only authorize the buyer or seller associated with the conversation.

Migrations are historical and should be applied with `php artisan migrate` rather than manually creating tables. In particular, the `user_follows` table is required by the seller directory and follow actions.

## Security and deployment notes

- Do not use the preview credentials or local secrets outside a disposable local environment.
- Set `APP_ENV=production`, `APP_DEBUG=false`, a production `APP_URL`, secure mail settings, and HTTPS-aware Reverb settings before deployment.
- Use a private, access-controlled storage strategy for sensitive uploads in production.
- Configure a real queue worker and a durable cache/session/queue backend for multi-process deployments.
- Review [`docs/security/SECURITY_AUDIT.md`](docs/security/SECURITY_AUDIT.md) before exposing the application publicly.

## Additional documentation

- [`docs/architecture/systemArchitecture.md`](docs/architecture/systemArchitecture.md) — current architecture and domain summary
- [`docs/operations/PREVIEW_DATA_RUNBOOK.md`](docs/operations/PREVIEW_DATA_RUNBOOK.md) — preview database and screenshot workflow
- [`docs/security/SECURITY_AUDIT.md`](docs/security/SECURITY_AUDIT.md) — security findings and remediation priorities
- [`docs/planning/SPA_IMPLEMENTATION_PLAN.md`](docs/planning/SPA_IMPLEMENTATION_PLAN.md) — frontend implementation notes

## Contributing

Keep changes covered by feature or unit tests where practical. When changing routes, database behavior, or frontend contracts, update the related architecture and operational documentation alongside the code.

## License

This project is currently distributed under the MIT license declared in `composer.json`.
