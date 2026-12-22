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
 * 2. Uncomment an example at the bottom of the snippet and update the configuration:
 *    - List the services that share this cutoff in service_ids. You can find a service's ID
 *      in the URL when editing it.
 *    - Set window to a duration like '30 days' or '1 year 6 months', or a fixed date like
 *      '2027-12-31'.
 *
 * 3. Add another instance for each window you need. If a service is in more than one, the
 *    earliest cutoff applies.
 *
 * Durations use whole years, months, weeks, or days and are measured from today in the site's
 * time zone. The cutoff includes the final day. An empty or invalid window is ignored.
 */
class GPB_Service_Booking_Future_Window {

	private $service_ids;
	private $window;

	public function __construct( array $args ) {
		$args = wp_parse_args( $args, array(
			'service_ids' => array(),
			'window'      => '',
		) );

		$this->service_ids = array_map( 'intval', (array) $args['service_ids'] );
		$this->window      = $args['window'];

		add_filter( 'gpb_availability_end', array( $this, 'filter_end' ), 10, 2 );
	}

	// Keep whichever cutoff comes first.
	public function filter_end( $end, $service ) {
		if ( ! in_array( (int) $service->get_id(), $this->service_ids, true ) ) {
			return $end;
		}

		$cutoff = $this->resolve_window( $this->window );

		if ( null === $cutoff || ( null !== $end && $end <= $cutoff ) ) {
			return $end;
		}

		return $cutoff;
	}

	// Turn a valid date or duration into a cutoff at the end of the final day.
	private function resolve_window( $window ) {
		if ( ! is_string( $window ) ) {
			return null;
		}

		$window = trim( $window );
		$date   = \DateTimeImmutable::createFromFormat( '!Y-m-d', $window, wp_timezone() );

		// Compare the formatted date with the input so impossible dates are not rolled forward.
		if ( $date && $date->format( 'Y-m-d' ) === $window ) {
			return \Carbon\CarbonImmutable::instance( $date )->endOfDay();
		}

		$units = $this->parse_duration( $window );
		if ( null === $units ) {
			return null;
		}

		// Don't let months overflow, so "1 month" from January 31 ends on the last day of February.
		return \GP_Bookings\Utils\DateTimeUtils::today()
			->addMonthsNoOverflow( $units['years'] * 12 + $units['months'] )
			->addDays( $units['weeks'] * 7 + $units['days'] )
			->endOfDay();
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

			if ( ! ctype_digit( $number ) || ! isset( $units[ $unit ] ) ) {
				return null;
			}

			$units[ $unit ] += (int) $number;
		}

		return $units;
	}

}

# Configuration

// Let customers book services 123 and 456 up to 30 days ahead.
new GPB_Service_Booking_Future_Window( array(
	'service_ids' => array( 123, 456 ), // Enter one or more service IDs
	'window'      => '30 days',         // A duration like '30 days' or '1 year 6 months', or a date like '2027-12-31'
) );

// Stop taking bookings for service 789 after December 31, 2027.
// new GPB_Service_Booking_Future_Window( array(
// 	'service_ids' => array( 789 ),
// 	'window'      => '2027-12-31',
// ) );
