<?php

declare(strict_types=1);

namespace Drupal\hn_style_formatter\Hook;

use Drupal\Core\Hook\Attribute\Hook;
use Drupal\Core\Routing\RouteMatchInterface;
use Drupal\Core\StringTranslation\StringTranslationTrait;
use Drupal\Core\Url;

/**
 * Hook implementations for hn_style_formatter.
 */
class HnStyleFormatterHooks {

  use StringTranslationTrait;

  /**
   * Implements hook_help().
   */
  #[Hook('help')]
  public function help(string $route_name, RouteMatchInterface $route_match): ?string {
    if ($route_name !== 'help.page.hn_style_formatter') {
      return NULL;
    }
    $topic = Url::fromRoute('help.help_topic', ['id' => 'hn_style_formatter.link_list']);
    return '<h2>' . $this->t('About') . '</h2>'
      . '<p>' . $this->t('The HN Style Formatter module shows formatted text as plain text with numbered links, and lists the link addresses below it. See <a href=":topic">Showing text with a list of links</a> for details.', [':topic' => $topic->toString()]) . '</p>';
  }

}
