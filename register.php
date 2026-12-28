<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/config.php';

// Redirect direct GET visits cleanly back to the registration form.
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    header('Location: index.php');
    exit;
}

$plansConfig = loadPlansConfig();
$errors = [];

// Helper to fetch trimmed POST strings safely.
function postString(string $key): string
{
    $value = $_POST[$key] ?? '';
    return is_string($value) ? trim($value) : '';
}

function safeLen(string $value): int
{
    return function_exists('mb_strlen') ? mb_strlen($value, 'UTF-8') : strlen($value);
}

$fullName        = postString('full_name');
$email           = postString('email');
$phone           = postString('phone');
$dobRaw          = postString('dob');
$gender          = postString('gender');
$address         = postString('address');
$password        = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
$confirmPassword = is_string($_POST['confirm_password'] ?? null) ? $_POST['confirm_password'] : '';
$membershipType  = postString('membership_type');
$subCategory     = postString('sub_category');
$branch          = postString('branch');
$durationRaw     = postString('duration');
$startDateRaw    = postString('start_date');
$agreeTerms      = postString('agree_terms');

$rawAddons = $_POST['addons'] ?? [];
$selectedAddons = is_array($rawAddons)
    ? array_values(array_filter($rawAddons, static fn($item): bool => is_string($item) && $item !== ''))
    : [];

// ---------------------------------------------------------------------------
// 1. Strict Server-Side Validation (never trust client-side checks alone!)
// ---------------------------------------------------------------------------
if ($fullName === '' || safeLen($fullName) < 3 || safeLen($fullName) > 120) {
    $errors[] = 'Full Name must be between 3 and 120 characters.';
} elseif (!preg_match("/^[A-Za-z][A-Za-z\s.'-]{2,119}$/", $fullName)) {
    $errors[] = 'Full Name may only contain letters, spaces, dots, hyphens, and apostrophes.';
}

if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $errors[] = 'Please provide a valid email address.';
}

if (!preg_match('/^[6-9][0-9]{9}$/', $phone)) {
    $errors[] = 'Mobile Phone Number must be a valid 10-digit Indian number starting with 6–9.';
}

$todayDate = new DateTimeImmutable('today');
$dobDate = DateTimeImmutable::createFromFormat('!Y-m-d', $dobRaw);
$age = null;
if (!$dobDate || $dobDate->format('Y-m-d') !== $dobRaw) {
    $errors[] = 'Please provide a valid Date of Birth.';
} else {
    if ($dobDate > $todayDate) {
        $errors[] = 'Date of Birth cannot be in the future.';
    } else {
        $age = $dobDate->diff($todayDate)->y;
        if ($age < 16) {
            $errors[] = 'Applicants must be at least 16 years old for an independent membership.';
        } elseif ($age > 110) {
            $errors[] = 'Please verify your Date of Birth (age exceeds 110 years).';
        }
    }
}

$allowedGenders = ['Female', 'Male', 'Non-binary', 'Prefer not to say'];
if (!in_array($gender, $allowedGenders, true)) {
    $errors[] = 'Please select a valid Gender option.';
}

if ($address === '' || safeLen($address) < 12 || safeLen($address) > 500) {
    $errors[] = 'Residential Address must be between 12 and 500 characters.';
}

if (strlen($password) < 8) {
    $errors[] = 'Password must be at least 8 characters long.';
} elseif (!preg_match('/[A-Za-z]/', $password) || !preg_match('/[0-9]/', $password) || !preg_match('/[^A-Za-z0-9]/', $password)) {
    $errors[] = 'Password must include at least one letter, one number, and one special symbol.';
}

if ($password !== $confirmPassword) {
    $errors[] = 'Password and Confirm Password do not match.';
}

$plan = findPlan($plansConfig, $membershipType);
if ($plan === null) {
    $errors[] = 'Please select a valid Membership Type.';
} else {
    if ($membershipType === 'senior' && $age !== null && $age < 60) {
        $errors[] = 'Senior Citizen concessional membership is only eligible for applicants aged 60 and above.';
    }
    $validSubCategories = $plan['subCategories'] ?? [];
    if (!in_array($subCategory, $validSubCategories, true)) {
        $errors[] = 'Please choose a valid Member Sub-Category for the selected plan.';
    }
}

