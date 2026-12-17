# Client API

## Requests and responses

`LiteLlmClient` implements `LiteLlmClientInterface`. Resource methods:

| Method | Return type |
| --- | --- |
| `chat()->create(ChatRequest, ?RequestOptions)` | `ChatResponse` |
| `chat()->stream(ChatRequest, ?RequestOptions)` | `ChatStream` |
| `embeddings()->create(EmbeddingRequest, ?RequestOptions)` | `EmbeddingResponse` |
| `models()->list(?RequestOptions)` | `ModelList` |

Requests and response DTOs are immutable. The client stores no conversation and can be reused across requests. Pass the entire relevant message history on each call.

`ChatRequest` supports `messages`, `model`, `temperature`, `maxCompletionTokens`, `n`, `tools`, `toolChoice`, `responseFormat`, `user`, `metadata` and `extra`. The model is required either in the request or as the client's default. `temperature: 0.0` and other explicit zero values are retained. The model determines valid sampling parameters; the client does not maintain a provider capability catalogue.

`extra` passes additional top-level JSON fields through, such as `seed`, `top_p`, `max_tokens`, `reasoning_effort` or LiteLLM-specific options. It cannot replace typed fields or `stream`. `stream_options` can be supplied through `extra`; otherwise streaming requests default to `include_usage: true`.

All response DTOs expose `toArray()` with unknown fields preserved. This is a decoded representation, not a byte-for-byte JSON copy. Top-level responses expose `headers` and `requestId` (first `x-request-id`, otherwise `x-litellm-call-id`). Response bodies and error data may contain sensitive application data; choose what to persist.

`ChatResponse` exposes `id`, `model`, `choices` and nullable `usage`. Each `Choice` has `index`, `message` and nullable `finishReason`. `message->text()` can be null for tools, refusal or non-text content; `message->toolCalls` and `message->refusal` are separate. `Usage` exposes nullable `promptTokens()`, `completionTokens()`, `totalTokens()` and `toArray()` for detailed provider fields.

## Tool calls

```php
use LiteLlm\Client\Chat\ChatRequest;
use LiteLlm\Client\Chat\Message;

$messages = [Message::user('What is the weather in Paris?')];
$response = $client->chat()->create(new ChatRequest(
    messages: $messages,
    tools: [[
        'type' => 'function',
        'function' => [
            'name' => 'weather',
            'description' => 'Read current weather for a city.',
            'parameters' => [
                'type' => 'object',
                'properties' => ['city' => ['type' => 'string']],
                'required' => ['city'],
                'additionalProperties' => false,
            ],
        ],
    ]],
    toolChoice: 'auto',
));

$message = $response->firstChoice()->message;
$messages[] = Message::assistant(
    $message->text(),
    array_map(static fn ($call) => $call->toArray(), $message->toolCalls),
);
foreach ($message->toolCalls as $call) {
    // Application: validate the function name and arguments and perform the operation.
    $arguments = json_decode($call->arguments, true, flags: JSON_THROW_ON_ERROR);
    $result = ['city' => $arguments['city'], 'temperature' => 20]; // Example result.
    $messages[] = Message::tool($call->id, json_encode($result, JSON_THROW_ON_ERROR));
}
```

The client never executes tools. Your application controls allowed operations, validation, loop limits and whether to send another request. A model may request multiple tools in one response.

## Structured output

```php
$request = new ChatRequest(
    messages: [Message::user('Extract the name from: Ada Lovelace')],
    responseFormat: [
        'type' => 'json_schema',
        'json_schema' => [
            'name' => 'person',
            'strict' => true,
            'schema' => [
                'type' => 'object',
                'properties' => ['name' => ['type' => 'string']],
                'required' => ['name'],
                'additionalProperties' => false,
            ],
        ],
    ],
);
```

For JSON mode use `responseFormat: ['type' => 'json_object']`. Supply appropriate instructions to the model. Check refusal and finish reason before parsing the returned text. Decoding JSON does not validate it against a schema. Use `(object) []` where JSON needs an empty object, for example an empty `properties` map; PHP encodes `[]` as an array.

## Images on input

