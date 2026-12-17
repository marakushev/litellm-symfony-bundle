<?php

declare(strict_types=1);

namespace LiteLlm\Bundle\Tests;

use LiteLlm\Client\Chat\ChatRequest;
use LiteLlm\Client\Chat\Message;
use LiteLlm\Client\LiteLlmClientInterface;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Config\Definition\Exception\InvalidConfigurationException;

final class LiteLlmBundleTest extends TestCase
{
    public function testContainerAutowiringNamedClientsDefaultsAndCustomTransport(): void
    {
        $kernel = new TestKernel([
            'default_client' => 'main',
            'clients' => [
                'main' => ['base_uri' => 'https://proxy.test/v1', 'api_key' => '%env(LITELLM_TEST_KEY)%', 'default_model' => 'assistant', 'http_client' => 'test.transport'],
                'embeddings' => ['base_uri' => 'https://second.test/v1', 'api_key' => 'second-key', 'default_model' => 'embed', 'http_client' => 'test.transport', 'logger' => null],
            ],
        ]);
        $_ENV['LITELLM_TEST_KEY'] = 'env-key';
        try {
            $kernel->boot();
            $container = $kernel->getContainer();
            $consumer = $container->get('test.consumer');
            self::assertInstanceOf(ClientConsumer::class, $consumer);
            self::assertInstanceOf(LiteLlmClientInterface::class, $consumer->client);
            $result = $consumer->client->chat()->create(new ChatRequest([Message::user('Hi')]));
            self::assertSame('Привет', $result->firstChoice()->message->text());
            $named = $container->get('test.named_consumer');
            self::assertNotSame($consumer->client, $named->client);
            self::assertSame('Привет', $named->client->chat()->create(new ChatRequest([Message::user('Hi')]))->firstChoice()->message->text());
        } finally {
            $kernel->shutdown();
            unset($_ENV['LITELLM_TEST_KEY']);
        }
    }

    public function testDefaultFrameworkHttpClientServiceIsUsable(): void
    {
        $kernel = new TestKernel(['clients' => ['main' => ['base_uri' => 'https://proxy.test/v1', 'api_key' => 'key']]]);
        try {
            $kernel->boot();
            self::assertInstanceOf(LiteLlmClientInterface::class, $kernel->getContainer()->get('test.consumer')->client);
        } finally {
            $kernel->shutdown();
        }
    }

    public function testUnknownDefaultClientFailsAtCompilation(): void
    {
        $kernel = new TestKernel(['default_client' => 'missing', 'clients' => ['main' => ['base_uri' => 'https://proxy.test/v1', 'api_key' => 'key']]]);
        try {
            $this->expectException(\InvalidArgumentException::class);
            $kernel->boot();
        } finally {
            $kernel->shutdown();
        }
    }

    public function testInvalidTimeoutFailsAtCompilation(): void
    {
        $kernel = new TestKernel(['clients' => ['main' => ['base_uri' => 'https://proxy.test/v1', 'api_key' => 'key', 'timeout' => -1]]]);
        try {
            $this->expectException(InvalidConfigurationException::class);
            $kernel->boot();
        } finally {
            $kernel->shutdown();
        }
    }

    public function testMissingRequiredKeyFailsAtCompilation(): void
    {
        $kernel = new TestKernel(['clients' => ['main' => ['base_uri' => 'https://proxy.test/v1']]]);
        try {
            $this->expectException(InvalidConfigurationException::class);
            $kernel->boot();
        } finally {
            $kernel->shutdown();
        }
    }

    public function testInvalidClientNameFailsAtCompilation(): void
    {
        $kernel = new TestKernel(['default_client' => 'bad.name', 'clients' => ['bad.name' => ['base_uri' => 'https://proxy.test/v1', 'api_key' => 'key']]]);
        try {
            $this->expectException(\InvalidArgumentException::class);
            $kernel->boot();
        } finally {
            $kernel->shutdown();
        }
    }
}
