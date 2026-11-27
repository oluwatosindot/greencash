<?php
require_once 'includes/config.php';
$page_title = 'Your Salary Boost';
$page_description = "GreenCash gives salaried South Africans fast, fair access to a portion of their earned pay. R" . number_format(MIN_LOAN_AMOUNT, 0, '.', ',') . "–R" . number_format(MAX_LOAN_AMOUNT, 0, '.', ',') . " in minutes. Available 24 hours, 100% online.";

// Sticky form values — set by apply.php on validation failure so users don't
// lose 20 fields' worth of data on a single error. Consumed once then cleared.
$applyOld    = $_SESSION['apply_form_data']   ?? [];
$applyErrors = $_SESSION['apply_form_errors'] ?? [];
unset($_SESSION['apply_form_data'], $_SESSION['apply_form_errors']);

$applyVal = function (string $name) use ($applyOld): string {
    return isset($applyOld[$name]) ? htmlspecialchars((string) $applyOld[$name], ENT_QUOTES, 'UTF-8') : '';
};
$applySel = function (string $name, string $option) use ($applyOld): string {
    return (isset($applyOld[$name]) && (string) $applyOld[$name] === $option) ? 'selected' : '';
};

include 'includes/header.php';
?>

<script type="application/ld+json">
{
  "@context": "https://schema.org",
  "@type": "FinancialService",
  "name": "<?= htmlspecialchars(APP_NAME, ENT_QUOTES, 'UTF-8') ?>",
  "alternateName": "GreenCash Salary Advance",
  "description": "Fast, fair salary-advance loans for salaried South Africans.",
  "url": "<?= htmlspecialchars(APP_URL, ENT_QUOTES, 'UTF-8') ?>",
  "logo": "<?= htmlspecialchars(APP_URL, ENT_QUOTES, 'UTF-8') ?>/assets/img/favicon-512.png",
  "image": "<?= htmlspecialchars(APP_URL, ENT_QUOTES, 'UTF-8') ?>/assets/img/favicon-512.png",
  "telephone": "+27785177961",
  "email": "info@greencash.co.za",
  "address": {
    "@type": "PostalAddress",
    "addressCountry": "ZA"
  },
  "areaServed": {
    "@type": "Country",
    "name": "South Africa"
  },
  "openingHoursSpecification": [{
    "@type": "OpeningHoursSpecification",
    "dayOfWeek": ["Monday","Tuesday","Wednesday","Thursday","Friday","Saturday","Sunday"],
    "opens": "00:00",
    "closes": "23:59"
  }],
  "priceRange": "R<?= number_format(MIN_LOAN_AMOUNT, 0, '.', ',') ?>-R<?= number_format(MAX_LOAN_AMOUNT, 0, '.', ',') ?>",
  "currenciesAccepted": "ZAR"
}
</script>

<script type="application/ld+json">
{
  "@context": "https://schema.org",
  "@type": "FAQPage",
  "mainEntity": [
    {"@type":"Question","name":"Who can apply for a GreenCash loan?","acceptedAnswer":{"@type":"Answer","text":"You must be a salaried employee, 18 or older, a South African citizen or permanent resident, with a valid SA ID, an active bank account into which your salary is paid, and proof of income."}},
    {"@type":"Question","name":"How much can I borrow?","acceptedAnswer":{"@type":"Answer","text":"Loans range from R<?= number_format(MIN_LOAN_AMOUNT, 0, '.', ',') ?> to R<?= number_format(MAX_LOAN_AMOUNT, 0, '.', ',') ?> depending on your income and affordability assessment."}},
    {"@type":"Question","name":"How fast will I get my money?","acceptedAnswer":{"@type":"Answer","text":"Applications are processed quickly, often within minutes during business operations. Once approved and accepted, funds are paid directly to your bank account."}},
    {"@type":"Question","name":"What documents do I need?","acceptedAnswer":{"@type":"Answer","text":"A copy of your SA ID, your most recent payslip, three months of bank statements, and proof of residential address."}},
    {"@type":"Question","name":"What does earned wage access mean?","acceptedAnswer":{"@type":"Answer","text":"If your employer partners with GreenCash, you can draw down a portion of the salary you've already worked for during the current pay cycle, rather than waiting until payday."}},
    {"@type":"Question","name":"Is my information safe?","acceptedAnswer":{"@type":"Answer","text":"Yes. We handle your personal information securely and in line with South Africa's Protection of Personal Information Act (POPIA)."}}
  ]
}
</script>

