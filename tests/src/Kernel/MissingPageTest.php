<?php

declare(strict_types=1);

namespace Drupal\Tests\yse_jumper\Kernel;

use Drupal\node\Entity\Node;
use Drupal\paragraphs\ParagraphInterface;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests paragraphs whose page is not saved yet, or is missing.
 */
#[Group('yse_jumper')]
#[RunTestsInSeparateProcesses]
class MissingPageTest extends JumperTestBase {

  /**
   * Asserts that a paragraph was rendered with an ID but without a page.
   */
  protected function assertNoPage(ParagraphInterface $paragraph): void {
    $variables = $this->getVariables($paragraph);
    $this->assertSame('jump_' . substr($paragraph->uuid(), 0, 8), $variables['dom_id']);
    foreach (['local_path', 'share_path', 'share_title', 'depth'] as $name) {
      $this->assertArrayNotHasKey($name, $variables);
    }
  }

  /**
   * Renders a preview of a node that has not been saved.
   */
  protected function renderNewNode(ParagraphInterface $paragraph): void {
    $node = Node::create([
      'type' => 'page',
      'title' => 'New page',
      'field_paragraphs' => [$paragraph],
    ]);
    $node->in_preview = TRUE;
    $build = \Drupal::entityTypeManager()->getViewBuilder('node')->view($node, 'full');
    \Drupal::service('renderer')->renderRoot($build);
  }

  /**
   * Tests previewing a new node.
   */
  public function testPreviewNewNode(): void {
    $paragraph = $this->createParagraph();
    $this->renderNewNode($paragraph);
    $this->assertNoPage($paragraph);
  }

  /**
   * Tests previewing a new node that shows a library item.
   */
  public function testPreviewNewNodeWithLibraryItem(): void {
    $paragraph = $this->createParagraph();
    $from_library = $this->createFromLibrary($this->createLibraryItem($paragraph));
    $this->renderNewNode($from_library);
    $this->assertNoPage($from_library);
    $this->assertNoPage($paragraph);
  }

  /**
   * Tests paragraphs that do not belong to anything.
   */
  public function testNoParent(): void {
    $inner = $this->createParagraph();
    $outer = $this->createParagraph(['field_paragraphs' => [$inner]]);
    $outer->save();
    $this->renderEntity($outer);
    $this->assertNoPage($outer);
    $this->assertNoPage($inner);
  }

  /**
   * Tests a paragraph whose parent was deleted.
   */
  public function testDeletedParent(): void {
    $paragraph = $this->createParagraph([
      'parent_type' => 'node',
      'parent_id' => 9999,
      'parent_field_name' => 'field_paragraphs',
    ]);
    $paragraph->save();
    $this->renderEntity($paragraph);
    $this->assertNoPage($paragraph);
  }

  /**
   * Tests showing a nested paragraph of a library item by itself.
   */
  public function testNestedInLibraryItemAlone(): void {
    $inner = $this->createParagraph();
    $this->createLibraryItem($this->createParagraph(['field_paragraphs' => [$inner]]));
    $this->renderEntity($inner);
    $this->assertNoPage($inner);
  }

}
