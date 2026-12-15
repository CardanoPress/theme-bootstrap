<?php

/**
 * The template for displaying the queried payment address.
 *
 * This can be overridden by copying it to yourtheme/cardanopress/part/payment-address.php.
 *
 * @package ThemePlate
 * @since   0.1.0
 */

?>


<div class="row align-items-center">
    <div class="col-sm-auto d-flex align-items-center justify-content-center">
        <img src="<?php echo function_exists( 'cardanopress_bootstrap_payment_address' ) ? cardanopress_bootstrap_payment_address() : includes_url( '/images/media/default.png' ); // Undefined while the theme runs below its PHP requirement. ?>" alt="QR Code" width="225" height="225" />
    </div>

    <div class="col-sm">
        <div class="input-group my-3">
            <input x-bind:value="paymentAddress" type="text" class="form-control" readonly disabled>
            <button class="btn btn-outline-secondary" x-on:click.prevent="clipboardValue(paymentAddress)">Copy</button>
        </div>
    </div>
</div>
