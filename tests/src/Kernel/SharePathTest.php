<?php

declare(strict_types=1);

namespace Drupal\Tests\yse_jumper\Kernel;

use Drupal\Core\Extension\ModuleHandlerInterface;
use Drupal\node\NodeInterface;
use Drupal\paragraphs\ParagraphInterface;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests finding the page a paragraph is on, and the variables made from it.
 */
#[Group('yse_jumper')]
#[RunTestsInSeparateProcesses]
class SharePathTest extends JumperTestBase {

  /**
   * Asserts the page and depth found for a paragraph.
   */
  protected function assertPage(NodeInterface $node, int $depth, ParagraphInterface $paragraph): void {
    $variables = $this->getVariables($paragraph);
    $path = $node->toUrl()->toString();
    $this->assertSame($path, $variables['local_path']);
    $this->assertSame($path . '#' . $variables['dom_id'], $variables['share_path']);
    $this->assertSame($node->label(), $variables['share_title']);
    $this->assertSame($depth, $variables['depth']);
    $this->assertContains('node:' . $node->id(), $variables['#cache']['tags']);
    $this->assertContains('url.path', $variables['#cache']['contexts']);
  }

  /**
   * Asserts that a paragraph has an ID but no page.
   */
  protected function assertNoPage(ParagraphInterface $paragraph): void {
    $variables = $this->getVariables($paragraph);
    $this->assertSame('jump_' . substr($paragraph->uuid(), 0, 8), $variables['dom_id']);
    foreach (['local_path', 'share_path', 'share_title', 'depth'] as $name) {
      $this->assertArrayNotHasKey($name, $variables);
    }
  }

  /**
   * Tests paragraphs in a node, and in another paragraph.
   */
  public function testNestedParagraphs(): void {
    $inner = $this->createParagraph();
    $outer = $this->createParagraph(['field_paragraphs' => [$inner]]);
    $node = $this->createNode('Page', [$outer]);
    $this->renderEntity($node);
    $this->assertPage($node, 1, $outer);
    $this->assertPage($node, 2, $inner);
  }

  /**
   * Tests that paragraphs in a library item lead to the page that shows it.
   */
  public function testLibraryItemOnPage(): void {
    $inner = $this->createParagraph();
    $outer = $this->createParagraph(['field_paragraphs' => [$inner]]);
    $item = $this->createLibraryItem($outer);
    foreach (['First', 'Second'] as $title) {
      $from_library = $this->createFromLibrary($item);
      $node = $this->createNode($title, [$from_library]);
      $this->renderEntity($node);
      $this->assertPage($node, 1, $from_library);
      $this->assertPage($node, 4, $outer);
      $this->assertPage($node, 6, $inner);
    }
  }

  /**
   * Tests that paragraphs have no page when a library item is viewed itself.
   */
  public function testLibraryItemAlone(): void {
    $inner = $this->createParagraph();
    $outer = $this->createParagraph(['field_paragraphs' => [$inner]]);
    $this->renderEntity($this->createLibraryItem($outer));
    $this->assertNoPage($outer);
    $this->assertNoPage($inner);
  }

  /**
   * Tests that a node shown inside another leads to the outer page.
   */
  public function testNodeInParagraph(): void {
    $inner = $this->createParagraph();
    $inner_node = $this->createNode('Inner', [$inner]);
    $outer = $this->createParagraph(['field_nodes' => [$inner_node]]);
    $node = $this->createNode('Outer', [$outer]);
    $this->renderEntity($node);
    $this->assertPage($node, 1, $outer);
    $this->assertPage($node, 4, $inner);
  }

  /**
   * Tests that reusable items are pages if the promoter is not installed.
   */
  public function testReusableItemWithoutPromoter(): void {
    $paragraph = $this->createParagraph();
    $node = $this->createNode('Reusable', [$paragraph], 'yse_reusable_item');
    $this->renderEntity($node);
    $this->assertPage($node, 1, $paragraph);
  }

  /**
   * Tests using the page set by YSE Paragraphs Promoter.
   */
  public function testPromoter(): void {
    $in_library = $this->createParagraph();
    $this->createLibraryItem($in_library);
    $in_reusable = $this->createParagraph();
    $this->createNode('Reusable', [$in_reusable], 'yse_reusable_item');
    $on_page = $this->createParagraph();
    $path = $this->createNode('Page', [$on_page])->toUrl()->toString();

    $module_handler = $this->createMock(ModuleHandlerInterface::class);
    $module_handler->method('moduleExists')
      ->willReturnCallback(static fn (string $name): bool => $name === 'yse_paragraphs_promoter');
    $this->container->set('module_handler', $module_handler);

    foreach ([$in_library, $in_reusable] as $paragraph) {
      $variables = [
        'paragraph' => $this->reload($paragraph),
        'promoter_path' => '/promoter',
        'promoter_title' => 'Promoter',
      ];
      yse_jumper_preprocess_paragraph($variables);
      $this->assertSame('/promoter#' . $variables['dom_id'], $variables['share_path']);
      $this->assertSame('Promoter', $variables['share_title']);
      $this->assertArrayNotHasKey('local_path', $variables);
    }

    // The page a paragraph is on goes first.
    $variables = ['paragraph' => $this->reload($on_page), 'promoter_path' => '/promoter'];
    yse_jumper_preprocess_paragraph($variables);
    $this->assertSame($path . '#' . $variables['dom_id'], $variables['share_path']);
  }

}
