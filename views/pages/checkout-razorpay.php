<section class="rg-section pt-2">
    <div class="container" style="max-width:720px">
        <h1 class="rg-section-title mb-1">Pay with Razorpay</h1>
        <p class="rg-muted">
            <?= e($plan['name']) ?> · <strong><?= e(money_inr($plan['price'])) ?></strong>
            · Reference <?= e($payment['reference_code'] ?? '') ?>
        </p>
        <div class="rg-card">
            <p class="rg-muted">
                Complete the payment in the Razorpay window. Your plan is activated
                only after our server verifies the payment signature — closing this
                page does not activate anything.
            </p>
            <button class="btn btn-rg-primary" type="button" id="rzp-pay-button">
                <i class="bi bi-credit-card me-1"></i>Pay <?= e(money_inr($plan['price'])) ?> Securely
            </button>
            <p class="rg-muted small mt-3 mb-0">
                Prefer UPI QR payment?
                <a href="/checkout/<?= e($plan['slug']) ?>">Go back to checkout</a>.
            </p>
        </div>

        <form method="post" action="/checkout/razorpay/verify" id="rzp-verify-form" class="d-none">
            <?= csrf_field() ?>
            <input type="hidden" name="razorpay_order_id" id="rzp-order-id">
            <input type="hidden" name="razorpay_payment_id" id="rzp-payment-id">
            <input type="hidden" name="razorpay_signature" id="rzp-signature">
        </form>
        <form method="post" action="/checkout/razorpay/failed" id="rzp-failed-form" class="d-none">
            <?= csrf_field() ?>
            <input type="hidden" name="razorpay_order_id" value="<?= e($order['id']) ?>">
        </form>
    </div>
</section>
<div id="rzp-config" class="d-none"
     data-key="<?= e($razorpayKeyId) ?>"
     data-amount="<?= (int) $order['amount'] ?>"
     data-currency="<?= e($order['currency']) ?>"
     data-description="<?= e($plan['name']) ?>"
     data-order-id="<?= e($order['id']) ?>"
     data-prefill-name="<?= e($user['name'] ?? '') ?>"
     data-prefill-email="<?= e($user['email'] ?? '') ?>"></div>
<script src="https://checkout.razorpay.com/v1/checkout.js"></script>
