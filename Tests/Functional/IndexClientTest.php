<?php

namespace VentusForge\IndexManager\Tests\Functional;

use Neos\Flow\Tests\FunctionalTestCase;
use VentusForge\IndexManager\IndexClient;

class IndexClientTest extends FunctionalTestCase
{
    /**
     * @var IndexClient
     */
    protected $indexClient;

    protected function setUp(): void
    {
        parent::setUp();
        $this->indexClient = new IndexClient(
            'https',
            'opensearch',
            9200,
            'unittest_user',
            'unittest_user',
            // '/client-certs/opensearch/root-ca.pem',
            // '/client-certs/unittest_user.pem',
            // '/client-certs/unittest_user-key.pem',
        );
    }

    public function indexSettingsDataProvider(): array
    {
        return [
            'case1' => [
                'aliasName' => 'dev_unittest_user_aliastest_alias',
                'indexName' => 'dev_unittest_user_index',
                'indexSettings' => [
                    'settings' => [
                        'number_of_shards' => 1,
                        'number_of_replicas' => 0,
                    ],
                ],
            ],
        ];
    }

    /**
     * @test
     * @dataProvider indexSettingsDataProvider
     * 
     * @param string $indexName
     * @param array $indexSettings
     * @return void
     */
    public function indexTest(string $aliasName, string $indexName, array $indexSettings): void
    {
        $exists = $this->indexClient->indexExists($indexName);
        $this->assertFalse($exists);

        $created = $this->indexClient->indexCreate($indexName, $indexSettings);
        $this->assertTrue($created);

        $exists = $this->indexClient->indexExists($indexName);
        $this->assertTrue($exists);

        $deleted = $this->indexClient->indexDelete($indexName);
        $this->assertTrue($deleted);
    }

    /**
     * @test
     * @dataProvider indexSettingsDataProvider
     * Test the alias functionality
     * 
     * @param string $aliasName
     * @param string $indexName
     * @param array $indexSettings
     * @return void
     */
    public function aliasTest(string $aliasName, string $indexName, array $indexSettings): void
    {
        $exists = $this->indexClient->aliasExists($aliasName);
        $this->assertFalse($exists);

        // create an index
        $indexCreated = $this->indexClient->indexCreate($indexName, $indexSettings);
        $this->assertTrue($indexCreated);

        $created = $this->indexClient->aliasPut($aliasName, $indexName);
        $this->assertTrue($created);

        $exists = $this->indexClient->aliasExists($aliasName);
        $this->assertTrue($exists);
        
        $deleted = $this->indexClient->aliasDelete($aliasName);
        $this->assertTrue($deleted);

        $exists = $this->indexClient->aliasExists($aliasName);
        $this->assertFalse($exists);

        $deletedIndex = $this->indexClient->indexDelete($indexName);
        $this->assertTrue($deletedIndex);
    }
}
