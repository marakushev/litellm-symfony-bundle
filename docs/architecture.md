# Architecture

Two independently installable Composer packages are developed in one repository. Package versions follow the same release number initially. The Bundle depends on `litellm-php/client:^0.1`; the client does not depend on FrameworkBundle, HttpKernel or the Bundle.

```text
Application
  └─ LiteLlmClientInterface
      └─ LiteLlmClient
          ├─ ChatResource ────────── ChatRequest / ChatResponse / ChatStream
          ├─ EmbeddingsResource ─── EmbeddingRequest / EmbeddingResponse
          └─ ModelsResource ─────── ModelList
              └─ HTTP Transport
                  └─ Symfony Contracts HttpClientInterface
                      └─ LiteLLM Proxy
```

The Bundle creates clients and the default interface alias. The shared transport sends JSON, applies authentication and options, maps HTTP failures and records technical log events. Streaming adds an incremental SSE decoder followed by per-event JSON decoding and typed deltas. HTTP and SSE framing do not depend on model-specific behavior.

Requests expose stable typed fields and an `extra` escape hatch. Unknown response fields survive in decoded `toArray()` data. Tool definitions and JSON schemas use native PHP data structures rather than an extensive schema class hierarchy. Provider-specific usage details are available in raw usage data.

No conversations, tool execution, provider routing, model fallback, spending limits or caches are kept in PHP. This keeps the client suitable for long-running Symfony workers and plain PHP scripts.

Compatibility: PHP ^8.2; Symfony components ^7.4 or ^8.0. CI tests Symfony 7.4 on PHP 8.2–8.5 and Symfony 8 on PHP 8.4–8.5. Dependency resolution must also satisfy the PHP constraints of Symfony itself. HTTP contracts 3.x provide the transport boundary; no second PSR-18 adapter is needed for 0.1.0.

Before 1.0, minor versions may change public APIs; patches remain backward-compatible. Code in `Internal` and `Http`, marked `@internal`, is implementation detail. The resource and DTO APIs are public.
