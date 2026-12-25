<?php

declare(strict_types=1);

namespace Drupal\Tests\yse_jumper\Kernel;

use Drupal\KernelTests\KernelTestBase;
use Drupal\Tests\user\Traits\UserCreationTrait;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use Symfony\Component\HttpFoundation\Request;

/**
 * Tests the module's help page and help topic.
 */
#[Group('yse_jumper')]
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
    'file',
    'entity_reference_revisions',
    'paragraphs',
    'yse_jumper',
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
      'href="/admin/help/topic/yse_jumper.jump_links"',
      $this->getPage('/admin/help/yse_jumper'),
    );
  }

  /**
   * Tests the help topic.
   */
  public function testHelpTopic(): void {
    $html = $this->getPage('/admin/help/topic/yse_jumper.jump_links');
    $this->assertStringContainsString('Linking to a paragraph on a page', $html);
    $this->assertStringContainsString('field_jump_nav_heading', $html);
    $this->assertStringContainsString('<dt>share_path</dt>', $html);
  }

}
