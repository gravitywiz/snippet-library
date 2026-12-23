<?php
/**
 * Gravity Perks // Nested Forms // Set Child Entry Maximum by Selected Choice
 * https://gravitywiz.com/documentation/gravity-forms-nested-forms/
 *
 * Set the maximum number of child entries in a Nested Form field based on the choice selected in
 * a Drop Down, Radio Buttons, or single-select Product field on the parent form. For example, a
 * "Basic" membership could allow one child entry while a "Family" membership allows four.
 *
 * A choice's maximum can lower the Nested Form field's own maximum, but never raise it. Choices
 * that aren't listed keep the field's own maximum.
 *
 * Note: The maximum is checked when the form is submitted. It doesn't update the Add Entry button
 * as the user changes their selection.
 *
 * Instructions:
 *
 * 1. Install the snippet.
 *    https://gravitywiz.com/documentation/how-do-i-install-a-snippet/
 *
 * 2. Update the form ID, field IDs, and choice limits below.
 */
add_filter( 'gpnf_entry_limit_max', function( $maximum, $entry_count, $entry_ids, $field, $form ) {

	// Update "123" to your parent form ID.
	$form_id = 123;

	// Update "4" to the ID of the Nested Form field.
	$nested_field_id = 4;

	// Update "5" to the ID of the parent form's Drop Down, Radio Buttons, or single-select Product field.
	$choice_field_id = 5;

	// Update to your choice values and their maximum number of child entries. Use each choice's
	// value, which may be different from its label (enable "show values" in the field's settings to see it).
	$limits = array(
		'basic'  => 1,
		'family' => 4,
	);

	if ( (int) $form['id'] !== $form_id || ! $field instanceof GP_Field_Nested_Form || (int) $field->id !== $nested_field_id ) {
		return $maximum;
	}

	$choice_field = GFAPI::get_field( $form, $choice_field_id );
	$choice       = rgpost( "input_{$choice_field_id}" );

	if ( ! $choice_field || ! is_string( $choice ) ) {
		return $maximum;
	}

	// Drop Down and Radio Buttons Product fields submit the choice value followed by its price
	// (e.g. "basic|10"), so remove the price.
	if ( 'product' === $choice_field->type ) {
		$choice = explode( '|', $choice, 2 )[0];
	}

	if ( ! isset( $limits[ $choice ] ) ) {
		return $maximum;
	}

	// Use the choice's maximum, unless the field's own maximum is lower.
	return rgblank( $maximum ) ? $limits[ $choice ] : min( (int) $maximum, $limits[ $choice ] );
}, 10, 5 );
