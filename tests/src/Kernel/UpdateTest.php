<?php

declare(strict_types=1);

namespace Drupal\Tests\yse_jumper\Kernel;

use Drupal\KernelTests\KernelTestBase;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests the update functions.
 */
#[Group('yse_jumper')]
#[RunTestsInSeparateProcesses]
class UpdateTest extends KernelTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = ['yse_jumper'];

  /**
   * Tests that the unused settings are removed.
   */
  public function testSettingsAreRemoved(): void {
    // The settings no longer have a schema, so write them to storage directly.
    $this->container->get('config.storage')->write('yse_jumper.settings', ['parabundle_toggle' => TRUE]);

    $this->container->get('module_handler')->loadInclude('yse_jumper', 'install');
    yse_jumper_update_11001();
    $this->assertFalse($this->container->get('config.storage')->exists('yse_jumper.settings'));

    // A site without the settings can run the update too.
    yse_jumper_update_11001();
    $this->assertTrue($this->config('yse_jumper.settings')->isNew());
  }

}
