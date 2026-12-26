# Changelog

All notable changes to this project are documented here. The format follows
[Keep a Changelog](https://keepachangelog.com/en/1.1.0/), and the project uses
[Semantic Versioning](https://semver.org/).

## [Unreleased]

## [1.0.1] - 2026-12-26

### Fixed

- `Fico7489\Laravel\Pivot\Traits\ExtendFireModelEventTrait` exists again, for models that used it directly: its `fireModelEvent()` takes the relation, ids and attributes, as before.
- `detach()` with no ids no longer reads every id first when nothing listens to `pivotDetaching` or `pivotDetached`. Listeners, observers, `$dispatchesEvents` and `Event::fake()` still get the ids.

### Changed

- `illuminate/events` is no longer required: the package only named one of its classes in docblocks.

## [1.0.0] - 2026-12-22

First release: fico7489/laravel-pivot's API, for Laravel 12 and 13 on PHP 8.3+.

### Added

- fico7489/laravel-pivot's API: the `PivotEventTrait`, the events `pivotAttaching`, `pivotAttached`, `pivotDetaching`, `pivotDetached`, `pivotUpdating` and `pivotUpdated`, their static registration methods, and the listener arguments `($model, $relationName, $pivotIds, $pivotIdsAttributes)`. Observers with methods of those names work.
- Events from `attach()`, `detach()`, `updateExistingPivot()`, `sync()`, `syncWithoutDetaching()`, `syncWithPivotValues()` and `toggle()`, on `belongsToMany()`, `morphToMany()` and `morphedByMany()` relations, custom pivot models included.
- Its class names keep working: `Fico7489\Laravel\Pivot\Traits\PivotEventTrait`, `ExtendRelationsTrait`, `FiresPivotEventsTrait`, `Relations\BelongsToManyCustom` and `Relations\MorphToManyCustom` answer as this package's classes.
- Guidelines for Laravel Boost.

### Changed, from fico7489/laravel-pivot

- Installs on Laravel 13. The original's last release allows Laravel 12 at most, so on Laravel 13 Composer quietly installs 3.0.3, from 2018.
- Ids given as a base collection, an array of models or backed enums are reported. The original left them out of the events, or threw (fico7489/laravel-pivot#96, #100).
- Attributes passed to `attach()` for every id win over an id's own, as Laravel writes them. The events used to report the id's own.
- `detach()` with no ids reports every row it deletes, read from the pivot table: rows whose related model a global scope hides (soft-deleted ones, say) included. `wherePivot()` constraints apply.
- A listener returning false from `pivotAttaching`, `pivotDetaching` or `pivotUpdating` cancels the write, and `sync()` and `toggle()` leave the cancelled ids out of what they return.
- No events when there's nothing to write: `attach([])`, `detach([])`, or `detach()` on an empty relation.
- The model's other events (`saving`, `updated`, …) get Laravel's own arguments; the trait only adds the pivot events.
- `$priority`, the registration methods' second argument, is accepted and ignored, as it always was: Laravel's model events have no priority.

[Unreleased]: https://github.com/Ruvelo/laravel-pivot-events/compare/v1.0.1...HEAD
[1.0.1]: https://github.com/Ruvelo/laravel-pivot-events/compare/v1.0.0...v1.0.1
[1.0.0]: https://github.com/Ruvelo/laravel-pivot-events/releases/tag/v1.0.0
