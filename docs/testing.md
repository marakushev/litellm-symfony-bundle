# Testing

## Local checks

```sh
composer install
composer check
```

The default PHPUnit suites use Symfony MockHttpClient and real Symfony kernel/container compilation. They do not contact providers or need API keys. Tests cover request paths/headers/options, unknown fields, tools, structured output, multimodal input, embeddings, model listing, HTTP status mapping, malformed responses, SSE network fragmentation, UTF-8, tool fragments, usage, timeout, truncation and cleanup.

PHPStan runs at level 6. PHPDoc types are not treated as certain because public DTO constructors also validate values at runtime. PHP_CodeSniffer checks PSR-12. Composer manifests are validated separately.

## Real LiteLLM Proxy integration

The integration suite is opt-in locally and is a separate CI job. The Compose file pins the official LiteLLM **1.113.2** image by digest. It runs the actual Proxy in front of a deterministic OpenAI-compatible Python HTTP server, so there are no external provider calls or paid generations. Both containers use the same image, including its Python interpreter.

```sh
docker compose -f tests/integration/compose.yaml up -d --wait --wait-timeout 180
composer test:integration
docker compose -f tests/integration/compose.yaml down --volumes
```

The Proxy listens on `127.0.0.1:14000`, with the non-production fixture key `sk-integration-only-not-a-secret`. The upstream is only on the Compose network. Set `LITELLM_TEST_BASE_URI` if you deliberately run the fixture Proxy at a different address. The suite expects the fixture's models and answers, not an arbitrary production Proxy.

Checks exercise chat, multiple choices, streaming with usage, tools, JSON Schema, embeddings, model listing and authentication through LiteLLM itself. This verifies the PHP/Proxy protocol boundary; model quality, provider capability support and production policies require deployment-specific tests.

## GitHub Actions

`CI` runs reproducible locked quality checks, a PHP/Symfony dependency-resolution matrix and real-Proxy integration. Matrix jobs resolve current allowed dependencies. `Build release artifacts` checks the project and builds two package archives on a version tag or manual dispatch. It does not create GitHub releases, push mirror repositories or submit to Packagist.

## Verified locally

On PHP 8.2.33 with Symfony 7.4.26:

- `composer check`: 42 tests, 167 assertions; PHPStan level 6 and PSR-12 pass.
- `composer test:integration`: 6 tests, 16 assertions through LiteLLM 1.113.2.
- The built client installs in a clean Composer project without FrameworkBundle.
- Both package release manifests validate; the archive-only `version` field produces Composer's expected advisory.

The other PHP/Symfony combinations are configured in GitHub Actions and have not been executed locally.
