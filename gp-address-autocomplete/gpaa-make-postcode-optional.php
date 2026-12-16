<?php
/**
 * Gravity Perks // Address Autocomplete // Make Postcode Optional
 * https://gravitywiz.com/documentation/gravity-forms-address-autocomplete/
 *
 * Allow a required Address field to pass validation when the only empty sub-input is the Postcode.
 *
 * GP Address Autocomplete can return addresses that have no postcode (e.g. some rural or
 * international addresses). When the Address field is required, these addresses fail validation
 * and the user is stuck unless they make up a postcode. This snippet lets the field pass when the
 * Postcode is the only empty sub-input. All other visible sub-inputs (Street Address, City,
 * State/Province, and Country) are still required.
 *
 * Instructions:
 *
 * 1. Install the snippet.
 *    https://gravitywiz.com/documentation/how-do-i-install-a-snippet/
 *
 * 2. Configure the snippet based on inline instructions.
 */
// Priority 0 runs this before Gravity Forms' Links/URLs check and any other field validation,
// so those checks still apply to the address once the missing Postcode has been allowed.
add_filter( 'gform_field_validation', function( $result, $value, $form, $field ) {

	// Update "123" to your form ID and "4" to your Address field ID.
	if ( (int) rgar( $form, 'id' ) !== 123 || (int) $field->id !== 4 ) {
		return $result;
	}

	// Only step in when the required field failed with an empty Postcode. Any other failure is left alone.
	if ( $result['is_valid'] || ! $field->isRequired || ! is_array( $value ) || ! rgblank( rgar( $value, $field->id . '.5' ) ) ) {
		return $result;
	}

	// Sub-inputs that are still required: .1 = Street Address, .3 = City, .4 = State/Province, .6 = Country.
	// Address Line 2 (.2) is never required. Sub-inputs hidden in the field settings are skipped.
	$missing = $field->complex_validation_message( $value, array( '1', '3', '4', '6' ) );
	if ( $missing ) {
		// Same message as Gravity Forms, without the Postcode in the list of fields to complete.
		$result['message'] = ( $field->errorMessage ? $field->errorMessage : __( 'This field is required.', 'gravityforms' ) ) . ' ' . $missing;
		return $result;
	}

	// Only the Postcode is missing, so let the field pass validation.
	$result = array(
		'is_valid' => true,
		'message'  => '',
	);

	// Gravity Forms skips its invalid character check on a field that has already failed, so run it now.
	if ( is_callable( array( 'GFFormDisplay', 'validate_character_encoding' ) ) ) {
		$result = GFFormDisplay::validate_character_encoding( $result, $value, $field );
	}

	return $result;
}, 0, 4 );
