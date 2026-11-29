<?php

declare(strict_types=1);

namespace Drupal\nursery_settings\Plugin\Block;

use Drupal\Core\Block\Attribute\Block;
use Drupal\Core\Block\BlockBase;
use Drupal\Core\Cache\CacheableMetadata;
use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Plugin\ContainerFactoryPluginInterface;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\Core\Url;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * "Free Quote" button built from the business details settings.
 */
#[Block(
  id: 'nursery_quote_button',
  admin_label: new TranslatableMarkup('Quote button'),
  category: new TranslatableMarkup('Nursery Starter'),
)]
final class QuoteButtonBlock extends BlockBase implements ContainerFactoryPluginInterface {

  public function __construct(
    array $configuration,
    $plugin_id,
    $plugin_definition,
    private readonly ConfigFactoryInterface $configFactory,
  ) {
    parent::__construct($configuration, $plugin_id, $plugin_definition);
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container, array $configuration, $plugin_id, $plugin_definition): self {
    return new self($configuration, $plugin_id, $plugin_definition, $container->get('config.factory'));
  }

  /**
   * {@inheritdoc}
   */
  public function build(): array {
    $config = $this->configFactory->get('nursery_settings.settings');
    $build = [];
    $label = trim((string) $config->get('quote_label'));
    $path = trim((string) $config->get('quote_url'));
    if ($label !== '' && $path !== '') {
      $url = str_starts_with($path, '/') ? Url::fromUserInput($path) : Url::fromUri($path);
      $build = [
        '#theme' => 'nursery_quote_button',
        '#label' => $label,
        '#url' => $url->toString(),
        '#icon' => $config->get('quote_icon') ?? 'quote',
      ];
    }
    CacheableMetadata::createFromObject($config)->applyTo($build);
    return $build;
  }

}