<!-- ============ HERO ============ -->
<section class="hero" id="home">
    <div class="wrap">
        <div>
            <span class="eyebrow">● Available 24 hours · 100% online</span>
            <h1>Get the salary you've <span class="hl">already earned</span> — today.</h1>
            <p class="lead">GreenCash gives salaried South Africans fast, fair access to a portion of their earned pay. No queues, no paperwork mountains. Apply in minutes and get a decision quickly.</p>
            <div class="hero-actions">
                <a href="#apply" class="btn btn-primary">Apply for cash →</a>
                <a href="#how" class="btn btn-ghost btn-ghost--on-dark">See how it works</a>
            </div>
            <div class="trust-row">
                <div class="ti"><b>R<?= number_format(MIN_LOAN_AMOUNT, 0, '.', ' ') ?>–R<?= number_format(MAX_LOAN_AMOUNT, 0, '.', ' ') ?></b>Loan range</div>
                <div class="ti"><b>24 hrs</b>Always open</div>
                <div class="ti"><b>Minutes</b>To apply</div>
            </div>
        </div>

        <!-- Eligibility checklist -->
        <div class="calc-card">
            <h3>What you'll need</h3>
            <p class="sub">Make sure you have these ready before you apply.</p>
            <ul class="eligibility">
                <li><span class="ck">✓</span><span>Valid South African ID</span></li>
                <li><span class="ck">✓</span><span>Permanent employment (or approved contract)</span></li>
                <li><span class="ck">✓</span><span>Latest payslip</span></li>
                <li><span class="ck">✓</span><span>3 months of bank statements</span></li>
                <li><span class="ck">✓</span><span>18 years or older</span></li>
            </ul>
            <a href="#apply" class="btn btn-primary btn-block">Start your application →</a>
            <p class="calc-note">Application takes about 5 minutes. Decisions in minutes during business hours.</p>
        </div>
    </div>
</section>

<!-- ============ STRIP ============ -->
<div class="strip">
    <div class="wrap">
        <span>🇿🇦 <b>Proudly South African</b></span>
        <span>🔒 POPIA-aligned data handling</span>
        <span>⚡ Decisions in minutes</span>
        <span>🤝 Employer salary-advance partner</span>
    </div>
</div>

<!-- ============ HOW IT WORKS ============ -->
<section class="block" id="how">
    <div class="wrap">
        <div class="sec-head">
            <div class="kicker">Simple &amp; fast</div>
            <h2>Four steps to your salary boost</h2>
            <p>From application to payout — designed to be quick, transparent and stress-free.</p>
        </div>
        <div class="steps">
            <div class="step"><div class="num">1</div><h4>Apply online</h4><p>Fill in the secure form below in just a few minutes, any time of day.</p></div>
            <div class="step"><div class="num">2</div><h4>Upload documents</h4><p>Add your ID, latest payslip and proof of bank account.</p></div>
            <div class="step"><div class="num">3</div><h4>Get a decision</h4><p>We assess affordability and confirm your offer quickly.</p></div>
            <div class="step"><div class="num">4</div><h4>Receive your cash</h4><p>Once accepted, funds are paid directly into your bank account.</p></div>
        </div>
    </div>
</section>

