<?php

declare(strict_types=1);

namespace Drupal\nursery_base\Plugin\Layout;

use Drupal\Core\Form\FormStateInterface;

/**
 * "Two columns (band)": two equal columns on a full-width colored band.
 *
 * Declared in nursery_base.layouts.yml.
 */
class TwoColumnBandLayout extends BandLayoutBase {

  /**
   * {@inheritdoc}
   */
  public function defaultConfiguration(): array {
    return parent::defaultConfiguration() + [
      'align' => 'start',
    ];
  }

  /**
   * {@inheritdoc}
   */
  public function buildConfigurationForm(array $form, FormStateInterface $form_state): array {
    $form = parent::buildConfigurationForm($form, $form_state);
    $form['align'] = [
      '#type' => 'select',
      '#title' => $this->t('Vertical alignment'),
      '#options' => [
        'start' => $this->t('Top'),
        'center' => $this->t('Middle'),
      ],
      '#default_value' => $this->configuration['align'],
    ];
    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function submitConfigurationForm(array &$form, FormStateInterface $form_state): void {
    parent::submitConfigurationForm($form, $form_state);
    $this->configuration['align'] = $form_state->getValue('align');
  }

  /**
   * {@inheritdoc}
   */
  public function build(array $regions): array {
    $build = parent::build($regions);
    $build['#attributes']['class'][] = 'layout--align-' . $this->configuration['align'];
    return $build;
  }

}
