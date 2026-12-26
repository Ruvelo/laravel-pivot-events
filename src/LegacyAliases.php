<?php

declare(strict_types=1);

namespace Ruvelo\PivotEvents;

/**
 * Answers for fico7489/laravel-pivot's class names, so models written for it
 * run unchanged: `use Fico7489\Laravel\Pivot\Traits\PivotEventTrait;` is this
 * package's trait.
 *
 * Registered by Composer's autoloader. Lazy: nothing loads until an old name
 * is used. composer.json conflicts with the old package, so the names are
 * free.
 *
 * @internal
 */
final class LegacyAliases
{
    private const NAMESPACE = 'fico7489\\laravel\\pivot\\';

    /** @var array<string, class-string> Lower-case name, after the namespace => class or trait */
    private const CLASSES = [
        'traits\\pivoteventtrait' => Traits\PivotEventTrait::class,
        'traits\\extendrelationstrait' => Traits\ExtendRelationsTrait::class,
        'traits\\firespivoteventstrait' => Traits\FiresPivotEventsTrait::class,
        'traits\\extendfiremodeleventtrait' => Traits\ExtendFireModelEventTrait::class,
        'relations\\belongstomanycustom' => Relations\BelongsToMany::class,
        'relations\\morphtomanycustom' => Relations\MorphToMany::class,
    ];

    private static bool $registered = false;

    public static function register(): void
    {
        if (self::$registered) {
            return;
        }

        self::$registered = true;

        spl_autoload_register(static function (string $class): void {
            $name = strtolower(ltrim($class, '\\'));

            if (str_starts_with($name, self::NAMESPACE) && isset(self::CLASSES[$name = substr($name, strlen(self::NAMESPACE))])) {
                class_alias(self::CLASSES[$name], $class);
            }
        });
    }
}
