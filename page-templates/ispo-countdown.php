<?php

/**
 * Template Name: ISPO Countdown Page
 *
 * @package CardanoPress Bootstrap
 * @since 0.1.0
 */

use PBWebDev\CardanoPress\ISPO\Actions;

if ( ! function_exists( 'cpISPO' ) ) {
	get_header();

	?>

<div class="container">
	<main class="<?php echo esc_attr( cardanopress_bootstrap_class( 'content-full' ) ); ?>">

		<?php while ( have_posts() ) : ?>
			<?php the_post(); ?>

			<div class="text-center">
				<h1>Initial Stake Pool Offering (ISPO)</h1>

				<div class="alert alert-warning" role="alert">
					<?php esc_html_e( 'This page needs the CardanoPress - ISPO plugin to be installed and active.', 'cardanopress-bootstrap' ); ?>
				</div>
			</div>

			<?php the_content(); ?>
		<?php endwhile; ?>

	</main><!-- .content -->
</div>

	<?php

	get_footer();

	return;
}

$commence  = cpISPO()->option( 'rewards_commence' );
$conclude  = cpISPO()->option( 'rewards_conclude' );
$pool      = cpISPO()->delegationPool();
$pool_name = (string) ( $pool['name'] ?? '' );
$schedule  = array();

if ( ! empty( $commence ) ) {
	$schedule[] = 'Starts: ' . Actions::toUTC( $commence ) . ' UTC';
}

if ( ! empty( $conclude ) ) {
	// Rewards count the conclude epoch too, so the offering ends when the next epoch starts.
	$end_epoch  = (string) ( (int) $conclude + 1 );
	$schedule[] = 'Ends: ' . Actions::toUTC( $end_epoch ) . ' UTC';
}

$delegate_before = '';

if ( is_numeric( $commence ) && is_numeric( $conclude ) && (int) $commence <= (int) $conclude ) {
	// Stake delegated in an epoch is active two epochs later, so the last delegation that still earns
	// must be on chain before the epoch ahead of the conclude epoch starts.
	$delegate_before = Actions::toUTC( (string) ( (int) $conclude - 1 ) );
}

get_header();

?>

<div class="container">
	<main class="<?php echo esc_attr( cardanopress_bootstrap_class( 'content-full' ) ); ?>">

		<?php if ( ! empty( $conclude ) ) : ?>
		<script>
			var countDownDate = new Date( 1000 * <?php echo (int) Actions::toUnixTimestamp( $end_epoch ); ?> ).getTime();

			var x = setInterval( function() {
				var now = new Date().getTime();
				var distance = countDownDate - now;

				var days = Math.floor( distance / ( 1000 * 60 * 60 * 24 ) );
				var hours = Math.floor( ( distance % ( 1000 * 60 * 60 * 24 ) ) / ( 1000 * 60 * 60 ) );
				var minutes = Math.floor( ( distance % ( 1000 * 60 * 60 ) ) / ( 1000 * 60 ) );
				var seconds = Math.floor( ( distance % ( 1000 * 60 ) ) / 1000 );

				document.getElementById( "ispo-countdown" ).innerHTML = days + " days " + hours + " hours " + minutes + " minutes " + seconds + " seconds ";

				if ( distance < 0 ) {
					clearInterval( x );
					document.getElementById( "ispo-countdown" ).innerHTML = "ENDED";
				}
			}, 1000);
		</script>
		<?php endif; ?>


		<?php while ( have_posts() ) : ?>
			<?php the_post(); ?>

			<div class="text-center">
				<h1><?php echo esc_html( $pool_name ); ?> Initial Stake Pool Offering (ISPO)</h1>
				<?php if ( $schedule ) : ?>
					<p><?php echo esc_html( implode( ' | ', $schedule ) ); ?></p>
				<?php endif; ?>
				<?php if ( '' !== $delegate_before ) : ?>
					<p><?php echo esc_html( 'Delegate before: ' . $delegate_before . ' UTC' ); ?></p>
				<?php endif; ?>

				<?php if ( ! empty( $conclude ) ) : ?>
					<div id="ispo-countdown" class="fw-bold fs-1"></div>
				<?php endif; ?>
			</div>

			<?php the_content(); ?>
		<?php endwhile; ?>

	</main><!-- .content -->
</div>

<?php

get_footer();
