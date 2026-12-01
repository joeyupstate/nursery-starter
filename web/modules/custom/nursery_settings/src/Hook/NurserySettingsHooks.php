<?php

declare(strict_types=1);

namespace Drupal\nursery_settings\Hook;

use Drupal\Core\Hook\Attribute\Hook;

/**
 * Hook implementations for nursery_settings.
 */
class NurserySettingsHooks {

  /**
   * Implements hook_theme().
   *
   * Themes can override these templates; nursery_base styles them.
   */
  #[Hook('theme')]
  public function theme(): array {
    return [
      'nursery_call_us' => [
        'variables' => ['label' => NULL, 'phone' => NULL, 'tel' => NULL],
      ],
      'nursery_quote_button' => [
        'variables' => ['label' => NULL, 'url' => NULL, 'icon' => 'quote'],
      ],
      'nursery_contact_details' => [
        'variables' => [
          'street' => NULL,
          'locality' => NULL,
          'map_url' => NULL,
          'phone' => NULL,
          'tel' => NULL,
          'email' => NULL,
          'hours' => [],
        ],
      ],
      'nursery_map' => [
        'variables' => ['embed_url' => NULL, 'map_url' => NULL, 'address' => NULL],
      ],
      'nursery_social_links' => [
        'variables' => ['links' => []],
      ],
    ];
  }

}
