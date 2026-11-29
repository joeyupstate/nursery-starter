<?php

declare(strict_types=1);

namespace Drupal\nursery_base\Plugin\Layout;

use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Layout\LayoutDefault;

/**
 * "Benefit blurbs" section: an optional heading above a row of blurbs.
 *
 * Declared in nursery_base.layouts.yml. The heading is section
 * configuration so editors set it in "Configure section".
 */
class BenefitsLayout extends LayoutDefault {

  /**
   * {@inheritdoc}
   */
  public function defaultConfiguration(): array {
    return parent::defaultConfiguration() + ['heading' => ''];
  }

  /**
   * {@inheritdoc}
   */
  public function buildConfigurationForm(array $form, FormStateInterface $form_state): array {
    $form = parent::buildConfigurationForm($form, $form_state);
    $form['heading'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Heading'),
      '#description' => $this->t('Shown centered above the blurbs. Leave empty for no heading.'),
      '#default_value' => $this->configuration['heading'],
      '#maxlength' => 255,
      '#weight' => -10,
    ];
    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function submitConfigurationForm(array &$form, FormStateInterface $form_state): void {
    parent::submitConfigurationForm($form, $form_state);
    $this->configuration['heading'] = trim((string) $form_state->getValue('heading'));
  }

}
