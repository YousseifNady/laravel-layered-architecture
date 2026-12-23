---
trigger: always_on
---

# Backed Enum Conventions

PHP enums cannot extend classes or other enums, so shared enum behavior is provided via traits under `App\Src\DataAccess\Enums\Concerns`.

## Rules

- **Location & Grouping**: Place domain backed enums (`string` or `int`) under `app/Src/DataAccess/Enums/<Domain>/` (e.g., `app/Src/DataAccess/Enums/User/UserRole.php`).
- **Use `HasValues`**: Every backed enum MUST `use App\Src\DataAccess\Enums\Concerns\HasValues;`, which provides the single `values(): array` static method returning the array of case values.
- **No manual mapping**: Never use `array_map(...)` or `array_column(..., 'value')` on `::cases()` in migrations or application code. Always call `<Enum>::values()` instead (e.g., `$table->enum('role', UserRole::values())`).
- **Layer boundaries**: Controllers and Form Requests must not import DataAccess enums. Form Requests validate transport-level values without depending on DataAccess; Actions may convert validated strings to enums.
- **Generating enums with Artisan**:
  - `php artisan make:enum "App\Src\DataAccess\Enums\<Domain>\<EnumName>" --string --no-interaction`
  - Or `--int` for integer-backed enums.
