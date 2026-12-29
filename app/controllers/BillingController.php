<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Middleware\AuthMiddleware;
use App\Models\Database;
use App\Models\Payment;
use App\Models\Plan;
use App\Models\Setting;
use App\Models\Website;
use App\Services\BillingService;
use App\Services\LogoUploader;
use App\Services\RateLimiter;
use App\Services\RazorpayService;

/**
 * Checkout (Phase 4).
 *
 * Primary method: UPI QR. The payer scans the site owner's QR code,
 * pays the exact amount with the unique reference as the UPI note,
 * then submits the UTR. The payment stays "Pending Verification"
 * until an admin verifies it in their own UPI app and approves it —
 * submission alone never activates a plan.
 *
 * Secondary method: Razorpay, only when its keys are configured.
 * Activation then requires server-side signature verification or a
 * signature-verified webhook.
 */
final class BillingController
{
    /** Checkout page for a paid plan. */
    public function checkout(string $slug): void
    {
        AuthMiddleware::requireLogin();
        $plan = $this->paidPlanOr404($slug);
        $user = current_user();
        $userId = (int) $user['id'];
        $isFeatured = $plan['billing_period'] === 'one_time';

        render('pages/checkout', [
            'title' => 'Checkout — ' . $plan['name'] . ' — RankGrow',
            'meta_description' => 'Complete your RankGrow plan purchase securely.',
            'user' => $user,
            'plan' => $plan,
            'isFeatured' => $isFeatured,
            'approvedWebsites' => array_values(array_filter(
                Website::forUser($userId),
                static fn (array $w): bool => $w['status'] === 'approved'
            )),
            'upi' => Setting::upi(),
            'upiConfigured' => Setting::upiConfigured(),
            'razorpayConfigured' => RazorpayService::isConfigured(),
            'payment' => null,
            'breadcrumbs' => [['Home', '/'], ['Pricing', '/pricing'], ['Checkout', null]],
        ]);
    }

    /**
     * Start a UPI QR payment: create the payment row with a unique
     * reference and show the QR page for it.
     */
    public function startUpi(string $slug): void
    {
        AuthMiddleware::requireLogin();
        if (!csrf_verify()) {
            flash('danger', 'Your session expired. Please try again.');
            redirect('/checkout/' . $slug);
        }
        $plan = $this->paidPlanOr404($slug);
        $user = current_user();
        $userId = (int) $user['id'];

        if (!Setting::upiConfigured()) {
            flash('warning',
                'UPI payment is not set up yet. The site administrator needs to '
                . 'add the UPI QR code and UPI ID first.');
            redirect('/checkout/' . $slug);
        }
        if (!$this->checkoutRateOk($userId)) {
            redirect('/checkout/' . $slug);
        }
        $websiteId = $this->featuredWebsiteId($plan, $userId, $slug);

        $paymentId = Payment::create(
            $userId,
            (int) $plan['id'],
            $websiteId,
            (float) $plan['price'],
            (string) ($plan['currency'] ?? 'INR'),
            'upi',
            Payment::newReferenceCode()
        );
        if ($paymentId === null) {
            flash('danger', 'Checkout could not be started. Please try again.');
            redirect('/checkout/' . $slug);
        }
        redirect('/checkout/payment/' . $paymentId);
    }

    /** UPI payment page: QR, exact amount, reference, UTR form. */
    public function upiPayment(string $id): void
    {
        AuthMiddleware::requireLogin();
        $user = current_user();
        $payment = Payment::findOwnById((int) $id, (int) $user['id']);
        if ($payment === null) {
            abort(404, 'This payment could not be found.');
        }
        render('pages/checkout-upi', [
            'title' => 'Pay with UPI — RankGrow',
            'meta_description' => 'Pay for your RankGrow plan using UPI and submit your transaction reference.',
            'user' => $user,
            'payment' => $payment,
            'upi' => Setting::upi(),
            'breadcrumbs' => [['Home', '/'], ['Pricing', '/pricing'], ['UPI Payment', null]],
        ]);
    }

