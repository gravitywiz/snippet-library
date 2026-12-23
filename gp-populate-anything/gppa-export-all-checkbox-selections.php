<?php
/**
 * Gravity Perks // Populate Anything // Export All Dynamically Populated Checkbox Selections
 * https://gravitywiz.com/documentation/gravity-forms-populate-anything/
 *
 * Add a "{Field Label} (Selections)" column to the entry export for each configured Checkbox
 * field populated by Populate Anything. The column lists every saved selection, including
 * selections saved to inputs that aren't in the form editor, using the label recorded when the
 * entry was submitted.
 *
 * Instructions:
 *
 * 1. Install the snippet.
 *    https://gravitywiz.com/documentation/how-do-i-install-a-snippet/
 *
 * 2. Update the form ID and field IDs below.
 *
 * 3. Go to Forms › Import/Export › Export Entries, and select the "(Selections)" columns.
 */
( function() {

	// Update "123" to your form ID.
	$form_id = 123;

	// Update "4" and "5" to the IDs of your Populate Anything Checkbox fields.
	$field_ids = array( 4, 5 );

	// Separator between multiple selections in one cell.
	$separator = '; ';

	// Map each export column ID to its field ID.
	$columns = array();
	foreach ( $field_ids as $field_id ) {
		$columns[ 'gppa_checkbox_selections_' . $field_id ] = $field_id;
	}

	// Check whether the field is a Checkbox field populated by Populate Anything.
	$is_dynamic_checkbox = static function( $field ) {
		return $field instanceof GF_Field_Checkbox && ! empty( $field->{'gppa-choices-enabled'} );
	};

	// Add a "(Selections)" column for each configured field to the export screen.
	add_filter( 'gform_export_fields', static function( $form ) use ( $form_id, $columns, $is_dynamic_checkbox ) {

		if ( (int) $form['id'] !== $form_id || ! function_exists( 'gp_populate_anything' ) ) {
			return $form;
		}

		foreach ( $form['fields'] as $field ) {

			if ( ! $is_dynamic_checkbox( $field ) ) {
				continue;
			}

			$column_id = 'gppa_checkbox_selections_' . $field->id;

			if ( isset( $columns[ $column_id ] ) ) {
				$form['fields'][] = array(
					'id'    => $column_id,
					'label' => sprintf( '%s (Selections)', wp_strip_all_tags( $field->label ) ),
				);
			}
		}

		return $form;
	}, 20 );

	// Fill each "(Selections)" column with the entry's selections.
	add_filter( 'gform_export_field_value', static function( $value, $export_form_id, $column_id, $entry ) use ( $form_id, $columns, $separator, $is_dynamic_checkbox ) {

		if ( (int) $export_form_id !== $form_id || ! isset( $columns[ $column_id ] ) || ! function_exists( 'gp_populate_anything' ) ) {
			return $value;
		}

		$field_id = $columns[ $column_id ];
		$field    = GFAPI::get_field( $form_id, $field_id );

		if ( ! $is_dynamic_checkbox( $field ) ) {
			return $value;
		}

		// Get every saved input for this field (e.g. "4.1", "4.7"), not just those in the form editor.
		$pattern    = '/^' . preg_quote( (string) $field_id, '/' ) . '\.(\d+)$/D';
		$selections = array();

		foreach ( $entry as $key => $selected ) {
			if ( is_scalar( $selected ) && ! rgblank( $selected ) && preg_match( $pattern, (string) $key, $matches ) ) {
				$selections[ (int) $matches[1] ] = $selected;
			}
		}

		// Sort by input number so selections export in order.
		ksort( $selections, SORT_NUMERIC );

		$labels = array();

		foreach ( $selections as $selected ) {

			// Use the label recorded at submission, falling back to the saved value.
			$label = gp_populate_anything()->get_submitted_choice_label( $selected, $field, $entry['id'] );
			$label = rgblank( $label ) ? $selected : $label;

			// Convert the label to plain text. Labels can contain <br> tags and HTML entities.
			$label    = preg_replace( '/<br\s*\/?>/i', ' ', (string) $label );
			$labels[] = trim( html_entity_decode( wp_strip_all_tags( $label ), ENT_QUOTES, 'UTF-8' ) );
		}

		return implode( $separator, $labels );
	}, 20, 4 );

} )();
