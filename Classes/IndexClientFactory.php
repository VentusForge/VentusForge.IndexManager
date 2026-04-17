<?php

declare(strict_types=1);

namespace VentusForge\IndexManager;

use Neos\Flow\Annotations as Flow;
use VentusForge\IndexManager\IndexClientFactoryInterface;

#[Flow\Scope("singleton")]
class IndexClientFactory implements IndexClientFactoryInterface
{
    #[Flow\InjectConfiguration(path: 'clients', package: 'VentusForge.IndexManager')]
    protected array $clients;

    /**
     * @inheritDoc
     */
    public function create(string $clientName): IndexClient
    {
        if (!array_key_exists($clientName, $this->clients)) {
            throw new \Exception('Client not found', 1744812000);
        }

        $client = $this->clients[$clientName];

        return new IndexClient(
            $client['scheme'] ?? 'https',
            $client['host'],
            $client['port'] ?? 9200,
            $client['username'] ?? null,
            $client['password'] ?? null,
            $client['sslCaInfo'] ?? '',
            $client['sslCert'] ?? '',
            $client['sslKey'] ?? '',
            $client['sslKeyPasswd'] ?? null,
            $client['sslVerifyPeer'] ?? true,
            $client['sslVerifyHost'] ?? true,
        );
    }
}
