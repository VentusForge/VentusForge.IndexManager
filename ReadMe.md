# VentusForge. IndexManager

Client to manage indices.

## How To Use

### Define the authentication

```yaml
# Settings.yaml
VentusForge:
  IndexManager:
    clients:
      default:
        host: 'opensearch'
        port: 9200
        scheme: 'https'
        # username: dev_foo_bar # optional
        # password: dev_foo_bar # optional
        sslCaInfo: '/client-certs/opensearch/root-ca.pem'
        sslKey: '/client-certs/dev_foo_bar-key.pem'
        sslCert: '/client-certs/dev_foo_bar.pem'
```

Select between username & password or a certification file.

Note: you can create an own [IndexClientFactory](./Classes/IndexClientFactoryInterface.php) and use the authentication from another settings (i.e. `Flowpack.ElasticSearch.clients`)


### Inject the client

```yaml
# Objects.yaml
'Foo.Bar:DefaultClient':
  className: VentusForge\IndexManager\IndexClient
  scope: singleton
  factoryObjectName: VentusForge\IndexManager\IndexClientFactoryInterface
  factoryMethodName: create
  arguments:
    1:
      value: default
```

and add the following to your service/controller.

```php
<?php

namespace Foo\Bar\Service;

use VentusForge\IndexManager\IndexClient;

class SomeService
{
    /**
     * @Flow\Inject(name="Foo.Bar:DefaultClient")
     * @var IndexClient
     */
    protected $indexClient;
}
```

## Testing

Run the functional tests to check if the client is working. This requires a user with the credentials: `unittest_user:unittest_user` and access to the index `dev_unittest_user_*`.

```shell
FLOW_CONTEXT=Testing bin/phpunit -c Packages/Application/VentusForge.IndexManager/Tests/FunctionalTests.xml
```
