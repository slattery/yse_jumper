<?php

declare(strict_types=1);

namespace Drupal\yse_jumper_test\Hook;

use Drupal\Core\Hook\Attribute\Hook;
use Drupal\Core\Hook\Order\Order;

/**
 * Records the template variables of rendered paragraphs.
 */
class YseJumperTestHooks {

  /**
   * The variables of each rendered paragraph, by paragraph UUID.
   */
  public static array $variables = [];

  /**
   * Implements hook_preprocess_HOOK() for paragraph templates.
   */
  #[Hook('preprocess_paragraph', order: Order::Last)]
  public function preprocessParagraph(array &$variables): void {
    self::$variables[$variables['paragraph']->uuid()] = $variables;
  }

}