    /** Payer submits the UTR (+ optional screenshot) for verification. */
    public function submitUtr(string $id): void
    {
        AuthMiddleware::requireLogin();
        $user = current_user();
        $userId = (int) $user['id'];
        if (!csrf_verify()) {
            flash('danger', 'Your session expired. Please try again.');
            redirect('/checkout/payment/' . $id);
        }
        $payment = Payment::findOwnById((int) $id, $userId);
        if ($payment === null) {
            abort(404, 'This payment could not be found.');
        }
        if ($payment['status'] !== 'created') {
            flash('warning', 'This payment has already been submitted. Its current status is shown below.');
            redirect('/checkout/payment/' . $id);
        }
        if (RateLimiter::tooMany('utr_submit', 10, 3600)) {
            flash('warning', 'Too many submissions. Please try again after one hour.');
            redirect('/checkout/payment/' . $id);
        }
        RateLimiter::hit('utr_submit');

        $utr = strtoupper(preg_replace('/\s+/', '', trim((string) ($_POST['utr'] ?? ''))) ?? '');
        if (!preg_match('/^[A-Z0-9]{6,64}$/', $utr)) {
            flash('danger',
                'Please enter the UTR / transaction reference from your UPI app '
                . '(letters and numbers, 6-64 characters).');
            redirect('/checkout/payment/' . $id);
        }
        if (Payment::utrTaken($utr, (int) $id)) {
            flash('danger',
                'This UTR has already been submitted for another payment. '
                . 'Each UPI transaction can be used only once.');
            redirect('/checkout/payment/' . $id);
        }

        $proofPath = null;
        if (isset($_FILES['proof']) && is_array($_FILES['proof'])
            && LogoUploader::hasUpload($_FILES['proof'])) {
            $upload = LogoUploader::store($_FILES['proof'], 'payment-proofs', 'payment screenshot');
            if ($upload['error'] !== null) {
                flash('danger', $upload['error']);
                redirect('/checkout/payment/' . $id);
            }
            $proofPath = $upload['path'];
        }

        try {
            $submitted = Payment::submitUtr((int) $id, $userId, $utr, $proofPath);
        } catch (\PDOException) {
            // Unique UTR raced with another submission.
            $submitted = false;
            if ($proofPath !== null) {
                LogoUploader::delete($proofPath);
            }
            flash('danger',
                'This UTR has already been submitted for another payment. '
                . 'Each UPI transaction can be used only once.');
            redirect('/checkout/payment/' . $id);
        }
        if (!$submitted) {
            if ($proofPath !== null) {
                LogoUploader::delete($proofPath);
            }
            flash('danger', 'Your payment reference could not be submitted. Please try again.');
            redirect('/checkout/payment/' . $id);
        }

        flash('success',
            'Payment reference submitted. Your plan will be activated after '
            . 'we verify the UPI transaction — usually within a few hours.');
        redirect('/user/subscription');
    }

    /* ---------------- Razorpay (secondary, optional) ---------------- */

    /** Create a Razorpay order and show the Razorpay checkout page. */
    public function startRazorpay(string $slug): void
    {
        AuthMiddleware::requireLogin();
        if (!csrf_verify()) {
            flash('danger', 'Your session expired. Please try again.');
            redirect('/checkout/' . $slug);
        }
        $plan = $this->paidPlanOr404($slug);
        $user = current_user();
        $userId = (int) $user['id'];

        if (!RazorpayService::isConfigured()) {
            flash('warning',
                'Razorpay payment is not configured on this server. '
                . 'Please pay with the UPI QR code instead.');
            redirect('/checkout/' . $slug);
        }
        if (!$this->checkoutRateOk($userId)) {
            redirect('/checkout/' . $slug);
        }
        $websiteId = $this->featuredWebsiteId($plan, $userId, $slug);

        $paymentId = Payment::create(
            $userId,
            (int) $plan['id'],
            $websiteId,
            (float) $plan['price'],
            (string) ($plan['currency'] ?? 'INR'),
            'razorpay',
            Payment::newReferenceCode()
        );
        if ($paymentId === null) {
            flash('danger', 'Checkout could not be started. Please try again.');
            redirect('/checkout/' . $slug);
        }

        $amountPaise = (int) round((float) $plan['price'] * 100);
        $order = RazorpayService::createOrder($amountPaise, 'rankgrow_' . $paymentId, [
            'payment_id' => (string) $paymentId,
            'plan' => (string) $plan['slug'],
        ]);
        if ($order === null) {
            Payment::markFailed($paymentId);
            flash('danger', 'The payment gateway could not be reached. Please try UPI payment instead.');
            redirect('/checkout/' . $slug);
        }
        Payment::setOrderId($paymentId, $order['id']);

        render('pages/checkout-razorpay', [
            'title' => 'Pay with Razorpay — RankGrow',
            'meta_description' => 'Complete your RankGrow payment securely with Razorpay.',
            'user' => $user,
            'plan' => $plan,
            'payment' => Payment::findOwnById($paymentId, $userId),
            'order' => $order,
            'razorpayKeyId' => RazorpayService::keyId(),
            'breadcrumbs' => [['Home', '/'], ['Pricing', '/pricing'], ['Checkout', null]],
        ]);
    }

    /** Verify the Razorpay checkout handler response server-side. */
    public function verifyRazorpay(): void
    {
        AuthMiddleware::requireLogin();
        if (!csrf_verify()) {
            flash('danger', 'Your session expired. Please try again.');
            redirect('/pricing');
        }
        $userId = (int) current_user()['id'];
        $orderId = trim((string) ($_POST['razorpay_order_id'] ?? ''));
        $gatewayPaymentId = trim((string) ($_POST['razorpay_payment_id'] ?? ''));
        $signature = trim((string) ($_POST['razorpay_signature'] ?? ''));

        $payment = $orderId !== '' ? Payment::findByOrderId($orderId) : null;
        if ($payment === null || (int) $payment['user_id'] !== $userId) {
            abort(404, 'This payment could not be found.');
        }
        if (!RazorpayService::verifyCheckoutSignature($orderId, $gatewayPaymentId, $signature)) {
            flash('danger',
                'Payment verification failed, so nothing was activated. '
                . 'If money was deducted, it will be confirmed by webhook or refunded by Razorpay.');
            redirect('/user/subscription');
        }

        $result = BillingService::activatePaidPayment(
            (int) $payment['id'],
            'razorpay_checkout',
            $gatewayPaymentId,
            $signature,
            null
        );
        flash($result['ok'] ? 'success' : 'danger', $result['message']);
        redirect('/user/subscription');
    }

