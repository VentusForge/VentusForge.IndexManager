<?php

declare(strict_types=1);

namespace VentusForge\IndexManager\Service;

use Neos\Flow\Annotations as Flow;
use VentusForge\IndexManager\IndexClient;
use VentusForge\IndexManager\IndexClientFactoryInterface;

class IndexService
{
    #[Flow\Inject]
    protected IndexClientFactoryInterface $indexClientFactory;

    /**
     * @var IndexClient
     */
    protected IndexClient $indexClient;

    public function initializeObject(string $clientName): void
    {
        $this->indexClient = $this->indexClientFactory->create($clientName);
    }

}
