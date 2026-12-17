<?php
/**
 * Gravity Perks // Bookings // Booking Status Merge Tag
 * https://gravitywiz.com/documentation/gravity-forms-bookings/
 *
 * Show the status of a booking in confirmations, notifications, or GP Bookings
 * Calendar Sync event templates. No Gravity Forms Google Calendar feed is required.
 *
 * Instructions:
 *
 * 1. Install the snippet: 
 *    https://gravitywiz.com/documentation/how-do-i-install-a-snippet/
 *
 * 2. Set the form IDs at the bottom, or leave the list empty to enable all forms.
 *
 * 3. Use {gpb_booking_status:field[5]}, replacing 5 with the ID of the Booking field
 *    (not its Service, Resource, or Booking Time field). A missing booking renders blank.
 *
 * The bare {gpb_booking_status} tag always uses the earliest service booking on the
 * entry (lowest booking ID breaks ties). For multi-booking notifications or calendars,
 * use a field-specific tag or list the statuses of the individual fields. A resource
 * calendar template shared across booking fields cannot pick a field automatically.
 */
class GW_GPB_Booking_Status_Merge_Tag {

	const TRANSITION_HOOK = 'gpb_status_transitioned';

	private static $form_ids             = array();
	private static $resource_transitions = array();

	public static function init( $form_ids ) {
		self::$form_ids = array_map( 'intval', $form_ids );
		add_filter( 'gform_replace_merge_tags', array( __CLASS__, 'replace' ), 99, 7 );
		add_action( self::TRANSITION_HOOK, array( __CLASS__, 'begin_transition' ), PHP_INT_MIN, 2 );
		add_action( self::TRANSITION_HOOK, array( __CLASS__, 'end_transition' ), PHP_INT_MAX, 0 );
	}

	private static function transition_depth() {
		global $wp_current_filter;
		return count( array_keys( $wp_current_filter, self::TRANSITION_HOOK, true ) );
	}

	public static function begin_transition( $booking, $new_status ) {
		$depth = self::transition_depth();
		if ( 1 === $depth ) {
			self::$resource_transitions = array();
		}
		if ( 'resource' === $booking->get_type() ) {
			self::$resource_transitions[ $depth ] = array( (int) $booking->get_parent_booking_id(), (int) $booking->get_entry_id(), $new_status );
		}
	}

	public static function end_transition() {
		unset( self::$resource_transitions[ self::transition_depth() ] );
	}

	public static function replace( $text, $form, $entry, $url_encode, $esc_html, $nl2br, $format ) {
		$form_id = (int) ( $form['id'] ?? 0 );
		if ( ! is_string( $text ) || false === stripos( $text, '{gpb_booking_status' ) || ( self::$form_ids && ! in_array( $form_id, self::$form_ids, true ) ) ) {
			return $text;
		}

		$saved = $form_id && ! empty( $entry['id'] ) && (int) ( $entry['form_id'] ?? 0 ) === $form_id && class_exists( '\GP_Bookings\Booking' ) ? GFAPI::get_entry( (int) $entry['id'] ) : null;
		return preg_replace_callback( '/\{gpb_booking_status(?::([^{}]*))?\}/i', static function ( $match ) use ( $form, $form_id, $saved, $url_encode, $esc_html, $format ) {
			$status = is_array( $saved ) && (int) $saved['form_id'] === $form_id ? self::resolve( $match[1] ?? null, $form, $saved ) : '';
			if ( $url_encode || 'url' === $format ) {
				return urlencode( $status );
			}
			return $esc_html || 'html' === $format ? esc_html( $status ) : $status;
		}, $text );
	}

	private static function resolve( $selector, $form, $entry ) {
		$entry_id = (int) $entry['id'];
		if ( null === $selector ) {
			$booking = self::first_service( $entry_id );
		} else {
			if ( ! preg_match( '/\Afield\[([1-9][0-9]{0,9})\]\z/i', $selector, $match ) ) {
				return '';
			}
			$field = GFAPI::get_field( $form, (int) $match[1] );
			if ( ! $field || 'gpb_booking' !== $field->get_input_type() ) {
				return '';
			}
			$booking_id = (int) ( $entry[ $field->id . '.4' ] ?? 0 );
			$booking    = $booking_id ? \GP_Bookings\Booking::get( $booking_id ) : null;
		}

		if ( ! $booking || 'service' !== $booking->get_type() || (int) $booking->get_entry_id() !== $entry_id ) {
			return '';
		}

		$status = $booking->get_status();
		// Resource calendars render before GP Bookings saves the new service status.
		$transition = self::$resource_transitions[ self::transition_depth() ] ?? null;
		if ( $transition && (int) $booking->get_id() === $transition[0] && $entry_id === $transition[1] ) {
			$status = $transition[2];
		}
		return in_array( $status, array( 'pending', 'confirmed', 'completed', 'cancelled', 'denied' ), true ) ? \GP_Bookings\Booking::get_status_label( $status ) : '';
	}

	private static function first_service( $entry_id ) {
		$first = null;
		foreach ( \GP_Bookings\Queries\Booking_Query::get_entry_bookings( $entry_id ) as $booking ) {
			if ( 'service' !== $booking->get_type() ) {
				continue;
			}
			if ( ! $first || $booking->get_start_datetime() < $first->get_start_datetime() || ( $booking->get_start_datetime() === $first->get_start_datetime() && (int) $booking->get_id() < (int) $first->get_id() ) ) {
				$first = $booking;
			}
		}
		return $first;
	}
}

// Configuration: leave empty for all forms, or use array( 123, 456 ) for specific forms.
GW_GPB_Booking_Status_Merge_Tag::init( array() );
