<?php

declare(strict_types=1);

namespace Drupal\ubc_ckeditor_widgets\Hook;

use Drupal\Component\Utility\Color;
use Drupal\Core\Cache\CacheableMetadata;
use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Hook\Attribute\Hook;

/**
 * Hook implementations for ubc_ckeditor_widgets.
 */
class UbcCkeditorWidgetsHooks {

  private const SETTINGS_FIELDS = [
    'background_colors',
    'gap_styles',
    'padding_styles',
    'margin_styles',
    'table_styles',
    'three_column_layout_styles',
    'two_column_layout_styles',
    'width_styles',
  ];

  private const DEFAULT_VALUES = [
    'background_colors' => [
      ['label' => 'White', 'value' => 'bg-white'],
    ],
    'gap_styles' => [
      ['label' => 'Normal', 'value' => 'gap-6'],
    ],
    'padding_styles' => [
      ['label' => 'Normal', 'value' => 'p-6'],
    ],
    'margin_styles' => [
      ['label' => 'Normal', 'value' => 'my-6'],
    ],
    'table_styles' => [
      ['label' => 'None', 'value' => 'table--nostyle'],
    ],
    'three_column_layout_styles' => [
      ['label' => 'Equal Width', 'value' => 'align-equal'],
    ],
    'two_column_layout_styles' => [
      ['label' => 'Equal Width', 'value' => 'align-equal'],
    ],
    'width_styles' => [
      ['label' => 'Column width: Auto', 'value' => 'w-auto'],
    ],
  ];

  public function __construct(
    protected ConfigFactoryInterface $configFactory,
  ) {}

  /**
   * Implements hook_page_attachments_alter().
   *
   * @param array<string, mixed> $page
   */
  #[Hook('page_attachments_alter')]
  public function pageAttachmentsAlter(array &$page): void {
    // Attaches css assets globally.
    $page['#attached']['library'][] = 'ubc_ckeditor_widgets/ubc_ckeditor_widgets.ui';

    // Read config and add to drupalSettings.
    $config = $this->configFactory->get('ubc_ckeditor_widgets.settings');
    $settings = [];

    foreach (self::SETTINGS_FIELDS as $field) {
      $key_value_pairs = $config->get($field);
      $setting_key = $this->convertToCamelCase($field);

      if ($key_value_pairs) {
        // Parse the newline-separated value|key pairs.
        foreach (explode("\n", $key_value_pairs) as $pair) {
          if (!str_contains($pair, '|')) {
            continue;
          }
          [$value, $key] = explode('|', $pair, 2);
          $settings[$setting_key][] = [
            'label' => trim($key),
            'value' => trim($value),
          ];
        }
      }
      else {
        $settings[$setting_key] = self::DEFAULT_VALUES[$field];
      }
    }

    if (!empty($settings)) {
      $page['#attached']['drupalSettings']['ubcCkeditorWidgets'] = $settings;
    }

    // Output depends on this config, so bubble its cache tags.
    CacheableMetadata::createFromObject($config)->applyTo($page);
  }

  /**
   * Implements hook_page_attachments().
   *
   * @param array<string, mixed> $attachments
   */
  #[Hook('page_attachments')]
  public function pageAttachments(array &$attachments): void {
    $config = $this->configFactory->get('ubc_ckeditor_widgets.settings');

    // Map CSS variable names to configured colors (with defaults).
    $colors = [
      'color-primary' => $config->get('primary_color') ?? '#002145',
      'color-secondary' => $config->get('secondary_color') ?? '#e0e0e0',
      'color-tertiary' => $config->get('tertiary_color') ?? '#def1f8',
      'color-accent' => $config->get('accent_color') ?? '#003a79',
    ];

    $css_variables = [];
    foreach ($colors as $variable_name => $hex) {
      if ($hex && $rgb = Color::hexToRgb($hex)) {
        $rgb_string = implode(', ', $rgb);
        $css_variables[] = "--$variable_name: rgba($rgb_string, 1) !important;--unit-$variable_name:$rgb_string;";
      }
    }

    $attachments['#attached']['html_head'][] = [
      [
        '#type' => 'html_tag',
        '#tag' => 'style',
        '#value' => ':root {
        ' . implode(' ', $css_variables) . '
      }',
      ],
      'ubc_ckeditor_widgets_inline_styles',
    ];

    CacheableMetadata::createFromObject($config)->applyTo($attachments);
  }

  /**
   * Converts a snake_case string to camelCase.
   */
  protected function convertToCamelCase(string $string): string {
    return lcfirst(str_replace(' ', '', ucwords(str_replace('_', ' ', $string))));
  }

}