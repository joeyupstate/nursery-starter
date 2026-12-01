<?php

declare(strict_types=1);

namespace Drupal\nursery_catalog\Hook;

use Drupal\Core\Hook\Attribute\Hook;

/**
 * Hook implementations for nursery_catalog.
 */
class NurseryCatalogHooks {

  /**
   * Implements hook_theme().
   */
  #[Hook('theme')]
  public function theme(): array {
    return [
      // Plant care guide block. plants: a list of [id, label, thumbnail
      // (image URL or NULL), panel (the plant in the Care guide view mode)].
      'nursery_plant_care_guide' => [
        'variables' => ['heading' => NULL, 'intro' => NULL, 'plants' => []],
      ],
      // Photo gallery block. filters: list of [id, label, count]. items: list of
      // [id, src, src_2x, large, width, height, alt, caption, setting,
      // setting_label, plants (list of [label, url]), before (same image
      // keys, or NULL)].
      'nursery_photo_gallery' => [
        'variables' => ['heading' => NULL, 'intro' => NULL, 'filters' => [], 'items' => []],
      ],
    ];
  }

}
