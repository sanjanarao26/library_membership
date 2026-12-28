<?php
/**
 * Reusable Digital Library Membership Card Partial
 * Expects $member (associative array from calculate/register or storage).
 */
$badgeColors = [
    'student' => '#143d32',
    'faculty' => '#1e426c',
    'general' => '#5f3723',
    'alumni'  => '#4e3260',
    'senior'  => '#7a4f13',
];
$cardAccent = $badgeColors[$member['membership_type'] ?? 'student'] ?? '#143d32';
$initials = '';
foreach (preg_split('/\s+/', trim((string) $member['full_name'])) as $part) {
    if ($part !== '' && strlen($initials) < 2) {
        $initials .= strtoupper(substr($part, 0, 1));
    }
}
if ($initials === '') {
    $initials = 'LM';
}

// Deterministic decorative SVG barcode bars generated from member_id hash
$barcodeSeed = md5((string) $member['member_id']);
$barX = 0;
$barcodeBars = '';
for ($i = 0; $i < 32; $i++) {
    $nibble = hexdec($barcodeSeed[$i]);
    $width = ($nibble % 3) + 1.5;
    $gap = (($nibble >> 2) % 2) + 1.5;
    $height = ($i % 7 === 0) ? 40 : 34;
    $barcodeBars .= '<rect x="' . number_format($barX, 1, '.', '') . '" y="0" width="' . number_format($width, 1, '.', '') . '" height="' . $height . '" fill="#1d2624"/>';
    $barX += $width + $gap;
}
$barcodeTotalWidth = number_format($barX, 1, '.', '');

$isExpired = strtotime((string) $member['expiry_date']) < strtotime(date('Y-m-d'));
?>
<article class="membership-card-shell" id="printable-card" style="--card-accent: <?= h($cardAccent) ?>;">
  <div class="mcard-header">
    <div class="mcard-brand">
      <span class="mcard-logo" aria-hidden="true">
        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">
          <path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/>
          <path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"/>
          <path d="M8 7h8"/>
          <path d="M8 11h6"/>
        </svg>
      </span>
      <div>
        <div class="mcard-library">GRANTHALAYA CENTRAL LIBRARY</div>
        <div class="mcard-tagline">Official Digital Membership Card</div>
      </div>
    </div>
    <span class="mcard-tier-badge"><?= h($member['membership_label']) ?></span>
  </div>

  <div class="mcard-body">
    <div class="mcard-avatar" aria-hidden="true"><?= h($initials) ?></div>
    <div class="mcard-identity">
      <div class="mcard-label">Member Name</div>
      <h3 class="mcard-name"><?= h($member['full_name']) ?></h3>
      <div class="mcard-sub"><?= h($member['sub_category']) ?></div>
      <div class="mcard-id-row">
        <span class="mcard-id-label">ID:</span>
        <code class="mcard-id"><?= h($member['member_id']) ?></code>
        <span class="mcard-status <?= $isExpired ? 'status-expired' : 'status-active' ?>">
          <?= $isExpired ? 'Expired' : 'Active' ?>
        </span>
      </div>
    </div>
  </div>

  <div class="mcard-grid">
    <div>
      <span class="mcard-meta-label">Issuing Branch</span>
      <span class="mcard-meta-val"><?= h($member['branch']) ?></span>
    </div>
    <div>
      <span class="mcard-meta-label">Borrowing Limit</span>
      <span class="mcard-meta-val"><?= (int) $member['max_books'] ?> Books / <?= (int) $member['loan_days'] ?> Days</span>
    </div>
    <div>
      <span class="mcard-meta-label">Valid From</span>
      <span class="mcard-meta-val mono"><?= h(date('d M Y', strtotime((string) $member['start_date']))) ?></span>
    </div>
    <div>
      <span class="mcard-meta-label">Valid Until (Expiry)</span>
      <span class="mcard-meta-val mono expiry-highlight"><?= h(date('d M Y', strtotime((string) $member['expiry_date']))) ?></span>
    </div>
  </div>

  <div class="mcard-footer">
    <div class="mcard-barcode-wrap">
      <svg class="mcard-barcode" viewBox="0 0 <?= $barcodeTotalWidth ?> 42" preserveAspectRatio="none" role="img" aria-label="Membership barcode for <?= h($member['member_id']) ?>">
        <?= $barcodeBars ?>
      </svg>
      <div class="mcard-barcode-caption"><?= h($member['member_id']) ?> &bull; <?= (int) $member['duration_months'] ?> Months (<?= (int) $member['days_valid'] ?> Days)</div>
    </div>
    <div class="mcard-fee-stamp">
      <span>Total Paid</span>
      <strong><?= h(formatINR((float) $member['total_fee'])) ?></strong>
    </div>
  </div>
</article>