$validBranches = $plansConfig['branches'] ?? [];
if (!in_array($branch, $validBranches, true)) {
    $errors[] = 'Please select a valid Issuing Branch.';
}

$durationMonths = ctype_digit($durationRaw) ? (int) $durationRaw : 0;
$duration = findDuration($plansConfig, $durationMonths);
if ($duration === null) {
    $errors[] = 'Please select a valid Membership Duration.';
}

$startDate = DateTimeImmutable::createFromFormat('!Y-m-d', $startDateRaw);
if (!$startDate || $startDate->format('Y-m-d') !== $startDateRaw) {
    $errors[] = 'Please enter a valid Membership Start Date.';
} elseif ($startDate < $todayDate) {
    $errors[] = 'Membership Start Date cannot be in the past.';
}

if ($agreeTerms !== '1') {
    $errors[] = 'You must agree to the Library Rules & Borrowing Policy to complete registration.';
}

// ---------------------------------------------------------------------------
// 2. Render Error Recovery View if Validation Fails
// ---------------------------------------------------------------------------
if (!empty($errors)) {
    $pageTitle = 'Registration Validation Failed';
    $activePage = 'form';
    require __DIR__ . '/includes/header.php';
    ?>
    <main>
      <section class="page-hero">
        <div class="container hero-inner">
          <div>
            <span class="hero-kicker">Server-Side PHP Validation</span>
            <h1>Submission Needs Correction</h1>
            <p class="hero-desc">
              Our PHP backend re-checked your submitted fields and found <?= count($errors) ?> issue(s)
              that must be corrected before a membership card can be generated.
            </p>
          </div>
        </div>
      </section>

      <section class="main-section">
        <div class="container" style="max-width: 760px;">
          <article class="panel">
            <div class="panel-header">
              <h2>Server Validation Errors</h2>
            </div>
            <div class="panel-body">
              <div class="alert alert-error" role="alert">
                <div class="alert-title">Could not issue membership card:</div>
                <ul>
                  <?php foreach ($errors as $error): ?>
                    <li><?= h($error) ?></li>
                  <?php endforeach; ?>
                </ul>
              </div>
              <div class="form-actions">
                <button type="button" class="btn btn-primary" onclick="history.back();">&larr; Go Back &amp; Fix Details</button>
                <a href="index.php" class="btn btn-outline">Start Fresh Form</a>
              </div>
            </div>
          </article>
        </div>
      </section>
    </main>
    <?php
    require __DIR__ . '/includes/footer.php';
    exit;
}

// ---------------------------------------------------------------------------
// 3. Calculate Authoritative Fees, Date-Arithmetic Expiry & Persist Record
// ---------------------------------------------------------------------------
$calc = calculateMembership($plansConfig, $plan, $duration, $selectedAddons, $startDate);
$memberId = generateMemberId($membershipType);
$passwordHash = password_hash($password, PASSWORD_DEFAULT);

$member = [
    'member_id'        => $memberId,
    'full_name'        => $fullName,
    'email'            => $email,
    'phone'            => $phone,
    'password_hash'    => $passwordHash,
    'dob'              => $dobDate->format('Y-m-d'),
    'age'              => $age,
    'gender'           => $gender,
    'membership_type'  => $plan['id'],
    'membership_label' => $plan['name'],
    'sub_category'     => $subCategory,
    'branch'           => $branch,
    'duration_months'  => $calc['months'],
    'duration_label'   => $calc['duration_label'],
    'start_date'       => $calc['start_date'],
    'expiry_date'      => $calc['expiry_date'],
    'reminder_date'    => $calc['reminder_date'],
    'days_valid'       => $calc['days_valid'],
    'max_books'        => (int) $plan['maxBooks'],
    'loan_days'        => (int) $plan['loanDays'],
    'addons'           => $calc['addons'],
    'address'          => $address,
    'monthly_rate'     => $calc['monthly_rate'],
    'base_fee'         => $calc['base_fee'],
    'discount_pct'     => $calc['discount_pct'],
    'discount_amount'  => $calc['discount_amount'],
    'addons_fee'       => $calc['addons_fee'],
    'registration_fee' => $calc['registration_fee'],
    'deposit_amount'   => $calc['deposit_amount'],
    'total_fee'        => $calc['total_fee'],
    'created_at'       => date('Y-m-d H:i:s'),
];

