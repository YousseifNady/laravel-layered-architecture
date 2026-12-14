# Laravel 3-Layer Architecture (`3-layer-architecture`)

This branch demonstrates organizing a Laravel application using the classic **3-Layer Architecture** inside `app/Src/`:

1. **Presentation Layer** (`app/Src/Presentation`)
2. **Business Layer** (`app/Src/Business`)
3. **DataAccess Layer** (`app/Src/DataAccess`)

---

## Directory Structure

```text
app/
├── Providers/
│   └── AppServiceProvider.php
└── Src/
    ├── Presentation/
    │   ├── Console/
    │   ├── Exceptions/
    │   └── Http/
    │       └── Controllers/
    │           └── Controller.php
    ├── Business/
    │   ├── Actions/
    │   ├── Events/
    │   ├── Exceptions/
    │   ├── Jobs/
    │   ├── Listeners/
    │   └── Policies/
    └── DataAccess/
        └── Models/
            └── User.php
```

---

## Layers Overview

### 1. Presentation Layer (`App\Src\Presentation`)
Responsible for handling incoming requests and delivering responses:
- **Http/Controllers**: HTTP controllers and request/response handling.
- **Console**: Artisan CLI commands.
- **Exceptions**: Presentation-level exception rendering/handling.

### 2. Business Layer (`App\Src\Business`)
Contains the core application logic and domain rules, independent of HTTP or database details:
- **Actions**: Single-purpose business operations / use cases.
- **Events & Listeners**: Domain events and their handlers.
- **Jobs**: Queued background business tasks.
- **Policies**: Authorization rules.
- **Exceptions**: Business/domain-specific exceptions.

### 3. DataAccess Layer (`App\Src\DataAccess`)
Responsible for data persistence and retrieval:
- **Models**: Eloquent models (`App\Src\DataAccess\Models\User`, etc.).

---

## Dependency Rule

Each layer should only depend on the layer directly below it (or itself):

```text
Presentation  ──▶  Business  ──▶  DataAccess
```

---

## Laravel Framework Adaptations

Because files were moved out of Laravel's default `app/Models`, `app/Http/Controllers`, `app/Console`, `app/Listeners`, and `app/Policies` directories, the following configurations were updated so Laravel's conventions continue to work seamlessly:

- **PSR-4 Namespaces**: Updated `User.php` (`App\Src\DataAccess\Models`) and `Controller.php` (`App\Src\Presentation\Http\Controllers`) to match `composer.json` (`"App\\": "app/"`).
- **Auth, Factories & Seeders**: Updated `User` imports in `config/auth.php`, `database/factories/UserFactory.php`, and `database/seeders/DatabaseSeeder.php`.
- **Command & Event Discovery** (`bootstrap/app.php`):
  - Registered `app/Src/Presentation/Console` via `withCommands([...])`.
  - Registered `app/Src/Business/Listeners` via `withEvents(discover: [...])`.
- **Factory & Policy Resolution** (`app/Providers/AppServiceProvider.php`):
  - Configured `Factory::guessFactoryNamesUsing(...)` so `Model::factory()` resolves to `Database\Factories\*Factory`.
  - Configured `Gate::guessPolicyNamesUsing(...)` so models under `App\Src\DataAccess\Models` resolve their policies under `App\Src\Business\Policies\*Policy`.