<!-- ============ PRODUCTS ============ -->
<section class="block" id="products" style="background:var(--paper-2)">
    <div class="wrap">
        <div class="sec-head">
            <div class="kicker">Our products</div>
            <h2>Borrowing built around your payday</h2>
            <p>Whether you need a small bridge or access to pay you've already earned, we have an option.</p>
        </div>
        <div class="grid-3">
            <div class="card">
                <div class="ico">💸</div>
                <h3>Payday Loan</h3>
                <p>A short-term loan from R<?= number_format(MIN_LOAN_AMOUNT, 0, '.', ' ') ?> to R<?= number_format(MAX_LOAN_AMOUNT, 0, '.', ' ') ?> to bridge you to your next salary.</p>
            </div>
            <div class="card">
                <span class="tag">Popular</span>
                <div class="ico y">📈</div>
                <h3>Earned Wage Access</h3>
                <p>Through partner employers, draw down a portion of the salary you've already worked for — before payday.</p>
            </div>
            <div class="card">
                <div class="ico">🔁</div>
                <h3>Repeat Customer</h3>
                <p>Built a good track record with us? Enjoy faster approvals and higher limits on your next application.</p>
            </div>
        </div>
    </div>
</section>

<!-- ============ EMPLOYERS ============ -->
<section class="block" id="employers">
    <div class="wrap">
        <div class="band">
            <div class="ct">
                <h2>Partner with GreenCash for your team</h2>
                <p>Give your employees responsible access to a portion of their earned salary — a powerful, no-cost financial wellness benefit that reduces stress and boosts retention.</p>
                <button type="button" class="btn btn-yellow" data-open-partner-modal>Become a partner →</button>
            </div>
            <ul>
                <li><span class="ck">✓</span><span>Zero cost to your business to set up.</span></li>
                <li><span class="ck">✓</span><span>Reduces payroll advance requests and admin.</span></li>
                <li><span class="ck">✓</span><span>Improves staff financial wellbeing &amp; morale.</span></li>
                <li><span class="ck">✓</span><span>Fully managed, compliant and secure.</span></li>
            </ul>
        </div>
    </div>
</section>

