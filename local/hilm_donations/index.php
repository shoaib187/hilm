<?php
// This file is part of Moodle - http://moodle.org/
//
// Support HILM — Public Donations Portal (No LMS login required).
// Matches the HILM reference design with live interactive credit card preview,
// reusable local_hilm_input & local_hilm_button plugins, real DB ledger recording,
// and printable HILM-DON-* digital receipts.

require_once((!empty($_SERVER['DOCUMENT_ROOT']) && file_exists($_SERVER['DOCUMENT_ROOT'] . '/config.php'))
    ? $_SERVER['DOCUMENT_ROOT'] . '/config.php'
    : __DIR__ . '/../../config.php');

$context = context_system::instance();
$PAGE->set_url(new moodle_url('/local/hilm_donations/index.php'));
$PAGE->set_context($context);
$PAGE->set_pagelayout('public');
$PAGE->set_title('Support HILM — Secure Donation');
$PAGE->set_heading('Support HILM');

$categories = [
    'general'         => 'General Donation',
    'sponsor_student' => 'Sponsor a Student',
    'zakat'           => 'Zakat',
    'sadaqah'         => 'Sadaqah',
];

$presets = [10, 25, 50, 100, 250];
$category = optional_param('category', 'general', PARAM_ALPHANUMEXT);
if (!array_key_exists($category, $categories)) {
    $category = 'general';
}

$receipttxn = trim(optional_param('receipt', '', PARAM_ALPHANUMEXT));
$receipt = null;
if ($receipttxn !== '') {
    $receipt = $DB->get_record('local_hilm_donations', ['txnid' => $receipttxn]);
}

$amount = (float)optional_param('amount', 50, PARAM_FLOAT);
if ($amount < 1) {
    $amount = 50;
}
$customamountraw = trim(optional_param('custom_amount', '', PARAM_RAW_TRIMMED));
$cardnumberraw = trim(optional_param('card_number', '', PARAM_RAW_TRIMMED));
$donorname = trim(optional_param('donorname', '', PARAM_TEXT));
$cardexpiry = trim(optional_param('card_expiry', '', PARAM_RAW_TRIMMED));
$cardcvv = trim(optional_param('card_cvv', '', PARAM_RAW_TRIMMED));

$errors = [];
$globalerror = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && confirm_sesskey()) {
    if ($customamountraw !== '') {
        $amount = (float)$customamountraw;
    }

    if ($amount < 1 || $amount > 1000000) {
        $globalerror = 'Please select or enter a valid donation amount (minimum $1 USD).';
    }

    // Validate card number (digits only, 13-19 digits; never stored in full).
    $carddigits = preg_replace('/\D+/', '', $cardnumberraw);
    if (strlen($carddigits) < 13 || strlen($carddigits) > 19) {
        $errors['card_number'] = 'Please enter a valid 16-digit card number.';
    }

    if ($donorname === '' || core_text::strlen($donorname) < 2) {
        $errors['donorname'] = 'Please enter the card holder name.';
    }

    // Validate MM/YY expiration date and check not expired.
    if (!preg_match('/^(0[1-9]|1[0-2])\/(\d{2})$/', $cardexpiry, $m)) {
        $errors['card_expiry'] = 'Use MM/YY format.';
    } else {
        $expmonth = (int)$m[1];
        $expyear = 2000 + (int)$m[2];
        $nowyear = (int)date('Y');
        $nowmonth = (int)date('n');
        if ($expyear < $nowyear || ($expyear === $nowyear && $expmonth < $nowmonth)) {
            $errors['card_expiry'] = 'This card has expired.';
        }
    }

    // Validate 3-4 digit CVV (never stored).
    $cvvdigits = preg_replace('/\D+/', '', $cardcvv);
    if (strlen($cvvdigits) < 3 || strlen($cvvdigits) > 4) {
        $errors['card_cvv'] = 'Enter 3 or 4 digits.';
    }

    if (empty($errors) && $globalerror === '') {
        // Detect card network cleanly for safe masked receipt metadata only.
        $brand = 'MasterCard';
        if (strpos($carddigits, '4') === 0) {
            $brand = 'Visa';
        } else if (preg_match('/^3[47]/', $carddigits)) {
            $brand = 'Amex';
        }
        $last4 = substr($carddigits, -4);

        $txnid = 'HILM-DON-' . strtoupper(substr(md5(uniqid('', true)), 0, 10));
        $record = (object)[
            'txnid'       => $txnid,
            'category'    => $category,
            'donorname'   => $donorname,
            'donoremail'  => (isloggedin() && !isguestuser()) ? $USER->email : '',
            'amount'      => round($amount, 2),
            'currency'    => 'USD',
            'studentnote' => $brand . ' •••• ' . $last4,
            'status'      => 'completed',
            'timecreated' => time(),
        ];
        $DB->insert_record('local_hilm_donations', $record);

        // PRG redirect prevents accidental duplicate submissions on page refresh.
        redirect(new moodle_url('/donate', ['receipt' => $txnid]));
    }
}

