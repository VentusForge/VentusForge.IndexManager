<?php

declare(strict_types=1);

namespace VentusForge\IndexManager;

use Neos\Flow\Annotations as Flow;
use VentusForge\IndexManager\Exceptions\ClientException;

class IndexClient extends AbstractClient
{   
    /**
     * Create an index
     * Returns true if the index was created, false otherwise
     * 
     * @param string $indexName
     * @param array $indexSettings
     * @throws ClientException
     * @return bool
     */
    public function indexCreate(string $indexName, array $indexSettings): bool
    {
        $response = $this->put('/' . $indexName, $indexSettings);
        $success = $response->getStatusCode() === 200;
        
        if (!$success) {
            $this->indexManagerLogger->error('Failed to create index: ' . $indexName, [
                'response' => $response->getBody()->getContents(),
                'statuscode' => $response->getStatusCode(),
            ]);
        }

        if ($response->getStatusCode() === 403) {
            throw new ClientException('Failed to create index: ' . $indexName . '; Status Code: ' . $response->getStatusCode(), 1776342199);
        }

        return $success;
    }

    /**
     * Check if an index exists
     * 
     * If the index can not be checked, an exception is thrown
     * If the index does not exist, false is returned
     * If the index exists, true is returned
     * 
     * @param string $indexName
     * @throws ClientException
     * @return bool
     */
    public function indexExists(string $indexName): bool
    {
        $response = $this->head('/' . $indexName);
        $success = $response->getStatusCode() === 200;

        if ($response->getStatusCode() !== 200 && $response->getStatusCode() !== 404) {
            $this->indexManagerLogger->error('Failed to check if index exists: ' . $indexName, [
                'response' => $response->getBody()->getContents(),
                'statuscode' => $response->getStatusCode(),
            ]);

            throw new ClientException('Failed to check if index exists: ' . $indexName . '; Status Code: ' . $response->getStatusCode(), 1776342199);
        }

        return $success;
    }

    /**
     * Delete an index
     * Returns true if the index was deleted, false otherwise
     * 
     * @param string $indexName
     * @throws ClientException
     * @return bool
     */
    public function indexDelete(string $indexName): bool
    {
        $response = $this->delete('/' . $indexName);
        $success = $response->getStatusCode() === 200;
        
        if (!$success) {
            $this->indexManagerLogger->error('Failed to delete index: ' . $indexName, [
                'response' => $response->getBody()->getContents(),
                'statuscode' => $response->getStatusCode(),
            ]);
        }

        if ($response->getStatusCode() === 403) {
            throw new ClientException('Failed to delete index: ' . $indexName . '; Status Code: ' . $response->getStatusCode(), 1776342199);
        }

        return $success;
    }

    /**
     * Put an alias on an index
     * Returns true if the alias was put, false otherwise
     * 
     * @param string $aliasName
     * @param string $indexName
     * @throws ClientException
     * @return bool
     */
    public function aliasPut(string $aliasName, string $indexName): bool
    {
        $response = $this->put('/' . $indexName . '/_alias/' . $aliasName, []);
        $success = $response->getStatusCode() === 200;
        
        if (!$success) {
            $this->indexManagerLogger->error('Failed to put alias: ' . $aliasName, [
                'response' => $response->getBody()->getContents(),
                'statuscode' => $response->getStatusCode(),
            ]);
        }

        if ($response->getStatusCode() === 403) {
            throw new ClientException('Failed to put alias: ' . $aliasName . '; Status Code: ' . $response->getStatusCode(), 1776342199);
        }

        return $success;
    }

    /**
     * Check if an alias exists
     * 
     * @param string $aliasName
     * @return bool
     */
    public function aliasExists(string $aliasName): bool
    {
        $response = $this->head('/_all/_alias/' . $aliasName);

        $success = $response->getStatusCode() === 200;

        if ($response->getStatusCode() !== 200 && $response->getStatusCode() !== 404) {
            $this->indexManagerLogger->error('Failed to check if alias exists: ' . $aliasName, [
                'response' => $response->getBody()->getContents(),
                'statuscode' => $response->getStatusCode(),
            ]);

            throw new ClientException('Failed to check if alias exists: ' . $aliasName . '; Status Code: ' . $response->getStatusCode(), 1776342199);
        }

        return $success;
    }

    /**
     * Delete an alias
     * Returns true if the alias was deleted, false otherwise
     * 
     * @param string $aliasName
     * @return bool
     */
    public function aliasDeleteFromIndex(string $indexName, string $aliasName): bool
    {
        $response = $this->delete('/' . $indexName . '/_alias/' . $aliasName);
        $success = $response->getStatusCode() === 200;
        
        if (!$success) {
            $this->indexManagerLogger->error(
                sprintf('Failed to delete alias "%s" on index "%s"', $aliasName, $indexName),
                [
                    'response' => $response->getBody()->getContents(),
                    'statuscode' => $response->getStatusCode(),
                ]
            );
        }

        if ($response->getStatusCode() === 403) {
            throw new ClientException(
                sprintf('Failed to delete alias "%s" on index "%s". Status-Code: %s', $aliasName, $indexName, $response->getStatusCode()),
                1776342199
            );
        }

        return $success;
    }

    /**
     * Delete an alias from all indexes
     * Returns true if the alias was deleted from all indexes, false otherwise
     * 
     * @param string $aliasName
     * @return bool
     */
    public function aliasDelete(string $aliasName): bool
    {
        $aliasesResponse = $this->get('/_alias/'. $aliasName);

        if ($aliasesResponse->getStatusCode() !== 200) {
            $this->indexManagerLogger->error(
                sprintf('Failed to get aliases for alias "%s". Status-Code: %s', $aliasName, $aliasesResponse->getStatusCode()),
                [
                    'response' => $aliasesResponse->getBody()->getContents(),
                    'statuscode' => $aliasesResponse->getStatusCode(),
                ]
            );
            throw new ClientException(
                sprintf('Failed to get aliases for alias "%s". Status-Code: %s', $aliasName, $aliasesResponse->getStatusCode()),
                1776342199
            );
        }

        $indexNames = json_decode($aliasesResponse->getBody()->getContents(), true);
        foreach ($indexNames as $indexName => $aliasData) {
            $this->aliasDeleteFromIndex($indexName, $aliasName);
        }

        return true;
    }
}
