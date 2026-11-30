<?php

declare(strict_types=1);

namespace App\Providers;

use App\Models\User;
use Database\Seeders\ApiDocsSeeder;
use Faker\Generator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\ServiceProvider;
use Knuckles\Camel\Extraction\ExtractedEndpointData;
use Knuckles\Scribe\Scribe;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

class ApiDocsServiceProvider extends ServiceProvider
{
    private string $apiToken = '';

    public function boot(): void
    {
        if (! $this->app->runningInConsole() || ! class_exists(Scribe::class)) {
            return;
        }

        Scribe::bootstrap(function (): void {
            $this->useExampleDatabase();
        });

        Scribe::beforeResponseCall(function (Request $request): void {
            $request->headers->set('Authorization', "Bearer {$this->apiToken}");
        });

        Scribe::afterResponseCall(function (Request $request, ExtractedEndpointData $endpointData, mixed $response): void {
            if (! $response instanceof Response) {
                return;
            }

            foreach (array_keys($response->headers->all()) as $name) {
                if (! in_array($name, ['content-type', 'content-disposition'], true)) {
                    $response->headers->remove($name);
                }
            }
        });

        Scribe::afterGenerating(function (array $paths): void {
            File::copy($paths['postman'], public_path('vendor/scribe/collection.json'));
            File::copy($paths['openapi'], public_path('vendor/scribe/openapi.yaml'));
        });
    }

    private function useExampleDatabase(): void
    {
        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite.url' => null,
            'database.connections.sqlite.database' => ':memory:',
        ]);

        DB::purge('sqlite');

        Carbon::setTestNow('2026-01-01 09:00:00');
        fake()->seed(1);
        $this->app->make(Generator::class)->seed(1);
        Storage::fake(config()->string('filesystems.default'));

        Artisan::call('migrate', ['--database' => 'sqlite', '--force' => true]);
        Artisan::call('db:seed', ['--database' => 'sqlite', '--class' => ApiDocsSeeder::class, '--force' => true]);

        $this->apiToken = User::query()->firstOrFail()->createToken('API docs')->plainTextToken;
    }
}
