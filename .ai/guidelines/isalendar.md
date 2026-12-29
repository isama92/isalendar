## Application Domain
**Isalendar** is a calendar application that allows users to synchronize and manage events from multiple external calendar providers (like Google Calendar and Microsoft Outlook) in a unified interface.

### Core Entities

#### Users
Authenticated users who can connect to calendar providers and manage their events. Users have standard authentication fields (name, email, password) and support roles and permissions through Laravel's permission system.

#### Providers
External calendar services (e.g., Google Calendar, Microsoft Outlook) that users can connect to. Each provider has:
- `name` - Provider name (e.g., "Google", "Microsoft")
- `image_path` - Logo/icon for the provider
- `enabled` - Whether the provider is currently available for connections
- `access_object` - The class/service used to interact with the provider's API
- `auth_route` - The route used to initiate OAuth authentication

#### Connectors
The authentication bridge between a user and a provider. Each connector represents one user's OAuth connection to a specific provider and contains:
- `user_id` - The user who owns this connection
- `provider_id` - The provider being connected to
- `external_id` - The user's ID on the external provider
- `access_details` - Encrypted OAuth tokens and credentials (JSON)
- `enabled` - Whether this connector is active
- Soft deletes supported
- Connectors cannot be soft deleted

**Relationship**: A connector belongs to both a user and a provider. One user can have multiple connectors (one per provider), and one provider can have many connectors (one per user).

#### Calendars
Individual calendars synced from external providers. A calendar can be shared across multiple connectors (many-to-many relationship via `calendar_connector` pivot table). Properties include:
- `external_id` - Unique identifier from the external provider
- `name` - Calendar display name
- `description` - Calendar description (nullable)
- `enabled` - Whether the calendar is actively syncing
- Soft deletes supported
- Indexed on `name` for search performance
- Calendars cannot be force deleted

**Relationship**: Calendars have a many-to-many relationship with connectors, allowing shared calendars across multiple users.

#### Events
Calendar events belonging to a specific calendar. Properties include:
- `calendar_id` - Parent calendar
- `external_id` - Unique identifier from the external provider
- `title` - Event title (indexed for search)
- `starts_at` - Start date/time
- `ends_at` - End date/time
- `all_day` - Boolean flag for all-day events
- `description` - Event description (nullable)
- Soft deletes supported
- Events cannot be force deleted

**Relationship**: Events belong to a calendar.

### Domain Flow
1. User authenticates with the application
2. User selects a provider and initiates OAuth connection
3. A connector is created with encrypted access tokens
4. User selects which calendars to sync from that provider
5. Calendars and their events are synchronized and stored locally
6. Users can view and manage events across all connected calendars

### Additional Features
- **Soft Deletes**: Users, connectors, calendars, and events support soft deletion for data recovery
- **Permissions System**: Role-based access control using Laravel's permission package
- **Bilingual Support**: Full internationalization in English and Italian
- **Background Jobs**: Uses Laravel Horizon for queue management and calendar synchronization

## Local Development (Flock)
- This application runs locally on Flock at https://isalendar.test. Laravel Sail is NOT used locally; do not run `./vendor/bin/sail`.
- MariaDB (port 3306), Valkey (port 6379, used as Redis) and the mail catcher (SMTP on port 2525) are Flock services configured in `.env`.
- Keep `DB_CONNECTION=mysql`, even though the local server is MariaDB. Laravel picks the schema dump by connection name and only `database/schema/mysql-schema.sql` exists, so migrating a new database fails with `mariadb`.
- To rebuild the local database, run `php artisan migrate:fresh --seed --seeder=DeployerSeeder`. This deletes all local data. Without the seeder there are no roles, and creating the first user on `/setup` fails.
- Loading the schema dump needs the `mysql` command. Flock ships it in `~/.local/share/flock/services/mariadb/<version>/bin`, which is not on PATH by default.
- Calendar syncs are queued jobs, so nothing is imported unless `php artisan horizon` is running. Flock does not start it. The scheduled sync only runs in production, so use `php artisan app:synchronize:google` locally.
- The test suite uses a separate database called `testing`, which must exist.
- CI and production run MySQL 8.0, so avoid MariaDB-only SQL and treat CI as the final check.
- If the tests run out of memory, use `php -d memory_limit=-1 vendor/bin/pest`.
- **NPM Development Server**: Vite (`npm run dev`) is expected to be running. DO NOT run `npm run build` as changes are automatically hot-reloaded by Vite.

## Code Formatting
- To format/lint PHP files, use: `composer lint`
- This will run Laravel Pint to ensure code matches the project's style.
- You must run `composer lint` before finalizing changes.


## Replies
- Be concise in your explanations - focus on what's important rather than explaining obvious details.

## Translations
- Translation files are organized by domain in the `lang/{locale}/` directory (e.g., `lang/en/`, `lang/it/`).
- Use the `__()` helper function in JSX/JavaScript files to access translations: `__('file.key')`.
- Translation file organization:
  - `common.php` - Common UI elements used across the application (cancel, save, delete, edit, view, create, update, back, actions, yes, no, pagination, etc.)
  - Domain-specific files (e.g., `events.php`, `profile.php`, `auth.php`, `dashboard.php`) - Translations specific to that domain/feature.
- When adding new translations:
  - Always add the translation to both English (`lang/en/`) and Italian (`lang/it/`) files.
  - Place translations in the most appropriate file - prefer domain-specific files over `common.php` when the translation is specific to a feature.
  - Keep translation keys descriptive and follow existing naming conventions in the file.
