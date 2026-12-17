# Symfony Bundle

Requires PHP 8.2+ and Symfony 7.4 or 8.x, with the PHP version required by the chosen Symfony release. Install and register as described in the root README.

## Full configuration

```yaml
# config/packages/litellm.yaml
litellm:
    default_client: main
    clients:
        main:
            base_uri: '%env(LITELLM_BASE_URI)%' # e.g. http://localhost:4000/v1
            api_key: '%env(LITELLM_API_KEY)%'
            default_model: assistant            # optional if each request supplies a model
            timeout: 60                         # inactivity, seconds; positive
            max_duration: 180                   # total HTTP duration, seconds; positive
            http_client: http_client            # service implementing Symfony Contracts HttpClientInterface
            logger: logger                      # optional service; null disables logging
        embeddings:
            base_uri: '%env(LITELLM_BASE_URI)%'
            api_key: '%env(LITELLM_API_KEY)%'
            default_model: embeddings
```

The `clients` map is required and must be non-empty. `default_client` defaults to `main` and must reference a defined client. Names start with a letter and contain only letters, digits and underscores. Clients are private shared services named `litellm.client.<name>`.

The Bundle validates required settings, durations and default-client references at container compilation. URI and API-key values are checked when the client is instantiated, after environment variables are resolved. It adds no routes, controllers, commands or storage.

## Default and named injection

```php
namespace App\Service;

use LiteLlm\Client\LiteLlmClientInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

final class Assistant
{
    public function __construct(
        private LiteLlmClientInterface $client,
        #[Autowire(service: 'litellm.client.embeddings')]
        private LiteLlmClientInterface $embeddings,
    ) {
    }
}
```

The interface resolves to the configured default client. To replace it, decorate `litellm.client.main` with a service implementing the same interface. Each resource can also be tested with Symfony's `MockHttpClient` outside a kernel.

## Custom HTTP clients

```yaml
framework:
    http_client:
        max_host_connections: 6
        scoped_clients:
            litellm.http:
                base_uri: '%env(LITELLM_BASE_URI)%'
                # Add TLS, proxy or connection settings appropriate to your deployment.
                verify_peer: true

litellm:
    clients:
        main:
            base_uri: '%env(LITELLM_BASE_URI)%'
            api_key: '%env(LITELLM_API_KEY)%'
            http_client: litellm.http
```

Request-level authentication, timeouts, redirects and streaming buffering are set by the library. Prefer transport-wide options (TLS/proxy) on the HTTP service. Scoped headers/default options should not be used to replace the client's Bearer key. An injected retrying HTTP client can introduce billable duplicate generations; the Bundle does not wrap clients in retries.

The conventional `logger` reference is optional. Configure `logger: null` to disable it, or use another PSR-3 logger service.
