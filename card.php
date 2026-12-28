<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/config.php';

$memberId = isset($_GET['id']) && is_string($_GET['id']) ? trim($_GET['id']) : '';
$member = $memberId !== '' ? findMemberById($memberId) : null;

$memberData = getMemberRecords();
$memberCount = count($memberData['members']);
$storageBackend = $memberData['backend'];

$pageTitle = $member ? ('Membership Card — ' . $member['member_id']) : 'Card Not Found';
$activePage = 'card';
require __DIR__ . '/includes/header.php';
?>

<main>
  <section class="page-hero no-print">
    <div class="container hero-inner">
      <div>
        <span class="hero-kicker">Printable Digital ID</span>
        <h1><?= $member ? 'Library Membership Card' : 'Membership Card Not Found' ?></h1>
        <p class="hero-desc">
          <?= $member
              ? 'Use the Print button below to print or save this membership card as a PDF.'
              : 'The requested Member ID could not be located in the current records.' ?>
        </p>
      </div>
    </div>
  </section>

  <section class="main-section">
    <div class="container standalone-card-wrap">
      <?php if ($member): ?>
        <?php require __DIR__ . '/includes/card-component.php'; ?>

        <div class="action-strip no-print">
          <button type="button" class="btn btn-primary" id="print-card-btn">Print Membership Card</button>
          <a href="members.php" class="btn btn-outline">&larr; Back to Directory</a>
          <a href="index.php" class="btn btn-outline">+ New Registration</a>
        </div>
      <?php else: ?>
        <article class="panel">
          <div class="panel-body empty-state">
            <h3>No card found for "<?= h($memberId ?: 'empty ID') ?>"</h3>
            <p>Check the Members Directory or submit a new registration to generate a card.</p>
            <div class="action-strip">
              <a href="members.php" class="btn btn-primary">Open Members Directory</a>
              <a href="index.php" class="btn btn-outline">Register Now</a>
            </div>
          </div>
        </article>
      <?php endif; ?>
    </div>
  </section>
</main>

<?php require __DIR__ . '/includes/footer.php'; ?>
