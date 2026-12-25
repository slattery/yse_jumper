<?php

declare(strict_types=1);

namespace Drupal\yse_jumper\Hook;

use Drupal\Core\Hook\Attribute\Hook;
use Drupal\Core\Routing\RouteMatchInterface;
use Drupal\Core\StringTranslation\StringTranslationTrait;
use Drupal\Core\Url;

/**
 * Hook implementations for yse_jumper.
 */
class YseJumperHooks {

  use StringTranslationTrait;

  /**
   * Implements hook_help().
   */
  #[Hook('help')]
  public function help(string $route_name, RouteMatchInterface $route_match): ?string {
    if ($route_name !== 'help.page.yse_jumper') {
      return NULL;
    }
    $topic = Url::fromRoute('help.help_topic', ['id' => 'yse_jumper.jump_links']);
    return '<h2>' . $this->t('About') . '</h2>'
      . '<p>' . $this->t('The YSE Jumper module gives each paragraph an ID to link to, and gives paragraph templates the path of the page the paragraph is on. See <a href=":topic">Linking to a paragraph on a page</a> for details.', [':topic' => $topic->toString()]) . '</p>';
  }

}
