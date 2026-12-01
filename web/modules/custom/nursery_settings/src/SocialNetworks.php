<?php

declare(strict_types=1);

namespace Drupal\nursery_settings;

/**
 * The social networks the business details form and footer icons support.
 *
 * Keys match the nursery_settings.settings:social config keys and the icons
 * in nursery-social-links.html.twig. Values are the visible network names.
 */
final class SocialNetworks {

  public const NAMES = [
    'facebook' => 'Facebook',
    'instagram' => 'Instagram',
    'youtube' => 'YouTube',
    'pinterest' => 'Pinterest',
    'tiktok' => 'TikTok',
    'x' => 'X (Twitter)',
  ];

}
