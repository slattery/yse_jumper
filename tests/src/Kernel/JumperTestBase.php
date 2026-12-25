<?php

declare(strict_types=1);

namespace Drupal\Tests\yse_jumper\Kernel;

use Drupal\Core\Entity\ContentEntityInterface;
use Drupal\Core\Entity\Entity\EntityViewDisplay;
use Drupal\field\Entity\FieldConfig;
use Drupal\field\Entity\FieldStorageConfig;
use Drupal\KernelTests\KernelTestBase;
use Drupal\node\Entity\Node;
use Drupal\node\Entity\NodeType;
use Drupal\node\NodeInterface;
use Drupal\paragraphs\Entity\Paragraph;
use Drupal\paragraphs\Entity\ParagraphsType;
use Drupal\paragraphs\ParagraphInterface;
use Drupal\paragraphs_library\Entity\LibraryItem;
use Drupal\paragraphs_library\LibraryItemInterface;
use Drupal\Tests\user\Traits\UserCreationTrait;
use Drupal\yse_jumper_test\Hook\YseJumperTestHooks;

/**
 * Sets up content with paragraphs, nested paragraphs and library items.
 */
abstract class JumperTestBase extends KernelTestBase {

  use UserCreationTrait;

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'system',
    'user',
    'field',
    'file',
    'filter',
    'text',
    'node',
    'views',
    'entity_reference_revisions',
    'paragraphs',
    'paragraphs_library',
    'yse_jumper',
    'yse_jumper_test',
  ];

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    foreach (['user', 'node', 'paragraph', 'paragraphs_library_item'] as $type) {
      $this->installEntitySchema($type);
    }
    $this->installSchema('node', ['node_access']);
    $this->installConfig(['system', 'node', 'filter', 'paragraphs_library']);
    YseJumperTestHooks::$variables = [];

    NodeType::create(['type' => 'page', 'name' => 'Page'])->save();
    NodeType::create(['type' => 'yse_reusable_item', 'name' => 'Reusable item'])->save();
    foreach (['text', 'plain', 'layout_section'] as $type) {
      ParagraphsType::create(['id' => $type, 'label' => $type])->save();
    }

    $this->addField('paragraph', 'text', 'field_jump_nav_heading', 'string');
    $this->addField('paragraph', 'text', 'field_paragraphs', 'entity_reference_revisions', 'paragraph');
    $this->addField('paragraph', 'text', 'field_nodes', 'entity_reference', 'node');
    $this->addField('node', 'page', 'field_paragraphs', 'entity_reference_revisions', 'paragraph');
    $this->addField('node', 'yse_reusable_item', 'field_paragraphs', 'entity_reference_revisions', 'paragraph');

    $this->setUpCurrentUser([], [], TRUE);
  }

  /**
   * Adds a field to a bundle and shows it in the default display.
   */
  protected function addField(string $entity_type, string $bundle, string $name, string $type, ?string $target = NULL): void {
    if (!FieldStorageConfig::loadByName($entity_type, $name)) {
      FieldStorageConfig::create([
        'entity_type' => $entity_type,
        'field_name' => $name,
        'type' => $type,
        'cardinality' => -1,
        'settings' => $target ? ['target_type' => $target] : [],
      ])->save();
    }
    FieldConfig::create([
      'entity_type' => $entity_type,
      'bundle' => $bundle,
      'field_name' => $name,
    ])->save();
    if ($target) {
      $display = EntityViewDisplay::load("$entity_type.$bundle.default") ?? EntityViewDisplay::create([
        'targetEntityType' => $entity_type,
        'bundle' => $bundle,
        'mode' => 'default',
        'status' => TRUE,
      ]);
      $display->setComponent($name, [
        'type' => $target === 'paragraph' ? 'entity_reference_revisions_entity_view' : 'entity_reference_entity_view',
        'settings' => ['view_mode' => 'default'],
      ])->save();
    }
  }

  /**
   * Creates a paragraph. Saving its parent saves it too.
   */
  protected function createParagraph(array $values = []): ParagraphInterface {
    return Paragraph::create($values + ['type' => 'text']);
  }

  /**
   * Creates a node with paragraphs.
   */
  protected function createNode(string $title, array $paragraphs, string $type = 'page'): NodeInterface {
    $node = Node::create([
      'type' => $type,
      'title' => $title,
      'status' => 1,
      'field_paragraphs' => $paragraphs,
    ]);
    $node->save();
    return $node;
  }

  /**
   * Creates a library item that holds a paragraph.
   */
  protected function createLibraryItem(ParagraphInterface $paragraph): LibraryItemInterface {
    $item = LibraryItem::create([
      'label' => 'Library item',
      'status' => 1,
      'paragraphs' => $paragraph,
    ]);
    $item->save();
    return $item;
  }

  /**
   * Creates a paragraph that shows a library item.
   */
  protected function createFromLibrary(LibraryItemInterface $item): ParagraphInterface {
    return $this->createParagraph([
      'type' => 'from_library',
      'field_reusable_paragraph' => $item,
    ]);
  }

  /**
   * Renders an entity as a new page would, and returns the HTML.
   */
  protected function renderEntity(ContentEntityInterface $entity, string $view_mode = 'full'): string {
    $manager = \Drupal::entityTypeManager();
    foreach (['node', 'paragraph', 'paragraphs_library_item'] as $type) {
      $manager->getStorage($type)->resetCache();
    }
    $entity = $manager->getStorage($entity->getEntityTypeId())->load($entity->id());
    $build = $manager->getViewBuilder($entity->getEntityTypeId())->view($entity, $view_mode);
    return (string) \Drupal::service('renderer')->renderRoot($build);
  }

  /**
   * Returns a paragraph as stored, so that it knows its parent.
   */
  protected function reload(ParagraphInterface $paragraph): ParagraphInterface {
    return \Drupal::entityTypeManager()->getStorage('paragraph')->loadUnchanged($paragraph->id());
  }

  /**
   * Returns the template variables a paragraph was last rendered with.
   */
  protected function getVariables(ParagraphInterface $paragraph): array {
    $this->assertArrayHasKey($paragraph->uuid(), YseJumperTestHooks::$variables, 'The paragraph was rendered.');
    return YseJumperTestHooks::$variables[$paragraph->uuid()];
  }

}
