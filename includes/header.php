<?php
/**
 * Reusable Site Header & Navigation Partial
 * Expects $pageTitle, $activePage ('form' | 'members' | 'card' | 'receipt'), and optional $memberCount.
 */
$pageTitle = $pageTitle ?? 'Granthalaya Central Library';
$activePage = $activePage ?? 'form';
if (!isset($memberCount)) {
    $memberDataTmp = getMemberRecords();
    $memberCount = count($memberDataTmp['members']);
    $storageBackend = $memberDataTmp['backend'];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= h($pageTitle) ?> | Granthalaya Central Library</title>
  <meta name="description" content="Online Library Membership Registration Portal built with HTML5, CSS3, JavaScript, jQuery, Ajax, and PHP.">
  <link rel="stylesheet" href="css/style.css">
</head>
<body>

  <header class="site-header no-print">
    <div class="header-topbar">
      <div class="container topbar-inner">
        <div class="topbar-meta">
          <span><?= h(ASSIGNMENT_LABEL) ?></span>
          <span class="meta-sep">&bull;</span>
          <span>Student: <strong><?= h(STUDENT_NAME) ?></strong></span>
          <span class="meta-sep">&bull;</span>
          <span>USN: <strong><?= h(STUDENT_USN) ?></strong></span>
        </div>
        <div class="topbar-clock">
          <span class="status-dot" aria-hidden="true"></span>
          <span id="library-clock"><?= h(date('D, d M Y | h:i A')) ?> IST</span>
        </div>
      </div>
    </div>

    <div class="container header-main">
      <a href="index.php" class="brand" aria-label="Granthalaya Central Library Home">
        <span class="brand-emblem" aria-hidden="true">
          <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
            <path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/>
            <path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"/>
            <path d="M8 7h8"/>
            <path d="M8 11h6"/>
          </svg>
        </span>
        <span class="brand-text">
          <span class="brand-title">Granthalaya</span>
          <span class="brand-subtitle">Central Library Membership Portal</span>
        </span>
      </a>

      <button class="nav-toggle" type="button" aria-label="Toggle navigation menu" aria-expanded="false" aria-controls="site-nav">
        <span></span>
        <span></span>
        <span></span>
      </button>

      <nav id="site-nav" class="site-nav" aria-label="Primary navigation">
        <a href="index.php" class="nav-link <?= $activePage === 'form' ? 'active' : '' ?>">Membership Form</a>
        <a href="members.php" class="nav-link <?= $activePage === 'members' ? 'active' : '' ?>">
          Members Directory
          <span class="nav-badge"><?= (int) $memberCount ?></span>
        </a>
        <button type="button" class="nav-link nav-link-btn open-rules-btn">Library Rules</button>
      </nav>
    </div>
  </header>
