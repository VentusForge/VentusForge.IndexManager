<?php

declare(strict_types=1);

namespace VentusForge\IndexManager;

use GuzzleHttp\Psr7\Uri;
use Neos\Flow\Annotations as Flow;
use Neos\Flow\Http\Client\Browser;
use Neos\Flow\Http\Client\CurlEngine;
use Neos\Flow\Http\Client\InfiniteRedirectionException;
use Psr\Http\Message\ResponseInterface;
use Psr\Log\LoggerInterface;
use VentusForge\IndexManager\Exceptions\ClientException;

abstract class AbstractClient
{
    /**
     * @Flow\Inject(name="VentusForge.IndexManager:IndexManagerLogger")
     * @var LoggerInterface
     */
    protected $indexManagerLogger;

    protected Browser $browser;

    protected ?string $username = null;
    protected ?string $password = null;
    protected string $schema;
    protected string $host;
    protected int $port;
    protected string $sslCaInfo = '';
    protected string $sslCert = '';
    protected string $sslKey = '';
    protected ?string $sslKeyPasswd = null;
    protected bool $sslVerifyPeer = true;
    protected bool $sslVerifyHost = true;

    public function __construct(
        string $schema,
        string $host,
        int $port,
        ?string $username = null,
        ?string $password = null,
        string $sslCaInfo = '',
        string $sslCert = '',
        string $sslKey = '',
        ?string $sslKeyPasswd = null,
        bool $sslVerifyPeer = true,
        bool $sslVerifyHost = true,
    ) {
        $this->schema = $schema;
        $this->host = $host;
        $this->port = $port;
        $this->username = $username;
        $this->password = $password;
        $this->sslCaInfo = $sslCaInfo;
        $this->sslCert = $sslCert;
        $this->sslKey = $sslKey;
        $this->sslKeyPasswd = $sslKeyPasswd;
        $this->sslVerifyPeer = $sslVerifyPeer;
        $this->sslVerifyHost = $sslVerifyHost;

        $requestEngine = new CurlEngine();
        $requestEngine->setOption(CURLOPT_SSL_VERIFYPEER, $this->sslVerifyPeer ? 2 : 0);
        $requestEngine->setOption(CURLOPT_SSL_VERIFYHOST, $this->sslVerifyHost ? 2 : 0);


        if (!empty($this->sslCaInfo)) {
            $requestEngine->setOption(CURLOPT_CAINFO, $this->sslCaInfo);
        }

        if (!empty($this->sslCert)) {
            $requestEngine->setOption(CURLOPT_SSLCERT, $this->sslCert);
        }

        if (!empty($this->sslKey)) {
            $requestEngine->setOption(CURLOPT_SSLKEY, $this->sslKey);
        }

        if (!empty($this->sslKeyPasswd)) {
            $requestEngine->setOption(CURLOPT_SSLKEYPASSWD, $this->sslKeyPasswd);
        }

        $this->browser = new Browser();
        $this->browser->setRequestEngine($requestEngine);
        $this->browser->addAutomaticRequestHeader('Content-Type', 'application/json');
    }

    /**
     * Set the request timeout
     * 
     * @param int $timeout
     * @return self
     */
    protected function setRequestTimeout(int $timeout): self
    {
        $this->browser->getRequestEngine()->setOption(CURLOPT_TIMEOUT, $timeout);
        return $this;
    }

    /**
     * Get the URI for the request
     * 
     * @param string $path
     * @param array $query
     * @return Uri
     */
    protected function getUri(string $path, array $query = []): Uri
    {
        $uri = new Uri(
            $this->schema . '://' . $this->host . ':' . $this->port
        );
        $uri = $uri->withPath($path);

        parse_str($uri->getQuery(), $parsedQuery);
        $query = array_merge($query, $parsedQuery ?: []);

        $uri =$uri->withQuery(http_build_query($query));

        if (!empty($this->username)) {
            $uri = $uri->withUserInfo($this->username, $this->password);
        }

        return $uri;
    }

    /**
     * Do a HEAD request
     *
     * @param string $path
     * @param array $query
     * @return ResponseInterface
     * @throws ClientException
     */
    protected function head(
        string $path,
        array $query = [],
    ): ResponseInterface
    {
        try {
            $uri = $this->getUri($path, $query);

            return $this->browser->request($uri, 'HEAD');
        } catch (InfiniteRedirectionException $e) {
            throw new ClientException('Failed to fetch HEAD of index: ' . $e->getMessage(), 1776342197);
        }
    }

    /**
     * Do a GET request
     *
     * @param string $path
     * @param array $query
     * @return ResponseInterface
     * @throws ClientException
     */
    protected function get(
        string $path,
        array $query = [],
    ): ResponseInterface
    {
        try {
            $uri = $this->getUri($path, $query);

            return $this->browser->request($uri, 'GET');
        } catch (InfiniteRedirectionException $e) {
            throw new ClientException('Failed to GET data from index: ' . $e->getMessage(), 1776342197);
        }
    }

    /**
     * Do a DELETE request
     * 
     * @param string $path
     * @throws ClientException
     * @param array|string|null $body
     * @return ResponseInterface
     */
    protected function delete(string $path, array|string|null $body = null): ResponseInterface
    {
        try {
            $uri = $this->getUri($path);

            if (is_array($body)) {
                $body = json_encode($body);
            }

            return $this->browser->request(
                uri: $uri,
                method: 'DELETE',
                content: $body
            );
        } catch (InfiniteRedirectionException $e) {
            throw new ClientException('Failed to DELETE data from index: ' . $e->getMessage(), 1776342198);
        }
    }

    /**
     * Do a PUT request
     * 
     * @param string $path
     * @param array|string $body
     * @param array $query
     * @throws ClientException
     * @return ResponseInterface
     */
    protected function put(string $path, array|string $body, array $query = []): ResponseInterface
    {
        try {
            $uri = $this->getUri($path, $query);

            if (is_array($body)) {
                $body = json_encode($body);
            }

            return $this->browser->request(
                uri: $uri,
                method: 'PUT',
                content: $body,
            );
        } catch (InfiniteRedirectionException $e) {
            throw new ClientException('Failed to PUT data to index: ' . $e->getMessage(), 1776342199);
        }
    }

    /**
     * Do a POST request
     * 
     * @param string $path
     * @param array|string $body
     * @param array $query
     * @throws ClientException
     * @return ResponseInterface
     */
    protected function post(string $path, array|string $body, array $query = []): ResponseInterface
    {
        try {
            $uri = $this->getUri($path, $query);

            if (is_array($body)) {
                $body = json_encode($body);
            }

            return $this->browser->request(
                uri: $uri,
                method: 'POST',
                content: $body,
            );
        } catch (InfiniteRedirectionException $e) {
            throw new ClientException('Failed to POST data to index: ' . $e->getMessage(), 1776342199);
        }
    }
}
