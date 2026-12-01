<?php

declare(strict_types=1);

namespace Drupal\nursery_catalog\Plugin\Block;

use Drupal\Core\Block\Attribute\Block;
use Drupal\Core\Block\BlockBase;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Plugin\ContainerFactoryPluginInterface;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\views\Views;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * A list of plants from one category, as a card slider or showcase rows.
 *
 * Renders the block display of the featured_plants or plant_showcase view,
 * passing the chosen category as the view's argument, so the same views
 * serve every client and every category.
 */
#[Block(
  id: 'nursery_plant_list',
  admin_label: new TranslatableMarkup('Plant list'),
  category: new TranslatableMarkup('Nursery Starter'),
)]
final class PlantListBlock extends BlockBase implements ContainerFactoryPluginInterface {

  /**
   * Style => view ID. Each view has a "block_1" display.
   */
  private const VIEWS = [
    'slider' => 'featured_plants',
    'showcase' => 'plant_showcase',
  ];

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
      'style' => 'slider',
      'category' => '',
      'heading' => '',
    ] + parent::defaultConfiguration();
  }

  /**
   * {@inheritdoc}
   */
  public function blockForm($form, FormStateInterface $form_state): array {
    $form['style'] = [
      '#type' => 'radios',
      '#title' => $this->t('Style'),
      '#options' => [
        'slider' => $this->t('Slider: a swipeable row of photo cards'),
        'showcase' => $this->t('Rows: one plant per row with description and size picker'),
      ],
      '#default_value' => $this->configuration['style'],
    ];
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
      '#description' => $this->t('For example "Palms We Grow". Leave blank to use the title set on the view.'),
      '#default_value' => $this->configuration['heading'],
    ];
    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function blockSubmit($form, FormStateInterface $form_state): void {
    foreach (['style', 'category', 'heading'] as $key) {
      $this->configuration[$key] = trim((string) $form_state->getValue($key));
    }
  }

  /**
   * {@inheritdoc}
   */
  public function build(): array {
    $view = Views::getView(self::VIEWS[$this->configuration['style']] ?? self::VIEWS['slider']);
    if (!$view || !$view->access('block_1')) {
      return [];
    }
    $view->setDisplay('block_1');
    if ($this->configuration['heading'] !== '') {
      $view->display_handler->setOption('title', $this->configuration['heading']);
    }
    $args = $this->configuration['category'] !== '' ? [$this->configuration['category']] : [];
    return $view->executeDisplay('block_1', $args) ?? [];
  }

  /**
   * {@inheritdoc}
   */
  public function calculateDependencies(): array {
    $dependencies = parent::calculateDependencies();
    $view_id = self::VIEWS[$this->configuration['style']] ?? self::VIEWS['slider'];
    $dependencies['config'][] = "views.view.$view_id";
    if ($this->configuration['category'] !== '' && ($term = $this->entityTypeManager->getStorage('taxonomy_term')->load($this->configuration['category']))) {
      $dependencies['content'][] = $term->getConfigDependencyName();
    }
    return $dependencies;
  }

}
