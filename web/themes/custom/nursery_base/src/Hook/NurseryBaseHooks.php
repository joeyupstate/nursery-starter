<?php

declare(strict_types=1);

namespace Drupal\nursery_base\Hook;

use Drupal\Component\Utility\Html;
use Drupal\Core\Cache\CacheableMetadata;
use Drupal\Core\Entity\Entity\EntityViewDisplay;
use Drupal\Core\Hook\Attribute\Hook;
use Drupal\Core\Url;
use Drupal\layout_builder\Entity\LayoutEntityDisplayInterface;
use Drupal\node\NodeInterface;

/**
 * Hook implementations for the nursery_base theme.
 */
class NurseryBaseHooks {

  /**
   * Routes on which a Layout Builder node should render full width.
   */
  private const LAYOUT_BUILDER_ROUTES = [
    'entity.node.canonical',
    'entity.node.latest_version',
    'entity.node.revision',
    'layout_builder.overrides.node.view',
  ];

  /**
   * Implements hook_preprocess_page().
   *
   * Adds:
   * - site_name: for the footer copyright.
   * - is_layout_builder: whether the current node uses Layout Builder, so
   *   page.html.twig can render its sections as full-width bands.
   */
  #[Hook('preprocess_page')]
  public function preprocessPage(array &$variables): void {
    $site_config = \Drupal::config('system.site');
    $variables['site_name'] = $site_config->get('name');
    $cacheability = CacheableMetadata::createFromObject($site_config);

    $variables['is_layout_builder'] = FALSE;
    $route_match = \Drupal::routeMatch();
    $node = $route_match->getParameter('node');
    if ($node instanceof NodeInterface && in_array($route_match->getRouteName(), self::LAYOUT_BUILDER_ROUTES, TRUE)) {
      // collectRenderDisplay() applies the same fallback as rendering does:
      // "full" if customized, otherwise "default".
      $display = EntityViewDisplay::collectRenderDisplay($node, 'full');
      $cacheability->addCacheableDependency($display);
      $variables['is_layout_builder'] = $display instanceof LayoutEntityDisplayInterface
        && $display->isLayoutBuilderEnabled();
    }

    $cacheability->applyTo($variables);
  }

  /**
   * Implements hook_preprocess_block().
   *
   * Hero blocks: the page title block is hidden on the front page, so there
   * the hero heading becomes the page's <h1>.
   */
  #[Hook('preprocess_block')]
  public function preprocessBlock(array &$variables): void {
    if (($variables['plugin_id'] ?? '') === 'inline_block:hero') {
      $variables['hero_heading_level'] = \Drupal::service('path.matcher')->isFrontPage() ? 1 : 2;
      $variables['#cache']['contexts'][] = 'url.path.is_front';
    }
  }

