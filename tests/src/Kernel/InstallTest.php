<?php

declare(strict_types=1);

namespace Drupal\Tests\hn_style_formatter\Kernel;

use Drupal\KernelTests\KernelTestBase;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests installing and uninstalling the module.
 */
#[Group('hn_style_formatter')]
#[RunTestsInSeparateProcesses]
class InstallTest extends KernelTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = ['system', 'user'];

  /**
   * Tests that the module installs with its dependencies and uninstalls.
   */
  public function testInstallUninstall(): void {
    $this->installEntitySchema('user');
    $this->installSchema('user', ['users_data']);

    $this->container->get('module_installer')->install(['hn_style_formatter']);
    $this->assertTrue(\Drupal::moduleHandler()->moduleExists('hn_style_formatter'));
    $this->assertTrue(\Drupal::moduleHandler()->moduleExists('text'));

    \Drupal::service('module_installer')->uninstall(['hn_style_formatter']);
    $this->assertFalse(\Drupal::moduleHandler()->moduleExists('hn_style_formatter'));
  }

}
