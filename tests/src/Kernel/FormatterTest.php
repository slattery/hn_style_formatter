<?php

declare(strict_types=1);

namespace Drupal\Tests\hn_style_formatter\Kernel;

use Drupal\Core\Render\Element;
use Drupal\entity_test\Entity\EntityTest;
use Drupal\field\Entity\FieldConfig;
use Drupal\field\Entity\FieldStorageConfig;
use Drupal\KernelTests\KernelTestBase;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests the output of the "Plain Text with Linklist" formatter.
 */
#[Group('hn_style_formatter')]
#[RunTestsInSeparateProcesses]
class FormatterTest extends KernelTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'system',
    'user',
    'field',
    'filter',
    'text',
    'text_with_summary',
    'entity_test',
    'hn_style_formatter',
  ];

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $this->installEntitySchema('user');
    $this->installEntitySchema('entity_test');
    $this->installConfig(['system', 'filter']);
    foreach (['text_long', 'text_with_summary'] as $type) {
      FieldStorageConfig::create([
        'field_name' => 'field_' . $type,
        'entity_type' => 'entity_test',
        'type' => $type,
        'cardinality' => -1,
      ])->save();
      FieldConfig::create([
        'field_name' => 'field_' . $type,
        'entity_type' => 'entity_test',
        'bundle' => 'entity_test',
      ])->save();
    }
  }

  /**
   * Renders field values with the formatter.
   *
   * @param string[] $values
   *   The text of each value.
   * @param string $type
   *   The field type.
   *
   * @return string[]
   *   The HTML of each value.
   */
  protected function renderValues(array $values, string $type = 'text_long'): array {
    $items = EntityTest::create()->get('field_' . $type);
    foreach ($values as $value) {
      $items->appendItem(['value' => $value, 'format' => 'plain_text']);
    }
    $build = $items->view(['type' => 'hn_style_formatter']);
    $this->assertSame('hn_style_formatter', $build['#formatter']);
    $html = [];
    foreach (Element::children($build) as $delta) {
      $html[] = (string) $this->container->get('renderer')->renderInIsolation($build[$delta]);
    }
    return $html;
  }

  /**
   * Tests that both long text types show text with numbered links.
   */
  public function testLinks(): void {
    $value = '<p>See <a href="https://a.example/?x=1&amp;y=2">the <strong>A</strong></a> and <a class="b" href=\'/b\'>B</a>.</p>';
    $expected = "See [the A][1] and [B][2].[1]: https://a.example/?x=1&amp;y=2\n[2]: /b\n";
    $this->assertSame([$expected], $this->renderValues([$value]));
    $this->assertSame([$expected], $this->renderValues([$value], 'text_with_summary'));
  }

  /**
   * Tests that text without links has no list, and other tags are removed.
   */
  public function testTextWithoutLinks(): void {
    $this->assertSame(['One &lt;b&gt; &amp; two é'], $this->renderValues(['<p>One &lt;b&gt; &amp; <em>two</em> é</p>']));
  }

  /**
   * Tests that anchors that are not links are kept as targets.
   */
  public function testAnchorTarget(): void {
    $this->assertSame(['<a id="x">A</a> b'], $this->renderValues(['<p><a id="x">A</a> b</p>']));
  }

  /**
   * Tests that link addresses cannot add markup or scripts.
   */
  public function testUnsafeMarkup(): void {
    [$html] = $this->renderValues(['<a href="javascript:alert(1)">A</a><a href="/&lt;img src=x onerror=alert(1)&gt;">B</a><a id="c" onclick="alert(1)">C</a><img src="x" onerror="alert(1)">']);
    $this->assertStringContainsString('[1]: javascript:alert(1)', $html);
    $this->assertStringContainsString('[2]: /&lt;img src=x onerror=alert(1)&gt;', $html);
    $this->assertStringNotContainsString('<img', $html);
    $this->assertStringNotContainsString('href', $html);
    $this->assertStringNotContainsString('onclick', $html);
  }

  /**
   * Tests that link numbers keep counting across a field's values.
   */
  public function testMultipleValues(): void {
    $this->assertSame([
      "[A][1][1]: /a\n",
      "[B][2][1]: /a\n[2]: /b\n",
      "None[1]: /a\n[2]: /b\n",
    ], $this->renderValues(['<a href="/a">A</a>', '<a href="/b">B</a>', 'None']));
  }

  /**
   * Tests a value that has a summary but no text.
   */
  public function testSummaryOnly(): void {
    $items = EntityTest::create()->get('field_text_with_summary');
    $items->appendItem(['value' => NULL, 'summary' => 'Short', 'format' => 'plain_text']);
    $build = $items->view(['type' => 'hn_style_formatter']);
    $this->assertSame('', (string) $this->container->get('renderer')->renderInIsolation($build[0]));
  }

}
