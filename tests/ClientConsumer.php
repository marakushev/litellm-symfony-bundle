<?php

declare(strict_types=1);

namespace LiteLlm\Bundle\Tests;

use LiteLlm\Client\LiteLlmClientInterface;

final readonly class ClientConsumer
{
    public function __construct(public LiteLlmClientInterface $client)
    {
    }
}
