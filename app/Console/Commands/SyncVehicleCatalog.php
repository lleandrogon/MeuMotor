<?php

namespace App\Console\Commands;

use App\Models\VehicleMake;
use App\Models\VehicleModel;
use App\Models\VehicleType;
use Illuminate\Console\Command;
use Illuminate\Http\Client\Pool;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Throwable;

class SyncVehicleCatalog extends Command
{
    protected $signature = 'vehicles:sync-catalog';

    protected $description = 'Importa marcas e modelos de carros e motos para o catálogo local';

    /**
     * @var array<string, string>
     */
    private array $apiTypes = [
        'carro' => 'cars',
        'moto' => 'motorcycles',
    ];

    public function handle(): int
    {
        $types = VehicleType::query()
            ->whereIn('slug', array_keys($this->apiTypes))
            ->get()
            ->keyBy('slug');

        $missingTypes = collect(array_keys($this->apiTypes))->diff($types->keys());

        if ($missingTypes->isNotEmpty()) {
            $this->error('Tipos de veículo ausentes. Execute primeiro: php artisan db:seed --class=VehicleTypeSeeder');

            return self::FAILURE;
        }

        $baseUrl = rtrim((string) config('services.fipe.base_url'), '/');
        $token = config('services.fipe.token');
        $makesCount = 0;
        $modelsCount = 0;
        $failures = 0;

        foreach ($this->apiTypes as $slug => $apiType) {
            $vehicleType = $types->get($slug);
            $this->info("Sincronizando {$vehicleType->name}...");

            try {
                $makes = $this->getJson("{$baseUrl}/{$apiType}/brands", $token);
            } catch (Throwable $exception) {
                report($exception);
                $this->error("Não foi possível obter as marcas de {$vehicleType->name}: {$exception->getMessage()}");
                $failures++;

                continue;
            }

            $modelRequests = [];

            foreach ($makes as $makeData) {
                if (! is_array($makeData) || ! isset($makeData['code'], $makeData['name'])) {
                    $this->warn("Uma marca de {$vehicleType->name} veio sem código ou nome e foi ignorada.");
                    $failures++;

                    continue;
                }

                $make = VehicleMake::query()->updateOrCreate(
                    [
                        'vehicle_type_id' => $vehicleType->id,
                        'external_code' => (string) $makeData['code'],
                    ],
                    ['name' => (string) $makeData['name']],
                );
                $makesCount++;

                $modelRequests[] = [
                    'make' => $make,
                    'url' => "{$baseUrl}/{$apiType}/brands/{$makeData['code']}/models",
                ];
            }

            $processedModelRequests = 0;

            foreach (array_chunk($modelRequests, 10) as $batch) {
                $responses = Http::pool(function (Pool $pool) use ($batch, $token): void {
                    foreach ($batch as $requestData) {
                        $request = $pool->as((string) $requestData['make']->id)
                            ->acceptJson()
                            ->timeout(30)
                            ->retry(2, 500);

                        if ($token) {
                            $request->withHeader('X-Subscription-Token', $token);
                        }

                        $request->get($requestData['url']);
                    }
                }, concurrency: 10);

                foreach ($batch as $requestData) {
                    $make = $requestData['make'];
                    $response = $responses[(string) $make->id] ?? null;

                    try {
                        if ($response instanceof Throwable) {
                            throw $response;
                        }

                        if (! $response) {
                            throw new RuntimeException('A API não retornou uma resposta para esta marca.');
                        }

                        $models = $response->throw()->json();

                        if (! is_array($models)) {
                            throw new RuntimeException('A API retornou uma resposta em formato inválido.');
                        }

                        foreach ($models as $modelData) {
                            if (! is_array($modelData) || ! isset($modelData['code'], $modelData['name'])) {
                                $this->warn("Um modelo de {$make->name} veio sem código ou nome e foi ignorado.");
                                $failures++;

                                continue;
                            }

                            VehicleModel::query()->updateOrCreate(
                                [
                                    'vehicle_make_id' => $make->id,
                                    'external_code' => (string) $modelData['code'],
                                ],
                                ['name' => (string) $modelData['name']],
                            );
                            $modelsCount++;
                        }
                    } catch (Throwable $exception) {
                        report($exception);
                        $this->error("Não foi possível obter os modelos de {$make->name}: {$exception->getMessage()}");
                        $failures++;
                    }
                }

                $processedModelRequests += count($batch);
                $this->line("Marcas processadas para modelos: {$processedModelRequests}/".count($modelRequests)."; modelos sincronizados: {$modelsCount}.");
            }
        }

        $this->newLine();
        $this->info("Marcas sincronizadas: {$makesCount}.");
        $this->info("Modelos sincronizados: {$modelsCount}.");

        if ($failures > 0) {
            $this->warn("Ocorreram {$failures} falhas; execute o comando novamente para tentar sincronizar os itens restantes.");

            return self::FAILURE;
        }

        $this->info('Catálogo de veículos sincronizado com sucesso.');

        return self::SUCCESS;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function getJson(string $url, ?string $token): array
    {
        $request = Http::acceptJson()->timeout(30)->retry(2, 500);

        if ($token) {
            $request = $request->withHeader('X-Subscription-Token', $token);
        }

        $response = $request->get($url)->throw();
        $data = $response->json();

        if (! is_array($data)) {
            throw new RuntimeException('A API retornou uma resposta em formato inválido.');
        }

        return $data;
    }
}