$displayamount = (floor($amount) == $amount) ? (string)(int)$amount : number_format($amount, 2);
$ispreset = in_array((int)$amount, $presets, true) && $customamountraw === '';

$heartsvg = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" width="16" height="16" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M20.84 4.61a5.5 5.5 0 00-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 00-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 000-7.78z"/></svg>';

echo $OUTPUT->header();
?>
<div class="hilm-donate-shell">
    <div class="hilm-donate-card">
        <?php if ($receipt): ?>
            <div class="hilm-receipt-wrap">
                <div class="hilm-receipt-badge" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                    </svg>
                </div>
                <span class="hilm-eyebrow justify-content-center mb-2">Digital Donation Receipt</span>
                <h1 class="hilm-donate-title" style="font-size: 1.55rem; margin-bottom: 0.35rem;">
                    JazakAllah Khair, <?php echo s($receipt->donorname); ?>
                </h1>
                <p class="hilm-donate-subtitle" style="font-size: 0.88rem;">
                    Your charitable donation has been recorded in the isolated HILM Charitable Fund.
                </p>

                <div class="hilm-receipt-box">
                    <div class="hilm-receipt-row">
                        <span class="text-muted">Receipt Reference</span>
                        <strong><?php echo s($receipt->txnid); ?></strong>
                    </div>
                    <div class="hilm-receipt-row">
                        <span class="text-muted">Fund Category</span>
                        <strong><?php echo s($categories[$receipt->category] ?? 'General Donation'); ?></strong>
                    </div>
                    <?php if (!empty($receipt->studentnote)): ?>
                        <div class="hilm-receipt-row">
                            <span class="text-muted">Payment Method</span>
                            <strong><?php echo s($receipt->studentnote); ?></strong>
                        </div>
                    <?php endif; ?>
                    <div class="hilm-receipt-row">
                        <span class="text-muted">Date</span>
                        <strong><?php echo userdate($receipt->timecreated, '%d %B %Y, %H:%M'); ?></strong>
                    </div>
                    <div class="hilm-receipt-row">
                        <span class="fw-bold">Total Donated</span>
                        <strong style="color: #253F75;">$<?php echo number_format((float)$receipt->amount, 2); ?> USD</strong>
                    </div>
                </div>

                <div class="hilm-receipt-actions">
                    <?php
                    echo \local_hilm_button\renderer::solid('Print Receipt', '', [
                        'type' => 'button',
                        'surface' => 'light',
                        'size' => 'md',
                        'id' => 'hilmPrintReceiptBtn',
                        'iconhtml' => '<i class="fa fa-print" aria-hidden="true"></i>',
                    ]);
                    echo \local_hilm_button\renderer::outline(
                        'Make Another Donation',
                        (new moodle_url('/donate'))->out(false),
                        ['surface' => 'light', 'size' => 'md']
                    );
                    ?>
                </div>
            </div>
            <script>
            document.getElementById('hilmPrintReceiptBtn')?.addEventListener('click', function() { window.print(); });
            </script>
        <?php else: ?>
            <!-- Card Top Header -->
            <div class="hilm-donate-head">
                <div class="hilm-donate-head__left">
                    <div class="hilm-donate-icon-badge" aria-hidden="true">
                        <?php echo $heartsvg; ?>
                    </div>
                    <div>
                        <h1 class="hilm-donate-title">Support HILM</h1>
                        <p class="hilm-donate-subtitle">Make a difference with your donation</p>
                    </div>
                </div>
                <div class="hilm-donate-secure-tag">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 3l7 3v5c0 4.9-3 9.2-7 10.5C8 20.2 5 15.9 5 11V6l7-3z" />
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9.5 12.2l1.8 1.8 3.5-3.8" />
                    </svg>
                    <span>Secure donation</span>
                </div>
            </div>

            <?php if ($globalerror !== ''): ?>
                <div class="hilm-auth-alert hilm-auth-alert--error mb-3" role="alert"><?php echo s($globalerror); ?></div>
            <?php endif; ?>

            <form method="post" action="<?php echo (new moodle_url('/donate'))->out(false); ?>" class="hilm-donate-form" id="hilmDonateForm" novalidate>
                <input type="hidden" name="sesskey" value="<?php echo sesskey(); ?>" />
                <input type="hidden" name="category" value="<?php echo s($category); ?>" />
                <input type="hidden" name="amount" id="hilmDonateAmount" value="<?php echo s($displayamount); ?>" />

                <div class="hilm-donate-grid">
                    <!-- LEFT COLUMN: Live Dark Credit Card Preview + Amount Picker -->
                    <div>
                        <div class="hilm-cc-preview" aria-label="Live card preview">
                            <div class="hilm-cc-top">
                                <div class="hilm-cc-chip-wrap">
                                    <div class="hilm-cc-chip" aria-hidden="true"></div>
                                    <div class="hilm-cc-brand-label" id="hilmCardBrandLabel">MASTER CARD</div>
                                </div>
                                <div class="hilm-cc-logo" id="hilmCardLogo">
                                    <span class="hilm-cc-circles" aria-hidden="true">
                                        <span class="hilm-cc-circle hilm-cc-circle--red"></span>
                                        <span class="hilm-cc-circle hilm-cc-circle--amber"></span>
                                    </span>
                                </div>
                            </div>

                            <div class="hilm-cc-middle">
                                <div class="hilm-cc-number" id="hilmCardNumPreview">&bull;&bull;&bull;&bull;&nbsp;&nbsp;&bull;&bull;&bull;&bull;&nbsp;&nbsp;&bull;&bull;&bull;&bull;&nbsp;&nbsp;&bull;&bull;&bull;&bull;</div>
                            </div>

                            <div class="hilm-cc-bottom">
                                <div>
                                    <div class="hilm-cc-meta-label">CARD HOLDER</div>
                                    <div class="hilm-cc-meta-val" id="hilmCardHolderPreview">YOUR NAME</div>
                                </div>
                                <div class="hilm-cc-expires">
                                    <div class="hilm-cc-meta-label">EXPIRES</div>
                                    <div class="hilm-cc-meta-val" id="hilmCardExpPreview">MM/YY</div>
                                </div>
                            </div>
                        </div>

                        <div class="hilm-amount-section">
                            <label class="hilm-amount-label">Select Amount (USD)</label>
                            <div class="hilm-amount-grid" role="group" aria-label="Donation preset amounts">
                                <?php foreach ($presets as $preset): ?>
                                    <button
                                        type="button"
                                        class="hilm-amount-btn <?php echo ($ispreset && (int)$amount === $preset) ? 'is-active' : ''; ?>"
                                        data-amount="<?php echo $preset; ?>"
                                    >$<?php echo $preset; ?></button>
                                <?php endforeach; ?>
                            </div>
                            <input
                                type="number"
                                name="custom_amount"
                                id="hilmCustomAmount"
                                class="hilm-amount-custom"
                                min="1"
                                step="1"
                                placeholder="Custom amount"
                                value="<?php echo s($customamountraw); ?>"
                                aria-label="Custom donation amount in USD"
                            />
                        </div>
                    </div>

                    <!-- RIGHT COLUMN: Card Inputs (local_hilm_input) + Secure Note + CTA (local_hilm_button) -->
                    <div>
                        <?php
                        echo \local_hilm_input\renderer::text('card_number', 'Card Number', [
                            'id' => 'hilm_card_number',
                            'placeholder' => '1234 5678 9012 3456',
                            'value' => $cardnumberraw,
                            'required' => true,
                            'autocomplete' => 'cc-number',
                            'error' => $errors['card_number'] ?? '',
                        ]);

                        echo \local_hilm_input\renderer::text('donorname', 'Card Holder', [
                            'id' => 'hilm_card_holder',
                            'placeholder' => 'AHMED HASSAN',
                            'value' => $donorname,
                            'required' => true,
                            'autocomplete' => 'cc-name',
                            'error' => $errors['donorname'] ?? '',
                        ]);
                        ?>

                        <div class="hilm-donate-two-col">
                            <div>
                                <?php
                                echo \local_hilm_input\renderer::text('card_expiry', 'Expiration Date', [
                                    'id' => 'hilm_card_expiry',
                                    'placeholder' => 'MM/YY',
                                    'value' => $cardexpiry,
                                    'required' => true,
                                    'autocomplete' => 'cc-exp',
                                    'error' => $errors['card_expiry'] ?? '',
                                ]);
                                ?>
                            </div>
                            <div>
                                <?php
                                echo \local_hilm_input\renderer::text('card_cvv', 'CVV', [
                                    'id' => 'hilm_card_cvv',
                                    'placeholder' => '123',
                                    'required' => true,
                                    'autocomplete' => 'cc-csc',
                                    'error' => $errors['card_cvv'] ?? '',
                                ]);
                                ?>
                            </div>
                        </div>

                        <div class="hilm-secure-banner">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true">
                                <rect x="5" y="11" width="14" height="9" rx="2" />
                                <path stroke-linecap="round" d="M8 11V7.5a4 4 0 018 0V11" />
                            </svg>
                            <span><strong>Secure Donation:</strong> Your payment information is encrypted and secure.</span>
                        </div>

                        <?php
                        echo \local_hilm_button\renderer::solid('DONATE $' . $displayamount, '', [
                            'id' => 'hilmDonateSubmitBtn',
                            'type' => 'submit',
                            'surface' => 'light',
                            'size' => 'md',
                            'iconhtml' => $heartsvg,
                            'extraclass' => 'hilm-donate-submit is-muted',
                        ]);
                        ?>
                    </div>
                </div>
            </form>

            <script>
            (function() {
                var numInput = document.getElementById('hilm_card_number');
                var holderInput = document.getElementById('hilm_card_holder');
                var expInput = document.getElementById('hilm_card_expiry');
                var cvvInput = document.getElementById('hilm_card_cvv');
                var customInput = document.getElementById('hilmCustomAmount');
                var hiddenAmount = document.getElementById('hilmDonateAmount');
                var submitBtn = document.getElementById('hilmDonateSubmitBtn');
                var presetBtns = document.querySelectorAll('.hilm-amount-btn');

                var numPreview = document.getElementById('hilmCardNumPreview');
                var holderPreview = document.getElementById('hilmCardHolderPreview');
                var expPreview = document.getElementById('hilmCardExpPreview');
                var brandLabel = document.getElementById('hilmCardBrandLabel');
                var brandLogo = document.getElementById('hilmCardLogo');

                if (numInput) {
                    numInput.setAttribute('maxlength', '19');
                    numInput.setAttribute('inputmode', 'numeric');
                }
                if (expInput) {
                    expInput.setAttribute('maxlength', '5');
                    expInput.setAttribute('inputmode', 'numeric');
                }
                if (cvvInput) {
                    cvvInput.setAttribute('maxlength', '4');
                    cvvInput.setAttribute('inputmode', 'numeric');
                }

                function updateSubmitLabel(val) {
                    var clean = parseFloat(val);
                    if (isNaN(clean) || clean < 1) {
                        clean = 0;
                    }
                    var formatted = (Math.floor(clean) === clean) ? String(clean) : clean.toFixed(2);
                    if (hiddenAmount) {
                        hiddenAmount.value = formatted;
                    }
                    var span = submitBtn ? submitBtn.querySelector('span') : null;
                    if (span) {
                        span.textContent = clean > 0 ? ('DONATE $' + formatted) : 'DONATE';
                    }
                    updateReadyState();
                }

                function updateReadyState() {
                    if (!submitBtn) return;
                    var digits = (numInput?.value || '').replace(/\D/g, '');
                    var holder = (holderInput?.value || '').trim();
                    var exp = (expInput?.value || '').trim();
                    var cvv = (cvvInput?.value || '').replace(/\D/g, '');
                    var amt = parseFloat(hiddenAmount?.value || '0');
                    var ready = digits.length >= 13 && holder.length >= 2 && /^\d{2}\/\d{2}$/.test(exp) && cvv.length >= 3 && amt >= 1;
                    submitBtn.classList.toggle('is-muted', !ready);
                }

                function syncCardNumber() {
                    if (!numInput) return;
                    var digits = numInput.value.replace(/\D/g, '').slice(0, 16);
                    var grouped = digits.match(/.{1,4}/g);
                    numInput.value = grouped ? grouped.join(' ') : '';

                    // Update brand logo & label dynamically.
                    if (digits.startsWith('4')) {
                        if (brandLabel) brandLabel.textContent = 'VISA';
                        if (brandLogo) brandLogo.innerHTML = '<span class="hilm-cc-brand-badge">VISA</span>';
                    } else if (/^3[47]/.test(digits)) {
                        if (brandLabel) brandLabel.textContent = 'AMERICAN EXPRESS';
                        if (brandLogo) brandLogo.innerHTML = '<span class="hilm-cc-brand-badge">AMEX</span>';
                    } else {
                        if (brandLabel) brandLabel.textContent = 'MASTER CARD';
                        if (brandLogo) brandLogo.innerHTML = '<span class="hilm-cc-circles"><span class="hilm-cc-circle hilm-cc-circle--red"></span><span class="hilm-cc-circle hilm-cc-circle--amber"></span></span>';
                    }

                    // Render 16-slot masked preview with typed digits + bullet dots.
                    var padded = (digits + '••••••••••••••••').slice(0, 16);
                    var slots = padded.match(/.{1,4}/g) || [];
                    if (numPreview) {
                        numPreview.innerHTML = slots.join('&nbsp;&nbsp;');
                    }
                    updateReadyState();
                }

                function syncCardHolder() {
                    if (!holderInput) return;
                    var v = holderInput.value.trim();
                    if (holderPreview) {
                        holderPreview.textContent = v ? v.toUpperCase() : 'YOUR NAME';
                    }
                    updateReadyState();
                }

                function syncCardExpiry() {
                    if (!expInput) return;
                    var digits = expInput.value.replace(/\D/g, '').slice(0, 4);
                    if (digits.length >= 3) {
                        expInput.value = digits.slice(0, 2) + '/' + digits.slice(2);
                    } else {
                        expInput.value = digits;
                    }
                    if (expPreview) {
                        expPreview.textContent = expInput.value || 'MM/YY';
                    }
                    updateReadyState();
                }

                function syncCardCvv() {
                    if (!cvvInput) return;
                    cvvInput.value = cvvInput.value.replace(/\D/g, '').slice(0, 4);
                    updateReadyState();
                }

                presetBtns.forEach(function(btn) {
                    btn.addEventListener('click', function() {
                        presetBtns.forEach(function(b) { b.classList.remove('is-active'); });
                        btn.classList.add('is-active');
                        if (customInput) customInput.value = '';
                        updateSubmitLabel(btn.getAttribute('data-amount') || '50');
                    });
                });

                if (customInput) {
                    customInput.addEventListener('input', function() {
                        var v = customInput.value.trim();
                        if (v !== '') {
                            presetBtns.forEach(function(b) { b.classList.remove('is-active'); });
                            updateSubmitLabel(v);
                        } else {
                            var activeBtn = document.querySelector('.hilm-amount-btn.is-active') || document.querySelector('.hilm-amount-btn[data-amount="50"]');
                            if (activeBtn) {
                                activeBtn.classList.add('is-active');
                                updateSubmitLabel(activeBtn.getAttribute('data-amount') || '50');
                            }
                        }
                    });
                }

                numInput?.addEventListener('input', syncCardNumber);
                holderInput?.addEventListener('input', syncCardHolder);
                expInput?.addEventListener('input', syncCardExpiry);
                cvvInput?.addEventListener('input', syncCardCvv);

                // Initial sync if repopulated after server validation error.
                syncCardNumber();
                syncCardHolder();
                syncCardExpiry();
                updateReadyState();
            })();
            </script>
        <?php endif; ?>
    </div>
</div>
<?php
echo $OUTPUT->footer();
