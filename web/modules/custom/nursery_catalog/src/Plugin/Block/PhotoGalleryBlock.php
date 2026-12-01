<?php

declare(strict_types=1);

namespace Drupal\nursery_catalog\Plugin\Block;

use Drupal\Component\Utility\Html;
use Drupal\Core\Block\Attribute\Block;
use Drupal\Core\Block\BlockBase;
use Drupal\Core\Cache\CacheableMetadata;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Plugin\ContainerFactoryPluginInterface;
use Drupal\Core\Routing\RouteProviderInterface;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\Core\Url;
use Drupal\file\FileInterface;
use Drupal\image\ImageStyleInterface;
use Drupal\image\Plugin\Field\FieldType\ImageItem;
use Drupal\media\MediaInterface;
use Drupal\node\NodeInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Photo gallery: Gallery photo media as a masonry grid.
 *
 * Filter buttons come from the photos' Setting terms; each photo opens in a
 * lightbox; photos with a Before photo show a before/after slider; the
 * plants shown link to the plant's row on the plant showcase page.
 */
#[Block(
  id: 'nursery_photo_gallery',
  admin_label: new TranslatableMarkup('Photo gallery'),
  category: new TranslatableMarkup('Nursery Starter'),
)]
final class PhotoGalleryBlock extends BlockBase implements ContainerFactoryPluginInterface {

  /**
   * Image styles: grid image (and its 2x), lightbox image.
   */
  private const GRID_STYLE = 'max_650x650';
  private const LARGE_STYLE = 'max_1300x1300';

  public function __construct(
    array $configuration,
    $plugin_id,
    $plugin_definition,
    private readonly EntityTypeManagerInterface $entityTypeManager,
    private readonly RouteProviderInterface $routeProvider,
  ) {
    parent::__construct($configuration, $plugin_id, $plugin_definition);
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container, array $configuration, $plugin_id, $plugin_definition): self {
    return new self(
      $configuration,
      $plugin_id,
      $plugin_definition,
      $container->get('entity_type.manager'),
      $container->get('router.route_provider'),
    );
  }

  /**
   * {@inheritdoc}
   */
  public function defaultConfiguration(): array {
    return [
      'heading' => '',
      'intro' => '',
      'setting' => '',
      'filters' => TRUE,
      'limit' => 0,
    ] + parent::defaultConfiguration();
  }

