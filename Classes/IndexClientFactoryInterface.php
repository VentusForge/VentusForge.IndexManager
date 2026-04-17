<?php

declare(strict_types=1);

namespace VentusForge\IndexManager;

/**
 * Index Client Factory Interface
 */
interface IndexClientFactoryInterface
{
    /**
     * Create an index client
     * 
     * @param string $clientName
     * @return void
     */
    public function create(string $clientName): IndexClient;
}