<!-- ============ APPLY ============ -->
<section class="apply" id="apply">
    <div class="wrap">
        <div class="sec-head">
            <div class="kicker">Start now</div>
            <h2>Apply for your loan</h2>
            <p>Complete the secure application below. It takes about 5 minutes. All fields marked with <span style="color:var(--yellow)">*</span> are required.</p>
        </div>

        <?php if (!empty($applyErrors)): ?>
        <div class="flash flash--error" style="max-width:760px;margin:0 auto 18px" role="alert">
            <span>
                <strong>Please fix the following before submitting:</strong>
                <ul style="margin:8px 0 0 18px;padding:0">
                    <?php foreach ($applyErrors as $e): ?>
                    <li><?= htmlspecialchars((string) $e, ENT_QUOTES, 'UTF-8') ?></li>
                    <?php endforeach; ?>
                </ul>
                <em style="display:block;margin-top:8px;color:var(--muted)">Your documents must be re-uploaded — files can't be remembered across the redirect.</em>
            </span>
            <button class="x" type="button" aria-label="Dismiss">×</button>
        </div>
        <?php endif; ?>

        <div class="form-shell">
            <div class="steps-bar" id="stepsBar">
                <div class="sb active" data-step="0"><div class="dot">1</div><span class="lbl">Personal</span></div>
                <div class="sb" data-step="1"><div class="dot">2</div><span class="lbl">Employment</span></div>
                <div class="sb" data-step="2"><div class="dot">3</div><span class="lbl">Financial</span></div>
                <div class="sb" data-step="3"><div class="dot">4</div><span class="lbl">Documents</span></div>
            </div>

            <form class="form-body" id="loanForm" method="post" action="<?= htmlspecialchars(APP_URL, ENT_QUOTES, 'UTF-8') ?>/apply.php" enctype="multipart/form-data" novalidate>
                <?= csrfField() ?>

                <!-- STEP 1: PERSONAL -->
                <div class="fstep active" data-step="0">
                    <h3>Personal details</h3>
                    <p class="desc">Tell us who you are. This must match your South African ID.</p>
                    <div class="fgrid">
                        <div class="field"><label>First name <span class="req">*</span></label><input name="first_name" required value="<?= $applyVal('first_name') ?>"><div class="err">Please enter your first name.</div></div>
                        <div class="field"><label>Last name <span class="req">*</span></label><input name="last_name" required value="<?= $applyVal('last_name') ?>"><div class="err">Please enter your last name.</div></div>
                        <div class="field"><label>Other names</label><input name="other_names" value="<?= $applyVal('other_names') ?>"></div>
                        <div class="field"><label>SA ID number <span class="req">*</span></label><input name="id_number" inputmode="numeric" maxlength="13" required value="<?= $applyVal('id_number') ?>"><div class="err">Enter a valid 13-digit ID number.</div></div>
                        <div class="field"><label>Mobile number <span class="req">*</span></label><input name="phone" inputmode="tel" placeholder="072 123 4567" required value="<?= $applyVal('phone') ?>"><div class="err">Please enter a valid mobile number.</div></div>
                        <div class="field"><label>Email address <span class="req">*</span></label><input type="email" name="email" placeholder="you@email.com" required value="<?= $applyVal('email') ?>"><div class="err">Please enter a valid email.</div></div>
                        <div class="field full"><label>Residential address <span class="req">*</span></label><input name="address" placeholder="Street, suburb" required value="<?= $applyVal('address') ?>"><div class="err">Please enter your address.</div></div>
                        <div class="field"><label>City / Town <span class="req">*</span></label><input name="city" required value="<?= $applyVal('city') ?>"><div class="err">Required.</div></div>
                        <div class="field"><label>Province <span class="req">*</span></label>
                            <select name="province" required>
                                <option value="">Select…</option>
                                <option value="Gauteng" <?= $applySel('province', 'Gauteng') ?>>Gauteng</option>
                                <option value="Western Cape" <?= $applySel('province', 'Western Cape') ?>>Western Cape</option>
                                <option value="KwaZulu-Natal" <?= $applySel('province', 'KwaZulu-Natal') ?>>KwaZulu-Natal</option>
                                <option value="Eastern Cape" <?= $applySel('province', 'Eastern Cape') ?>>Eastern Cape</option>
                                <option value="Limpopo" <?= $applySel('province', 'Limpopo') ?>>Limpopo</option>
                                <option value="Mpumalanga" <?= $applySel('province', 'Mpumalanga') ?>>Mpumalanga</option>
                                <option value="North West" <?= $applySel('province', 'North West') ?>>North West</option>
                                <option value="Free State" <?= $applySel('province', 'Free State') ?>>Free State</option>
                                <option value="Northern Cape" <?= $applySel('province', 'Northern Cape') ?>>Northern Cape</option>
                            </select>
                            <div class="err">Please select your province.</div>
                        </div>
                        <div class="field"><label>Postal code</label><input name="zip_code" inputmode="numeric" maxlength="10" value="<?= $applyVal('zip_code') ?>"></div>
                    </div>
                    <div class="form-nav">
                        <span></span>
                        <button type="button" class="btn btn-primary" data-next>Continue →</button>
                    </div>
                </div>

                <!-- STEP 2: EMPLOYMENT -->
                <div class="fstep" data-step="1">
                    <h3>Employment</h3>
                    <p class="desc">We use this to assess affordability, as required by the National Credit Act.</p>
                    <div class="fgrid">
                        <div class="field"><label>Employment status <span class="req">*</span></label>
                            <select name="employment_status" required>
                                <option value="">Select…</option>
                                <option value="employed" <?= $applySel('employment_status', 'employed') ?>>Permanent / full-time</option>
                                <option value="contract" <?= $applySel('employment_status', 'contract') ?>>Contract</option>
                                <option value="self_employed" <?= $applySel('employment_status', 'self_employed') ?>>Self-employed</option>
                            </select>
                            <div class="err">Required.</div>
                        </div>
                        <div class="field"><label>Employment duration <span class="req">*</span></label>
                            <select name="employment_duration" required>
                                <option value="">Select…</option>
                                <option value="less_3m" <?= $applySel('employment_duration', 'less_3m') ?>>Less than 3 months</option>
                                <option value="3_6m" <?= $applySel('employment_duration', '3_6m') ?>>3 – 6 months</option>
                                <option value="6_12m" <?= $applySel('employment_duration', '6_12m') ?>>6 – 12 months</option>
                                <option value="1_2y" <?= $applySel('employment_duration', '1_2y') ?>>1 – 2 years</option>
                                <option value="2_5y" <?= $applySel('employment_duration', '2_5y') ?>>2 – 5 years</option>
                                <option value="5y_plus" <?= $applySel('employment_duration', '5y_plus') ?>>5+ years</option>
                            </select>
                            <div class="err">Required.</div>
                        </div>
                        <div class="field full"><label>Employer name <span class="req">*</span></label><input name="employer_name" required value="<?= $applyVal('employer_name') ?>"><div class="err">Required.</div></div>
                        <div class="field"><label>Employer contact <span class="req">*</span></label><input name="employer_contact" inputmode="tel" required value="<?= $applyVal('employer_contact') ?>"><div class="err">Required.</div></div>
                        <div class="field"><label>Job title <span class="req">*</span></label><input name="job_title" required value="<?= $applyVal('job_title') ?>"><div class="err">Required.</div></div>
                    </div>
                    <div class="form-nav">
                        <button type="button" class="btn btn-ghost" data-prev>← Back</button>
                        <button type="button" class="btn btn-primary" data-next>Continue →</button>
                    </div>
                </div>

                <!-- STEP 3: FINANCIAL -->
                <div class="fstep" data-step="2">
                    <h3>Financial</h3>
                    <p class="desc">Tell us about your income and the loan you need.</p>
                    <div class="fgrid">
                        <div class="field"><label>Net monthly salary (R) <span class="req">*</span></label><input name="salary_amount" inputmode="numeric" required value="<?= $applyVal('salary_amount') ?>"><div class="err">Required.</div></div>
                        <div class="field"><label>Next pay date <span class="req">*</span></label><input type="date" name="next_payday_date" required value="<?= $applyVal('next_payday_date') ?>"><div class="err">Required.</div></div>
                        <div class="field full">
                            <label>Loan amount (R) <span class="req">*</span> <span class="val" id="loanAmtVal">R 5 000</span></label>
                            <input type="range" name="loan_amount" id="loanAmountSlider" min="<?= (int) MIN_LOAN_AMOUNT ?>" max="<?= (int) MAX_LOAN_AMOUNT ?>" step="500" value="5000">
                        </div>
                        <div class="field"><label>Your bank <span class="req">*</span></label>
                            <select name="bank_name" required>
                                <option value="">Select your bank…</option>
                                <?php foreach (['Absa','African Bank','Capitec','Discovery Bank','First National Bank','Investec','Nedbank','Standard Bank','TymeBank','Bidvest Bank','Bank Zero','Grindrod Bank','Other'] as $__bank): ?>
                                <option value="<?= htmlspecialchars($__bank, ENT_QUOTES, 'UTF-8') ?>" <?= $applySel('bank_name', $__bank) ?>><?= htmlspecialchars($__bank, ENT_QUOTES, 'UTF-8') ?></option>
                                <?php endforeach; ?>
                            </select>
                            <div class="err">Please select your bank.</div>
                        </div>
                        <div class="field"><label>Account type <span class="req">*</span></label>
                            <select name="account_type" required>
                                <option value="">Select…</option>
                                <option value="cheque" <?= $applySel('account_type', 'cheque') ?>>Cheque / Current</option>
                                <option value="savings" <?= $applySel('account_type', 'savings') ?>>Savings</option>
                            </select>
                            <div class="err">Please select your account type.</div>
                        </div>
                        <div class="field"><label>Account number <span class="req">*</span></label><input name="account_number" inputmode="numeric" maxlength="20" required value="<?= $applyVal('account_number') ?>"><div class="err">Please enter your account number.</div></div>
                        <div class="field"><label>Rent (R/mo)</label><input name="rent" inputmode="numeric" placeholder="0" value="<?= $applyVal('rent') ?>"></div>
                        <div class="field"><label>Food (R/mo)</label><input name="food" inputmode="numeric" placeholder="0" value="<?= $applyVal('food') ?>"></div>
                        <div class="field"><label>Transport (R/mo)</label><input name="transport" inputmode="numeric" placeholder="0" value="<?= $applyVal('transport') ?>"></div>
                        <div class="field"><label>Other expenses (R/mo)</label><input name="other_expenses" inputmode="numeric" placeholder="0" value="<?= $applyVal('other_expenses') ?>"></div>
                    </div>
                    <div class="form-nav">
                        <button type="button" class="btn btn-ghost" data-prev>← Back</button>
                        <button type="button" class="btn btn-primary" data-next>Continue →</button>
                    </div>
                </div>

                <!-- STEP 4: DOCUMENTS & CONSENT -->
                <div class="fstep" data-step="3">
                    <h3>Documents &amp; consent</h3>
                    <p class="desc">Upload supporting documents and confirm your consent to proceed.</p>
                    <div class="field full">
                        <label>SA ID document <span class="req">*</span></label>
                        <label class="upload" for="id_document">
                            <div class="ui">📎 <span class="ub">Click to upload</span> ID copy (PDF/JPG/PNG)</div>
                        </label>
                        <input type="file" id="id_document" name="id_document" accept=".pdf,.jpg,.jpeg,.png" required class="visually-hidden">
                        <div class="hint file-chosen"></div>
                        <div class="err">Please upload your SA ID.</div>
                    </div>
                    <div class="field full">
                        <label>Latest payslip <span class="req">*</span></label>
                        <label class="upload" for="payslip">
                            <div class="ui">📎 <span class="ub">Click to upload</span> latest payslip (PDF/JPG/PNG)</div>
                        </label>
                        <input type="file" id="payslip" name="payslip" accept=".pdf,.jpg,.jpeg,.png" required class="visually-hidden">
                        <div class="hint file-chosen"></div>
                        <div class="err">Please upload your latest payslip.</div>
                    </div>
                    <div class="field full">
                        <label>3 months bank statements <span class="req">*</span></label>
                        <label class="upload" for="bank_statement">
                            <div class="ui">📎 <span class="ub">Click to upload</span> bank statements (single PDF or image)</div>
                        </label>
                        <input type="file" id="bank_statement" name="bank_statement" accept=".pdf,.jpg,.jpeg,.png" required class="visually-hidden">
                        <div class="hint file-chosen"></div>
                        <div class="err">Please upload your bank statements.</div>
                    </div>

                    <div style="margin-top:18px">
                        <div class="check"><input type="checkbox" required><span>I confirm the information provided is true and complete, and I consent to a credit &amp; affordability assessment.</span></div>
                        <div class="check"><input type="checkbox" required><span>I agree to the processing of my personal information in line with the <a href="<?= htmlspecialchars(APP_URL, ENT_QUOTES, 'UTF-8') ?>/privacy-policy.php">Privacy Policy (POPIA)</a>.</span></div>
                        <div class="check"><input type="checkbox" required><span>I have read and accept the <a href="<?= htmlspecialchars(APP_URL, ENT_QUOTES, 'UTF-8') ?>/terms-and-conditions.php">Terms &amp; Conditions</a> and pre-agreement disclosure.</span></div>
                    </div>

                    <div class="form-nav">
                        <button type="button" class="btn btn-ghost" data-prev>← Back</button>
                        <button type="submit" name="submit_application" class="btn btn-primary">Submit application ✓</button>
                    </div>
                </div>
            </form>
        </div>
    </div>