```php
Message::user([
    ['type' => 'text', 'text' => 'Describe this picture.'],
    ['type' => 'image_url', 'image_url' => ['url' => 'https://example.com/image.png']],
]);
```

Data URLs can also be passed as strings. The client does not fetch or upload images.

## Embeddings and models

```php
use LiteLlm\Client\Embeddings\EmbeddingRequest;

$response = $client->embeddings()->create(new EmbeddingRequest(
    input: ['First document', 'Second document'],
    model: 'embeddings',
));
foreach ($response->data as $embedding) {
    $index = $embedding->index;
    $vector = $embedding->vector; // list<float>
}
foreach ($client->models()->list()->data as $model) {
    echo $model->id;
}
```

Embedding input is a string or a non-empty list of strings. Token-ID input and base64 embeddings are not supported in 0.1.0. `dimensions` is optional and model-dependent. Model listing reflects the API key's access and does not guarantee every feature is supported.

## Per-call options

```php
use LiteLlm\Client\RequestOptions;

$response = $client->chat()->create($request, new RequestOptions(
    timeout: 30,
    maxDuration: 120,
    headers: ['X-Correlation-ID' => 'job-123'],
    metadata: ['job_id' => '123'],
));
```

- `timeout` limits inactivity, including streaming; default 60 seconds.
- `maxDuration` limits total HTTP request duration; default 180 seconds.
- Per-call metadata merges over request metadata at the top level without mutating the request.
- Authorization, Accept, Content-Type and Host cannot be overridden through custom headers.
- Redirects are disabled. `baseUri` must be an HTTP(S) URL with no embedded credentials, query or fragment.

Use a LiteLLM virtual key as the API key; the client sends Bearer authorization.

## Streaming

`ChatStream` is `IteratorAggregate<int, ChatChunk>`, single-use, with `close()`, `isClosed()` and `requestId()` (available after iteration starts). It reads SSE without buffering the full response and closes on completion, failure and destruction. Always close explicitly in `finally` when stopping early, including when retaining the iterator.

`ChatChunk` has `id`, `model`, `choices`, nullable `usage` and `toArray()`. Each `DeltaChoice` has `index`, nullable `text`, `role`, `refusal`, `finishReason`, plus `toolCalls`. Each `ToolCallDelta` carries `index` and optional fragments of `id`, `name` and `arguments`. Group tool deltas by `(choice index, tool-call index)`, concatenate arguments and decode only after completion. Role-only and usage-only chunks are valid. No automatic stream-to-response assembler is provided in 0.1.0.

The parser handles LF, CRLF and CR, comments, multiple data lines and JSON/UTF-8 split across network chunks. An individual event is limited to 8 MiB. `[DONE]` completes the stream; missing termination is a protocol failure. A stream is never restarted after partial output.

## Errors and retries

All library runtime failures extend `LiteLlmException`:

| Exception | Meaning |
| --- | --- |
| `AuthenticationException` | HTTP 401 or 403 |
| `RateLimitException` | HTTP 429 |
| `ServerException` | HTTP 5xx |
| `ApiException` | Other HTTP failures or an error inside a successful SSE connection |
| `TransportException` | Network or timeout failure |
| `ProtocolException` | Invalid JSON, invalid response shape or truncated stream |

`ApiException` exposes `statusCode`, `requestId`, decoded `error` and the raw nullable `retryAfter` header. For an error inside SSE, `statusCode` is the connection's successful status (200). HTML error pages retain their HTTP status. Invalid request configuration throws `InvalidArgumentException`; reusing a stream throws `LogicException`.

**There are no automatic retries in the client.** A POST may already have triggered a billable generation before the connection failed. Prefer server-side retry/fallback configuration. A supplied HTTP client can implement a deliberate retry policy; its behavior is then the application's responsibility. Do not retry partially consumed streams.

The optional PSR-3 logger receives debug entries containing endpoint/method/stream or status/request ID. It does not receive API keys, base URLs, request/response bodies or upstream error messages. Exception messages likewise omit upstream error text; inspect `$exception->error` deliberately when needed. Chained transport exceptions retain the original HTTP-client diagnostic.
