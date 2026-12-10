<?php

namespace Drupal\editstem_library\Controller;

use Drupal\Core\Controller\ControllerBase;
use Drupal\Core\Url;
use Drupal\node\NodeInterface;
use Symfony\Component\HttpFoundation\Request;

/**
 * Public catalogue, alignment matrix and no-login game preview.
 */
final class LibraryController extends ControllerBase {

  public function catalog(Request $request): array {
    $term = trim((string) $request->query->get('q', ''));
    $focus = (int) $request->query->get('edi_focus', 0);
    $query = $this->entityTypeManager()->getStorage('node')->getQuery()
      ->accessCheck(TRUE)->condition('type', 'serious_game')->condition('status', 1)->sort('created', 'DESC');
    if ($term !== '') {
      $query->condition('title', '%' . $term . '%', 'LIKE');
    }
    if ($focus) {
      $query->condition('field_edit_dimensions.target_id', $focus);
    }
    $nodes = $this->entityTypeManager()->getStorage('node')->loadMultiple($query->execute());
    $cards = [];
    foreach ($nodes as $index => $node) {
      $cards[] = [
        'title' => $node->label(),
        'authors' => $node->get('field_authors')->value,
        'year' => $node->get('field_year')->value,
        'objective' => $node->get('field_objective')->value,
        'focus' => implode(' · ', array_map(static fn($entity) => $entity->label(), $node->get('field_edit_dimensions')->referencedEntities())),
        'slug' => $this->coverSlug($index),
        'cover' => $this->coverFilename($node->label()),
        'url' => Url::fromRoute('editstem_library.play', ['node' => $node->id()])->toString(),
        'game' => $node->get('field_game_url')->uri,
      ];
    }
    $focus_terms = $this->entityTypeManager()->getStorage('taxonomy_term')->loadTree('edit_dimension');
    return [
      '#theme' => 'editstem_catalog', '#cards' => $cards, '#term' => $term,
      '#focus' => $focus, '#focus_terms' => $focus_terms,
      '#attached' => ['library' => ['editstem_library/site']],
      '#cache' => [
        'tags' => ['node_list', 'taxonomy_term_list'],
        'contexts' => ['url.query_args:q', 'url.query_args:edi_focus'],
      ],
    ];
  }

  public function matrix(Request $request): array {
    $mode = (string) $request->query->get('view', 'single');
    if (!in_array($mode, ['single', 'heatmap', 'facets'], TRUE)) {
      $mode = 'single';
    }
    $level = (string) $request->query->get('level', 'stage');
    $levels = [
      'stage' => ['label' => 'Change stage', 'field' => 'field_change_stages', 'vocabulary' => 'change_stage'],
      'process' => ['label' => 'Change process', 'field' => 'field_change_processes', 'vocabulary' => 'change_process'],
      'locus' => ['label' => 'Locus of change', 'field' => 'field_change_locus', 'vocabulary' => 'change_locus'],
    ];
    if (!isset($levels[$level])) {
      $level = 'stage';
    }
    $focus_id = (int) $request->query->get('edi_focus', 0);
    $nodes = $this->entityTypeManager()->getStorage('node')->loadByProperties(['type' => 'serious_game', 'status' => 1]);
    if ($focus_id) {
      $nodes = array_filter($nodes, static function (NodeInterface $node) use ($focus_id): bool {
        foreach ($node->get('field_edit_dimensions')->getValue() as $item) {
          if ((int) $item['target_id'] === $focus_id) {
            return TRUE;
          }
        }
        return FALSE;
      });
    }

    $focus_terms = $this->entityTypeManager()->getStorage('taxonomy_term')->loadTree('edit_dimension');
    $stage_terms = $this->entityTypeManager()->getStorage('taxonomy_term')->loadTree('change_stage');
    $process_terms = $this->entityTypeManager()->getStorage('taxonomy_term')->loadTree('change_process');
    $locus_terms = $this->entityTypeManager()->getStorage('taxonomy_term')->loadTree('change_locus');
    $single_terms = $this->entityTypeManager()->getStorage('taxonomy_term')->loadTree($levels[$level]['vocabulary']);
    $single_rows = [];
    foreach ($nodes as $node) {
      $tags = [];
      foreach ($node->get($levels[$level]['field'])->getValue() as $item) {
        $tags[(int) $item['target_id']] = TRUE;
      }
      $single_rows[] = [
        'title' => $node->label(),
        'url' => Url::fromRoute('editstem_library.play', ['node' => $node->id()])->toString(),
        'tags' => $tags,
      ];
    }

    $heatmap_rows = $this->buildHeatmap($stage_terms, $process_terms, $nodes);
    $facets = [];
    foreach ($locus_terms as $locus_term) {
      $facets[] = [
        'label' => $locus_term->name,
        'rows' => $this->buildHeatmap($stage_terms, $process_terms, $nodes, (int) $locus_term->tid),
      ];
    }

    return [
      '#theme' => 'editstem_matrix',
      '#mode' => $mode,
      '#level' => $level,
      '#level_label' => $levels[$level]['label'],
      '#levels' => $levels,
      '#single_terms' => $single_terms,
      '#single_rows' => $single_rows,
      '#stage_terms' => $stage_terms,
      '#process_terms' => $process_terms,
      '#heatmap_rows' => $heatmap_rows,
      '#facets' => $facets,
      '#focus' => $focus_id,
      '#focus_terms' => $focus_terms,
      '#game_count' => count($nodes),
      '#attached' => ['library' => ['editstem_library/site']],
      '#cache' => [
        'tags' => ['node_list', 'taxonomy_term_list'],
        'contexts' => ['url.query_args:view', 'url.query_args:level', 'url.query_args:edi_focus'],
      ],
    ];
  }