</section>

<!-- ============ FAQ ============ -->
<section class="block" id="faq" style="background:var(--paper-2)">
    <div class="wrap">
        <div class="sec-head">
            <div class="kicker">Good to know</div>
            <h2>Frequently asked questions</h2>
        </div>
        <div class="faq">
            <div class="q"><button type="button">Who can apply for a GreenCash loan?<span class="pm">+</span></button><div class="ans"><p>You must be a salaried employee, 18 or older, a South African citizen or permanent resident, with a valid SA ID, an active bank account into which your salary is paid, and proof of income.</p></div></div>
            <div class="q"><button type="button">How much can I borrow?<span class="pm">+</span></button><div class="ans"><p>Loans range from R<?= number_format(MIN_LOAN_AMOUNT, 0, '.', ' ') ?> to R<?= number_format(MAX_LOAN_AMOUNT, 0, '.', ' ') ?> depending on your income and affordability assessment. First-time customers may start with a lower limit that grows as you build a good repayment history.</p></div></div>
            <div class="q"><button type="button">How fast will I get my money?<span class="pm">+</span></button><div class="ans"><p>Applications are processed quickly, often within minutes during business operations. Once approved and accepted, funds are paid directly to your bank account. Actual payout timing depends on your bank.</p></div></div>
            <div class="q"><button type="button">What documents do I need?<span class="pm">+</span></button><div class="ans"><p>A copy of your SA ID, your most recent payslip, three months of bank statements, and proof of residential address. You can upload these directly in the application form above.</p></div></div>
            <div class="q"><button type="button">What does earned wage access mean?<span class="pm">+</span></button><div class="ans"><p>If your employer partners with GreenCash, you can draw down a portion of the salary you've already worked for during the current pay cycle, rather than waiting until payday.</p></div></div>
            <div class="q"><button type="button">Is my information safe?<span class="pm">+</span></button><div class="ans"><p>Yes. We handle your personal information securely and in line with South Africa's Protection of Personal Information Act (POPIA). Your data is used only to assess and manage your application.</p></div></div>
        </div>
    </div>
