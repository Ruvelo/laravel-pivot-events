<?php

declare(strict_types=1);

namespace Ruvelo\PivotEvents\Tests;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Event;
use Orchestra\Testbench\TestCase as Orchestra;

abstract class TestCase extends Orchestra
{
    /** @var list<array{event: string, model: Model, relation: ?string, ids: array<int, mixed>, attributes: array<int|string, mixed>}> */
    protected array $fired = [];

    protected function defineEnvironment($app): void
    {
        $app['config']->set('database.default', 'testing');
        $app['config']->set('database.connections.testing', [
            'driver' => 'sqlite',
            'database' => ':memory:',
            'prefix' => '',
            'foreign_key_constraints' => true,
        ]);
    }

    protected function defineDatabaseMigrations(): void
    {
        $this->loadMigrationsFrom(__DIR__.'/Fixtures/migrations');
    }

    /** Records every pivot event, in order, with its payload. */
    protected function recordPivotEvents(): void
    {
        $this->fired = [];

        Event::forget('eloquent.pivot*');
        Event::listen('eloquent.pivot*', function (string $name, array $payload): void {
            $this->fired[] = [
                'event' => strstr(substr($name, strlen('eloquent.')), ':', true),
                'model' => $payload[0],
                'relation' => $payload[1] ?? null,
                'ids' => $payload[2] ?? [],
                'attributes' => $payload[3] ?? [],
            ];
        });
    }

    /** @return list<string> */
    protected function firedNames(): array
    {
        return array_column($this->fired, 'event');
    }
}