  /**
   * Implements hook_preprocess_node().
   *
   * Plant "Showcase" view mode (the Palms page): adds plant_sizes, one entry
   * per container size the plant is sold in, in the order listed on the
   * plant:
   * - id: the size term ID.
   * - label: e.g. "15 gallon".
   * - photo: the plant's Plant photo tagged with that size, or (until one is
   *   added) its first untagged image, rendered in the Showcase view mode.
   * - has_photo: whether the photo really shows that size.
   * A plant with photos but no sizes gets one unlabeled entry.
   *
   * Showcase and "Care guide" view modes also get:
   * - plant_sun: the sun labels joined with commas.
   * - plant_anchor: the ID of the plant's showcase row, e.g. "windmill-palm".
   * - plant_shop_url (Care guide only): link to that row on the /plants page.
   */
  #[Hook('preprocess_node')]
  public function preprocessNode(array &$variables): void {
    $node = $variables['node'];
    if ($node->bundle() !== 'plant' || !in_array($variables['view_mode'], ['showcase', 'care_guide'], TRUE)) {
      return;
    }
    $cacheability = CacheableMetadata::createFromRenderArray($variables);
    $variables['plant_sun'] = $this->sunLabels($node);
    // Each showcase row has the plant's name as its ID (#windmill-palm).
    $variables['plant_anchor'] = Html::getClass($node->label());

    if ($variables['view_mode'] === 'care_guide') {
      // "See sizes and photos": the plant's row on the showcase page.
      $variables['plant_shop_url'] = NULL;
      if (\Drupal::service('router.route_provider')->getRoutesByNames(['view.plant_showcase.page_1'])) {
        $variables['plant_shop_url'] = Url::fromRoute('view.plant_showcase.page_1', [], ['fragment' => $variables['plant_anchor']])->toString();
      }
      $cacheability->applyTo($variables);
      return;
    }


    $media_view_builder = \Drupal::entityTypeManager()->getViewBuilder('media');

    $by_size = [];
    $fallback = NULL;
    foreach ($node->get('field_plant_images')->referencedEntities() as $media) {
      $access = $media->access('view', NULL, TRUE);
      $cacheability->addCacheableDependency($access);
      if (!$access->isAllowed()) {
        continue;
      }
      $size_id = $media->hasField('field_container_size') ? $media->get('field_container_size')->target_id : NULL;
      if ($size_id) {
        $by_size[$size_id] ??= $media;
      }
      else {
        $fallback ??= $media;
      }
    }
    $fallback ??= reset($by_size) ?: NULL;

    $sizes = [];
    foreach ($node->get('field_container_size')->referencedEntities() as $term) {
      $cacheability->addCacheableDependency($term);
      $media = $by_size[$term->id()] ?? $fallback;
      $sizes[] = [
        'id' => $term->id(),
        'label' => $term->label(),
        'photo' => $media ? $media_view_builder->view($media, 'showcase') : NULL,
        'has_photo' => isset($by_size[$term->id()]),
      ];
    }
    if (!$sizes && $fallback) {
      $sizes[] = [
        'id' => 'photo',
        'label' => NULL,
        'photo' => $media_view_builder->view($fallback, 'showcase'),
        'has_photo' => TRUE,
      ];
    }
    $variables['plant_sizes'] = $sizes;
    $cacheability->applyTo($variables);
  }

  /**
   * "Full sun, Part shade": labels of a plant's selected sun options.
   */
  private function sunLabels(NodeInterface $node): string {
    $sun_options = $node->get('field_sun')->getSetting('allowed_values');
    return implode(', ', array_map(
      fn ($item) => $sun_options[$item['value']] ?? $item['value'],
      $node->get('field_sun')->getValue(),
    ));
  }

  /**
   * Implements hook_preprocess_views_view().
   *
   * Google reviews view: adds reviews_average and reviews_count, calculated
   * from every published Review (the view itself may show only the newest).
   */
  #[Hook('preprocess_views_view')]
  public function preprocessViewsView(array &$variables): void {
    if ($variables['view']->id() !== 'google_reviews') {
      return;
    }
    $result = \Drupal::entityQueryAggregate('node')
      ->accessCheck(TRUE)
      ->condition('type', 'review')
      ->condition('status', 1)
      ->aggregate('field_rating', 'AVG')
      ->aggregate('nid', 'COUNT')
      ->execute();
    $row = reset($result) ?: [];
    $variables['reviews_count'] = (int) ($row['nid_count'] ?? 0);
    $variables['reviews_average'] = round((float) ($row['field_rating_avg'] ?? 0), 1);
    $variables['#cache']['tags'][] = 'node_list:review';
  }

  /**
   * Implements hook_preprocess_image_widget().
   */
  #[Hook('preprocess_image_widget')]
  public function preprocessImageWidget(array &$variables): void {
    $data = &$variables['data'];
    // This prevents image widget templates from rendering preview container
    // HTML to users that do not have permission to access these previews.
    // @todo revisit in https://drupal.org/node/953034
    // @todo revisit in https://drupal.org/node/3114318
    if (isset($data['preview']['#access']) && $data['preview']['#access'] === FALSE) {
      unset($data['preview']);
    }
  }

}