  /**
   * Counts distinct games assigned to each stage/process pair.
   *
   * This is co-occurrence across a game, not an asserted stage-to-process link.
   */
  private function buildHeatmap(array $stage_terms, array $process_terms, array $nodes, ?int $locus_id = NULL): array {
    $rows = [];
    foreach ($stage_terms as $stage) {
      $cells = [];
      foreach ($process_terms as $process) {
        $count = 0;
        foreach ($nodes as $node) {
          $has_stage = FALSE;
          foreach ($node->get('field_change_stages')->getValue() as $item) {
            $has_stage = $has_stage || (int) $item['target_id'] === (int) $stage->tid;
          }
          $has_process = FALSE;
          foreach ($node->get('field_change_processes')->getValue() as $item) {
            $has_process = $has_process || (int) $item['target_id'] === (int) $process->tid;
          }
          $has_locus = TRUE;
          if ($locus_id !== NULL) {
            $has_locus = FALSE;
            foreach ($node->get('field_change_locus')->getValue() as $item) {
              $has_locus = $has_locus || (int) $item['target_id'] === $locus_id;
            }
          }
          if ($has_stage && $has_process && $has_locus) {
            $count++;
          }
        }
        $cells[] = ['count' => $count];
      }
      $rows[] = ['label' => $stage->name, 'cells' => $cells];
    }
    $max = 0;
    foreach ($rows as $row) {
      foreach ($row['cells'] as $cell) {
        $max = max($max, $cell['count']);
      }
    }
    foreach ($rows as &$row) {
      foreach ($row['cells'] as &$cell) {
        $cell['intensity'] = $max ? round($cell['count'] / $max, 2) : 0;
      }
      unset($cell);
    }
    unset($row);
    return $rows;
  }

  public function play(NodeInterface $node): array {
    if ($node->bundle() !== 'serious_game' || !$node->access('view')) {
      throw $this->createNotFoundException();
    }
    return [
      '#theme' => 'editstem_game',
      '#game' => [
        'title' => $node->label(), 'authors' => $node->get('field_authors')->value,
        'year' => $node->get('field_year')->value, 'objective' => $node->get('field_objective')->value,
        'description' => $node->get('field_description')->value,
        'url' => $node->get('field_game_url')->uri,
        'stages' => array_map(static fn($entity) => $entity->label(), $node->get('field_change_stages')->referencedEntities()),
        'processes' => array_map(static fn($entity) => $entity->label(), $node->get('field_change_processes')->referencedEntities()),
        'locus' => array_map(static fn($entity) => $entity->label(), $node->get('field_change_locus')->referencedEntities()),
        'focus' => array_map(static fn($entity) => $entity->label(), $node->get('field_edit_dimensions')->referencedEntities()),
        'back' => Url::fromRoute('editstem_library.catalog')->toString(),
      ],
      '#attached' => ['library' => ['editstem_library/site']],
    ];
  }

  private function coverSlug(int $index): string {
    return 'cover-' . (($index % 10) + 1);
  }

  /** Returns the mockup image assigned to a sample game, when available. */
  private function coverFilename(string $title): ?string {
    $covers = [
      'The Last Drop' => 'the-last-drop.webp',
      'Carbon Orbit' => 'carbon-orbit.webp',
      'Shared City' => 'shared-city.webp',
      'Data Under the Lens' => 'data-under-the-lens.webp',
      'Pollinator Mission' => 'pollinator-mission.webp',
      'Paper Bridges' => 'paper-bridges.webp',
      'Waste in Motion' => 'waste-in-motion.webp',
      'Invisible Microcosm' => 'invisible-microcosm.webp',
    ];
    return $covers[$title] ?? NULL;
  }

}
