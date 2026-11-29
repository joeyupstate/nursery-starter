<?php

declare(strict_types=1);

namespace Drupal\nursery_settings\Plugin\Block;

use Drupal\Core\Block\Attribute\Block;
use Drupal\Core\Block\BlockBase;
use Drupal\Core\Cache\CacheableMetadata;
use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Plugin\ContainerFactoryPluginInterface;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * "Call Us Now!" tap-to-call link built from the business details settings.
 */
#[Block(
  id: 'nursery_call_us',
  admin_label: new TranslatableMarkup('Call us (phone number)'),
  category: new TranslatableMarkup('Nursery Starter'),
)]
final class CallUsBlock extends BlockBase implements ContainerFactoryPluginInterface {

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
    $phone = trim((string) $config->get('phone'));
    if ($phone !== '') {
      $build = [
        '#theme' => 'nursery_call_us',
        '#label' => $config->get('call_label'),
        '#phone' => $phone,
        '#tel' => self::telHref($phone),
      ];
    }
    CacheableMetadata::createFromObject($config)->applyTo($build);
    return $build;
  }

  /**
   * Converts a displayed phone number into a tel: URI.
   *
   * Assumes North American numbers when 10 digits are given.
   */
  public static function telHref(string $phone): string {
    $digits = preg_replace('/\D+/', '', $phone);
    if (strlen($digits) === 10) {
      $digits = '1' . $digits;
    }
    return 'tel:+' . $digits;
  }

}
