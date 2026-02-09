# Monica - LLM Implementation Guide

**Version:** 1.0  
**Last Updated:** 2026-02-07  
**Project Status:** Active Development (Beta - v5.x branch)

---

## Table of Contents

1. [Project Overview](#project-overview)
2. [Critical Guidelines & Hard Rules](#critical-guidelines--hard-rules)
3. [Repository Structure](#repository-structure)
4. [Architecture Overview](#architecture-overview)
5. [Technology Stack](#technology-stack)
6. [Development Workflow](#development-workflow)
7. [Common Commands](#common-commands)
8. [Domain-Driven Design](#domain-driven-design)
9. [Service Layer Pattern](#service-layer-pattern)
10. [Permission System](#permission-system)
11. [Testing Requirements](#testing-requirements)
12. [Project Management Structure](#project-management-structure)

---

## Project Overview

Monica is an **open-source Personal Relationship Management (PRM) system** - essentially a CRM for your personal life. It helps users document and manage relationships with family and friends, track interactions, set reminders, and maintain detailed information about the people they care about.

**Core Principles:**

- Privacy-first (not a social network)
- Self-hosted option available
- No AI/ChatGPT integration by design
- No tracking or ads
- AGPL-3.0 licensed
- Open source with transparency

**Key Features:**

- Multi-vault system with granular permissions
- Contact relationship mapping and family trees
- Life tracking (journal, goals, mood, events)
- Automatic birthday and custom reminders
- CardDAV/CalDAV sync support
- Modular contact page system
- Full-text search (Meilisearch/Typesense/Algolia)
- 27 language translations
- WebAuthn/Passkeys support

**External Documentation:**

- [Official Documentation](https://docs.monicahq.com)
- [Contribution Guide](https://docs.monicahq.com/developers/contribution-guide)
- [Local Development Setup](https://docs.monicahq.com/developers/setup-local-development)

---

## Critical Guidelines & Hard Rules

### 1. Laravel Conventions First

**ALWAYS DO:**

- Follow Laravel best practices and conventions
- Use Eloquent ORM for all database operations
- Use Laravel's validation system
- Follow PSR-12 coding standards
- Use PHP type hints everywhere
- Use dependency injection

**NEVER DO:**

- Raw SQL queries (use Eloquent or Query Builder)
- Direct superglobal access ($\_GET, $\_POST, $\_SESSION)
- Global functions (except helpers)
- Static methods on models (except scopes)
- Magic numbers (use class constants)

### 2. Domain-Driven Design (DDD)

**MANDATORY STRUCTURE:**

All business logic MUST follow the DDD pattern:

```
app/Domains/[DomainName]/[Subdomain]/
├── Services/           # Business logic
│   ├── CreateXXX.php
│   ├── UpdateXXX.php
│   └── DestroyXXX.php
├── Web/
│   ├── Controllers/    # HTTP endpoints
│   └── ViewHelpers/    # Data preparation for views
└── Dav/                # CardDAV/CalDAV (if applicable)
```

**Service Class Rules:**

- MUST extend `BaseService`
- MUST define `rules()` for validation
- MUST define `permissions()` for authorization
- MUST implement `execute()` method
- Use naming: `CreateXXX`, `UpdateXXX`, `DestroyXXX`, `ToggleXXX`
- Return the created/updated model or true/false
- Throw exceptions for errors (framework handles them)

**Example Service:**

```php
class CreateContact extends BaseService
{
    public function rules(): array
    {
        return [
            'account_id' => 'required|uuid|exists:accounts,id',
            'vault_id' => 'required|uuid|exists:vaults,id',
            'first_name' => 'required|string|max:255',
        ];
    }

    public function permissions(): array
    {
        return [
            'author_must_belong_to_account',
            'vault_must_belong_to_account',
            'author_must_be_vault_editor',
        ];
    }

    public function execute(array $data): Contact
    {
        $this->validateRules($data);

        return Contact::create([
            'vault_id' => $data['vault_id'],
            'first_name' => $data['first_name'],
        ]);
    }
}
```

### 3. ViewHelper Pattern

**MANDATORY for Inertia Pages:**

All data preparation for views MUST use ViewHelpers:

```php
class ContactShowViewHelper
{
    public static function data(Contact $contact): array
    {
        return [
            'id' => $contact->id,
            'name' => $contact->name,
            'avatar' => $contact->avatar?->url,
            'url' => [
                'show' => route('contact.show', $contact),
                'edit' => route('contact.edit', $contact),
            ],
        ];
    }
}
```

**Why:**

- Separation of concerns (logic vs. presentation)
- Reusable across controllers
- Testable in isolation
- Consistent data shape for frontend

### 4. Permission System

**Hierarchical Permissions:**

- `PERMISSION_VIEW` (200) - Read-only access
- `PERMISSION_EDIT` (300) - Can edit contacts
- `PERMISSION_MANAGE` (100) - Full control

**Available Permission Checks:**

- `author_must_belong_to_account` - User in account
- `author_must_be_account_administrator` - Admin role
- `vault_must_belong_to_account` - Vault exists in account
- `author_must_be_vault_manager` - Full vault control
- `author_must_be_vault_editor` - Edit contacts
- `author_must_be_in_vault` - View-only access
- `contact_must_belong_to_vault` - Contact in vault
- `group_must_belong_to_vault` - Group in vault

**Permission Dependencies:**

The `BaseService` automatically validates dependencies:

- `author_must_be_vault_editor` requires `vault_must_belong_to_account` and `author_must_belong_to_account`

### 5. Type Safety

**PHP 8.3+ Features:**

- Use typed properties: `public string $name;`
- Use return types: `public function execute(): Contact`
- Use union types: `public ?Contact $contact = null;`
- Use readonly properties where appropriate
- Use enums for fixed sets of values

**Eloquent Models:**

- Always define `$fillable` or `$guarded`
- Define `$casts` for proper type conversion
- Use `HasUuids` trait (models use UUIDs, not integers)
- Define relationships with proper return types

### 6. Multi-Tenancy Awareness

**Critical for Security:**

- ALWAYS scope queries by account_id or vault_id
- NEVER trust user input for account/vault access
- Use permission checks in every service
- Use policies for additional authorization

**Data Hierarchy:**

```
Account (1) → (∞) Vault
Vault (∞) ← (∞) User (with permission level)
Vault (1) → (∞) Contact
Contact (∞) → (∞) Contact (relationships)
Contact (1) → (∞) Notes, Tasks, LifeEvents, etc.
```

### 7. Testing Requirements

**MANDATORY:**

- Unit tests for all services
- Feature tests for all controllers
- Test files mirror app structure: `tests/Unit/Domains/...`
- Use factories for test data
- Use in-memory SQLite for speed
- Mock external services (email, storage, API calls)

**Example Test:**

```php
class CreateContactTest extends TestCase
{
    use RefreshDatabase;

    /** @test */
    public function it_creates_a_contact(): void
    {
        $user = User::factory()->create();
        $vault = Vault::factory()->create([
            'account_id' => $user->account_id,
        ]);
        $vault->users()->attach($user, ['permission' => Vault::PERMISSION_EDIT]);

        $data = [
            'account_id' => $user->account_id,
            'vault_id' => $vault->id,
            'author_id' => $user->id,
            'first_name' => 'John',
        ];

        $contact = (new CreateContact())->execute($data);

        $this->assertInstanceOf(Contact::class, $contact);
        $this->assertDatabaseHas('contacts', [
            'id' => $contact->id,
            'first_name' => 'John',
        ]);
    }
}
```

### 8. Code Quality

**Automated Tools:**

- **Laravel Pint** - Code formatter (PSR-12)
- **PHPStan** - Static analysis (level 5)
- **Psalm** - Type checking (level 7)
- **ESLint** - JavaScript linting
- **Prettier** - Code formatting

**Run Before Committing:**

```bash
vendor/bin/pint              # Format PHP
vendor/bin/phpstan           # Static analysis
vendor/bin/psalm             # Type checking
vendor/bin/phpunit           # Run tests
yarn lint                    # Lint JS/Vue
yarn format                  # Format JS/Vue/CSS
```

**Pre-commit Hooks:**

- Husky runs lint-staged automatically
- Formats PHP with Pint
- Lints JS/Vue with ESLint
- Formats CSS/JSON/YAML with Prettier

### 9. Frontend Guidelines

**Inertia.js + Vue 3:**

- Use Inertia for page navigation (no separate API)
- Use Vue 3 Composition API (not Options API)
- Use TypeScript types where possible
- Use Ant Design Vue components
- Use Tailwind CSS for styling
- Use Lucide icons

**Component Structure:**

```vue
<script setup>
import { ref, computed } from 'vue';
import { useForm } from '@inertiajs/vue3';
import { Button, Input } from 'ant-design-vue';

const props = defineProps({
  contact: Object,
  vault: Object,
});

const form = useForm({
  first_name: props.contact.first_name,
});

const submit = () => {
  form.put(route('contact.update', props.contact));
};
</script>

<template>
  <form @submit.prevent="submit">
    <Input v-model:value="form.first_name" />
    <Button html-type="submit">Save</Button>
  </form>
</template>
```

### 10. Privacy & Security

**MANDATORY:**

- NO third-party AI/LLM integrations
- NO tracking or analytics without consent
- NO sending user data to external services
- Use HTTPS in production
- CSRF protection on all forms
- XSS prevention (Vue auto-escapes)
- SQL injection prevention (Eloquent)
- Rate limiting on API endpoints

### 11. Communication Tone

**Professional and Objective:**

- Be factual and evidence-based
- Don't be overly agreeable or sensational
- Question assumptions and validate claims
- Provide honest, constructive feedback
- If uncertain, ask the user

---

## Repository Structure

```
monica/
├── README.md                       # User-facing documentation
├── README-LLM.md                   # This file - LLM guide
├── composer.json                   # PHP dependencies
├── package.json                    # Node dependencies
├── phpunit.xml                     # PHPUnit configuration
├── phpstan.neon                    # PHPStan configuration
├── psalm.xml                       # Psalm configuration
├── docker-compose.yml              # Docker Compose setup
│
├── app/                            # Application code
│   ├── Actions/                    # Fortify/Jetstream actions
│   ├── Console/                    # Artisan commands (31 commands)
│   ├── Domains/                    # DDD domains (CORE)
│   │   ├── Contact/                # 27 subdomains (582+ files)
│   │   ├── Settings/               # 23 subdomains
│   │   └── Vault/                  # 12 subdomains
│   ├── Exceptions/                 # Custom exceptions
│   ├── Helpers/                    # Helper classes
│   ├── Http/                       # Controllers, Middleware, Requests
│   │   ├── Controllers/            # HTTP endpoints
│   │   ├── Middleware/             # 14 middleware
│   │   └── Requests/               # Form requests
│   ├── Interfaces/                 # Service interfaces
│   ├── Listeners/                  # Event listeners
│   ├── Mail/                       # Email templates
│   ├── Models/                     # 69 Eloquent models
│   ├── Notifications/              # Notification classes
│   ├── Policies/                   # Authorization policies
│   ├── Providers/                  # Service providers
│   ├── Services/                   # Base service classes
│   └── Traits/                     # Reusable traits
│
├── bootstrap/                      # Framework bootstrap
├── config/                         # Configuration files
├── database/                       # Migrations, seeders, factories
│   ├── factories/                  # Model factories for testing
│   ├── migrations/                 # Database migrations
│   └── seeders/                    # Database seeders
│
├── lang/                           # 27 language translations
│
├── public/                         # Web root
│   ├── index.php                   # Entry point
│   └── build/                      # Compiled assets (Vite)
│
├── resources/                      # Frontend assets
│   ├── js/                         # Vue.js application
│   │   ├── Pages/                  # 132 Inertia pages
│   │   ├── Components/             # Reusable Vue components
│   │   ├── Layouts/                # Layout components
│   │   ├── Shared/                 # Shared utilities
│   │   ├── app.js                  # Main entry point
│   │   └── ssr.js                  # SSR entry point
│   ├── css/                        # Global styles
│   └── views/                      # Blade templates (minimal)
│
├── routes/                         # Route definitions
│   ├── api.php                     # API routes (minimal)
│   ├── web.php                     # Web routes
│   ├── dav.php                     # CardDAV/CalDAV routes
│   └── console.php                 # Console routes
│
├── scripts/                        # Scripts and Docker
│   ├── docker/                     # Dockerfile and entrypoint
│   └── tests/                      # CI/CD scripts
│
├── storage/                        # Logs, cache, uploads
│   ├── app/                        # Application storage
│   ├── framework/                  # Framework cache/sessions
│   └── logs/                       # Application logs
│
├── tests/                          # 516 test files
│   ├── Unit/                       # Unit tests
│   │   ├── Actions/
│   │   ├── Controllers/
│   │   ├── Domains/                # Domain service tests
│   │   ├── Helpers/
│   │   └── Services/
│   ├── Feature/                    # Integration tests
│   ├── Fixtures/                   # Test fixtures
│   ├── Helpers/                    # Test helpers
│   └── TestCase.php                # Base test case
│
├── .devcontainer/                  # VS Code devcontainer
├── .github/                        # GitHub workflows and templates
├── .husky/                         # Git hooks
└── vendor/                         # Composer dependencies
```

**Key Principles:**

- Domain-Driven Design with three main domains (Contact, Settings, Vault)
- Service layer pattern for all business logic
- ViewHelper pattern for data transformation
- Inertia.js for seamless frontend-backend integration

---

## Architecture Overview

```
┌─────────────────────────────────────────────────────────────┐
│                     Reverse Proxy (Optional)                 │
│              (Nginx/Traefik + TLS Termination)              │
└─────────────────────────────────────────────────────────────┘
                               │
                               ▼
┌─────────────────────────────────────────────────────────────┐
│                      Monica Application                      │
│                                                              │
│  ┌──────────────────────────────────────────────────────┐  │
│  │              Inertia.js Middleware                    │  │
│  │        (Vue SSR + Laravel Blade Integration)         │  │
│  └──────────────────────────────────────────────────────┘  │
│                              │                               │
│                              ▼                               │
│  ┌──────────────┐  ┌──────────────┐  ┌──────────────┐     │
│  │   Contact    │  │   Settings   │  │    Vault     │     │
│  │   Domain     │  │   Domain     │  │   Domain     │     │
│  │  (27 sub)    │  │  (23 sub)    │  │  (12 sub)    │     │
│  └──────────────┘  └──────────────┘  └──────────────┘     │
│         │                  │                  │             │
│         └──────────────────┴──────────────────┘             │
│                            │                                │
│                            ▼                                │
│                   ┌─────────────────┐                       │
│                   │  Service Layer  │                       │
│                   │  (BaseService)  │                       │
│                   └─────────────────┘                       │
│                            │                                │
│                            ▼                                │
│                   ┌─────────────────┐                       │
│                   │  Eloquent ORM   │                       │
│                   │  (69 Models)    │                       │
│                   └─────────────────┘                       │
│                            │                                │
│                            ▼                                │
│         ┌──────────────────┼──────────────────┐            │
│         ▼                  ▼                  ▼            │
│  ┌──────────┐      ┌──────────┐      ┌──────────┐        │
│  │  Queue   │      │  Scout   │      │ CardDAV  │        │
│  │  Jobs    │      │  Search  │      │  Server  │        │
│  └──────────┘      └──────────┘      └──────────┘        │
└─────────────────────────────────────────────────────────────┘
         │                  │                  │
         ▼                  ▼                  ▼
  ┌──────────┐      ┌──────────┐      ┌──────────┐
  │Database  │      │Meilisearch│     │ CalDAV   │
  │SQLite/PG │      │Typesense │     │ Clients  │
  └──────────┘      └──────────┘      └──────────┘
```

**Key Components:**

1. **Inertia.js Layer**: Seamless Vue.js + Laravel integration with SSR
2. **Domain Layer**: Three main domains (Contact, Settings, Vault) with 62 subdomains
3. **Service Layer**: All business logic in service classes (BaseService pattern)
4. **Eloquent ORM**: 69 models with relationships and type safety
5. **Queue System**: Background jobs for search indexing and emails
6. **Scout Search**: Full-text search with Meilisearch/Typesense/Algolia
7. **CardDAV/CalDAV**: vCard sync with native apps (Sabre/DAV)

**Data Flow:**

1. User interaction → Vue component → Inertia request
2. Controller → Service class → Validation + Permissions
3. Service → Eloquent → Database
4. Response → ViewHelper → Controller → Inertia → Vue
5. Background: Queue workers, search indexing, reminders

---

## Technology Stack

### Backend

**Language & Framework:**

- **PHP 8.3+** (requires 8.3 or 8.4)
- **Laravel 12.x** (latest version)
- **Domain-Driven Design** (DDD architecture)

**Authentication & Authorization:**

- Laravel Fortify (password-based auth)
- Laravel Jetstream (teams/multi-user)
- Laravel Sanctum (API tokens)
- Laravel WebAuthn (passwordless/passkeys)
- Laravel Socialite (OAuth providers: Google, GitHub, Facebook, LinkedIn, Microsoft Azure, Keycloak, Kanidm)

**Database:**

- **Supported:** SQLite (default), MySQL/MariaDB, PostgreSQL
- **ORM:** Eloquent with UUIDs as primary keys
- **Migrations:** Standard Laravel migrations

**Search:**

- **Laravel Scout** with multiple drivers:
  - Meilisearch (recommended)
  - Typesense
  - Algolia
  - Database (fallback)
- Full-text search on contacts, notes, and groups

**File Storage:**

- **Uploadcare** (GDPR compliant, configurable)
- Local storage option available

**CardDAV/CalDAV:**

- Sabre/DAV library (`monicahq/laravel-sabre`)
- vCard export/import
- Address book subscriptions
- ETags for efficient sync

### Frontend

**Framework & Build:**

- **Vue.js 3.5** (Composition API)
- **Inertia.js 2.0** (SSR support)
- **Vite 7.1** (build tool)
- **TypeScript** support

**UI & Styling:**

- **Ant Design Vue 4.2** (component library)
- **Tailwind CSS 4.1** (utility-first CSS)
- **Lucide Vue Next** (icons)
- **v-calendar** (date picker)
- **vue-draggable** (drag & drop)
- **uploadcare-vue** (file uploads)

### External Services

- **Geolocation:** LocationIQ (10,000 free requests/day)
- **Maps:** Mapbox (50,000 free requests/month)
- **Monitoring:** Sentry (error tracking)
- **Email:** SMTP (configurable)
- **Notifications:** Telegram bot support

### Development Tools

**Code Quality:**

- PHPStan (level 5 static analysis)
- Psalm (level 7 type checking)
- Laravel Pint (code formatter - PSR-12)
- ESLint + Prettier (JavaScript/Vue)

**Testing:**

- PHPUnit 11 (516 test files)
- Paratest (parallel testing)
- In-memory SQLite for tests

**Debugging:**

- Laravel Telescope (debugging)
- Laravel Debugbar (profiling)
- Clockwork (API debugging)

**Performance:**

- Laravel Pulse (monitoring)
- Laravel Horizon (queue monitoring)

**Documentation:**

- Scribe (API documentation generator)

**Localization:**

- 27 languages supported
- Laravel Localizer for translation management

---

## Development Workflow

### Setup Options

#### Option 1: Laravel Sail (Docker) - Recommended

```bash
# First-time setup
cp .env.example.sail .env
./vendor/bin/sail up -d
./vendor/bin/sail artisan key:generate
./vendor/bin/sail artisan migrate --seed
./vendor/bin/sail artisan setup:application
./vendor/bin/sail yarn install
./vendor/bin/sail yarn build
```

**Included Services:**

- PHP 8.3/8.4
- MariaDB
- Redis
- Memcached
- Meilisearch
- Mailpit (email testing)
- Queue worker
- Cron scheduler

#### Option 2: Dev Container (VS Code)

```bash
# Open in VS Code with Dev Containers extension
code .
# Select "Reopen in Container"
```

#### Option 3: Local Development

**Requirements:**

- PHP 8.3+ with extensions: fileinfo, intl, bcmath, ctype, json, mbstring, openssl, pdo, tokenizer, xml
- Composer 2.x
- Node.js 22+
- Yarn 4.6
- Database (SQLite/MySQL/PostgreSQL)

```bash
cp .env.example .env
composer install
php artisan key:generate
php artisan migrate --seed
php artisan setup:application
yarn install
yarn dev
php artisan serve
```

### Development Commands

**Backend:**

```bash
# Run development server
php artisan serve

# Queue worker (required for search indexing)
php artisan queue:work

# Schedule runner (for reminders)
php artisan schedule:work

# Run migrations
php artisan migrate

# Seed database
php artisan db:seed

# Clear caches
php artisan optimize:clear

# Generate IDE helper files
php artisan ide-helper:generate
php artisan ide-helper:models
```

**Frontend:**

```bash
# Development with HMR
yarn dev

# Production build (with SSR)
yarn build

# Preview production build
yarn preview
```

### Code Quality

```bash
# PHP
vendor/bin/pint              # Format code (PSR-12)
vendor/bin/phpstan           # Static analysis (level 5)
vendor/bin/psalm             # Type checking (level 7)
vendor/bin/phpunit           # Run tests

# JavaScript/Vue
yarn lint                    # ESLint
yarn format                  # Prettier

# Run all tests
yarn test                    # Migrate, seed, phpunit, phpstan, psalm
```

### Testing

```bash
# Run all tests
vendor/bin/phpunit

# Run specific test file
vendor/bin/phpunit tests/Unit/Domains/Contact/ManageContact/Services/CreateContactTest.php

# Run tests in parallel
vendor/bin/paratest

# Run with coverage
vendor/bin/phpunit --coverage-html coverage/
```

### Before Committing

1. **Format code:**

   ```bash
   vendor/bin/pint
   yarn format
   ```

2. **Run static analysis:**

   ```bash
   vendor/bin/phpstan
   vendor/bin/psalm
   ```

3. **Run tests:**

   ```bash
   vendor/bin/phpunit
   ```

4. **Lint frontend:**
   ```bash
   yarn lint
   ```

**Note:** Husky pre-commit hooks run these automatically via lint-staged.

### After Major Changes

1. Run full test suite
2. Check code coverage
3. Update this README-LLM.md if architecture changed
4. Document breaking changes in commit message
5. Update API documentation if endpoints changed

---

## Common Commands

### Artisan Commands

**Setup:**

```bash
php artisan setup:application      # Initial setup wizard
php artisan setup:scout            # Configure search engine
php artisan setup:documentation    # Generate API docs
```

**Database:**

```bash
php artisan migrate                # Run migrations
php artisan migrate:fresh          # Drop all tables and re-run
php artisan migrate:fresh --seed   # With seeding
php artisan db:seed                # Run seeders
```

**Development:**

```bash
php artisan serve                  # Development server (http://localhost:8000)
php artisan queue:work             # Start queue worker
php artisan schedule:work          # Run scheduled tasks
php artisan tinker                 # Interactive shell
```

**Cache:**

```bash
php artisan optimize               # Cache routes, config, views
php artisan optimize:clear         # Clear all caches
php artisan cache:clear            # Clear application cache
php artisan config:clear           # Clear config cache
php artisan route:clear            # Clear route cache
php artisan view:clear             # Clear compiled views
```

**Code Generation:**

```bash
php artisan make:model Contact     # Create model
php artisan make:migration create_contacts_table  # Create migration
php artisan make:factory ContactFactory  # Create factory
php artisan make:test CreateContactTest  # Create test
```

**Custom Commands:**

```bash
php artisan test:reminders         # Test reminder system
php artisan monica:localize        # Extract translations
php artisan wait-for-db            # Wait for database (Docker)
```

### Docker Commands

**Using Sail:**

```bash
./vendor/bin/sail up               # Start containers
./vendor/bin/sail up -d            # Start in background
./vendor/bin/sail down             # Stop containers
./vendor/bin/sail artisan [cmd]    # Run artisan command
./vendor/bin/sail composer [cmd]   # Run composer command
./vendor/bin/sail yarn [cmd]       # Run yarn command
./vendor/bin/sail shell            # Enter container shell
./vendor/bin/sail mysql            # Enter MySQL shell
./vendor/bin/sail logs             # View logs
```

**Using Docker Compose:**

```bash
docker-compose up -d               # Start containers
docker-compose down                # Stop containers
docker-compose exec app bash       # Enter app container
docker-compose logs -f app         # Follow logs
```

**Build Custom Image:**

```bash
yarn docker:build                  # Build Docker image
yarn docker:run                    # Run Docker container
```

### Search Commands

**Meilisearch:**

```bash
php artisan scout:import "App\Models\Contact"  # Import all contacts
php artisan scout:flush "App\Models\Contact"   # Remove all contacts
```

---

## Domain-Driven Design

Monica follows **Domain-Driven Design (DDD)** principles with three main domains:

### Contact Domain (27 Subdomains)

Manages all contact-related functionality:

1. **ManageContact** - Core contact CRUD operations
2. **ManageContactName** - Name handling (first, last, middle, nickname, maiden)
3. **ManageAvatar** - Profile pictures
4. **ManageRelationships** - Family/friend relationships
5. **ManageContactInformation** - Email, phone, social media
6. **ManageContactAddresses** - Physical addresses with geocoding
7. **ManageContactImportantDates** - Birthdays, anniversaries, custom dates
8. **ManageReminders** - Reminder system with notifications
9. **ManageNotes** - Note taking with rich text
10. **ManageTasks** - Task tracking per contact
11. **ManageLifeEvents** - Major life events timeline
12. **ManageGoals** - Goal tracking with streak counting
13. **ManageCalls** - Call logging with reasons and duration
14. **ManageLoans** - Loan tracking (lent/borrowed)
15. **ManagePets** - Pet information
16. **ManageDocuments** - Document attachments
17. **ManagePhotos** - Photo galleries
18. **ManageGroups** - Group membership
19. **ManageLabels** - Contact labeling/tagging
20. **ManageJobInformation** - Employment details
21. **ManageReligion** - Religious preferences
22. **ManageMoodTrackingEvents** - Mood tracking
23. **ManageQuickFacts** - Quick facts/trivia
24. **ManagePronouns** - Pronoun preferences
25. **ManageContactFeed** - Activity feed
26. **Dav** - CardDAV/CalDAV export (vCard)
27. **DavClient** - DAV client implementation

**Structure Example:**

```
app/Domains/Contact/ManageContact/
├── Services/
│   ├── CreateContact.php        # Create new contact
│   ├── UpdateContact.php        # Update contact details
│   ├── DestroyContact.php       # Soft delete contact
│   └── ToggleFavoriteContact.php # Favorite/unfavorite
├── Web/
│   ├── Controllers/
│   │   └── ContactController.php
│   └── ViewHelpers/
│       ├── ContactIndexViewHelper.php
│       └── ContactShowViewHelper.php
└── Dav/
    └── ExportVCard.php
```

### Settings Domain (23 Subdomains)

Manages account and system configuration:

1. **CreateAccount** - Account creation
2. **CancelAccount** - Account deletion
3. **ManageUsers** - User management + API
4. **ManageUserPreferences** - User preferences
5. **ManagePersonalization** - UI customization
6. **ManageTemplates** - Contact page templates
7. **ManageModules** - Module system configuration
8. **ManageGenders** - Gender options
9. **ManagePronouns** - Pronoun options
10. **ManageRelationshipTypes** - Relationship definitions
11. **ManageCurrencies** - Currency support
12. **ManageGiftOccasions** - Gift occasions (birthday, Christmas, etc.)
13. **ManageGiftStates** - Gift states (idea, purchased, offered)
14. **ManageGroupTypes** - Group types (family, friends, coworkers)
15. **ManageCallReasons** - Call reason categories
16. **ManageAddressTypes** - Address types (home, work, etc.)
17. **ManageContactInformationTypes** - Contact info types
18. **ManageReligion** - Religion options
19. **ManagePetCategories** - Pet categories
20. **ManagePostTemplates** - Post templates (for journal)
21. **ManageNotificationChannels** - Notification setup (email, Telegram)
22. **ManageStorage** - Storage limits per account
23. **ManageSettings** - General settings

### Vault Domain (12 Subdomains)

Manages vaults (containers for contacts with permissions):

1. **ManageVault** - Vault CRUD and API
2. **ManageVaultSettings** - Vault configuration
3. **ManageCalendar** - Calendar view of dates
4. **ManageJournals** - Personal journal/diary system
5. **ManageFiles** - File management at vault level
6. **ManageTasks** - Vault-level tasks
7. **ManageCompanies** - Company tracking
8. **ManageAddresses** - Vault-level addresses
9. **ManageReports** - Analytics and reports
10. **ManageLifeMetrics** - Life tracking metrics
11. **ManageVaultImportantDateTypes** - Date type customization
12. **Search** - Search functionality

---

## Service Layer Pattern

All business logic MUST be in service classes following this pattern:

### Service Class Structure

```php
<?php

namespace App\Domains\Contact\ManageContact\Services;

use App\Models\Contact;
use App\Services\BaseService;

class CreateContact extends BaseService
{
    /**
     * Validation rules.
     */
    public function rules(): array
    {
        return [
            'account_id' => 'required|uuid|exists:accounts,id',
            'vault_id' => 'required|uuid|exists:vaults,id',
            'author_id' => 'required|uuid|exists:users,id',
            'first_name' => 'required|string|max:255',
            'last_name' => 'nullable|string|max:255',
            'middle_name' => 'nullable|string|max:255',
            'nickname' => 'nullable|string|max:255',
            'maiden_name' => 'nullable|string|max:255',
            'gender_id' => 'nullable|uuid|exists:genders,id',
            'pronoun_id' => 'nullable|uuid|exists:pronouns,id',
        ];
    }

    /**
     * Permission checks.
     */
    public function permissions(): array
    {
        return [
            'author_must_belong_to_account',
            'vault_must_belong_to_account',
            'author_must_be_vault_editor',
        ];
    }

    /**
     * Create a contact.
     */
    public function execute(array $data): Contact
    {
        $this->validateRules($data);

        $contact = Contact::create([
            'vault_id' => $data['vault_id'],
            'first_name' => $data['first_name'],
            'last_name' => $this->valueOrNull($data, 'last_name'),
            'middle_name' => $this->valueOrNull($data, 'middle_name'),
            'nickname' => $this->valueOrNull($data, 'nickname'),
            'maiden_name' => $this->valueOrNull($data, 'maiden_name'),
            'gender_id' => $this->valueOrNull($data, 'gender_id'),
            'pronoun_id' => $this->valueOrNull($data, 'pronoun_id'),
        ]);

        $contact->searchable();

        return $contact;
    }
}
```

### BaseService Methods

**Validation:**

- `validateRules(array $data): bool` - Validates input and permissions
- `rules(): array` - Define validation rules
- `permissions(): array` - Define permission checks

**Helper Methods:**

- `valueOrNull($data, $index)` - Returns value or null if empty
- `valueOrFalse($data, $index)` - Returns value or false if empty
- `valueOrTrue($data, $index)` - Returns value or true if empty
- `account(): Account` - Get author's account

**Permission Validation:**

- Automatically validates permission dependencies
- Throws `NotEnoughPermissionException` if unauthorized
- Throws `ModelNotFoundException` if resource not found

### Calling Services

**From Controller:**

```php
public function store(Request $request, Vault $vault)
{
    $data = [
        'account_id' => auth()->user()->account_id,
        'vault_id' => $vault->id,
        'author_id' => auth()->id(),
        'first_name' => $request->input('first_name'),
        'last_name' => $request->input('last_name'),
    ];

    $contact = (new CreateContact())->execute($data);

    return redirect()->route('contact.show', $contact);
}
```

**From Test:**

```php
public function test_it_creates_contact(): void
{
    $user = User::factory()->create();
    $vault = Vault::factory()->create(['account_id' => $user->account_id]);
    $vault->users()->attach($user, ['permission' => Vault::PERMISSION_EDIT]);

    $data = [
        'account_id' => $user->account_id,
        'vault_id' => $vault->id,
        'author_id' => $user->id,
        'first_name' => 'John',
    ];

    $contact = (new CreateContact())->execute($data);

    $this->assertInstanceOf(Contact::class, $contact);
    $this->assertDatabaseHas('contacts', ['id' => $contact->id]);
}
```

---

## Permission System

Monica uses a hierarchical permission system with three levels:

### Permission Levels

```php
// In Vault model
const PERMISSION_MANAGE = 100;  // Full control (create, edit, delete vaults/contacts)
const PERMISSION_EDIT = 300;    // Edit contacts (cannot manage vault settings)
const PERMISSION_VIEW = 200;    // Read-only access
```

**Permission Hierarchy:**

```
MANAGE (100) > VIEW (200) > EDIT (300)
```

Note: Lower numbers = higher permissions (due to SQL `<=` comparison).

### Available Permission Checks

**Account-Level:**

- `author_must_belong_to_account` - User exists in the account
- `author_must_be_account_administrator` - User has admin role

**Vault-Level:**

- `vault_must_belong_to_account` - Vault exists in the account
- `author_must_be_vault_manager` - User has MANAGE permission
- `author_must_be_vault_editor` - User has EDIT permission or higher
- `author_must_be_in_vault` - User has VIEW permission or higher

**Resource-Level:**

- `contact_must_belong_to_vault` - Contact exists in the vault
- `group_must_belong_to_vault` - Group exists in the vault

### Permission Dependencies

The `BaseService` automatically validates dependencies:

```php
private static array $permissionDependencies = [
    'author_must_be_account_administrator' => [
        'author_must_belong_to_account',
    ],
    'author_must_be_vault_manager' => [
        'vault_must_belong_to_account',
        'author_must_belong_to_account',
    ],
    'author_must_be_vault_editor' => [
        'vault_must_belong_to_account',
        'author_must_belong_to_account',
    ],
    'author_must_be_in_vault' => [
        'vault_must_belong_to_account',
        'author_must_belong_to_account',
    ],
    'contact_must_belong_to_vault' => [
        'vault_must_belong_to_account',
        'author_must_belong_to_account',
    ],
    'group_must_belong_to_vault' => [
        'vault_must_belong_to_account',
        'author_must_belong_to_account',
    ],
];
```

### Permission Examples

**Read-only operation:**

```php
public function permissions(): array
{
    return [
        'author_must_belong_to_account',
        'vault_must_belong_to_account',
        'author_must_be_in_vault',  // VIEW permission
    ];
}
```

**Edit contact:**

```php
public function permissions(): array
{
    return [
        'author_must_belong_to_account',
        'vault_must_belong_to_account',
        'author_must_be_vault_editor',  // EDIT permission
        'contact_must_belong_to_vault',
    ];
}
```

**Manage vault:**

```php
public function permissions(): array
{
    return [
        'author_must_belong_to_account',
        'vault_must_belong_to_account',
        'author_must_be_vault_manager',  // MANAGE permission
    ];
}
```

**Account administration:**

```php
public function permissions(): array
{
    return [
        'author_must_belong_to_account',
        'author_must_be_account_administrator',
    ];
}
```

### Additional Authorization

Use Laravel policies for additional authorization:

```php
// VaultPolicy.php
public function update(User $user, Vault $vault): bool
{
    return $user->account_id === $vault->account_id
        && $user->vaults()
            ->where('vaults.id', $vault->id)
            ->wherePivot('permission', '<=', Vault::PERMISSION_MANAGE)
            ->exists();
}
```

---

## Testing Requirements

### Test Structure

**516 test files organized by domain:**

```
tests/
├── Unit/                          # Unit tests (services, helpers, models)
│   ├── Actions/                   # Fortify/Jetstream action tests
│   ├── Controllers/               # Controller tests
│   ├── Domains/                   # Domain service tests (CORE)
│   │   ├── Contact/               # Contact domain tests
│   │   │   ├── ManageContact/
│   │   │   │   └── Services/
│   │   │   │       ├── CreateContactTest.php
│   │   │   │       ├── UpdateContactTest.php
│   │   │   │       └── DestroyContactTest.php
│   │   │   └── ...
│   │   ├── Settings/              # Settings domain tests
│   │   └── Vault/                 # Vault domain tests
│   ├── Helpers/                   # Helper class tests
│   └── Services/                  # Base service tests
├── Feature/                       # Integration tests (HTTP, database)
├── Fixtures/                      # Test fixtures and sample data
├── Helpers/                       # Test helper methods
└── TestCase.php                   # Base test case
```

### Writing Tests

**Service Test Example:**

```php
<?php

namespace Tests\Unit\Domains\Contact\ManageContact\Services;

use App\Domains\Contact\ManageContact\Services\CreateContact;
use App\Exceptions\NotEnoughPermissionException;
use App\Models\Contact;
use App\Models\User;
use App\Models\Vault;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CreateContactTest extends TestCase
{
    use RefreshDatabase;

    /** @test */
    public function it_creates_a_contact(): void
    {
        $user = User::factory()->create();
        $vault = Vault::factory()->create([
            'account_id' => $user->account_id,
        ]);
        $vault->users()->attach($user, [
            'permission' => Vault::PERMISSION_EDIT,
        ]);

        $data = [
            'account_id' => $user->account_id,
            'vault_id' => $vault->id,
            'author_id' => $user->id,
            'first_name' => 'John',
            'last_name' => 'Doe',
        ];

        $contact = (new CreateContact())->execute($data);

        $this->assertInstanceOf(Contact::class, $contact);
        $this->assertDatabaseHas('contacts', [
            'id' => $contact->id,
            'vault_id' => $vault->id,
            'first_name' => 'John',
            'last_name' => 'Doe',
        ]);
    }

    /** @test */
    public function it_fails_if_user_doesnt_have_permission(): void
    {
        $user = User::factory()->create();
        $vault = Vault::factory()->create([
            'account_id' => $user->account_id,
        ]);
        $vault->users()->attach($user, [
            'permission' => Vault::PERMISSION_VIEW,  // Read-only
        ]);

        $data = [
            'account_id' => $user->account_id,
            'vault_id' => $vault->id,
            'author_id' => $user->id,
            'first_name' => 'John',
        ];

        $this->expectException(NotEnoughPermissionException::class);
        (new CreateContact())->execute($data);
    }

    /** @test */
    public function it_fails_if_vault_doesnt_belong_to_account(): void
    {
        $user = User::factory()->create();
        $vault = Vault::factory()->create();  // Different account

        $data = [
            'account_id' => $user->account_id,
            'vault_id' => $vault->id,
            'author_id' => $user->id,
            'first_name' => 'John',
        ];

        $this->expectException(ModelNotFoundException::class);
        (new CreateContact())->execute($data);
    }
}
```

**Feature Test Example:**

```php
<?php

namespace Tests\Feature\Contact;

use App\Models\Contact;
use App\Models\User;
use App\Models\Vault;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ContactControllerTest extends TestCase
{
    use RefreshDatabase;

    /** @test */
    public function it_displays_contact_show_page(): void
    {
        $user = User::factory()->create();
        $vault = Vault::factory()->create([
            'account_id' => $user->account_id,
        ]);
        $vault->users()->attach($user, [
            'permission' => Vault::PERMISSION_VIEW,
        ]);
        $contact = Contact::factory()->create([
            'vault_id' => $vault->id,
            'first_name' => 'John',
        ]);

        $response = $this->actingAs($user)
            ->get(route('contact.show', $contact));

        $response->assertOk();
        $response->assertInertia(fn (Assert $page) => $page
            ->component('Contact/Show')
            ->has('contact', fn (Assert $contact) => $contact
                ->where('id', $contact->id)
                ->where('first_name', 'John')
            )
        );
    }
}
```

### Test Requirements

**MANDATORY:**

- Unit test for every service class
- Test happy path (success case)
- Test permission failures
- Test validation failures
- Test edge cases (null values, empty strings, etc.)
- Feature tests for critical user flows

**Test Coverage Goals:**

- Services: 100% coverage
- Controllers: 80%+ coverage
- Models: 50%+ coverage (relationships, scopes, accessors)
- Helpers: 100% coverage

### Running Tests

**All tests:**

```bash
vendor/bin/phpunit
```

**Specific test file:**

```bash
vendor/bin/phpunit tests/Unit/Domains/Contact/ManageContact/Services/CreateContactTest.php
```

**Specific test method:**

```bash
vendor/bin/phpunit --filter it_creates_a_contact
```

**Parallel testing:**

```bash
vendor/bin/paratest
```

**With coverage:**

```bash
vendor/bin/phpunit --coverage-html coverage/
```

**Watch mode (requires entr):**

```bash
find tests app -name '*.php' | entr -c vendor/bin/phpunit
```

### Factories

**Use factories for test data:**

```php
$user = User::factory()->create();
$vault = Vault::factory()->create(['account_id' => $user->account_id]);
$contact = Contact::factory()->create(['vault_id' => $vault->id]);
```

**Define custom attributes:**

```php
$contact = Contact::factory()->create([
    'vault_id' => $vault->id,
    'first_name' => 'Custom Name',
]);
```

**Create multiple:**

```php
$contacts = Contact::factory()->count(5)->create(['vault_id' => $vault->id]);
```

### Test Fixtures

**Purpose:**

- Provide consistent, reusable test data
- Reduce test setup boilerplate
- Ensure predictable test behavior
- Simplify complex data relationships

**Location:** `tests/Fixtures/`

**Example Fixture:**

```php
<?php

namespace Tests\Fixtures;

use App\Models\Account;
use App\Models\User;
use App\Models\Vault;
use App\Models\Contact;

class ContactFixture
{
    public static function createFullContactHierarchy(): array
    {
        $user = User::factory()->create();
        $account = $user->account;

        $vault = Vault::factory()->create([
            'account_id' => $account->id,
            'name' => 'Test Vault',
        ]);

        $vault->users()->attach($user, [
            'permission' => Vault::PERMISSION_EDIT,
        ]);

        $contact = Contact::factory()->create([
            'vault_id' => $vault->id,
            'first_name' => 'John',
            'last_name' => 'Doe',
        ]);

        return [
            'user' => $user,
            'account' => $account,
            'vault' => $vault,
            'contact' => $contact,
        ];
    }

    public static function createContactWithRelationships(Vault $vault): Contact
    {
        $contact = Contact::factory()->create(['vault_id' => $vault->id]);

        // Add related data
        $partner = Contact::factory()->create(['vault_id' => $vault->id]);
        $contact->setRelationship('partner', $partner);

        Note::factory()->count(3)->create(['contact_id' => $contact->id]);
        Task::factory()->count(2)->create(['contact_id' => $contact->id]);

        return $contact->fresh(['notes', 'tasks', 'relationships']);
    }
}
```

**Usage in Tests:**

```php
class ContactServiceTest extends TestCase
{
    use RefreshDatabase;

    /** @test */
    public function it_processes_contact_with_relationships(): void
    {
        $data = ContactFixture::createFullContactHierarchy();
        $contact = ContactFixture::createContactWithRelationships($data['vault']);

        // Test logic here
        $this->assertCount(3, $contact->notes);
        $this->assertCount(2, $contact->tasks);
    }
}
```

**Fixture Best Practices:**

- Create fixtures for commonly used data setups
- Name fixtures clearly to indicate what they provide
- Document what data is created
- Keep fixtures focused and composable
- Use factories within fixtures for flexibility
- Return associative arrays or DTOs for clarity

### Mocks and Fakes

**When to Mock:**

- External API calls (geolocation, maps, email)
- File system operations
- Queue jobs (when testing synchronous behavior)
- Time-dependent operations
- Heavy database operations in unit tests

**Laravel's Testing Doubles:**

**1. Fakes (Preferred):**

```php
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Event;

class ContactNotificationTest extends TestCase
{
    /** @test */
    public function it_sends_reminder_email(): void
    {
        Mail::fake();
        Queue::fake();

        $contact = Contact::factory()->create();
        $reminder = Reminder::factory()->create(['contact_id' => $contact->id]);

        // Trigger reminder
        (new SendReminder())->execute(['reminder_id' => $reminder->id]);

        // Assert email was queued
        Mail::assertQueued(ReminderMail::class, function ($mail) use ($contact) {
            return $mail->contact->id === $contact->id;
        });

        // Assert exactly one email
        Mail::assertQueuedCount(1);
    }

    /** @test */
    public function it_stores_avatar_file(): void
    {
        Storage::fake('avatars');

        $user = User::factory()->create();
        $file = UploadedFile::fake()->image('avatar.jpg');

        (new UpdateAvatar())->execute([
            'user_id' => $user->id,
            'file' => $file,
        ]);

        Storage::disk('avatars')->assertExists("avatars/{$user->id}.jpg");
    }

    /** @test */
    public function it_dispatches_search_index_event(): void
    {
        Event::fake([ContactSearchIndexEvent::class]);

        $contact = Contact::factory()->create();

        $contact->searchable();

        Event::assertDispatched(ContactSearchIndexEvent::class, function ($event) use ($contact) {
            return $event->contact->id === $contact->id;
        });
    }
}
```

**2. Mocks (Use Sparingly):**

```php
use Mockery;

class GeocodingServiceTest extends TestCase
{
    /** @test */
    public function it_geocodes_address(): void
    {
        // Mock external API client
        $client = Mockery::mock(LocationIQClient::class);
        $client->shouldReceive('geocode')
            ->once()
            ->with('123 Main St')
            ->andReturn([
                'lat' => 40.7128,
                'lon' => -74.0060,
            ]);

        app()->instance(LocationIQClient::class, $client);

        $result = (new GeocodeAddress())->execute([
            'address' => '123 Main St',
        ]);

        $this->assertEquals(40.7128, $result['latitude']);
        $this->assertEquals(-74.0060, $result['longitude']);
    }
}
```

**3. Spy (For Partial Mocks):**

```php
class SearchServiceTest extends TestCase
{
    /** @test */
    public function it_calls_search_engine_with_correct_params(): void
    {
        $spy = $this->spy(MeilisearchClient::class);

        (new SearchContacts())->execute([
            'vault_id' => $vault->id,
            'query' => 'John',
        ]);

        $spy->shouldHaveReceived('search')
            ->once()
            ->with('contacts', 'John', ['filter' => "vault_id = {$vault->id}"]);
    }
}
```

**Mock Best Practices:**

- Prefer Laravel's fakes over mocks
- Only mock external dependencies, not your own code
- Keep mocks simple and focused
- Verify mock expectations
- Clean up mocks after each test
- Document why you're mocking

### E2E and Integration Testing

**Testing Pyramid:**

```
       /\
      /  \        E2E Tests (Few)
     /____\       - Full user flows
    /      \      - Browser automation
   /________\     - Slow, expensive
  /          \
 /____________\   Integration Tests (Some)
/              \  - Multiple components
/______________\  - Feature tests

================  Unit Tests (Many)
                  - Service classes
                  - Fast, isolated
```

**Integration Tests with Inertia:**

```php
use Inertia\Testing\AssertableInertia as Assert;

class ContactWorkflowTest extends TestCase
{
    use RefreshDatabase;

    /** @test */
    public function user_can_create_and_view_contact(): void
    {
        $user = User::factory()->create();
        $vault = Vault::factory()->create(['account_id' => $user->account_id]);
        $vault->users()->attach($user, ['permission' => Vault::PERMISSION_EDIT]);

        // Create contact
        $response = $this->actingAs($user)
            ->post(route('contact.store', $vault), [
                'first_name' => 'Jane',
                'last_name' => 'Smith',
                'gender_id' => Gender::factory()->create()->id,
            ]);

        $response->assertRedirect();

        // Verify contact was created
        $contact = Contact::where('first_name', 'Jane')->first();
        $this->assertNotNull($contact);

        // View contact
        $response = $this->actingAs($user)
            ->get(route('contact.show', $contact));

        $response->assertOk();
        $response->assertInertia(fn (Assert $page) => $page
            ->component('Contact/Show')
            ->has('contact', fn (Assert $contact) => $contact
                ->where('first_name', 'Jane')
                ->where('last_name', 'Smith')
                ->has('url')
                ->has('avatar')
            )
        );
    }

    /** @test */
    public function user_cannot_access_contact_in_different_vault(): void
    {
        $user = User::factory()->create();
        $vault1 = Vault::factory()->create(['account_id' => $user->account_id]);
        $vault2 = Vault::factory()->create(); // Different account

        $vault1->users()->attach($user, ['permission' => Vault::PERMISSION_EDIT]);

        $contact = Contact::factory()->create(['vault_id' => $vault2->id]);

        $response = $this->actingAs($user)
            ->get(route('contact.show', $contact));

        $response->assertForbidden();
    }
}
```

**Database Transaction Tests:**

```php
class VaultTransactionTest extends TestCase
{
    use RefreshDatabase;

    /** @test */
    public function it_rolls_back_on_failure(): void
    {
        $user = User::factory()->create();
        $vault = Vault::factory()->create(['account_id' => $user->account_id]);

        $initialContactCount = Contact::count();

        try {
            DB::transaction(function () use ($vault) {
                // Create contact
                $contact = Contact::factory()->create(['vault_id' => $vault->id]);

                // This will fail and trigger rollback
                throw new \Exception('Simulated failure');
            });
        } catch (\Exception $e) {
            // Expected
        }

        // Assert rollback occurred
        $this->assertEquals($initialContactCount, Contact::count());
    }
}
```

**API Integration Tests:**

```php
class ContactApiTest extends TestCase
{
    use RefreshDatabase;

    /** @test */
    public function it_creates_contact_via_api(): void
    {
        $user = User::factory()->create();
        $token = $user->createToken('test')->plainTextToken;
        $vault = Vault::factory()->create(['account_id' => $user->account_id]);
        $vault->users()->attach($user, ['permission' => Vault::PERMISSION_EDIT]);

        $response = $this->withHeaders([
            'Authorization' => "Bearer {$token}",
            'Accept' => 'application/json',
        ])->postJson('/api/vaults/' . $vault->id . '/contacts', [
            'first_name' => 'API',
            'last_name' => 'Contact',
        ]);

        $response->assertStatus(201)
            ->assertJson([
                'data' => [
                    'first_name' => 'API',
                    'last_name' => 'Contact',
                ],
            ]);

        $this->assertDatabaseHas('contacts', [
            'first_name' => 'API',
            'vault_id' => $vault->id,
        ]);
    }
}
```

**Browser Testing (Laravel Dusk) - If Implemented:**

```php
use Laravel\Dusk\Browser;

class ContactBrowserTest extends DuskTestCase
{
    /** @test */
    public function user_can_create_contact_through_ui(): void
    {
        $user = User::factory()->create();
        $vault = Vault::factory()->create(['account_id' => $user->account_id]);
        $vault->users()->attach($user, ['permission' => Vault::PERMISSION_EDIT]);

        $this->browse(function (Browser $browser) use ($user, $vault) {
            $browser->loginAs($user)
                ->visit('/vaults/' . $vault->id . '/contacts/create')
                ->type('first_name', 'Browser')
                ->type('last_name', 'Test')
                ->press('Save')
                ->waitForText('Browser Test')
                ->assertSee('Contact created successfully');
        });

        $this->assertDatabaseHas('contacts', [
            'first_name' => 'Browser',
            'last_name' => 'Test',
        ]);
    }
}
```

**E2E Testing Best Practices:**

- Test critical user journeys (signup, create contact, manage vault)
- Use database transactions for isolation
- Mock external services (email, storage, APIs)
- Test both success and failure paths
- Test authorization boundaries
- Use Inertia test helpers for frontend integration
- Keep E2E tests minimal and focused
- Run E2E tests separately from unit tests

---

## Type-Safe Design Principles

**CRITICAL: Type safety is MANDATORY in Monica. All code MUST follow strict typing standards.**

### PHP Type Safety Requirements

**1. Typed Properties (REQUIRED):**

```php
class Contact extends Model
{
    // CORRECT: All properties typed
    public string $id;
    public string $vault_id;
    public string $first_name;
    public ?string $last_name;
    public ?string $middle_name;
    public ?string $nickname;
    public ?DateTimeInterface $birthdate;
    public bool $is_favorite;
    public int $reminder_count;

    // WRONG: Missing types
    public $id;  // ❌ NEVER DO THIS
    public $vault_id;  // ❌ NEVER DO THIS
}
```

**2. Method Return Types (REQUIRED):**

```php
// CORRECT: All methods have return types
class CreateContact extends BaseService
{
    public function rules(): array  // ✅
    {
        return [
            'first_name' => 'required|string',
        ];
    }

    public function permissions(): array  // ✅
    {
        return ['author_must_be_vault_editor'];
    }

    public function execute(array $data): Contact  // ✅
    {
        $this->validateRules($data);

        return Contact::create($data);
    }
}

// WRONG: Missing return types
class CreateContact extends BaseService
{
    public function execute(array $data)  // ❌ Missing return type
    {
        return Contact::create($data);
    }
}
```

**3. Parameter Types (REQUIRED):**

```php
// CORRECT: All parameters typed
public function updateContact(
    Contact $contact,
    string $firstName,
    ?string $lastName = null,
    array $metadata = []
): Contact {
    // Implementation
}

// WRONG: Missing parameter types
public function updateContact($contact, $firstName, $lastName = null)  // ❌
{
    // Implementation
}
```

**4. Nullable Types (USE EXPLICITLY):**

```php
// CORRECT: Explicit null handling
public ?string $lastName = null;  // ✅ Nullable with default
public ?Contact $partner;  // ✅ Nullable relationship

public function getLastName(): ?string  // ✅ Can return null
{
    return $this->last_name;
}

// WRONG: Ambiguous null handling
public $lastName;  // ❌ Unclear if nullable
```

**5. Union Types (PHP 8.0+):**

```php
// CORRECT: Union types for multiple possibilities
public function find(string|int $id): ?Contact
{
    return Contact::find($id);
}

public function process(Contact|array $data): Contact
{
    if (is_array($data)) {
        return Contact::create($data);
    }
    return $data;
}
```

**6. Readonly Properties (PHP 8.1+):**

```php
class ContactDTO
{
    public function __construct(
        public readonly string $id,
        public readonly string $firstName,
        public readonly ?string $lastName,
        public readonly DateTimeImmutable $createdAt,
    ) {}
}
```

**7. Enums (PHP 8.1+):**

```php
enum VaultPermission: int
{
    case MANAGE = 100;
    case VIEW = 200;
    case EDIT = 300;

    public function canEdit(): bool
    {
        return $this->value <= self::EDIT->value;
    }
}

// Usage
class User extends Model
{
    protected function casts(): array
    {
        return [
            'vault_permission' => VaultPermission::class,
        ];
    }
}
```

**8. Collection Type Hints:**

```php
use Illuminate\Support\Collection;

/**
 * @return Collection<int, Contact>
 */
public function getAllContacts(): Collection
{
    return Contact::all();
}

/**
 * @param Collection<int, Contact> $contacts
 */
public function processContacts(Collection $contacts): void
{
    $contacts->each(fn (Contact $contact) => $this->process($contact));
}
```

### Eloquent Model Type Safety

**REQUIRED Configurations:**

```php
class Contact extends Model
{
    use HasUuids, SoftDeletes, Searchable;

    // 1. REQUIRED: Explicit fillable/guarded
    protected $fillable = [
        'vault_id',
        'first_name',
        'last_name',
        'middle_name',
    ];

    // 2. REQUIRED: Type casting
    protected function casts(): array
    {
        return [
            'id' => 'string',
            'vault_id' => 'string',
            'is_favorite' => 'boolean',
            'reminder_count' => 'integer',
            'birthdate' => 'date',
            'created_at' => 'datetime',
            'metadata' => 'array',  // JSON casting
            'settings' => 'collection',  // Collection casting
        ];
    }

    // 3. REQUIRED: Relationship return types
    public function vault(): BelongsTo
    {
        return $this->belongsTo(Vault::class);
    }

    public function notes(): HasMany
    {
        return $this->hasMany(Note::class);
    }

    public function groups(): BelongsToMany
    {
        return $this->belongsToMany(Group::class)
            ->withTimestamps()
            ->withPivot('position');
    }

    // 4. REQUIRED: Accessor/Mutator types
    protected function firstName(): Attribute
    {
        return Attribute::make(
            get: fn (string $value): string => ucfirst($value),
            set: fn (string $value): string => strtolower($value),
        );
    }
}
```

### Static Analysis Compliance

**MANDATORY: Code must pass PHPStan level 5 and Psalm level 7**

**PHPStan Configuration:**

```neon
# phpstan.neon
parameters:
    level: 5
    paths:
        - app
        - tests
    excludePaths:
        - vendor
    checkMissingIterableValueType: true
    checkGenericClassInNonGenericObjectType: true
```

**Run Before Committing:**

```bash
vendor/bin/phpstan analyse
vendor/bin/psalm
```

**Common Type Issues to Fix:**

```php
// ❌ WRONG: Missing return type
public function getContact()
{
    return Contact::find($id);
}

// ✅ CORRECT: Explicit return type
public function getContact(string $id): ?Contact
{
    return Contact::find($id);
}

// ❌ WRONG: Untyped array
public function getData()
{
    return ['name' => 'John', 'age' => 30];
}

// ✅ CORRECT: Array shape documented
/**
 * @return array{name: string, age: int}
 */
public function getData(): array
{
    return ['name' => 'John', 'age' => 30];
}

// ❌ WRONG: Mixed type
public function process($data)
{
    return $data;
}

// ✅ CORRECT: Specific types
public function process(Contact|array $data): Contact
{
    return is_array($data) ? Contact::create($data) : $data;
}
```

### ViewHelper Type Safety

**REQUIRED: All ViewHelpers must return typed arrays:**

```php
class ContactShowViewHelper
{
    /**
     * @return array{
     *     id: string,
     *     name: string,
     *     avatar: ?string,
     *     is_favorite: bool,
     *     url: array{show: string, edit: string, delete: string},
     *     vault: array{id: string, name: string},
     *     relationships: array<int, array{id: string, name: string, type: string}>
     * }
     */
    public static function data(Contact $contact): array
    {
        return [
            'id' => $contact->id,
            'name' => $contact->name,
            'avatar' => $contact->avatar?->url,
            'is_favorite' => $contact->is_favorite,
            'url' => [
                'show' => route('contact.show', $contact),
                'edit' => route('contact.edit', $contact),
                'delete' => route('contact.destroy', $contact),
            ],
            'vault' => [
                'id' => $contact->vault_id,
                'name' => $contact->vault->name,
            ],
            'relationships' => $contact->relationships->map(fn ($rel) => [
                'id' => $rel->id,
                'name' => $rel->name,
                'type' => $rel->pivot->relationship_type,
            ])->all(),
        ];
    }
}
```

### TypeScript Integration (Frontend)

**RECOMMENDED: Use TypeScript for Vue components:**

```typescript
// types/models.ts
export interface Contact {
  id: string;
  first_name: string;
  last_name: string | null;
  avatar: string | null;
  is_favorite: boolean;
  url: {
    show: string;
    edit: string;
    delete: string;
  };
  vault: {
    id: string;
    name: string;
  };
}

export interface Vault {
  id: string;
  name: string;
  permission: 100 | 200 | 300;
}
```

```vue
<script setup lang="ts">
import { computed } from 'vue';
import type { Contact, Vault } from '@/types/models';

interface Props {
  contact: Contact;
  vault: Vault;
}

const props = defineProps<Props>();

const canEdit = computed((): boolean => {
  return props.vault.permission <= 300;
});

const fullName = computed((): string => {
  return [props.contact.first_name, props.contact.last_name].filter(Boolean).join(' ');
});
</script>
```

### Type Safety Checklist

- [ ] All class properties have explicit types
- [ ] All methods have return type declarations
- [ ] All method parameters have type declarations
- [ ] Nullable types explicitly declared with `?` or `|null`
- [ ] Eloquent casts defined for all attributes
- [ ] Relationship methods have return types
- [ ] Array shapes documented with `@return` PHPDoc
- [ ] Collection generic types documented
- [ ] No `mixed` or `any` types (except when truly necessary)
- [ ] PHPStan level 5 passes
- [ ] Psalm level 7 passes
- [ ] Frontend TypeScript types defined for API responses

---

## Test-Driven Domain-Driven Design (TDD + DDD)

**CRITICAL: All new features MUST follow Test-Driven Development principles combined with Domain-Driven Design.**

### TDD + DDD Workflow

**1. Define the Domain Service (Interface First):**

```php
// Before writing implementation, define what you need

namespace App\Domains\Contact\ManageGifts\Services;

/**
 * Creates a gift idea for a contact.
 *
 * Business Rules:
 * - User must have EDIT permission on vault
 * - Contact must exist in vault
 * - Gift must have a name
 * - Price is optional but must be positive if provided
 * - Status defaults to "idea"
 */
class CreateGift extends BaseService
{
    public function rules(): array;
    public function permissions(): array;
    public function execute(array $data): Gift;
}
```

**2. Write the Test FIRST (Red Phase):**

```php
namespace Tests\Unit\Domains\Contact\ManageGifts\Services;

use App\Domains\Contact\ManageGifts\Services\CreateGift;
use App\Models\Gift;
use App\Models\Contact;
use Tests\TestCase;

class CreateGiftTest extends TestCase
{
    use RefreshDatabase;

    /** @test */
    public function it_creates_a_gift_idea(): void
    {
        // Arrange
        $user = User::factory()->create();
        $vault = Vault::factory()->create(['account_id' => $user->account_id]);
        $vault->users()->attach($user, ['permission' => Vault::PERMISSION_EDIT]);
        $contact = Contact::factory()->create(['vault_id' => $vault->id]);

        // Act
        $data = [
            'account_id' => $user->account_id,
            'vault_id' => $vault->id,
            'author_id' => $user->id,
            'contact_id' => $contact->id,
            'name' => 'Birthday Gift',
            'price' => 50.00,
            'currency' => 'USD',
            'url' => 'https://example.com/product',
        ];

        $gift = (new CreateGift())->execute($data);

        // Assert
        $this->assertInstanceOf(Gift::class, $gift);
        $this->assertEquals('Birthday Gift', $gift->name);
        $this->assertEquals(50.00, $gift->price);
        $this->assertEquals('idea', $gift->status);
        $this->assertDatabaseHas('gifts', [
            'id' => $gift->id,
            'contact_id' => $contact->id,
            'name' => 'Birthday Gift',
        ]);
    }

    /** @test */
    public function it_fails_without_edit_permission(): void
    {
        // Arrange
        $user = User::factory()->create();
        $vault = Vault::factory()->create(['account_id' => $user->account_id]);
        $vault->users()->attach($user, ['permission' => Vault::PERMISSION_VIEW]);  // Read-only
        $contact = Contact::factory()->create(['vault_id' => $vault->id]);

        // Act & Assert
        $this->expectException(NotEnoughPermissionException::class);

        (new CreateGift())->execute([
            'account_id' => $user->account_id,
            'vault_id' => $vault->id,
            'author_id' => $user->id,
            'contact_id' => $contact->id,
            'name' => 'Gift',
        ]);
    }

    /** @test */
    public function it_requires_a_name(): void
    {
        // Arrange
        $user = User::factory()->create();
        $vault = Vault::factory()->create(['account_id' => $user->account_id]);
        $vault->users()->attach($user, ['permission' => Vault::PERMISSION_EDIT]);
        $contact = Contact::factory()->create(['vault_id' => $vault->id]);

        // Act & Assert
        $this->expectException(ValidationException::class);

        (new CreateGift())->execute([
            'account_id' => $user->account_id,
            'vault_id' => $vault->id,
            'author_id' => $user->id,
            'contact_id' => $contact->id,
            // Missing 'name'
        ]);
    }
}
```

**3. Implement the Service (Green Phase):**

```php
namespace App\Domains\Contact\ManageGifts\Services;

use App\Models\Gift;
use App\Services\BaseService;

class CreateGift extends BaseService
{
    public function rules(): array
    {
        return [
            'account_id' => 'required|uuid|exists:accounts,id',
            'vault_id' => 'required|uuid|exists:vaults,id',
            'author_id' => 'required|uuid|exists:users,id',
            'contact_id' => 'required|uuid|exists:contacts,id',
            'name' => 'required|string|max:255',
            'price' => 'nullable|numeric|min:0',
            'currency' => 'nullable|string|size:3',
            'url' => 'nullable|url',
            'notes' => 'nullable|string',
        ];
    }

    public function permissions(): array
    {
        return [
            'author_must_belong_to_account',
            'vault_must_belong_to_account',
            'author_must_be_vault_editor',
            'contact_must_belong_to_vault',
        ];
    }

    public function execute(array $data): Gift
    {
        $this->validateRules($data);

        $gift = Gift::create([
            'contact_id' => $data['contact_id'],
            'name' => $data['name'],
            'price' => $this->valueOrNull($data, 'price'),
            'currency' => $this->valueOrNull($data, 'currency'),
            'url' => $this->valueOrNull($data, 'url'),
            'notes' => $this->valueOrNull($data, 'notes'),
            'status' => 'idea',  // Default status
        ]);

        return $gift;
    }
}
```

**4. Run Tests (Verify Green):**

```bash
vendor/bin/phpunit tests/Unit/Domains/Contact/ManageGifts/Services/CreateGiftTest.php
```

**5. Refactor (Clean Up):**

```php
// Extract constants
class Gift extends Model
{
    const STATUS_IDEA = 'idea';
    const STATUS_PURCHASED = 'purchased';
    const STATUS_OFFERED = 'offered';
}

// Use constant in service
$gift = Gift::create([
    'contact_id' => $data['contact_id'],
    'name' => $data['name'],
    'price' => $this->valueOrNull($data, 'price'),
    'currency' => $this->valueOrNull($data, 'currency'),
    'url' => $this->valueOrNull($data, 'url'),
    'notes' => $this->valueOrNull($data, 'notes'),
    'status' => Gift::STATUS_IDEA,
]);
```

### TDD Best Practices

**RED-GREEN-REFACTOR Cycle:**

1. **RED**: Write a failing test that defines desired behavior
2. **GREEN**: Write minimal code to make the test pass
3. **REFACTOR**: Clean up code while keeping tests green

**Test Writing Order:**

1. **Happy path first** - Test successful execution
2. **Permission failures** - Test authorization
3. **Validation failures** - Test invalid input
4. **Edge cases** - Test boundary conditions
5. **Error handling** - Test exception scenarios

**NEVER:**

- Write production code without a failing test first
- Write tests after implementation (not TDD)
- Skip tests because "it's simple code"
- Test implementation details instead of behavior
- Write tests that pass without any implementation

### Domain-Driven Design Patterns

**1. Ubiquitous Language:**

Use business domain terms consistently across code, tests, and documentation:

```php
// GOOD: Business language
class CreateGift {}
class MarkGiftAsPurchased {}
class RecordGiftAsOffered {}

// BAD: Technical language
class InsertGiftRecord {}
class UpdateGiftStatus {}
class ChangeGiftField {}
```

**2. Bounded Contexts:**

Keep domains isolated with clear boundaries:

```
app/Domains/Contact/ManageGifts/          # Gift tracking domain
app/Domains/Contact/ManageRelationships/   # Relationship domain
app/Domains/Vault/ManageJournals/         # Journal domain
```

Don't mix concerns:

```php
// WRONG: Mixing gift and journal logic
class CreateGift extends BaseService
{
    public function execute(array $data): Gift
    {
        $gift = Gift::create($data);

        // ❌ Don't do this - journal is different domain
        Journal::create([
            'content' => "Created gift: {$gift->name}",
        ]);

        return $gift;
    }
}

// CORRECT: Emit event, let journal domain handle it
class CreateGift extends BaseService
{
    public function execute(array $data): Gift
    {
        $gift = Gift::create($data);

        // ✅ Dispatch event
        event(new GiftCreated($gift));

        return $gift;
    }
}

// Separate listener in journal domain
class RecordGiftInJournal
{
    public function handle(GiftCreated $event): void
    {
        (new CreateJournalEntry())->execute([
            'vault_id' => $event->gift->contact->vault_id,
            'content' => "Created gift: {$event->gift->name}",
        ]);
    }
}
```

**3. Value Objects:**

Use value objects for complex data types:

```php
class Money
{
    public function __construct(
        public readonly float $amount,
        public readonly string $currency,
    ) {
        if ($amount < 0) {
            throw new InvalidArgumentException('Amount cannot be negative');
        }
        if (strlen($currency) !== 3) {
            throw new InvalidArgumentException('Currency must be 3 letters');
        }
    }

    public function format(): string
    {
        return number_format($this->amount, 2) . ' ' . $this->currency;
    }

    public function equals(Money $other): bool
    {
        return $this->amount === $other->amount
            && $this->currency === $other->currency;
    }
}

// Usage in service
class CreateGift extends BaseService
{
    public function execute(array $data): Gift
    {
        $this->validateRules($data);

        $price = isset($data['price'], $data['currency'])
            ? new Money($data['price'], $data['currency'])
            : null;

        return Gift::create([
            'contact_id' => $data['contact_id'],
            'name' => $data['name'],
            'price_amount' => $price?->amount,
            'price_currency' => $price?->currency,
        ]);
    }
}
```

**4. Aggregates and Aggregate Roots:**

Contact is an aggregate root that manages related entities:

```php
class Contact extends Model
{
    // Contact is the aggregate root
    public function addGift(Gift $gift): void
    {
        // Business rule: Contact can only have 50 gifts
        if ($this->gifts()->count() >= 50) {
            throw new BusinessRuleException('Contact cannot have more than 50 gifts');
        }

        $this->gifts()->save($gift);
    }

    public function markGiftAsPurchased(Gift $gift, DateTimeInterface $purchaseDate): void
    {
        if (!$this->gifts()->where('id', $gift->id)->exists()) {
            throw new BusinessRuleException('Gift does not belong to this contact');
        }

        $gift->update([
            'status' => Gift::STATUS_PURCHASED,
            'purchased_at' => $purchaseDate,
        ]);
    }
}

// Service delegates to aggregate
class MarkGiftAsPurchased extends BaseService
{
    public function execute(array $data): Gift
    {
        $this->validateRules($data);

        $contact = Contact::findOrFail($data['contact_id']);
        $gift = Gift::findOrFail($data['gift_id']);

        $contact->markGiftAsPurchased($gift, now());

        return $gift->fresh();
    }
}
```

### TDD + DDD Checklist

- [ ] Write test BEFORE implementation (RED)
- [ ] Test defines expected behavior clearly
- [ ] Write minimal code to pass test (GREEN)
- [ ] Refactor while keeping tests green
- [ ] Use domain language in all names
- [ ] Service classes encapsulate single business operation
- [ ] Aggregates enforce business rules
- [ ] Bounded contexts kept separate
- [ ] Value objects for complex types
- [ ] Events for cross-domain communication
- [ ] All tests pass before committing
- [ ] Code coverage ≥ 80% for new features

---

## Quick Reference

### Service Class Checklist

- [ ] Extends `BaseService`
- [ ] Defines `rules()` with validation rules
- [ ] Defines `permissions()` with permission checks
- [ ] Implements `execute()` method with return type
- [ ] Uses `$this->validateRules($data)` at start of execute()
- [ ] Uses `$this->valueOrNull()` for nullable fields
- [ ] Returns created/updated model or boolean
- [ ] Has corresponding test file with 3+ test cases

### Controller Checklist

- [ ] Uses service classes for business logic
- [ ] Uses ViewHelper for data transformation
- [ ] Returns Inertia response with component name
- [ ] Handles authorization (gates/policies)
- [ ] Validates request (FormRequest or inline validation)
- [ ] Returns appropriate redirect with success message

### Model Checklist

- [ ] Uses `HasUuids` trait (not auto-increment IDs)
- [ ] Defines `$fillable` or `$guarded`
- [ ] Defines `$casts` for type conversion
- [ ] Uses SoftDeletes if applicable
- [ ] Uses Searchable if searchable
- [ ] Defines relationships with return types
- [ ] Has factory in `database/factories/`

### Test Checklist

- [ ] Uses `RefreshDatabase` trait
- [ ] Creates user, vault, and attaches with permission
- [ ] Tests happy path
- [ ] Tests permission failures (NotEnoughPermissionException)
- [ ] Tests validation failures
- [ ] Tests edge cases
- [ ] Uses descriptive test method names (`it_does_something`)
- [ ] Uses `/** @test */` annotation or `test_` prefix

### Permission Checklist

- [ ] All services define `permissions()` array
- [ ] Permission dependencies are correct
- [ ] Vault operations check vault permission
- [ ] Contact operations include `contact_must_belong_to_vault`
- [ ] Admin operations check `author_must_be_account_administrator`
- [ ] Tests verify permission enforcement

### Frontend Checklist

- [ ] Uses Vue 3 Composition API
- [ ] Uses `<script setup>` syntax
- [ ] Props defined with `defineProps()`
- [ ] Uses Inertia's `useForm()` for forms
- [ ] Uses `route()` helper for URL generation
- [ ] Uses Ant Design Vue components
- [ ] Uses Tailwind CSS for styling
- [ ] Uses Lucide icons

---

## Project Management Structure

**CRITICAL: Monica uses a disciplined, documentation-driven approach to development. All epics, user stories, and work sessions MUST be properly documented.**

---

### Directory Structure

```
docs/
├── BACKLOG/
│   ├── README.md                              # Backlog overview
│   ├── EPIC_01_GIFT_TRACKING/
│   │   ├── README.md                          # Epic overview (REQUIRED)
│   │   ├── EPIC.md                            # Epic definition (REQUIRED)
│   │   ├── HIGH_LEVEL_DESIGN.md               # Architecture (REQUIRED)
│   │   ├── LOW_LEVEL_DESIGN.md                # Implementation details (REQUIRED)
│   │   ├── USER_STORIES.md                    # User stories (REQUIRED)
│   │   ├── VALIDATION_REPORTS/                # Design validation
│   │   │   ├── VALIDATION_REPORT_DEEP.md
│   │   │   └── VALIDATION_REPORT_SECOND.md
│   │   └── [additional specs]                 # Feature-specific docs
│   │
│   ├── EPIC_02_MCP_SERVER/
│   │   ├── README.md                          # Epic overview
│   │   ├── EPIC.md
│   │   ├── HIGH_LEVEL_DESIGN.md
│   │   ├── IMPLEMENTATION_ROADMAP.md
│   │   ├── USER_STORIES.md
│   │   └── [40+ specification documents]
│   │
│   └── EPIC_NN_[NAME]/
│       └── [follows same structure]
│
└── WORKLOGS/
    ├── README.md                              # Worklog guidelines (REQUIRED)
    ├── 0000_YYYY-MM-DD_project_kickoff.md     # First worklog
    ├── 0001_YYYY-MM-DD_epic_01_design.md      # Sequential numbering
    ├── 0002_YYYY-MM-DD_story_01_impl.md       # User story work
    └── NNNN_YYYY-MM-DD_*.md                   # Continue sequence
```

---

### Epic Structure

#### EPIC*NN*[NAME]/README.md (REQUIRED)

**Purpose**: Quick reference and navigation for the epic

**Must Include**:

```markdown
# [Epic Name] - Project Documentation

**Epic**: EPIC*NN*[NAME]  
**Status**: [Design / In Progress / Complete]  
**Last Updated**: YYYY-MM-DD

## Quick Start

1. 📖 [HIGH_LEVEL_DESIGN.md](./HIGH_LEVEL_DESIGN.md) ← READ FIRST
2. 📋 [USER_STORIES.md](./USER_STORIES.md) ← Sprint Planning
3. 🔧 [LOW_LEVEL_DESIGN.md](./LOW_LEVEL_DESIGN.md) ← Implementation Details

## Document Index

| Document             | Purpose         | Status      |
| -------------------- | --------------- | ----------- |
| EPIC.md              | Epic definition | ✅ Complete |
| HIGH_LEVEL_DESIGN.md | Architecture    | ✅ Complete |
| LOW_LEVEL_DESIGN.md  | Implementation  | ✅ Complete |
| USER_STORIES.md      | Sprint stories  | ✅ Complete |

## Current Status

### Completed ✅

- [x] Design phase
- [x] Validation (score: 98/100)

### In Progress 🟡

- [ ] User Story 1
- [ ] User Story 2

### Next Actions

- [ ] Action 1
- [ ] Action 2
```

#### EPIC.md (REQUIRED)

**Purpose**: Define the epic's vision, scope, and success criteria

**Must Include**:

- Business goals and value proposition
- Target users and use cases
- Scope (what's in, what's out)
- Success metrics
- Dependencies and risks
- Timeline estimates

#### HIGH_LEVEL_DESIGN.md (REQUIRED)

**Purpose**: Define architecture, components, and integrations

**Must Include**:

- System architecture diagram
- Component responsibilities
- Data models and relationships
- API contracts and interfaces
- Integration points
- Security considerations
- Performance requirements
- Technology stack decisions

#### LOW_LEVEL_DESIGN.md (REQUIRED)

**Purpose**: Provide implementation-ready specifications

**Must Include**:

- Detailed class/service designs
- Database schemas
- API endpoint specifications
- Algorithm details
- Error handling strategies
- Validation rules
- Code examples
- Migration plans

#### USER_STORIES.md (REQUIRED)

**Purpose**: Define sprint-ready user stories with acceptance criteria

**Must Include**:

```markdown
## User Story [NN]: [Title]

**As a** [user role]  
**I want** [capability]  
**So that** [business value]

**Priority**: [P0 Critical / P1 High / P2 Medium / P3 Low]  
**Effort**: [1-5 story points]  
**Sprint**: [Week N]

### Acceptance Criteria

1. **Given** [context]  
   **When** [action]  
   **Then** [expected outcome]

2. **Given** [context]  
   **When** [action]  
   **Then** [expected outcome]

### Technical Requirements

- Service: `CreateContact` (existing)
- Model: `Contact`
- Validation: first_name required
- Permissions: `author_must_be_vault_editor`
- Tests: Unit + Integration

### Test Cases

1. ✅ Happy path: Create contact successfully
2. ✅ Validation failure: Missing first_name
3. ✅ Permission failure: User has VIEW only
4. ✅ Edge case: Duplicate contact name allowed

### Implementation Notes

- Use existing `CreateContact` service
- No new migrations needed
- Reuse `ContactFactory` for tests

### Definition of Done

- [ ] Service implemented with all validations
- [ ] Unit tests written and passing (≥3 tests)
- [ ] Integration tests written and passing
- [ ] Code reviewed and approved
- [ ] **ALL tests passing** (not just new tests)
- [ ] Documentation updated
- [ ] Committed to feature branch
- [ ] Worklog written
```

---

### Worklog Structure (MANDATORY)

**Location**: `docs/WORKLOGS/`

**Naming Convention**: `NNNN_YYYY-MM-DD_*.md`

- **NNNN**: Sequential number starting from `0000` (always 4 digits)
- **YYYY-MM-DD**: ISO 8601 date
- **description**: Brief description using underscores

**Examples**:

- `0000_2026-02-08_project_kickoff.md`
- `0001_2026-02-09_user_story_01_contact_crud.md`
- `0002_2026-02-10_phase_1_completion.md`

#### When to Write a Worklog (MANDATORY)

Write a worklog after completing:

1. **Epic Design Phase** - HLD, LLD, and user stories complete
2. **User Story Implementation** - One or more stories implemented and tested
3. **Phase Completion** - MVP, Phase 2, or major milestone reached
4. **Significant Refactoring** - Major architectural or code changes
5. **Complex Bug Fixes** - Issues requiring significant investigation
6. **End of Major Session** - Any work session ≥2 hours

**Rule**: If work took >1 hour or completed a meaningful unit, write a worklog.

#### Worklog Template (REQUIRED SECTIONS)

See `docs/WORKLOGS/README.md` for the complete template. Key sections:

1. **Session Goals** - Checkboxes for planned work
2. **Work Completed** - Detailed breakdown by task
3. **Tests** - Test results with ✅ ALL TESTS PASSING confirmation
4. **Commits Made** - List all commits with messages
5. **Challenges Encountered** - Problems and solutions
6. **Key Decisions Made** - Decisions with rationale
7. **Documentation Updated** - List of docs changed
8. **Next Session Tasks** - Clear action items
9. **Statistics** - Time breakdown, lines of code, coverage

**CRITICAL**: Every worklog MUST confirm all tests are passing ✅

---

### Git Commit Practices (MANDATORY)

#### Commit Often

**Best Practice**: Commit after every logical unit of work (20-30 minutes)

**Good Commit Frequency**:

- ✅ After writing a service class
- ✅ After writing tests for that service
- ✅ After fixing a failing test
- ✅ After adding a migration
- ✅ After updating documentation
- ✅ Before switching tasks

**Bad Commit Frequency**:

- ❌ Once at end of day (too late)
- ❌ After implementing entire user story (too large)
- ❌ "Work in progress" commits without tests

#### Commit Message Format

```
[Type]: Brief description (50 chars max)

- Detailed point 1
- Detailed point 2
- Detailed point 3

Tests: Added 3 unit tests, all passing ✅
Story: USER_STORY_01
```

**Types**: `feat`, `fix`, `refactor`, `test`, `docs`, `chore`

**Examples**:

```bash
# Good commits
git commit -m "feat: Add CreateGift service with validation

- Implement CreateGift service extending BaseService
- Add validation rules for gift name, price, currency
- Add permission checks for vault editor role
- Handle optional fields (price, url, notes)

Tests: Added CreateGiftTest with 4 test cases ✅
Story: USER_STORY_04"

git commit -m "test: Add integration tests for gift creation

- Test happy path through controller
- Test permission failures
- Test validation failures

Tests: All 516 tests passing ✅"

git commit -m "docs: Update gift tracking documentation

- Add gift service to domain documentation
- Update API contracts
- Add examples to user guide"
```

#### ALL Tests Must Pass (CRITICAL)

**MANDATORY RULE**: At the end of EVERY user story, phase, or work session:

```bash
# Run full test suite
vendor/bin/phpunit

# If ANY test fails, you MUST fix it before committing final work
# Assume ALL failures are related to your changes
```

**Why This Rule Exists**:

- Test failures indicate broken functionality
- "Unrelated" failures are often actually related
- Broken tests block other developers
- Maintaining a green build is critical

**Fixing Test Failures**:

1. **Read the failure message carefully**
2. **Assume it's related to your changes** (even if it seems unrelated)
3. **Debug the failure** - don't skip it
4. **Fix the root cause** - don't comment out the test
5. **Re-run full suite** - ensure fix didn't break something else
6. **Only commit when ALL tests pass** ✅

**Examples of "Unrelated" Failures That Were Actually Related**:

```php
// You changed CreateContact, ContactShowTest fails
// Reason: Your change affected how contacts are loaded
// Fix: Update the test or fix your service

// You added Gift model, VaultTest fails
// Reason: Vault relationship count changed
// Fix: Update vault factory or test expectations

// You updated validation, ApiTest fails
// Reason: API response format changed
// Fix: Update API test assertions
```

**What If Tests Already Failing**:

```bash
# BEFORE starting work, check test status
vendor/bin/phpunit

# If tests fail BEFORE your changes:
# 1. Fix them FIRST
# 2. Commit the fixes
# 3. THEN start your work
# 4. This prevents confusion about what broke
```

#### Branch Strategy

**Feature Branches**:

```bash
# Epic branches
git checkout -b feature/epic-01-gift-tracking
git checkout -b feature/epic-02-mcp-server

# User story branches (from epic branch)
git checkout feature/epic-01-gift-tracking
git checkout -b feature/epic-01-story-01-create-gift

# Work on story
git add .
git commit -m "feat: Implement CreateGift service"
git commit -m "test: Add CreateGift tests"
git commit -m "docs: Update gift documentation"

# Ensure ALL tests pass
vendor/bin/phpunit  # Must be green ✅

# Merge back to epic branch
git checkout feature/epic-01-gift-tracking
git merge feature/epic-01-story-01-create-gift

# Epic complete, merge to main
git checkout main
git merge feature/epic-01-gift-tracking
```

#### Pre-Commit Checklist

Before committing final work for a user story or phase:

- [ ] All code written and reviewed
- [ ] All tests written (unit + integration)
- [ ] **ALL tests passing** (run `vendor/bin/phpunit`) ✅
- [ ] Code formatted (`vendor/bin/pint`)
- [ ] Static analysis passed (`vendor/bin/phpstan`)
- [ ] Documentation updated
- [ ] Worklog written and saved
- [ ] Commit messages clear and descriptive
- [ ] Ready for code review

**NEVER COMMIT WITH FAILING TESTS** ❌

---

### Design Validation Process

**Purpose**: Ensure epic design is complete before implementation

#### Validation Scores (Required ≥85/100)

- Architecture Completeness: ≥17/20
- Tool/Feature Catalog: ≥17/20
- Implementation Readiness: ≥17/20
- Technical Depth: ≥17/20
- Quality & Consistency: ≥17/20
- **Overall**: ≥85/100

#### Validation Checklist

**Architecture**:

- [ ] All components defined with clear responsibilities
- [ ] All interfaces specified
- [ ] All integrations documented
- [ ] Error handling patterns defined
- [ ] Performance requirements specified

**Implementation Readiness**:

- [ ] All services identified (map to existing Monica services)
- [ ] All models identified (or new ones designed)
- [ ] All migrations planned
- [ ] All tests outlined
- [ ] No critical unknowns

**Documentation**:

- [ ] README.md (epic overview)
- [ ] EPIC.md (vision and scope)
- [ ] HIGH_LEVEL_DESIGN.md (architecture)
- [ ] LOW_LEVEL_DESIGN.md (implementation)
- [ ] USER_STORIES.md (sprint-ready stories)
- [ ] VALIDATION_REPORT_DEEP.md (≥85/100)

#### Validation Process

1. **First Pass**: Create VALIDATION_REPORT_DEEP.md
   - Identify all gaps
   - Score each category
   - Document all blockers

2. **Fix Blockers**: Address all CRITICAL issues
   - Complete missing designs
   - Fill documentation gaps
   - Resolve ambiguities

3. **Second Pass**: Create VALIDATION_REPORT_SECOND.md
   - Re-score after fixes
   - Verify ≥85/100
   - Confirm implementation-ready

4. **Approval**: If score ≥85/100
   - Mark epic as "Ready for Implementation"
   - Begin sprint planning
   - Start user story development

---

### Development Workflow

**Phase 1: Epic Design**

1. Create epic directory: `docs/BACKLOG/EPIC_NN_[NAME]/`
2. Write EPIC.md (vision, scope, goals)
3. Write HIGH_LEVEL_DESIGN.md (architecture)
4. Write LOW_LEVEL_DESIGN.md (implementation)
5. Write USER_STORIES.md (sprint-ready stories)
6. Create README.md (navigation)
7. Run validation (score ≥85/100)
8. Write design completion worklog
9. Commit all documents

**Phase 2: User Story Implementation**

```bash
# For each user story:

# 1. Create feature branch
git checkout -b feature/epic-NN-story-MM

# 2. Implement using TDD
#    - Write test FIRST (RED)
#    - Implement service (GREEN)
#    - Refactor (CLEAN)
#    - Commit often

# 3. Run ALL tests
vendor/bin/phpunit
# ALL TESTS MUST PASS ✅

# 4. Run static analysis
vendor/bin/phpstan
vendor/bin/psalm

# 5. Format code
vendor/bin/pint

# 6. Write worklog
# Location: docs/WORKLOGS/NNNN_YYYY-MM-DD_story_MM_impl.md

# 7. Update user story status in USER_STORIES.md
# Mark story as complete with checkbox

# 8. Commit worklog and story updates
git add docs/WORKLOGS/NNNN_*.md
git add docs/BACKLOG/EPIC_NN_*/USER_STORIES.md
git commit -m "docs: Complete User Story MM worklog"

# 9. Merge to epic branch (after code review)
git checkout feature/epic-NN
git merge feature/epic-NN-story-MM
```

**Phase 3: Phase/Epic Completion**

1. Verify all user stories complete (checkboxes marked)
2. Run full test suite one final time
3. Update epic README.md status to "Complete"
4. Write phase completion worklog
5. Commit all updates
6. Merge epic branch to main (after review)
7. Tag release (if applicable)

---

### Documentation Best Practices

#### Do's ✅

- **Document as you go** - Don't wait until end
- **Write worklogs immediately** - While work is fresh
- **Commit documentation with code** - Keep in sync
- **Update epic status** - Keep README.md current
- **Link documents** - Cross-reference related docs
- **Use checklists** - Track progress clearly
- **Include examples** - Show don't just tell
- **Verify tests pass** - Always confirm ✅

#### Don'ts ❌

- Don't skip worklogs (required after every major work unit)
- Don't commit without running ALL tests
- Don't assume test failures are unrelated (they rarely are)
- Don't write documentation days after work is done
- Don't leave user stories without acceptance criteria
- Don't commit work-in-progress without tests
- Don't skip validation for epics
- Don't forget to update epic README.md

---

### Quick Reference Checklist

**Starting a New Epic**:

- [ ] Create `docs/BACKLOG/EPIC_NN_[NAME]/` directory
- [ ] Write EPIC.md
- [ ] Write HIGH_LEVEL_DESIGN.md
- [ ] Write LOW_LEVEL_DESIGN.md
- [ ] Write USER_STORIES.md
- [ ] Create README.md
- [ ] Run validation (≥85/100)
- [ ] Write worklog
- [ ] Commit all documents

**Implementing a User Story**:

- [ ] Create feature branch
- [ ] Write tests FIRST (TDD)
- [ ] Implement service
- [ ] Run ALL tests (must pass ✅)
- [ ] Run static analysis
- [ ] Format code
- [ ] Write worklog
- [ ] Update user story status
- [ ] Commit all changes
- [ ] Code review
- [ ] Merge to epic branch

**Completing a Phase**:

- [ ] All user stories complete
- [ ] ALL tests passing ✅
- [ ] Update epic README.md
- [ ] Write phase completion worklog
- [ ] Commit updates
- [ ] Merge to main
- [ ] Tag release (if applicable)

---

## Version History

| Version | Date       | Changes                                                                  |
| ------- | ---------- | ------------------------------------------------------------------------ |
| 1.0     | 2026-02-07 | Initial creation based on codebase exploration                           |
| 1.1     | 2026-02-08 | Added backlog/epic structure and worklog format                          |
| 2.0     | 2026-02-08 | Added type-safe design principles, TDD+DDD workflow, test fixtures/mocks |
| 2.1     | 2026-02-08 | Comprehensive project management: worklogs, epics, commits, test policy  |

---

**Remember:** This is a living document. Update it as the project evolves.
