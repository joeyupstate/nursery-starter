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
 * A Google map of the business address (no API key needed).
 *
 * The map loads from Google only when it scrolls near the screen
 * (loading="lazy"). Renders nothing when no address is set.
 */
#[Block(
  id: 'nursery_map',
  admin_label: new TranslatableMarkup('Map of the business address'),
  category: new TranslatableMarkup('Nursery Starter'),
)]
final class MapBlock extends BlockBase implements ContainerFactoryPluginInterface {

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
    $address = array_map(fn ($value) => trim((string) $value), (array) $config->get('address') + [
      'street' => '',
      'city' => '',
      'state' => '',
      'zip' => '',
    ]);
    // "4120 Tryon Rd, Raleigh, NC 27603", skipping blank parts.
    $query = implode(', ', array_filter([
      $address['street'],
      $address['city'],
      trim($address['state'] . ' ' . $address['zip']),
    ]));
    $build = [];
    if ($query !== '') {
      $build = [
        '#theme' => 'nursery_map',
        '#address' => $query,
        '#embed_url' => Url::fromUri('https://www.google.com/maps', [
          'query' => ['q' => $query, 'output' => 'embed', 'z' => 14],
        ])->toString(),
        '#map_url' => Url::fromUri('https://www.google.com/maps/search/', [
          'query' => ['api' => 1, 'query' => $query],
        ])->toString(),
      ];
    }
    CacheableMetadata::createFromObject($config)->applyTo($build);
    return $build;
  }

}
