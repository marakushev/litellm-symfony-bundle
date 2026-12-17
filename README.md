# LiteLLM Symfony Bundle

Symfony 7.4 / 8.x integration for `litellm-php/client`. Requires PHP 8.2+ and the PHP version required by your Symfony release.

Register `LiteLlm\Bundle\LiteLlmBundle::class => ['all' => true]` in `config/bundles.php` and enable `framework.http_client`. Configure:

```yaml
litellm:
    clients:
        main:
            base_uri: '%env(LITELLM_BASE_URI)%'
            api_key: '%env(LITELLM_API_KEY)%'
            default_model: assistant
```

Inject `LiteLlm\Client\LiteLlmClientInterface`. Named clients are services `litellm.client.<name>`; choose with Symfony's `#[Autowire(service: 'litellm.client.embeddings')]`.

See the [repository README](https://github.com/marakushev/litellm-php/blob/v0.1.0/README.md) for local Composer path installation. No Flex recipe is published. Complete documentation is distributed in `docs/` in release archives. MIT licensed.

## Installation

```sh
composer require litellm-php/symfony-bundle:^0.1
```

Development and issue tracking take place in the [main repository](https://github.com/marakushev/litellm-php).
