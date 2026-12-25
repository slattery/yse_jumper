<?php

declare(strict_types=1);

namespace Drupal\Tests\yse_jumper\Kernel;

use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests the ID and heading added to paragraphs.
 */
#[Group('yse_jumper')]
#[RunTestsInSeparateProcesses]
class AnchorTest extends JumperTestBase {

  /**
   * Tests that the ID is made from the jump nav heading.
   */
  public function testIdFromHeading(): void {
    $paragraph = $this->createParagraph(['field_jump_nav_heading' => 'About Us & <b>You</b>']);
    $this->renderEntity($this->createNode('Page', [$paragraph]));

    $variables = $this->getVariables($paragraph);
    $this->assertSame('about-us-byoub', $variables['dom_id']);
    $this->assertSame('about-us-byoub', (string) $variables['attributes']['id']);
    $this->assertSame('About Us & <b>You</b>', $variables['jump-nav-heading']);
    $this->assertSame('About Us & <b>You</b>', $variables['attributes']['data-jump-nav-heading']);
  }

  /**
   * Tests that the heading is escaped in the HTML.
   */
  public function testHeadingIsEscaped(): void {
    $paragraph = $this->createParagraph(['field_jump_nav_heading' => '"><script>alert(1)</script>']);
    $html = $this->renderEntity($this->createNode('Page', [$paragraph]));
    $this->assertStringContainsString('data-jump-nav-heading="&quot;&gt;&lt;script&gt;', $html);
    $this->assertStringNotContainsString('<script>', $html);
  }

  /**
   * Tests that the ID is made from the UUID if there is no heading.
   */
  public function testIdFromUuid(): void {
    $empty = $this->createParagraph();
    $without_field = $this->createParagraph(['type' => 'plain']);
    $html = $this->renderEntity($this->createNode('Page', [$empty, $without_field]));

    foreach ([$empty, $without_field] as $paragraph) {
      $id = 'jump_' . substr($paragraph->uuid(), 0, 8);
      $variables = $this->getVariables($paragraph);
      $this->assertSame($id, $variables['dom_id']);
      $this->assertArrayNotHasKey('jump-nav-heading', $variables);
      $this->assertStringContainsString('id="' . $id . '"', $html);
    }
    $this->assertStringNotContainsString('data-jump-nav-heading', $html);
  }

  /**
   * Tests that an ID or heading set by other code is kept.
   */
  public function testExistingAttributesAreKept(): void {
    $paragraph = $this->createParagraph(['field_jump_nav_heading' => 'About us']);
    $node = $this->createNode('Page', [$paragraph]);
    $variables = [
      'paragraph' => $this->reload($paragraph),
      'attributes' => ['id' => 'mine', 'data-jump-nav-heading' => 'Mine'],
    ];
    yse_jumper_preprocess_paragraph($variables);

    $this->assertSame(['id' => 'mine', 'data-jump-nav-heading' => 'Mine'], $variables['attributes']);
    $this->assertArrayNotHasKey('dom_id', $variables);
    // The share path still uses the ID this module would have set.
    $this->assertSame($node->toUrl()->toString() . '#about-us', $variables['share_path']);
  }

  /**
   * Tests that layout sections are left alone.
   */
  public function testLayoutSectionIsSkipped(): void {
    $paragraph = $this->createParagraph(['type' => 'layout_section']);
    $this->renderEntity($this->createNode('Page', [$paragraph]));
    $variables = $this->getVariables($paragraph);
    foreach (['dom_id', 'local_path', 'share_path', 'share_title', 'depth'] as $name) {
      $this->assertArrayNotHasKey($name, $variables);
    }
  }

}
