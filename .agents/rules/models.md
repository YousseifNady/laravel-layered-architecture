---
trigger: always_on
---

# Eloquent Model Conventions

## No Observers or Model Events

- **Never** create or register Eloquent Observers (no `Observers/` directory, no `#[ObservedBy]` attribute on models, and no `Model::observe(...)` calls).
- **Never** hook into Eloquent lifecycle/model events via `boot()`, `booted()`, `static::creating(...)`, `$dispatchesEvents`, or similar model-level hooks.
- All side effects and domain events must be triggered explicitly from **Business Actions** (`App\Src\Business\Actions\...`), never implicitly from DataAccess models.