    /** Browser-reported Razorpay failure: record it, activate nothing. */
    public function failedRazorpay(): void
    {
        AuthMiddleware::requireLogin();
        if (!csrf_verify()) {
            redirect('/pricing');
        }
        $userId = (int) current_user()['id'];
        $orderId = trim((string) ($_POST['razorpay_order_id'] ?? ''));
        $payment = $orderId !== '' ? Payment::findByOrderId($orderId) : null;
        if ($payment !== null && (int) $payment['user_id'] === $userId
            && $payment['status'] === 'created') {
            Payment::markFailed((int) $payment['id']);
        }
        flash('warning', 'Payment was not completed. Nothing was charged or activated.');
        redirect('/user/subscription');
    }

    /**
     * Razorpay webhook. CSRF-exempt by design; authenticity comes from
     * the HMAC signature over the raw body. Idempotent: replaying the
     * same event changes nothing after the first activation.
     */
    public function webhook(): void
    {
        $rawBody = file_get_contents('php://input') ?: '';
        $signature = (string) ($_SERVER['HTTP_X_RAZORPAY_SIGNATURE'] ?? '');

        if (!RazorpayService::webhookConfigured()) {
            $this->webhookResponse(503, 'Webhook is not configured.');
        }
        if (!RazorpayService::verifyWebhookSignature($rawBody, $signature)) {
            $this->webhookResponse(400, 'Invalid signature.');
        }

        $event = json_decode($rawBody, true);
        if (!is_array($event) || empty($event['event'])) {
            $this->webhookResponse(400, 'Invalid payload.');
        }

        $entity = $event['payload']['payment']['entity'] ?? null;
        if (!is_array($entity) || empty($entity['order_id'])) {
            // Events without a payment entity need no action.
            $this->webhookResponse(200, 'Ignored.');
        }
        $payment = Payment::findByOrderId((string) $entity['order_id']);
        if ($payment === null) {
            $this->webhookResponse(200, 'Unknown order ignored.');
        }

        $eventName = (string) $event['event'];
        if (in_array($eventName, ['payment.captured', 'order.paid'], true)) {
            $amountPaise = (int) ($entity['amount'] ?? 0);
            $expectedPaise = (int) round((float) $payment['amount'] * 100);
            if ($amountPaise !== $expectedPaise
                || strtoupper((string) ($entity['currency'] ?? 'INR')) !== 'INR') {
                error_log('[RankGrow] Razorpay webhook amount mismatch for payment '
                    . (int) $payment['id']);
                $this->webhookResponse(200, 'Amount mismatch ignored.');
            }
            BillingService::activatePaidPayment(
                (int) $payment['id'],
                'razorpay_webhook',
                isset($entity['id']) ? (string) $entity['id'] : null,
                $signature,
                isset($entity['method']) ? (string) $entity['method'] : null,
                $event
            );
        } elseif ($eventName === 'payment.failed') {
            Payment::markFailed(
                (int) $payment['id'],
                isset($entity['id']) ? (string) $entity['id'] : null
            );
        }

        $this->webhookResponse(200, 'OK.');
    }

    /* ---------------- Helpers ---------------- */

    private function paidPlanOr404(string $slug): array
    {
        $plan = Plan::findBySlug($slug);
        if ($plan === null || (float) $plan['price'] <= 0) {
            abort(404, 'This plan could not be found.');
        }
        return $plan;
    }

    private function checkoutRateOk(int $userId): bool
    {
        if (RateLimiter::tooMany('checkout', 10, 3600)
            || Payment::countCreatedLastHour($userId) >= 10) {
            flash('warning', 'Too many checkout attempts. Please try again after one hour.');
            return false;
        }
        RateLimiter::hit('checkout');
        return true;
    }

    /**
     * Featured Promotion needs one of the user's approved websites.
     * Redirects back to checkout with a message when invalid.
     */
    private function featuredWebsiteId(array $plan, int $userId, string $slug): ?int
    {
        if ($plan['billing_period'] !== 'one_time') {
            return null;
        }
        $websiteId = isset($_POST['website_id']) && is_numeric($_POST['website_id'])
            ? (int) $_POST['website_id']
            : 0;
        $website = $websiteId > 0 ? Website::findOwnById($websiteId, $userId) : null;
        if ($website === null || $website['status'] !== 'approved') {
            flash('danger',
                'Featured Promotion needs one of your approved websites. '
                . 'Submit a website and wait for approval first.');
            redirect('/checkout/' . $slug);
        }
        return $websiteId;
    }

    private function webhookResponse(int $status, string $message): never
    {
        http_response_code($status);
        header('Content-Type: application/json');
        echo json_encode(['status' => $message]);
        exit;
    }
}
