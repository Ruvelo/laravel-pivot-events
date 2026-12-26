# Contributing to Laravel Pivot Events

Thanks for helping! Bug reports, docs fixes and features are all welcome.

## Before you start

- **Missing or wrong events:** [open an issue](https://github.com/Ruvelo/laravel-pivot-events/issues/new) with the relation, the call (`attach()`, `sync()`, …), the events you expected, and your Laravel version.
- **Features:** open an issue first if it's more than a small change, so we can agree on the shape before you spend time on it.
- **Security issues:** don't open an issue. See [SECURITY.md](https://github.com/Ruvelo/.github/blob/main/SECURITY.md).

## Setup

You need PHP 8.3+, the `pdo_sqlite` extension and Composer.

```bash
git clone https://github.com/<you>/laravel-pivot-events && cd laravel-pivot-events
composer install
composer check
```

`composer check` runs exactly what CI runs:

| Command | What it does |
|---|---|
| `composer test` | PHPUnit, through Orchestra Testbench |
| `composer lint` | Code style check (Laravel Pint) |
| `composer format` | Fix code style |
| `composer analyse` | Static analysis (PHPStan level 8 with Larastan) |

## Making a change

1. Branch from `main`.
2. Write a test that fails without your change, in `tests/Feature/PivotEventsTest.php`.
3. Keep fico7489/laravel-pivot's API working: its event names, listener arguments and class names are what apps moving over rely on. If a change alters which events fire or what they carry, add it to the table in the README.
4. Run `composer format` and `composer check`.
5. Add a line under **Unreleased** in [CHANGELOG.md](CHANGELOG.md).
6. Open the pull request.

## Where things live

| Path | What |
|---|---|
| `src/Traits/PivotEventTrait.php` | The model trait: the events, their registration methods, firing |
| `src/Traits/FiresPivotEventsTrait.php` | What `attach()`, `detach()`, `updateExistingPivot()`, `sync()` and `toggle()` fire |
| `src/Traits/ExtendRelationsTrait.php`, `src/Relations/` | The relations the trait gives the model |
| `src/Traits/ExtendFireModelEventTrait.php` | fico7489's `fireModelEvent()` with the relation and ids, for models that used it directly |
| `src/LegacyAliases.php` | fico7489/laravel-pivot's class names |
