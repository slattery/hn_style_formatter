<?php

declare(strict_types=1);

namespace Drupal\Tests\hn_style_formatter\Kernel;

use Drupal\KernelTests\KernelTestBase;
use Drupal\Tests\user\Traits\UserCreationTrait;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use Symfony\Component\HttpFoundation\Request;

/**
 * Tests the module's help page and help topic.
 */
#[Group('hn_style_formatter')]
#[RunTestsInSeparateProcesses]
class HelpTest extends KernelTestBase {

  use UserCreationTrait;

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'system',
    'user',
    'help',
    'field',
    'filter',
    'text',
    'field_ui',
    'hn_style_formatter',
  ];

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $this->installEntitySchema('user');
    $this->installConfig(['system', 'user']);
    $this->setUpCurrentUser([], ['access help pages']);
  }

  /**
   * Requests a page and returns its HTML.
   */
  protected function getPage(string $path): string {
    $response = $this->container->get('http_kernel')->handle(Request::create($path));
    $this->assertSame(200, $response->getStatusCode());
    return (string) $response->getContent();
  }

  /**
   * Tests that the help page links to the help topic.
   */
  public function testHelpPage(): void {
    $this->assertStringContainsString(
      'href="/admin/help/topic/hn_style_formatter.link_list"',
      $this->getPage('/admin/help/hn_style_formatter'),
    );
  }

  /**
   * Tests that the help topic names the formatter and field types as core does.
   */
  public function testHelpTopic(): void {
    $html = $this->getPage('/admin/help/topic/hn_style_formatter.link_list');
    $this->assertStringContainsString('Showing text with a list of links', $html);
    $this->assertStringContainsString('href="/admin/help/topic/field_ui.manage_display"', $html);
    $formatter = $this->container->get('plugin.manager.field.formatter')->getDefinition('hn_style_formatter');
    $this->assertStringContainsString('<em>' . $formatter['label'] . '</em>', $html);
    foreach ($formatter['field_types'] as $type) {
      $label = $this->container->get('plugin.manager.field.field_type')->getDefinition($type)['label'];
      $this->assertStringContainsString('<em>' . $label . '</em>', $html);
    }
  }

}
