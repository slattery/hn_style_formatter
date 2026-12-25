<?php

declare(strict_types=1);

namespace Drupal\hn_style_formatter\Plugin\Field\FieldFormatter;

use Drupal\Component\Utility\Html;
use Drupal\Core\Field\Attribute\FieldFormatter;
use Drupal\Core\Field\FieldItemListInterface;
use Drupal\Core\Field\FormatterBase;
use Drupal\Core\StringTranslation\TranslatableMarkup;

/**
 * Shows formatted text as plain text, with a numbered list of its links.
 */
#[FieldFormatter(
  id: 'hn_style_formatter',
  label: new TranslatableMarkup('Plain Text with Linklist'),
  field_types: [
    'text_long',
    'text_with_summary',
  ],
)]
class HnStyleFormatter extends FormatterBase {

  /**
   * XPath for the elements that start and end on a line of their own.
   */
  protected const BLOCKS = '//p | //div | //h1 | //h2 | //h3 | //h4 | //h5 | //h6 | //ul | //ol | //li | //dl | //dt | //dd | //blockquote | //pre | //table | //caption | //tr | //figure | //figcaption | //hr | //section | //article | //header | //footer | //aside | //address';

  /**
   * {@inheritdoc}
   */
  public function viewElements(FieldItemListInterface $items, $langcode): array {
    $elements = [];
    // Numbers keep counting across the field's values.
    $number = 0;
    foreach ($items as $delta => $item) {
      $lines = $this->toLines((string) $item->get('value')->getValue(), $number);
      $elements[$delta] = ['#markup' => implode('<br>', $lines)];
    }
    return $elements;
  }

  /**
   * Turns HTML into lines of text, followed by one line for each link.
   *
   * @param string $html
   *   The HTML.
   * @param int $number
   *   The number of the last link so far. Increased for each link found.
   *
   * @return string[]
   *   The lines, as HTML. Anchors that are not links are kept as they may be
   *   the target of a link.
   */
  protected function toLines(string $html, int &$number): array {
    // Without paragraphs or line breaks, new lines are the only separators.
    if (!preg_match('/<(p|br)\b/i', $html)) {
      $html = str_replace("\n", '<br>', $html);
    }
    $document = Html::load($html);
    $xpath = new \DOMXPath($document);

    // As in a browser, white space in the source is only a space. From here on
    // a new line in the text is a line break.
    foreach ($xpath->query('//text()') as $text) {
      $text->nodeValue = preg_replace('/[ \t\r\n\f]+/', ' ', $text->nodeValue);
    }
    foreach ($this->findElements($xpath, '//br') as $break) {
      $break->replaceWith("\n");
    }
    foreach ($this->findElements($xpath, self::BLOCKS) as $block) {
      $block->before("\n");
      $block->after("\n");
    }

    $list = [];
    foreach ($this->findElements($xpath, '//a[@href]') as $link) {
      $number++;
      $text = preg_replace('/\s*\n\s*/', ' ', trim($link->textContent, "\n"));
      $list[] = "[$number]: " . Html::escape($link->getAttribute('href'));
      $link->replaceWith("[$text][$number]");
    }

    $text = strip_tags(Html::serialize($document), '<a>');
    $lines = array_filter(array_map(fn ($line) => trim($line, ' '), explode("\n", $text)), fn ($line) => $line !== '');
    return [...array_values($lines), ...$list];
  }

  /**
   * Finds elements.
   *
   * @return \DOMElement[]
   *   The elements, in document order.
   */
  protected function findElements(\DOMXPath $xpath, string $query): array {
    return array_filter(iterator_to_array($xpath->query($query)), fn ($node) => $node instanceof \DOMElement);
  }

}
