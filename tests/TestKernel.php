<?php

declare(strict_types=1);

namespace LiteLlm\Bundle\Tests;

use LiteLlm\Bundle\LiteLlmBundle;
use LiteLlm\Client\Tests\Fixtures;
use PHPUnit\Framework\TestCase;
use Symfony\Bundle\FrameworkBundle\FrameworkBundle;
use Symfony\Component\Config\Loader\LoaderInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Reference;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;
use Symfony\Component\HttpKernel\Kernel;

final class TestKernel extends Kernel
{
    private string $directory;

    public function __construct(private readonly array $litellmConfig)
    {
        parent::__construct('test', true);
        $this->directory = sys_get_temp_dir() . '/litellm-bundle-' . bin2hex(random_bytes(6));
    }

    public function registerBundles(): iterable
    {
        yield new FrameworkBundle();
        yield new LiteLlmBundle();
    }

    public function getCacheDir(): string
    {
        return $this->directory . '/cache';
    }

    public function getLogDir(): string
    {
        return $this->directory . '/log';
    }

    public function registerContainerConfiguration(LoaderInterface $loader): void
    {
        $loader->load(function (ContainerBuilder $container): void {
            $container->loadFromExtension('framework', ['secret' => 'test', 'http_client' => ['enabled' => true], 'handle_all_throwables' => true]);
            $container->loadFromExtension('litellm', $this->litellmConfig);
            $container->register('test.transport', MockHttpClient::class)
                ->setFactory([self::class, 'transport']);
            $container->register('test.consumer', ClientConsumer::class)->setAutowired(true)->setPublic(true);
            if (isset($this->litellmConfig['clients']['embeddings'])) {
                $container->register('test.named_consumer', ClientConsumer::class)
                    ->setArgument('$client', new Reference('litellm.client.embeddings'))->setPublic(true);
            }
        });
    }

    public static function transport(): MockHttpClient
    {
        return new MockHttpClient(static function ($method, $url, $options): MockResponse {
            $expected = str_contains($url, 'second.test') ? 'embed' : 'assistant';
            TestCase::assertSame($expected, json_decode($options['body'], true)['model']);
            TestCase::assertContains('Authorization: Bearer ' . ($expected === 'embed' ? 'second-key' : 'env-key'), $options['headers']);
            return new MockResponse(json_encode(Fixtures::chat()));
        });
    }
}