$saveResult = saveMemberRecord($member);
$storageBackend = $saveResult['backend'];
$allMembers = getMemberRecords();
$memberCount = count($allMembers['members']);

$pageTitle = 'Membership Card Issued — ' . $memberId;
$activePage = 'receipt';
require __DIR__ . '/includes/header.php';
?>

<main>
  <section class="page-hero no-print">
    <div class="container hero-inner">
      <div>
        <span class="hero-kicker">Registration Confirmed &bull; PHP Processed</span>
        <h1>Welcome to Granthalaya, <?= h($member['full_name']) ?>!</h1>
        <p class="hero-desc">
          Your application passed all server-side validation checks. Below is your formatted
          <strong>Digital Library Membership Card</strong> with PHP-computed expiry date and your
          itemized fee receipt.
        </p>
      </div>
      <div class="hero-stats">
        <div class="hero-stat">
          <strong><?= h($member['member_id']) ?></strong>
          <span>Issued Member ID</span>
        </div>
        <div class="hero-stat">
          <strong><?= h(date('d M Y', strtotime($member['expiry_date']))) ?></strong>
          <span>Expiry Date</span>
        </div>
      </div>
    </div>
  </section>

  <section class="main-section">
    <div class="container">
      <!-- Success Confirmation Banner -->
      <div class="alert alert-success no-print" role="status">
        <div class="alert-title">&#10004; Membership Successfully Registered!</div>
        Record <code><?= h($member['member_id']) ?></code> saved to
        <strong><?= h($saveResult['backend']) ?></strong>
        <?= $saveResult['saved'] ? 'storage' : '(display-only fallback — check data/ write permissions)' ?>.
        Renewal reminder scheduled for <strong><?= h(date('d M Y', strtotime($member['reminder_date']))) ?></strong>
        (14 days prior to expiry).
      </div>

      <div class="result-grid">
        <!-- Left Column: Digital Library Membership Card & Actions -->
        <div>
          <?php require __DIR__ . '/includes/card-component.php'; ?>

          <div class="action-strip no-print">
            <button type="button" class="btn btn-primary" id="print-card-btn">
              Print Card &amp; Receipt
            </button>
            <a href="card.php?id=<?= urlencode($member['member_id']) ?>" class="btn btn-brass">
              Open Card-Only View
            </a>
            <a href="members.php" class="btn btn-outline">
              View Directory (<?= (int) $memberCount ?>)
            </a>
            <a href="index.php" class="btn btn-outline">
              + Register Another
            </a>
          </div>

          <!-- Server-Side Date Arithmetic Card -->
          <article class="panel" style="margin-top: 22px;">
            <div class="panel-header">
              <div>
                <h2 style="font-size: 1.08rem;">PHP Date Arithmetic Summary</h2>
                <p>Computed on server with <code>DateTimeImmutable</code> &amp; <code>Asia/Kolkata</code></p>
              </div>
            </div>
            <div class="table-wrap">
              <table class="data-table detail-table">
                <tbody>
                  <tr>
                    <th>Start Date</th>
                    <td class="mono"><?= h(date('l, d M Y', strtotime($member['start_date']))) ?></td>
                  </tr>
                  <tr>
                    <th>Duration Added</th>
                    <td>+<?= (int) $member['duration_months'] ?> months (month-end safe calculation)</td>
                  </tr>
                  <tr>
                    <th>Calculated Expiry Date</th>
                    <td class="mono"><strong><?= h(date('l, d M Y', strtotime($member['expiry_date']))) ?></strong></td>
                  </tr>
                  <tr>
                    <th>Total Validity Span</th>
                    <td><?= (int) $member['days_valid'] ?> calendar days</td>
                  </tr>
                  <tr>
                    <th>Renewal Reminder Date</th>
                    <td class="mono"><?= h(date('d M Y', strtotime($member['reminder_date']))) ?> <span class="field-hint">(Expiry &minus; 14 days)</span></td>
                  </tr>
                </tbody>
              </table>
            </div>
          </article>
        </div>

        <!-- Right Column: Submitted Details & Itemized Fee Receipt Table -->
        <div style="display: flex; flex-direction: column; gap: 22px;">
          <article class="panel">
            <div class="panel-header">
              <div>
                <h2 style="font-size: 1.15rem;">Submitted Member Details</h2>
                <p>Escaped safely via <code>htmlspecialchars()</code></p>
              </div>
            </div>
            <div class="table-wrap">
              <table class="data-table detail-table">
                <tbody>
                  <tr>
                    <th>Member ID</th>
                    <td class="mono"><strong><?= h($member['member_id']) ?></strong></td>
                  </tr>
                  <tr>
                    <th>Full Name</th>
                    <td><?= h($member['full_name']) ?></td>
                  </tr>
                  <tr>
                    <th>Email Address</th>
                    <td><?= h($member['email']) ?></td>
                  </tr>
                  <tr>
                    <th>Mobile Phone</th>
                    <td class="mono">+91 <?= h($member['phone']) ?></td>
                  </tr>
                  <tr>
                    <th>Date of Birth / Age</th>
                    <td><?= h(date('d M Y', strtotime($member['dob']))) ?> (<?= (int) $member['age'] ?> yrs)</td>
                  </tr>
                  <tr>
                    <th>Gender</th>
                    <td><?= h($member['gender']) ?></td>
                  </tr>
                  <tr>
                    <th>Membership Tier</th>
                    <td><span class="badge-pill"><?= h($member['membership_label']) ?></span></td>
                  </tr>
                  <tr>
                    <th>Sub-Category</th>
                    <td><?= h($member['sub_category']) ?></td>
                  </tr>
                  <tr>
                    <th>Issuing Branch</th>
                    <td><?= h($member['branch']) ?></td>
                  </tr>
                  <tr>
                    <th>Address</th>
                    <td><?= nl2br(h($member['address'])) ?></td>
                  </tr>
                  <tr>
                    <th>Portal Password</th>
                    <td><span class="mono">&bull;&bull;&bull;&bull;&bull;&bull;&bull;&bull;</span> <span class="field-hint">(Hashed with <code>password_hash()</code>)</span></td>
                  </tr>
                </tbody>
              </table>
            </div>
          </article>

          <article class="panel">
            <div class="panel-header">
              <div>
                <h2 style="font-size: 1.15rem;">Itemized Fee Receipt</h2>
                <p>Recalculated strictly on server from <code>data/plans.json</code></p>
              </div>
            </div>
            <div class="table-wrap">
              <table class="data-table detail-table">
                <tbody>
                  <tr>
                    <th>Base Plan Fee (<?= h(formatINR((float) $member['monthly_rate'])) ?> &times; <?= (int) $member['duration_months'] ?> mo)</th>
                    <td class="text-right mono"><?= h(formatINR((float) $member['base_fee'])) ?></td>
                  </tr>
                  <tr>
                    <th>Duration Discount (<?= h((string) $member['discount_pct']) ?>%)</th>
                    <td class="text-right mono" style="color: var(--success);">&minus;<?= h(formatINR((float) $member['discount_amount'])) ?></td>
                  </tr>
                  <tr>
                    <th>
                      Optional Add-ons
                      <?php if (!empty($member['addons'])): ?>
                        <div class="field-hint">
                          <?= h(implode(', ', array_map(static fn($a): string => (string) $a['name'], $member['addons']))) ?>
                        </div>
                      <?php endif; ?>
                    </th>
                    <td class="text-right mono"><?= h(formatINR((float) $member['addons_fee'])) ?></td>
                  </tr>
                  <tr>
                    <th>One-Time Registration Fee</th>
                    <td class="text-right mono"><?= h(formatINR((float) $member['registration_fee'])) ?></td>
                  </tr>
                  <tr>
                    <th>Refundable Security Deposit</th>
                    <td class="text-right mono"><?= h(formatINR((float) $member['deposit_amount'])) ?></td>
                  </tr>
                  <tr class="total-row">
                    <th>Total Amount Payable</th>
                    <td class="text-right mono"><?= h(formatINR((float) $member['total_fee'])) ?></td>
                  </tr>
                </tbody>
              </table>
            </div>
          </article>
        </div>
      </div>
    </div>
  </section>
</main>

<?php require __DIR__ . '/includes/footer.php'; ?>
