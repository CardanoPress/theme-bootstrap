<?php
/**
 * Renders the ISPO Countdown page template against ISPO's saved rewards dates.
 *
 * @package CardanoPress Bootstrap
 */

namespace Tests\Integration;

use WP_UnitTestCase;

class IspoCountdownTest extends WP_UnitTestCase {

	/**
	 * Renders the template for one of the pool rows set up in tests/bootstrap.php.
	 *
	 * @param string $pool_id Pool ID of the row to show.
	 *
	 * @return array{schedule: string, delegate_before: string, timestamp: string, countdown: bool, year_2017: int}
	 */
	private function render( string $pool_id ): array {
		$id = self::factory()->post->create( array( 'post_type' => 'page' ) );

		update_post_meta( $id, '_wp_page_template', 'page-templates/ispo-countdown.php' );
		update_post_meta( $id, 'cp-ispo_pool_id', $pool_id );
		$this->go_to( get_permalink( $id ) );

		ob_start();
		include get_template_directory() . '/page-templates/ispo-countdown.php';

		$html = (string) ob_get_clean();

		preg_match( '#\(ISPO\)</h1>\s*(<p>.*?</p>)?#s', $html, $schedule );
		preg_match( '#<p>Delegate before: .*?</p>#s', $html, $delegate_before );
		preg_match( '#new Date\( 1000 \* (\d+) \)#', $html, $timestamp );

		// Assert on these parts, so a failure does not print the whole page.
		return array(
			'schedule'        => $schedule[1] ?? '',
			'delegate_before' => $delegate_before[0] ?? '',
			'timestamp'       => $timestamp[1] ?? '',
			'countdown'       => false !== strpos( $html, 'id="ispo-countdown"' ),
			'year_2017'       => preg_match_all( '/\b2017\b/', $html ),
		);
	}

	public function test_no_dates_print_no_schedule_or_countdown(): void {
		$this->assertSame(
			array(
				'schedule'        => '',
				'delegate_before' => '',
				'timestamp'       => '',
				'countdown'       => false,
				'year_2017'       => 0,
			),
			$this->render( 'pool1nodates' )
		);
	}

	public function test_commence_only_prints_the_start_and_no_countdown(): void {
		$this->assertSame(
			array(
				'schedule'        => '<p>Starts: November 21, 2023 9:44 pm UTC</p>',
				'delegate_before' => '',
				'timestamp'       => '',
				'countdown'       => false,
				'year_2017'       => 0,
			),
			$this->render( 'pool1commence' )
		);
	}

	public function test_conclude_only_prints_the_end_and_counts_down_to_it(): void {
		$this->assertSame(
			array(
				'schedule'        => '<p>Ends: January 15, 2024 9:44 pm UTC</p>',
				'delegate_before' => '',
				'timestamp'       => '1705355091',
				'countdown'       => true,
				'year_2017'       => 0,
			),
			$this->render( 'pool1conclude' )
		);
	}

	public function test_both_dates_print_the_schedule_and_countdown(): void {
		$this->assertSame(
			array(
				'schedule'        => '<p>Starts: April 24, 2027 9:44 pm UTC | Ends: June 18, 2027 9:44 pm UTC</p>',
				'delegate_before' => '<p>Delegate before: June 8, 2027 9:44 pm UTC</p>',
				'timestamp'       => '1813355091',
				'countdown'       => true,
				'year_2017'       => 0,
			),
			$this->render( 'pool1both' )
		);
	}

	public function test_equal_dates_span_the_one_epoch(): void {
		$this->assertSame(
			array(
				'schedule'        => '<p>Starts: April 24, 2027 9:44 pm UTC | Ends: April 29, 2027 9:44 pm UTC</p>',
				'delegate_before' => '<p>Delegate before: April 19, 2027 9:44 pm UTC</p>',
				'timestamp'       => '1809035091',
				'countdown'       => true,
				'year_2017'       => 0,
			),
			$this->render( 'pool1equal' )
		);
	}

	public function test_inverted_dates_print_no_delegate_before(): void {
		$this->assertSame(
			array(
				'schedule'        => '<p>Starts: June 13, 2027 9:44 pm UTC | Ends: April 29, 2027 9:44 pm UTC</p>',
				'delegate_before' => '',
				'timestamp'       => '1809035091',
				'countdown'       => true,
				'year_2017'       => 0,
			),
			$this->render( 'pool1inverted' )
		);
	}
}