  /**
   * {@inheritdoc}
   */
  public function blockForm($form, FormStateInterface $form_state): array {
    $form['heading'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Heading'),
      '#default_value' => $this->configuration['heading'],
    ];
    $form['intro'] = [
      '#type' => 'textarea',
      '#title' => $this->t('Intro'),
      '#rows' => 2,
      '#default_value' => $this->configuration['intro'],
    ];
    $options = ['' => $this->t('- All photos -')];
    foreach ($this->entityTypeManager->getStorage('taxonomy_term')->loadTree('gallery_setting') as $term) {
      $options[$term->tid] = $term->name;
    }
    $form['setting'] = [
      '#type' => 'select',
      '#title' => $this->t('Show'),
      '#options' => $options,
      '#default_value' => $this->configuration['setting'],
    ];
    $form['filters'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Show filter buttons (one per setting)'),
      '#default_value' => $this->configuration['filters'],
      '#states' => ['visible' => [':input[name="settings[setting]"]' => ['value' => '']]],
    ];
    $form['limit'] = [
      '#type' => 'number',
      '#title' => $this->t('Number of photos'),
      '#description' => $this->t('0 shows all, newest first.'),
      '#min' => 0,
      '#default_value' => $this->configuration['limit'],
    ];
    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function blockSubmit($form, FormStateInterface $form_state): void {
    $this->configuration['heading'] = trim((string) $form_state->getValue('heading'));
    $this->configuration['intro'] = trim((string) $form_state->getValue('intro'));
    $this->configuration['setting'] = (string) $form_state->getValue('setting');
    $this->configuration['filters'] = (bool) $form_state->getValue('filters');
    $this->configuration['limit'] = max(0, (int) $form_state->getValue('limit'));
  }

  /**
   * {@inheritdoc}
   */
  public function build(): array {
    $media_storage = $this->entityTypeManager->getStorage('media');
    $query = $media_storage->getQuery()
      ->accessCheck(TRUE)
      ->condition('bundle', 'gallery_photo')
      ->condition('status', 1)
      ->sort('created', 'DESC')
      ->sort('mid', 'DESC');
    if ($this->configuration['setting'] !== '') {
      $query->condition('field_gallery_setting', $this->configuration['setting']);
    }
    if ($this->configuration['limit']) {
      $query->range(0, $this->configuration['limit']);
    }

    $cacheability = (new CacheableMetadata())->addCacheTags(['media_list', 'media_list:gallery_photo']);
    $styles = $this->entityTypeManager->getStorage('image_style')->loadMultiple([self::GRID_STYLE, self::LARGE_STYLE]);
    if (count($styles) < 2) {
      return [];
    }
    foreach ($styles as $style) {
      $cacheability->addCacheableDependency($style);
    }
    $grid = $styles[self::GRID_STYLE];
    $large = $styles[self::LARGE_STYLE];

    $items = [];
    $settings = [];
    foreach ($media_storage->loadMultiple($query->execute()) as $media) {
      assert($media instanceof MediaInterface);
      $cacheability->addCacheableDependency($media);
      $photo = $this->image($media->get('field_media_image')->first(), $grid, $large);
      if (!$photo) {
        continue;
      }

      $setting = $media->get('field_gallery_setting')->entity;
      if ($setting) {
        $cacheability->addCacheableDependency($setting);
        $settings[$setting->id()] ??= [
          'id' => 'setting-' . $setting->id(),
          'label' => $setting->label(),
          'weight' => (int) $setting->getWeight(),
          'count' => 0,
        ];
        $settings[$setting->id()]['count']++;
      }

      $plants = [];
      foreach ($media->get('field_plants_shown')->referencedEntities() as $plant) {
        assert($plant instanceof NodeInterface);
        $cacheability->addCacheableDependency($plant);
        if ($plant->isPublished()) {
          $plants[] = ['label' => $plant->label(), 'url' => $this->plantUrl($plant)];
        }
      }

      $before_item = $media->get('field_before_photo')->first();
      $items[] = $photo + [
        'id' => 'photo-' . $media->id(),
        'caption' => (string) $media->get('field_caption')->value,
        'setting' => $setting ? 'setting-' . $setting->id() : '',
        'setting_label' => $setting ? $setting->label() : '',
        'plants' => $plants,
        'before' => $before_item instanceof ImageItem ? $this->image($before_item, $grid, $large) : NULL,
      ];
    }

    uasort($settings, fn ($a, $b) => $a['weight'] <=> $b['weight']);
    $show_filters = $this->configuration['filters'] && $this->configuration['setting'] === '' && count($settings) > 1;

    $build = [
      '#theme' => 'nursery_photo_gallery',
      '#heading' => $this->configuration['heading'],
      '#intro' => $this->configuration['intro'],
      '#filters' => $show_filters ? array_values(array_map(fn ($s) => array_diff_key($s, ['weight' => 0]), $settings)) : [],
      '#items' => $items,
    ];
    $cacheability->applyTo($build);
    return $build;
  }

  /**
   * Grid and lightbox URLs, size and alt text for an image field item.
   *
   * @return array{src: string, src_2x: string, large: string, width: int|null, height: int|null, alt: string}|null
   *   NULL when the file is missing.
   */
  private function image(?ImageItem $item, ImageStyleInterface $grid, ImageStyleInterface $large): ?array {
    $file = $item?->entity;
    if (!$file instanceof FileInterface) {
      return NULL;
    }
    $uri = $file->getFileUri();
    $dimensions = ['width' => $item->width, 'height' => $item->height];
    $grid->transformDimensions($dimensions, $uri);
    return [
      'src' => $grid->buildUrl($uri),
      'src_2x' => $large->buildUrl($uri),
      'large' => $large->buildUrl($uri),
      'width' => $dimensions['width'] ? (int) $dimensions['width'] : NULL,
      'height' => $dimensions['height'] ? (int) $dimensions['height'] : NULL,
      'alt' => (string) $item->alt,
    ];
  }

  /**
   * The plant's row on the showcase page (/plants#windmill-palm), if any.
   */
  private function plantUrl(NodeInterface $plant): string {
    if ($this->routeProvider->getRoutesByNames(['view.plant_showcase.page_1'])) {
      return Url::fromRoute('view.plant_showcase.page_1', [], ['fragment' => Html::getClass($plant->label())])->toString();
    }
    return $plant->toUrl()->toString();
  }

  /**
   * {@inheritdoc}
   */
  public function calculateDependencies(): array {
    $dependencies = parent::calculateDependencies();
    $dependencies['config'][] = 'media.type.gallery_photo';
    $dependencies['config'][] = 'image.style.' . self::GRID_STYLE;
    $dependencies['config'][] = 'image.style.' . self::LARGE_STYLE;
    if ($this->configuration['setting'] !== '' && ($term = $this->entityTypeManager->getStorage('taxonomy_term')->load($this->configuration['setting']))) {
      $dependencies['content'][] = $term->getConfigDependencyName();
    }
    return $dependencies;
  }

}
