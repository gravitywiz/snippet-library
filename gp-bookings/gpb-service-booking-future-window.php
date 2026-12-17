<?php
/**
 * Gravity Perks // Bookings // Limit How Far Ahead a Service Can Be Booked
 * https://gravitywiz.com/documentation/gravity-forms-bookings/
 *
 * Set a rolling or fixed booking cutoff for each service. A service's cutoff applies everywhere
 * the service is offered, whether it is preselected or chosen by the customer and whether it
 * uses no resources, a fixed resource, customer-selected resources, or automatic assignment.
 *
 * GP Bookings applies the cutoff to its calendar and availability checks. It does not open up
 * times outside the service's or resource's availability windows, and it preserves any earlier
 * cutoff already supplied to the filter.
 *
 * Instructions:
 *
 * 1. Install the snippet.
 *    https://gravitywiz.com/documentation/how-do-i-install-a-snippet/
 *
 * 2. Uncomment the example rules at the bottom of the snippet and replace the example service
 *    IDs and windows with your own. You can find the service ID in the URL when editing it.
 *
 * Use a duration like '30 days' or '1 year 6 months', or a fixed date like '2027-12-31'.
 *
 * Durations use whole years, months, weeks, or days and are measured from today in the site's
 * time zone. The cutoff includes the final day. Empty or invalid rules are ignored.
 */
class GPB_Service_Booking_Future_Window {

	private $windows;

	public function __construct( array $windows ) {
		$this->windows = $windows;

		add_filter( 'gpb_availability_end', array( $this, 'filter_end' ), 10, 2 );
	}

	// Keep whichever cutoff comes first.
	public function filter_end( $end, $service ) {
		$window = $this->windows[ $service->get_id() ] ?? null;
		$cutoff = $this->resolve_window( $window );

		if ( null === $cutoff || ( null !== $end && $end <= $cutoff ) ) {
			return $end;
		}

		return $cutoff;
	}

	// Turn a valid date or duration into a cutoff at the end of the final day.
	private function resolve_window( $window ) {
		if ( ! is_string( $window ) || false !== strpos( $window, "\0" ) ) {
			return null;
		}

		$window = trim( $window );
		$date   = \DateTimeImmutable::createFromFormat( '!Y-m-d', $window, wp_timezone() );

		// Compare the formatted date with the input so impossible dates are not rolled forward.
		if ( $date && $date->format( 'Y-m-d' ) === $window && $date->format( 'Y' ) !== '0000' ) {
			return \Carbon\CarbonImmutable::instance( $date )->endOfDay();
		}

		$interval = $this->parse_duration( $window );
		if ( null === $interval ) {
			return null;
		}

		$cutoff = \GP_Bookings\Utils\DateTimeUtils::today()->add( $interval )->endOfDay();

		return $cutoff->year <= 9999 ? $cutoff : null;
	}

	// Read a number and a unit at a time, as in "1 year 6 months".
	private function parse_duration( $window ) {
		$parts = explode( ' ', strtolower( $window ) );
		$count = count( $parts );
		if ( $count % 2 !== 0 ) {
			return null;
		}

		$units = array(
			'years'  => 0,
			'months' => 0,
			'weeks'  => 0,
			'days'   => 0,
		);
		for ( $i = 0; $i < $count; $i += 2 ) {
			$number = $parts[ $i ];
			$unit   = $parts[ $i + 1 ];
			if ( substr( $unit, -1 ) !== 's' ) {
				$unit .= 's';
			}

			if ( ! ctype_digit( $number ) || strlen( $number ) > 4 || ! isset( $units[ $unit ] ) ) {
				return null;
			}

			$units[ $unit ] += (int) $number;
		}

		return \Carbon\CarbonInterval::create( $units['years'], $units['months'], $units['weeks'], $units['days'] );
	}

}

new GPB_Service_Booking_Future_Window( array(
	// Service ID => booking window.
	// 123 => '30 days',
	// 456 => '6 months',
	// 789 => '2027-12-31',
) );
