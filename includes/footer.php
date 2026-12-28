  <footer class="site-footer no-print">
    <div class="container footer-inner">
      <div class="footer-col">
        <div class="footer-brand">Granthalaya Central Library</div>
        <p class="footer-copy">
          Online Library Membership Registration Web Application featuring client-side JS/jQuery validation,
          Ajax JSON/text loading, server-side PHP validation, date-arithmetic expiry calculation, and printable ID cards.
        </p>
      </div>
      <div class="footer-col">
        <div class="footer-heading">Submission Details</div>
        <ul class="footer-list">
          <li>Course: BCSL504 Web Technology Lab (V Sem)</li>
          <li>Assignment 2 &mdash; Question 5: Library Membership</li>
          <li>Name: <?= h(STUDENT_NAME) ?> &bull; USN: <?= h(STUDENT_USN) ?></li>
        </ul>
      </div>
      <div class="footer-col">
        <div class="footer-heading">Quick Links</div>
        <ul class="footer-list">
          <li><a href="index.php">New Membership Registration</a></li>
          <li><a href="members.php">Registered Members Directory</a></li>
          <li><button type="button" class="footer-text-btn open-rules-btn">View Borrowing Rules (Ajax)</button></li>
        </ul>
      </div>
    </div>
    <div class="footer-bottom">
      <div class="container footer-bottom-inner">
        <span>&copy; <?= date('Y') ?> Granthalaya Central Library</span>
        <span>Storage Mode: <?= h($storageBackend ?? 'JSON') ?> <?= DB_ENABLED ? '(MySQL Active)' : '(Local JSON Fallback)' ?></span>
      </div>
    </div>
  </footer>

  <!-- Ajax Rules Modal (loaded dynamically from data/rules.txt via jQuery $.ajax()) -->
  <div id="rules-modal" class="modal-backdrop no-print" role="dialog" aria-modal="true" aria-labelledby="rules-modal-title" hidden>
    <div class="modal-dialog">
      <div class="modal-header">
        <div>
          <span class="modal-kicker">jQuery $.ajax() Live Loader</span>
          <h2 id="rules-modal-title">Library Rules &amp; Borrowing Policy</h2>
        </div>
        <button type="button" class="modal-close" id="close-rules-modal" aria-label="Close rules dialog">&times;</button>
      </div>
      <div class="modal-body">
        <div id="rules-content" class="rules-content">Loading rules from <code>data/rules.txt</code>&hellip;</div>
      </div>
      <div class="modal-footer">
        <span class="modal-source">Source: <code>data/rules.txt</code></span>
        <button type="button" class="btn btn-primary btn-sm" id="rules-ack-btn">Close &amp; Continue</button>
      </div>
    </div>
  </div>

  <script src="js/jquery-3.7.1.min.js"></script>
  <script src="js/script.js"></script>
</body>
</html>
