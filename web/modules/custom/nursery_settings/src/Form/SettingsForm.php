<?php

declare(strict_types=1);

namespace Drupal\nursery_settings\Form;

use Drupal\Core\Form\ConfigFormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Form\RedundantEditableConfigNamesTrait;

/**
 * Business details form: the values clients edit without touching code.
 */
final class SettingsForm extends ConfigFormBase {

  use RedundantEditableConfigNamesTrait;

  /**
   * {@inheritdoc}
   */
  public function getFormId(): string {
    return 'nursery_settings_settings';
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state): array {
    $form['contact'] = [
      '#type' => 'fieldset',
      '#title' => $this->t('Contact details'),
    ];
    $form['contact']['phone'] = [
      '#type' => 'tel',
      '#title' => $this->t('Phone number'),
      '#description' => $this->t('Shown as typed, for example (919) 555-0142. Visitors on phones can tap it to call.'),
      '#config_target' => 'nursery_settings.settings:phone',
    ];
    $form['contact']['email'] = [
      '#type' => 'email',
      '#title' => $this->t('Public email address'),
      '#config_target' => 'nursery_settings.settings:email',
    ];

    $form['header'] = [
      '#type' => 'fieldset',
      '#title' => $this->t('Header calls to action'),
    ];
    $form['header']['call_label'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Call text'),
      '#description' => $this->t('Shown before the phone number, for example "Call Us Now!".'),
      '#config_target' => 'nursery_settings.settings:call_label',
    ];
    $form['header']['quote_label'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Header button label'),
      '#description' => $this->t('The accent button at the top right, for example "Free Quote" or "Shop Now".'),
      '#config_target' => 'nursery_settings.settings:quote_label',
    ];
    $form['header']['quote_url'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Header button link'),
      '#description' => $this->t('A site path such as /contact, or a full URL starting with https://.'),
      '#config_target' => 'nursery_settings.settings:quote_url',
    ];
    $form['header']['quote_icon'] = [
      '#type' => 'select',
      '#title' => $this->t('Header button icon'),
      '#options' => [
        'quote' => $this->t('Clipboard (quotes)'),
        'shop' => $this->t('Shopping bag (shop)'),
        'none' => $this->t('No icon'),
      ],
      '#config_target' => 'nursery_settings.settings:quote_icon',
    ];

    return parent::buildForm($form, $form_state);
  }

  /**
   * {@inheritdoc}
   */
  public function validateForm(array &$form, FormStateInterface $form_state): void {
    $url = trim((string) $form_state->getValue('quote_url'));
    if ($url !== '' && !str_starts_with($url, '/') && !preg_match('#^https?://#', $url)) {
      $form_state->setErrorByName('quote_url', $this->t('The quote link must start with / or https://.'));
    }
    $phone = trim((string) $form_state->getValue('phone'));
    if ($phone !== '' && strlen(preg_replace('/\D+/', '', $phone)) < 7) {
      $form_state->setErrorByName('phone', $this->t('Enter a complete phone number.'));
    }
    parent::validateForm($form, $form_state);
  }

}
