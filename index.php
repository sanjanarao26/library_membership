<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/config.php';

$plansConfig = loadPlansConfig();
$memberData = getMemberRecords();
$memberCount = count($memberData['members']);
$storageBackend = $memberData['backend'];

$today = date('Y-m-d');
$maxDob = (new DateTimeImmutable('today'))->sub(new DateInterval('P16Y'))->format('Y-m-d');
$minDob = (new DateTimeImmutable('today'))->sub(new DateInterval('P110Y'))->format('Y-m-d');

$pageTitle = 'Online Membership Registration';
$activePage = 'form';
require __DIR__ . '/includes/header.php';
?>

<main>
  <!-- Hero Banner -->
  <section class="page-hero">
    <div class="container hero-inner">
      <div>
        <span class="hero-kicker">Online Application &amp; Digital Card</span>
        <h1>Library Membership Registration</h1>
        <p class="hero-desc">
          Apply for a new Granthalaya Central Library membership card. Fees and validity periods are
          previewed live via <strong>jQuery &amp; Ajax</strong> and verified on the server using
          <strong>PHP date arithmetic</strong> to issue your formatted digital membership card.
        </p>
      </div>
      <div class="hero-stats" aria-label="Library membership highlights">
        <div class="hero-stat">
          <strong>5 Tiers</strong>
          <span>Student to Senior</span>
        </div>
        <div class="hero-stat">
          <strong>Up to 18%</strong>
          <span>2-Year Discount</span>
        </div>
        <div class="hero-stat">
          <strong><?= (int) $memberCount ?></strong>
          <span>Active Records</span>
        </div>
      </div>
    </div>
  </section>

  <section class="main-section">
    <div class="container form-layout">

      <!-- Main Registration Form Panel -->
      <article class="panel">
        <div class="panel-header">
          <div>
            <h2>Membership Application Form</h2>
            <p>All fields marked with <span class="req">*</span> are required. Password is hashed securely on submission.</p>
          </div>
          <span class="ajax-status-pill" id="ajax-status" title="Membership plans loaded via jQuery $.getJSON()">
            Loading plans&hellip;
          </span>
        </div>

        <div class="panel-body">
          <!-- Client-Side Completion Progress Bar (jQuery) -->
          <div class="progress-wrap" aria-live="polite">
            <div class="progress-meta">
              <span>Application Completion</span>
              <span id="progress-text">0% complete</span>
            </div>
            <div class="progress-track" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="0" id="progress-bar-track">
              <div class="progress-fill" id="progress-fill"></div>
            </div>
          </div>

          <!-- Inline Error Summary Container (populated by JS/jQuery validation) -->
          <div id="error-summary" class="alert alert-error" role="alert" hidden>
            <div class="alert-title">Please fix the following errors before submitting:</div>
            <ul id="error-summary-list"></ul>
          </div>

          <form id="membership-form" action="register.php" method="POST" novalidate autocomplete="off">

            <!-- Section 1: Personal Details -->
            <section class="form-section" aria-labelledby="sec-personal">
              <div class="section-heading">
                <span class="section-num">1</span>
                <h3 id="sec-personal">Personal Information</h3>
                <span class="section-hint">text, email, tel, date, radio</span>
              </div>

              <div class="field-grid">
                <!-- Field 1: TEXT -->
                <div class="field-group field-full">
                  <label class="field-label" for="full_name">
                    Full Name <span class="req">*</span>
                    <span class="type-tag">type="text"</span>
                  </label>
                  <input
                    type="text"
                    id="full_name"
                    name="full_name"
                    class="form-control"
                    placeholder="e.g., Ananya Rao"
                    minlength="3"
                    maxlength="120"
                    required
                  >
                  <div class="field-error" id="err-full_name"></div>
                </div>

                <!-- Field 2: EMAIL -->
                <div class="field-group">
                  <label class="field-label" for="email">
                    Email Address <span class="req">*</span>
                    <span class="type-tag">type="email"</span>
                  </label>
                  <input
                    type="email"
                    id="email"
                    name="email"
                    class="form-control"
                    placeholder="e.g., ananya.rao@example.edu"
                    maxlength="160"
                    required
                  >
                  <div class="field-error" id="err-email"></div>
                </div>

                <!-- Field 3: TEL -->
                <div class="field-group">
                  <label class="field-label" for="phone">
                    Mobile Phone Number <span class="req">*</span>
                    <span class="type-tag">type="tel"</span>
                  </label>
                  <input
                    type="tel"
                    id="phone"
                    name="phone"
                    class="form-control"
                    placeholder="10-digit mobile (e.g., 9876543210)"
                    pattern="^[6-9][0-9]{9}$"
                    maxlength="10"
                    inputmode="numeric"
                    required
                  >
                  <span class="field-hint">Enter a valid 10-digit Indian mobile number starting with 6&ndash;9.</span>
                  <div class="field-error" id="err-phone"></div>
                </div>

                <!-- Field 4: DATE (DOB) -->
                <div class="field-group">
                  <label class="field-label" for="dob">
                    Date of Birth <span class="req">*</span>
                    <span class="type-tag">type="date"</span>
                  </label>
                  <input
                    type="date"
                    id="dob"
                    name="dob"
                    class="form-control"
                    min="<?= h($minDob) ?>"
                    max="<?= h($maxDob) ?>"
                    required
                  >
                  <span class="field-hint">Must be 16+ years (60+ for Senior Citizen plan).</span>
                  <div class="field-error" id="err-dob"></div>
                </div>

                <!-- Field 5: RADIO (Gender) -->
                <div class="field-group">
                  <span class="field-label">
                    Gender <span class="req">*</span>
                    <span class="type-tag">type="radio"</span>
                  </span>
                  <div class="radio-group" role="radiogroup" aria-label="Gender">
                    <label class="radio-pill">
                      <input type="radio" name="gender" value="Female" required> Female
                    </label>
                    <label class="radio-pill">
                      <input type="radio" name="gender" value="Male"> Male
                    </label>
                    <label class="radio-pill">
                      <input type="radio" name="gender" value="Non-binary"> Non-binary
                    </label>
                    <label class="radio-pill">
                      <input type="radio" name="gender" value="Prefer not to say"> Prefer not to say
                    </label>
                  </div>
                  <div class="field-error" id="err-gender"></div>
                </div>

                <!-- Field 6: TEXTAREA (Address) -->
                <div class="field-group field-full">
                  <label class="field-label" for="address">
                    Residential / Correspondence Address <span class="req">*</span>
                    <span class="type-tag">textarea</span>
                  </label>
                  <textarea
                    id="address"
                    name="address"
                    class="form-control"
                    placeholder="House / Flat No., Street, Locality, City, PIN Code"
                    minlength="12"
                    maxlength="500"
                    required
                  ></textarea>
                  <div class="field-error" id="err-address"></div>
                </div>
              </div>
            </section>

            <!-- Section 2: Portal Account Security -->
            <section class="form-section" aria-labelledby="sec-account">
              <div class="section-heading">
                <span class="section-num">2</span>
                <h3 id="sec-account">Portal Account Password</h3>
                <span class="section-hint">password &amp; match check</span>
              </div>

              <div class="field-grid">
                <!-- Field 7: PASSWORD -->
                <div class="field-group">
                  <label class="field-label" for="password">
                    Create Password <span class="req">*</span>
                    <span class="type-tag">type="password"</span>
                  </label>
                  <div class="input-with-btn">
                    <input
                      type="password"
                      id="password"
                      name="password"
                      class="form-control"
                      placeholder="Min. 8 chars (letter, number, symbol)"
                      minlength="8"
                      required
                    >
                    <button type="button" class="toggle-pwd-btn" data-target="password">Show</button>
                  </div>
                  <div class="strength-meter" aria-live="polite">
                    <div class="strength-bars">
                      <span class="strength-bar"></span>
                      <span class="strength-bar"></span>
                      <span class="strength-bar"></span>
                      <span class="strength-bar"></span>
                    </div>
                    <span class="strength-label" id="strength-label">Strength</span>
                  </div>
                  <div class="field-error" id="err-password"></div>
                </div>

                <!-- Confirm Password -->
                <div class="field-group">
                  <label class="field-label" for="confirm_password">
                    Confirm Password <span class="req">*</span>
                    <span class="type-tag">password match</span>
                  </label>
                  <div class="input-with-btn">
                    <input
                      type="password"
                      id="confirm_password"
                      name="confirm_password"
                      class="form-control"
                      placeholder="Re-enter your password"
                      minlength="8"
                      required
                    >
                    <button type="button" class="toggle-pwd-btn" data-target="confirm_password">Show</button>
                  </div>
                  <span class="field-hint">Must match the password entered on the left.</span>
                  <div class="field-error" id="err-confirm_password"></div>
                </div>
              </div>
            </section>

            <!-- Section 3: Membership Plan & Duration (JSON-loaded + dependent dropdown) -->
            <section class="form-section" aria-labelledby="sec-plan">
              <div class="section-heading">
                <span class="section-num">3</span>
                <h3 id="sec-plan">Membership Type, Duration &amp; Dates</h3>
                <span class="section-hint">radio, select, date ($.getJSON)</span>
              </div>

              <!-- Membership Type Cards (populated from data/plans.json via jQuery $.getJSON, server-seeded as fallback) -->
              <div class="field-group" style="margin-bottom: 18px;">
                <span class="field-label">
                  Membership Type <span class="req">*</span>
                  <span class="type-tag">type="radio"</span>
                </span>
                <div class="plan-cards-grid" id="plan-cards-container" role="radiogroup" aria-label="Membership Type">
                  <?php foreach ($plansConfig['plans'] as $idx => $plan): ?>
                    <label class="plan-card">
                      <span class="plan-card-top">
                        <span class="plan-card-title">
                          <input type="radio" name="membership_type" value="<?= h($plan['id']) ?>" <?= $idx === 0 ? 'checked' : '' ?> required>
                          <?= h($plan['name']) ?>
                        </span>
                        <span class="plan-price"><?= h(formatINR((float) $plan['monthlyRate'])) ?>/mo</span>
                      </span>
                      <span class="plan-desc"><?= h($plan['description']) ?></span>
                      <span class="plan-perks"><?= (int) $plan['maxBooks'] ?> books &bull; <?= (int) $plan['loanDays'] ?>-day loan &bull; Deposit: <?= h(formatINR((float) $plan['deposit'])) ?></span>
                    </label>
                  <?php endforeach; ?>
                </div>
                <div class="field-error" id="err-membership_type"></div>
              </div>

              <div class="field-grid">
                <!-- Field 8: Dependent Drop-down (SELECT) updated by jQuery when membership type changes -->
                <div class="field-group">
                  <label class="field-label" for="sub_category">
                    Member Sub-Category <span class="req">*</span>
                    <span class="type-tag">dependent select</span>
                  </label>
                  <select id="sub_category" name="sub_category" class="form-control" required>
                    <option value="">-- Select Sub-Category --</option>
                    <?php foreach ($plansConfig['plans'][0]['subCategories'] as $sub): ?>
                      <option value="<?= h($sub) ?>"><?= h($sub) ?></option>
                    <?php endforeach; ?>
                  </select>
                  <span class="field-hint">Options update dynamically from <code>plans.json</code>.</span>
                  <div class="field-error" id="err-sub_category"></div>
                </div>

                <!-- Issuing Branch Drop-down -->
                <div class="field-group">
                  <label class="field-label" for="branch">
                    Preferred Issuing Branch <span class="req">*</span>
                    <span class="type-tag">select</span>
                  </label>
                  <select id="branch" name="branch" class="form-control" required>
                    <option value="">-- Choose Library Branch --</option>
                    <?php foreach ($plansConfig['branches'] as $branch): ?>
                      <option value="<?= h($branch) ?>"><?= h($branch) ?></option>
                    <?php endforeach; ?>
                  </select>
                  <div class="field-error" id="err-branch"></div>
                </div>

                <!-- Membership Duration Drop-down -->
                <div class="field-group">
                  <label class="field-label" for="duration">
                    Membership Duration <span class="req">*</span>
                    <span class="type-tag">select</span>
                  </label>
                  <select id="duration" name="duration" class="form-control" required>
                    <?php foreach ($plansConfig['durations'] as $dur): ?>
                      <option value="<?= (int) $dur['months'] ?>" <?= (int) $dur['months'] === 12 ? 'selected' : '' ?>>
                        <?= h($dur['label']) ?>
                      </option>
                    <?php endforeach; ?>
                  </select>
                  <span class="field-hint">Longer terms unlock automatic fee discounts.</span>
                  <div class="field-error" id="err-duration"></div>
                </div>

                <!-- Start Date (used by PHP date arithmetic to compute expiry) -->
                <div class="field-group">
                  <label class="field-label" for="start_date">
                    Membership Start Date <span class="req">*</span>
                    <span class="type-tag">type="date"</span>
                  </label>
                  <input
                    type="date"
                    id="start_date"
                    name="start_date"
                    class="form-control"
                    value="<?= h($today) ?>"
                    min="<?= h($today) ?>"
                    required
                  >
                  <span class="field-hint">Cannot be in the past. Expiry auto-computed.</span>
                  <div class="field-error" id="err-start_date"></div>
                </div>
              </div>
            </section>

            <!-- Section 4: Optional Add-ons (CHECKBOXES) -->
            <section class="form-section" aria-labelledby="sec-addons">
              <div class="section-heading">
                <span class="section-num">4</span>
                <h3 id="sec-addons">Optional Library Services (Add-ons)</h3>
                <span class="section-hint">type="checkbox"</span>
              </div>

              <div class="addon-list" id="addons-container">
                <?php foreach ($plansConfig['addons'] as $addon): ?>
                  <label class="addon-item">
                    <input type="checkbox" name="addons[]" value="<?= h($addon['id']) ?>" data-fee="<?= h((string) $addon['fee']) ?>">
                    <span class="addon-info">
                      <span class="addon-name-row">
                        <span><?= h($addon['name']) ?></span>
                        <span class="addon-fee">+<?= h(formatINR((float) $addon['fee'])) ?></span>
                      </span>
                      <span class="addon-note"><?= h($addon['note']) ?></span>
                    </span>
                  </label>
                <?php endforeach; ?>
              </div>
            </section>

            <!-- Declaration Checkbox -->
            <div class="field-group">
              <label class="consent-box">
                <input type="checkbox" id="agree_terms" name="agree_terms" value="1" required>
                <span>
                  I confirm that the details provided are accurate and agree to abide by the
                  <button type="button" class="inline-link-btn open-rules-btn">Library Rules &amp; Borrowing Policy</button>.
                  <span class="req">*</span>
                </span>
              </label>
              <div class="field-error" id="err-agree_terms"></div>
            </div>

            <div class="form-actions">
              <button type="submit" class="btn btn-primary btn-lg" id="submit-btn">
                Submit &amp; Generate Membership Card
              </button>
              <button type="reset" class="btn btn-outline" id="reset-btn">
                Reset Form
              </button>
            </div>
          </form>
        </div>
      </article>

      <!-- Live Fee & Expiry Preview Sidebar -->
      <aside class="summary-sidebar" aria-label="Live membership fee and validity preview">
        <article class="summary-card">
          <div class="summary-head">
            <div class="summary-kicker">Live jQuery Preview</div>
            <h3>Fee &amp; Expiry Estimator</h3>
          </div>
          <div class="summary-body">
            <div class="summary-row">
              <span>Selected Plan</span>
              <strong id="preview-plan">Student</strong>
            </div>
            <div class="summary-row">
              <span>Base Fee (<span id="preview-rate-label">₹100 × 12 mo</span>)</span>
              <strong id="preview-base">₹1,200.00</strong>
            </div>
            <div class="summary-row discount">
              <span>Duration Discount (<span id="preview-discount-pct">10%</span>)</span>
              <strong id="preview-discount">-₹120.00</strong>
            </div>
            <div class="summary-row">
              <span>Selected Add-ons (<span id="preview-addon-count">0</span>)</span>
              <strong id="preview-addons">₹0.00</strong>
            </div>
            <div class="summary-row">
              <span>One-time Registration Fee</span>
              <strong id="preview-reg-fee"><?= h(formatINR((float) $plansConfig['registrationFee'])) ?></strong>
            </div>
            <div class="summary-row">
              <span>Refundable Security Deposit</span>
              <strong id="preview-deposit">₹200.00</strong>
            </div>

            <div class="summary-total">
              <span>Estimated Total</span>
              <strong id="preview-total">₹1,330.00</strong>
            </div>

            <div class="expiry-box">
              <div class="expiry-box-title">Predicted Validity Window</div>
              <div class="expiry-dates">
                <div>
                  <span>Starts On</span>
                  <strong id="preview-start"><?= h(date('d M Y')) ?></strong>
                </div>
                <div style="text-align: right;">
                  <span>Expires On</span>
                  <strong id="preview-expiry">&mdash;</strong>
                </div>
              </div>
              <div class="privileges-note" id="preview-privileges">
                Borrow up to 5 books for 14 days per loan.
              </div>
            </div>

            <p class="field-hint" style="margin-top: 12px;">
              Final fee and expiry date are recalculated authoritatively in <code>register.php</code>
              using PHP date arithmetic before issuing your card.
            </p>
          </div>
        </article>

        <article class="info-card">
          <h4>Security &amp; Validation Checks</h4>
          <ul class="check-list">
            <li><span class="check-icon">&#10003;</span> 9 distinct HTML5 field types (text, email, tel, date, radio, checkbox, select, password, textarea)</li>
            <li><span class="check-icon">&#10003;</span> Client-side jQuery validation &amp; live progress meter</li>
            <li><span class="check-icon">&#10003;</span> Ajax loading via <code>$.getJSON()</code> &amp; <code>$.ajax()</code></li>
            <li><span class="check-icon">&#10003;</span> Server-side PHP re-validation &amp; <code>password_hash()</code></li>
            <li><span class="check-icon">&#10003;</span> Printable ID card with barcode &amp; PHP expiry date</li>
          </ul>
        </article>
      </aside>

    </div>
  </section>
</main>

<!-- Safe bootstrap copy of plans JSON for instant offline/file:// fallback if XHR is blocked -->
<script id="plans-bootstrap-data" type="application/json"><?= json_encode($plansConfig, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?></script>

<?php require __DIR__ . '/includes/footer.php'; ?>
