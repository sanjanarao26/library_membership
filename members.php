<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/config.php';

$memberData = getMemberRecords();
$members = $memberData['members'];
$storageBackend = $memberData['backend'];
$memberCount = count($members);

$activeCount = 0;
$totalRevenue = 0.0;
$tierCounts = [];
$todayTs = strtotime(date('Y-m-d'));

foreach ($members as $m) {
    if (strtotime((string) ($m['expiry_date'] ?? '1970-01-01')) >= $todayTs) {
        $activeCount++;
    }
    $totalRevenue += (float) ($m['total_fee'] ?? 0);
    $label = (string) ($m['membership_label'] ?? 'Other');
    $tierCounts[$label] = ($tierCounts[$label] ?? 0) + 1;
}
arsort($tierCounts);
$topTier = !empty($tierCounts) ? array_key_first($tierCounts) : '—';

$pageTitle = 'Registered Members Directory';
$activePage = 'members';
require __DIR__ . '/includes/header.php';
?>

<main>
  <section class="page-hero">
    <div class="container hero-inner">
      <div>
        <span class="hero-kicker">Optional Challenge &bull; Stored Records</span>
        <h1>Registered Members Directory</h1>
        <p class="hero-desc">
          Search and filter every issued library membership record. Powered by
          <strong><?= h($storageBackend) ?></strong> storage
          <?= DB_ENABLED ? '(MySQL PDO)' : '(automatic JSON fallback — switch DB_ENABLED in includes/config.php for MySQL)' ?>.
        </p>
      </div>
      <div>
        <a href="index.php" class="btn btn-brass">+ New Registration</a>
      </div>
    </div>
  </section>

  <section class="main-section">
    <div class="container">
      <!-- Stats Strip -->
      <div class="stats-grid">
        <div class="stat-tile">
          <span>Total Members</span>
          <strong><?= (int) $memberCount ?></strong>
        </div>
        <div class="stat-tile">
          <span>Active Cards</span>
          <strong><?= (int) $activeCount ?></strong>
        </div>
        <div class="stat-tile">
          <span>Total Fees Collected</span>
          <strong style="font-size: 1.32rem;"><?= h(formatINR($totalRevenue)) ?></strong>
        </div>
        <div class="stat-tile">
          <span>Most Popular Tier</span>
          <strong style="font-size: 1.25rem;"><?= h((string) $topTier) ?></strong>
        </div>
      </div>

      <article class="panel">
        <div class="panel-header">
          <div>
            <h2>Member Records</h2>
            <p>Live search &amp; tier filter powered by jQuery</p>
          </div>
          <span class="ajax-status-pill" id="directory-count">Showing <?= (int) $memberCount ?> record(s)</span>
        </div>

        <div class="panel-body">
          <?php if (empty($members)): ?>
            <div class="empty-state">
              <h3>No memberships issued yet</h3>
              <p>Complete the registration form to generate your first digital library card and record.</p>
              <a href="index.php" class="btn btn-primary" style="margin-top: 8px;">Go to Registration Form</a>
            </div>
          <?php else: ?>
            <div class="toolbar">
              <input
                type="search"
                id="member-search"
                class="form-control search-input"
                placeholder="Search by Member ID, name, email, branch, or sub-category..."
                aria-label="Search registered members"
              >
              <select id="member-tier-filter" class="form-control filter-select" aria-label="Filter by membership tier">
                <option value="all">All Membership Tiers</option>
                <option value="student">Student</option>
                <option value="faculty">Faculty / Staff</option>
                <option value="general">General Public</option>
                <option value="alumni">Alumni</option>
                <option value="senior">Senior Citizen</option>
              </select>
            </div>

            <div class="table-wrap">
              <table class="data-table" id="members-table">
                <thead>
                  <tr>
                    <th>Member ID</th>
                    <th>Member</th>
                    <th>Tier &amp; Sub-Category</th>
                    <th>Branch</th>
                    <th>Validity (Start &rarr; Expiry)</th>
                    <th class="text-right">Fee Paid</th>
                    <th>Status</th>
                    <th>Card</th>
                  </tr>
                </thead>
                <tbody>
                  <?php foreach ($members as $m):
                      $isExpired = strtotime((string) ($m['expiry_date'] ?? '1970-01-01')) < $todayTs;
                      $searchBlob = strtolower(
                          ($m['member_id'] ?? '') . ' ' .
                          ($m['full_name'] ?? '') . ' ' .
                          ($m['email'] ?? '') . ' ' .
                          ($m['branch'] ?? '') . ' ' .
                          ($m['sub_category'] ?? '')
                      );
                  ?>
                    <tr data-tier="<?= h((string) ($m['membership_type'] ?? '')) ?>" data-search="<?= h($searchBlob) ?>">
                      <td class="mono"><strong><?= h((string) $m['member_id']) ?></strong></td>
                      <td>
                        <strong><?= h((string) $m['full_name']) ?></strong>
                        <div class="field-hint"><?= h((string) $m['email']) ?> &bull; <?= h((string) $m['phone']) ?></div>
                      </td>
                      <td>
                        <span class="badge-pill"><?= h((string) $m['membership_label']) ?></span>
                        <div class="field-hint"><?= h((string) $m['sub_category']) ?></div>
                      </td>
                      <td><?= h((string) $m['branch']) ?></td>
                      <td class="mono" style="font-size: 0.82rem;">
                        <?= h(date('d M Y', strtotime((string) $m['start_date']))) ?><br>
                        <strong>&rarr; <?= h(date('d M Y', strtotime((string) $m['expiry_date']))) ?></strong>
                        <div class="field-hint"><?= (int) ($m['duration_months'] ?? 0) ?> mo (<?= (int) ($m['days_valid'] ?? 0) ?> d)</div>
                      </td>
                      <td class="text-right mono"><strong><?= h(formatINR((float) ($m['total_fee'] ?? 0))) ?></strong></td>
                      <td>
                        <span class="mcard-status <?= $isExpired ? 'status-expired' : 'status-active' ?>">
                          <?= $isExpired ? 'Expired' : 'Active' ?>
                        </span>
                      </td>
                      <td>
                        <a href="card.php?id=<?= urlencode((string) $m['member_id']) ?>" class="btn btn-outline btn-sm">View Card</a>
                      </td>
                    </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>
            <p class="empty-state" id="no-match-msg" style="display: none; padding: 26px 12px;">
              No matching members found. Try clearing the search filter.
            </p>
          <?php endif; ?>
        </div>
      </article>
    </div>
  </section>
</main>

<?php require __DIR__ . '/includes/footer.php'; ?>
