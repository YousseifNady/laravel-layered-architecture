# Laravel Layered Architecture

A practical exploration of applying **Layered Architecture** patterns inside a **Laravel** application — moving beyond Laravel's default directory layout to enforce clear separation of concerns, explicit layer boundaries, and maintainable code organization without breaking framework features.

---

## Goal of This Repository

By default, Laravel organizes code around technical roles (`Models`, `Http/Controllers`, `Console`, `Jobs`, `Events`, etc.) directly under `app/`. As applications grow, business rules, framework entry points, and persistence details can easily become tightly coupled.

This repository demonstrates how to structure a Laravel project into well-defined architectural layers while keeping Laravel's developer experience and built-in conventions (autoloading, Artisan command discovery, event discovery, model factories, and authorization policies) working seamlessly.

---

## Branch Structure

Each architectural approach lives on its own dedicated branch with its own `README.md` explaining the layer design, directory structure, and Laravel adaptations:

| Branch | Description | Status |
| :--- | :--- | :--- |
| `main` | Repository overview, core goals, and base Laravel skeleton | Overview |
| [`3-layer-architecture`](../../tree/3-layer-architecture) | Classic **3-Layer Architecture** (`Presentation`, `Business`, `DataAccess`) under `app/Src/` | Complete; tagged [`v1-3-layers`](../../tree/v1-3-layers) |
| `4-layer-architecture` | Follow-up architecture comparison | Planned; not created yet. It will start from `v1-3-layers`. |

The next branch is deliberately not based on `main`; once that work begins, create it from the tagged three-layer snapshot:

```bash
git checkout -b 4-layer-architecture v1-3-layers
```

---

## Core Principles Explored

- **Separation of Concerns**: Each layer has a clear, single responsibility (handling I/O, enforcing business rules, or managing data persistence).
- **Controlled Dependencies**: Higher layers depend on lower layers in a predictable direction, preventing presentation or framework details from leaking into business logic.
- **Framework Compatibility**: Adapting Laravel configuration (`bootstrap/app.php`, `AppServiceProvider`, `config/auth.php`, factories, and seeders) cleanly to custom PSR-4 namespaces and directory structures.

---

## Tech Stack

- **PHP**: `^8.3`
- **Laravel Framework**: `^13.17`
- **Testing**: PHPUnit `^12.5`

---

## Getting Started

1. Clone the repository and install dependencies:
   ```bash
   composer install
   cp .env.example .env
   php artisan key:generate
   ```

2. Switch to the completed architecture branch to explore its implementation and read its branch-specific `README.md`:
   ```bash
   git checkout 3-layer-architecture
   ```

3. Run the test suite:
   ```bash
   php artisan test
   ```
