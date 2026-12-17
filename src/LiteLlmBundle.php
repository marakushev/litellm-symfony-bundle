<?php

declare(strict_types=1);

namespace LiteLlm\Bundle;

use LiteLlm\Client\LiteLlmClient;
use LiteLlm\Client\LiteLlmClientInterface;
use Symfony\Component\Config\Definition\Configurator\DefinitionConfigurator;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use Symfony\Component\DependencyInjection\Reference;
use Symfony\Component\HttpKernel\Bundle\AbstractBundle;

final class LiteLlmBundle extends AbstractBundle
{
    protected string $extensionAlias = 'litellm';

    public function configure(DefinitionConfigurator $definition): void
    {
        $definition->rootNode()
            ->children()
                ->scalarNode('default_client')->defaultValue('main')->cannotBeEmpty()->end()
                ->arrayNode('clients')
                    ->isRequired()->requiresAtLeastOneElement()->useAttributeAsKey('name')
                    ->arrayPrototype()
                        ->children()
                            ->scalarNode('base_uri')->isRequired()->cannotBeEmpty()->end()
                            ->scalarNode('api_key')->isRequired()->cannotBeEmpty()->end()
                            ->scalarNode('default_model')->defaultNull()->end()
                            ->floatNode('timeout')->min(0.001)->defaultValue(60.0)->end()
                            ->floatNode('max_duration')->min(0.001)->defaultValue(180.0)->end()
                            ->scalarNode('http_client')->defaultValue('http_client')->cannotBeEmpty()->end()
                            ->scalarNode('logger')->defaultValue('logger')->end()
                        ->end()
                    ->end()
                ->end()
            ->end();
    }

    /** @param array<string, mixed> $config */
    public function loadExtension(array $config, ContainerConfigurator $container, ContainerBuilder $builder): void
    {
        if (!isset($config['clients'][$config['default_client']])) {
            throw new \InvalidArgumentException('litellm.default_client must refer to a configured client.');
        }
        foreach ($config['clients'] as $name => $settings) {
            if (!preg_match('/^[a-zA-Z][a-zA-Z0-9_]*$/D', (string) $name)) {
                throw new \InvalidArgumentException('LiteLLM client names must start with a letter and contain only letters, digits and underscores.');
            }
            $builder->register('litellm.client.' . $name, LiteLlmClient::class)
                ->setArguments([
                    $settings['base_uri'],
                    $settings['api_key'],
                    new Reference($settings['http_client']),
                    $settings['default_model'],
                    $settings['timeout'],
                    $settings['max_duration'],
                    $settings['logger'] === null ? null : new Reference($settings['logger'], ContainerInterface::NULL_ON_INVALID_REFERENCE),
                ]);
        }
        $builder->setAlias(LiteLlmClientInterface::class, 'litellm.client.' . $config['default_client']);
    }
}