</section>

<!-- ============ PARTNERSHIP ENQUIRY MODAL ============ -->
<div class="modal-overlay" id="partnerModal" aria-hidden="true" role="dialog" aria-labelledby="partnerModalTitle">
    <div class="modal-shell" role="document">
        <button type="button" class="modal-close" data-close-modal aria-label="Close">&times;</button>
        <div class="modal-body">
            <div class="kicker" style="color:var(--green);font-weight:700;font-size:13px;letter-spacing:.08em;text-transform:uppercase;margin-bottom:10px">For employers</div>
            <h3 id="partnerModalTitle" style="font-size:22px;font-weight:700;margin-bottom:6px">Become a GreenCash partner</h3>
            <p class="desc">Tell us about your business and we'll get back to you within one business day.</p>

            <form method="post" action="<?= htmlspecialchars(APP_URL, ENT_QUOTES, 'UTF-8') ?>/partnership-enquiry.php" novalidate>
                <?= csrfField() ?>
                <div class="fgrid">
                    <div class="field full">
                        <label>Company name</label>
                        <input name="company" maxlength="120">
                    </div>
                    <div class="field">
                        <label>Your name <span class="req">*</span></label>
                        <input name="contact_name" required maxlength="120">
                    </div>
                    <div class="field">
                        <label>Number of employees</label>
                        <select name="employees">
                            <option value="">Select…</option>
                            <option>None</option>
                            <option>1–20</option>
                            <option>21–50</option>
                            <option>51–200</option>
                            <option>201–500</option>
                            <option>500+</option>
                        </select>
                    </div>
                    <div class="field">
                        <label>Email <span class="req">*</span></label>
                        <input type="email" name="email" required maxlength="255">
                    </div>
                    <div class="field">
                        <label>Phone <span class="req">*</span></label>
                        <input name="phone" inputmode="tel" required maxlength="20">
                    </div>
                    <div class="field full">
                        <label>Anything we should know?</label>
                        <textarea name="message" rows="3" maxlength="2000"></textarea>
                    </div>
                </div>
                <button type="submit" name="partner_submit" class="btn btn-primary btn-block">Send enquiry →</button>
            </form>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
