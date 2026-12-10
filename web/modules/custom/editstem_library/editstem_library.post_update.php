<?php

/**
 * Configures review state and role permissions after module dependencies exist.
 */
function editstem_library_post_update_review_workflow(): string {
  editstem_library_apply_review_workflow();
  return 'Added a review step to Editorial moderation and assigned role permissions.';
}

/**
 * Provides a native Views page for the serious game content type.
 */
function editstem_library_post_update_native_view(): string {
  editstem_library_create_native_view();
  return 'Added the Drupal Views page at /library-list.';
}

/**
 * Localizes workflow labels and grants unpublished content access.
 */
function editstem_library_post_update_localize_review(): string {
  editstem_library_apply_review_workflow();
  return 'Localized moderation states and updated teacher/student permissions.';
}

/**
 * Separates the game description from its pedagogical objective.
 */
function editstem_library_post_update_description_field(): string {
  editstem_library_ensure_description_field();
  return 'Added the description field and populated the demo records.';
}

/**
 * Updates the workflow labels after the Spanish prototype wording changed.
 */
function editstem_library_post_update_workflow_labels(): string {
  editstem_library_apply_review_workflow();
  return 'Updated the Editorial workflow labels.';
}

/**
 * Translates the installed prototype UI, taxonomy, roles, and demo content.
 */
function editstem_library_post_update_english_content(): string {
  editstem_library_apply_english_content();
  return 'Translated the prototype configuration and demo content to English.';
}


/** Adds and assigns the three multi-value change classification levels. */
function editstem_library_post_update_change_classifications(): string {
  editstem_library_configure_classifications();
  return 'Added change stages, change processes, and locus classifications to the sample games.';
}
