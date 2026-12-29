// RankGrow frontend helpers (vanilla JS, no dependencies beyond Bootstrap)
document.addEventListener('DOMContentLoaded', function () {
    // Show / hide password toggles: <button data-toggle-password="#password">
    document.querySelectorAll('[data-toggle-password]').forEach(function (button) {
        button.addEventListener('click', function () {
            var input = document.querySelector(button.getAttribute('data-toggle-password'));
            if (!input) return;
            var showing = input.type === 'text';
            input.type = showing ? 'password' : 'text';
            button.innerHTML = showing
                ? '<i class="bi bi-eye"></i>'
                : '<i class="bi bi-eye-slash"></i>';
            button.setAttribute('aria-label', showing ? 'Show password' : 'Hide password');
        });
    });

    // Confirm before submitting forms marked data-confirm="message"
    document.querySelectorAll('form[data-confirm]').forEach(function (form) {
        form.addEventListener('submit', function (event) {
            if (!window.confirm(form.getAttribute('data-confirm'))) {
                event.preventDefault();
            }
        });
    });

    // Prevent double submission on POST forms
    document.querySelectorAll('form[method="post" i]').forEach(function (form) {
        form.addEventListener('submit', function () {
            var submit = form.querySelector('[type="submit"]');
            if (submit) {
                setTimeout(function () { submit.disabled = true; }, 0);
            }
        });
    });
    // Razorpay checkout (Phase 4/5): configuration comes from data
    // attributes so no inline script is needed (strict CSP).
    var rzpConfig = document.getElementById('rzp-config');
    var rzpButton = document.getElementById('rzp-pay-button');
    if (rzpConfig && rzpButton && typeof Razorpay !== 'undefined') {
        var rzp = new Razorpay({
            key: rzpConfig.getAttribute('data-key'),
            amount: parseInt(rzpConfig.getAttribute('data-amount'), 10),
            currency: rzpConfig.getAttribute('data-currency'),
            name: 'RankGrow',
            description: rzpConfig.getAttribute('data-description'),
            order_id: rzpConfig.getAttribute('data-order-id'),
            prefill: {
                name: rzpConfig.getAttribute('data-prefill-name'),
                email: rzpConfig.getAttribute('data-prefill-email')
            },
            handler: function (response) {
                document.getElementById('rzp-order-id').value = response.razorpay_order_id;
                document.getElementById('rzp-payment-id').value = response.razorpay_payment_id;
                document.getElementById('rzp-signature').value = response.razorpay_signature;
                document.getElementById('rzp-verify-form').submit();
            },
            modal: {
                ondismiss: function () {
                    document.getElementById('rzp-failed-form').submit();
                }
            }
        });
        rzp.on('payment.failed', function () {
            document.getElementById('rzp-failed-form').submit();
        });
        rzpButton.addEventListener('click', function () { rzp.open(); });
        rzp.open();
    }

  // Copy-to-clipboard buttons (e.g. UPI ID at checkout).
  document.querySelectorAll('[data-copy-target]').forEach(function (button) {
    button.addEventListener('click', function () {
      var el = document.getElementById(button.getAttribute('data-copy-target'));
      if (el && navigator.clipboard) {
        navigator.clipboard.writeText(el.textContent.trim());
        button.textContent = 'Copied';
        setTimeout(function () { button.textContent = 'Copy'; }, 2000);
      }
    });
  });
});
