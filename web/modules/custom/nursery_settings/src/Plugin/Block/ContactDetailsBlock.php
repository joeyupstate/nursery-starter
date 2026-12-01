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
 * Address (linked to Google Maps), phone and email from the business details.
 */
#[Block(
  id: 'nursery_contact_details',
  admin_label: new TranslatableMarkup('Contact details (address, phone, email)'),
  category: new TranslatableMarkup('Nursery Starter'),
)]
final class ContactDetailsBlock extends BlockBase implements ContainerFactoryPluginInterface {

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
    // "Raleigh, NC 27603", skipping whichever parts are blank.
    $locality = implode(', ', array_filter([
      $address['city'],
      trim($address['state'] . ' ' . $address['zip']),
    ]));
    $phone = trim((string) $config->get('phone'));
    $email = trim((string) $config->get('email'));

    $build = [];
    if ($address['street'] !== '' || $locality !== '' || $phone !== '' || $email !== '') {
      $query = implode(', ', array_filter([$address['street'], $locality]));
      $build = [
        '#theme' => 'nursery_contact_details',
        '#street' => $address['street'],
        '#locality' => $locality,
        '#map_url' => Url::fromUri('https://www.google.com/maps/search/', [
          'query' => ['api' => 1, 'query' => $query],
        ])->toString(),
        '#phone' => $phone,
        '#tel' => $phone !== '' ? CallUsBlock::telHref($phone) : NULL,
        '#email' => $email,
      ];
    }
    CacheableMetadata::createFromObject($config)->applyTo($build);
    return $build;
  }

}
