<?php

declare(strict_types=1);

namespace Drupal\nursery_base\Plugin\Layout;

use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Layout\LayoutDefault;

/**
 * Base for "band" layouts: a full-width section with a choice of background.
 *
 * Adds the class layout--band-{background}; colors come from the
 * --band-*-bg tokens (see layout.scss).
 */
abstract class BandLayoutBase extends LayoutDefault {

  /**
   * Background options: config value => label. Colors come from tokens.
   */
  protected const BACKGROUNDS = [
    'none' => 'Page background',
    'surface' => 'Light (surface color)',
    'primary' => 'Dark (brand color)',
  ];

  /**
   * {@inheritdoc}
   */
  public function defaultConfiguration(): array {
    return parent::defaultConfiguration() + [
      'background' => 'surface',
    ];
  }

  /**
   * {@inheritdoc}
   */
  public function buildConfigurationForm(array $form, FormStateInterface $form_state): array {
    $form = parent::buildConfigurationForm($form, $form_state);
    $form['background'] = [
      '#type' => 'select',
      '#title' => $this->t('Background'),
      '#options' => array_map(fn($label) => $this->t($label), static::BACKGROUNDS),
      '#default_value' => $this->configuration['background'],
    ];
    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function submitConfigurationForm(array &$form, FormStateInterface $form_state): void {
    parent::submitConfigurationForm($form, $form_state);
    $this->configuration['background'] = $form_state->getValue('background');
  }

  /**
   * {@inheritdoc}
   */
  public function build(array $regions): array {
    $build = parent::build($regions);
    $build['#attributes']['class'][] = 'layout--band';
    $build['#attributes']['class'][] = 'layout--band-' . $this->configuration['background'];
    return $build;
  }

}
