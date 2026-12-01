<?php

declare(strict_types=1);

namespace Drupal\nursery_settings\Plugin\Block;

use Drupal\Core\Block\Attribute\Block;
use Drupal\Core\Block\BlockBase;
use Drupal\Core\Cache\CacheableMetadata;
use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Plugin\ContainerFactoryPluginInterface;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\nursery_settings\SocialNetworks;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Social media icon links from the business details.
 */
#[Block(
  id: 'nursery_social_links',
  admin_label: new TranslatableMarkup('Social media links'),
  category: new TranslatableMarkup('Nursery Starter'),
)]
final class SocialLinksBlock extends BlockBase implements ContainerFactoryPluginInterface {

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
    $social = (array) $config->get('social');
    $links = [];
    foreach (SocialNetworks::NAMES as $network => $name) {
      $url = trim((string) ($social[$network] ?? ''));
      if ($url !== '') {
        $links[] = [
          'network' => $network,
          'label' => $this->t('@site on @network', [
            '@site' => $this->configFactory->get('system.site')->get('name'),
            '@network' => $name,
          ]),
          'url' => $url,
        ];
      }
    }
    $build = $links ? ['#theme' => 'nursery_social_links', '#links' => $links] : [];
    CacheableMetadata::createFromObject($config)
      ->addCacheableDependency($this->configFactory->get('system.site'))
      ->applyTo($build);
    return $build;
  }

}
