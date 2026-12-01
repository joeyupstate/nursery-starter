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
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\file\FileInterface;
use Drupal\media\MediaInterface;
use Drupal\node\NodeInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Care guide: pick a plant from a row of photo tiles, see how to grow it.
 *
 * Each plant is rendered in the "Care guide" view mode, from the plant's
 * care fields (Cold hardiness, Soil, Planting, Watering and feeding, ...).
 */
#[Block(
  id: 'nursery_plant_care_guide',
  admin_label: new TranslatableMarkup('Plant care guide'),
  category: new TranslatableMarkup('Nursery Starter'),
)]
final class PlantCareGuideBlock extends BlockBase implements ContainerFactoryPluginInterface {

  /**
   * Image style for the picker thumbnails.
   */
  private const THUMBNAIL_STYLE = 'media_library';

  public function __construct(
    array $configuration,
    $plugin_id,
    $plugin_definition,
    private readonly EntityTypeManagerInterface $entityTypeManager,
  ) {
    parent::__construct($configuration, $plugin_id, $plugin_definition);
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container, array $configuration, $plugin_id, $plugin_definition): self {
    return new self($configuration, $plugin_id, $plugin_definition, $container->get('entity_type.manager'));
  }

  /**
   * {@inheritdoc}
   */
  public function defaultConfiguration(): array {
    return [
      'category' => '',
      'heading' => 'Choose your plant',
      'intro' => '',
    ] + parent::defaultConfiguration();
  }

  /**
   * {@inheritdoc}
   */
  public function blockForm($form, FormStateInterface $form_state): array {
    $options = ['' => $this->t('- All categories -')];
    $terms = $this->entityTypeManager->getStorage('taxonomy_term')->loadTree('plant_category');
    foreach ($terms as $term) {
      $options[$term->tid] = str_repeat('-', $term->depth) . $term->name;
    }
    $form['category'] = [
      '#type' => 'select',
      '#title' => $this->t('Plant category'),
      '#options' => $options,
      '#default_value' => $this->configuration['category'],
    ];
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
    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function blockSubmit($form, FormStateInterface $form_state): void {
    foreach (['category', 'heading', 'intro'] as $key) {
      $this->configuration[$key] = trim((string) $form_state->getValue($key));
    }
  }

  /**
   * {@inheritdoc}
   */
  public function build(): array {
    $node_storage = $this->entityTypeManager->getStorage('node');
    $query = $node_storage->getQuery()
      ->accessCheck(TRUE)
      ->condition('type', 'plant')
      ->condition('status', 1)
      ->sort('field_weight')
      ->sort('title');
    if ($this->configuration['category'] !== '') {
      $query->condition('field_plant_category', $this->configuration['category']);
    }

    $cacheability = (new CacheableMetadata())->addCacheTags(['node_list:plant']);
    $view_builder = $this->entityTypeManager->getViewBuilder('node');
    $style = $this->entityTypeManager->getStorage('image_style')->load(self::THUMBNAIL_STYLE);

    $plants = [];
    foreach ($node_storage->loadMultiple($query->execute()) as $node) {
      assert($node instanceof NodeInterface);
      $cacheability->addCacheableDependency($node);
      $thumbnail = NULL;
      $media = $node->get('field_plant_images')->entity;
      if ($media instanceof MediaInterface && $style) {
        $cacheability->addCacheableDependency($media)->addCacheableDependency($style);
        $file = $this->entityTypeManager->getStorage('file')->load($media->getSource()->getSourceFieldValue($media));
        if ($file instanceof FileInterface) {
          $thumbnail = $style->buildUrl($file->getFileUri());
        }
      }
      $plants[] = [
        'id' => 'care-' . Html::getClass($node->label()),
        'label' => $node->label(),
        'thumbnail' => $thumbnail,
        'panel' => $view_builder->view($node, 'care_guide'),
      ];
    }

    $build = [
      '#theme' => 'nursery_plant_care_guide',
      '#heading' => $this->configuration['heading'],
      '#intro' => $this->configuration['intro'],
      '#plants' => $plants,
    ];
    $cacheability->applyTo($build);
    return $build;
  }

  /**
   * {@inheritdoc}
   */
  public function calculateDependencies(): array {
    $dependencies = parent::calculateDependencies();
    $dependencies['config'][] = 'core.entity_view_display.node.plant.care_guide';
    if ($this->configuration['category'] !== '' && ($term = $this->entityTypeManager->getStorage('taxonomy_term')->load($this->configuration['category']))) {
      $dependencies['content'][] = $term->getConfigDependencyName();
    }
    return $dependencies;
  }

}
