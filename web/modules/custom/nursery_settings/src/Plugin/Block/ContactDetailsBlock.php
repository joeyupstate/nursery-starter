<?php

declare(strict_types=1);

namespace Drupal\nursery_settings\Plugin\Block;

use Drupal\Core\Block\Attribute\Block;
use Drupal\Core\Block\BlockBase;
use Drupal\Core\Cache\CacheableMetadata;
use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Plugin\ContainerFactoryPluginInterface;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\Core\Url;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Address (linked to Google Maps), phone, email and, optionally, opening
 * hours from the business details.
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
  public function defaultConfiguration(): array {
    return ['show_hours' => FALSE] + parent::defaultConfiguration();
  }

  /**
   * {@inheritdoc}
   */
  public function blockForm($form, FormStateInterface $form_state): array {
    $form['show_hours'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Show opening hours'),
      '#description' => $this->t('From Business details.'),
      '#default_value' => $this->configuration['show_hours'],
    ];
    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function blockSubmit($form, FormStateInterface $form_state): void {
    $this->configuration['show_hours'] = (bool) $form_state->getValue('show_hours');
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
    $hours = $this->configuration['show_hours']
      ? array_values(array_filter(array_map('trim', preg_split('/\R/', (string) $config->get('hours')))))
      : [];

    $build = [];
    if ($address['street'] !== '' || $locality !== '' || $phone !== '' || $email !== '' || $hours) {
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
        '#hours' => $hours,
      ];
    }
    CacheableMetadata::createFromObject($config)->applyTo($build);
    return $build;
  }

}
