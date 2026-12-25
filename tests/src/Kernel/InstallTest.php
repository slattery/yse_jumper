<?php

declare(strict_types=1);

namespace Drupal\Tests\yse_jumper\Kernel;

use Drupal\KernelTests\KernelTestBase;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests installing and uninstalling the module.
 */
#[Group('yse_jumper')]
#[RunTestsInSeparateProcesses]
class InstallTest extends KernelTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = ['system', 'user'];

  /**
   * Tests that the module installs and uninstalls.
   */
  public function testInstallUninstall(): void {
    $this->installEntitySchema('user');
    $this->installSchema('user', ['users_data']);

    $this->container->get('module_installer')->install(['yse_jumper']);
    $this->assertTrue(\Drupal::moduleHandler()->moduleExists('yse_jumper'));

    \Drupal::service('module_installer')->uninstall(['yse_jumper']);
    $this->assertFalse(\Drupal::moduleHandler()->moduleExists('yse_jumper'));
  }

}
