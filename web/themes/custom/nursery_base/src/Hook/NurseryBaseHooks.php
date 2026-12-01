<?php

declare(strict_types=1);

namespace Drupal\nursery_base\Hook;

use Drupal\Core\Cache\CacheableMetadata;
use Drupal\Core\Entity\Entity\EntityViewDisplay;
use Drupal\Core\Hook\Attribute\Hook;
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
