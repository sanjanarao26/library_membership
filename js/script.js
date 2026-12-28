/* ==========================================================================
   Granthalaya Central Library — JavaScript, jQuery & Ajax Features
   BCSL504 Web Technology Lab | Assignment 2 | Question 5: Library Membership
   ========================================================================== */

(function ($) {
  'use strict';

  var plansConfig = null;

  /* ------------------------------------------------------------------------
     Utility Helpers
     ------------------------------------------------------------------------ */
  function formatINR(amount) {
    var num = Number(amount) || 0;
    return '₹' + num.toLocaleString('en-IN', {
      minimumFractionDigits: 2,
      maximumFractionDigits: 2
    });
  }

  function escapeHtml(str) {
    return String(str)
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#039;');
  }

  function parseLocalDate(yyyyMmDd) {
    if (!yyyyMmDd || !/^\d{4}-\d{2}-\d{2}$/.test(yyyyMmDd)) return null;
    var parts = yyyyMmDd.split('-');
    var y = parseInt(parts[0], 10);
    var m = parseInt(parts[1], 10) - 1;
    var d = parseInt(parts[2], 10);
    var dt = new Date(y, m, d);
    if (dt.getFullYear() !== y || dt.getMonth() !== m || dt.getDate() !== d) return null;
    return dt;
  }

  function todayLocal() {
    var now = new Date();
    return new Date(now.getFullYear(), now.getMonth(), now.getDate());
  }

  function addMonthsSafe(dateObj, monthsToAdd) {
    var startDay = dateObj.getDate();
    var targetYear = dateObj.getFullYear();
    var targetMonth = dateObj.getMonth() + monthsToAdd;
    targetYear += Math.floor(targetMonth / 12);
    targetMonth = ((targetMonth % 12) + 12) % 12;
    var daysInTarget = new Date(targetYear, targetMonth + 1, 0).getDate();
    return new Date(targetYear, targetMonth, Math.min(startDay, daysInTarget));
  }

  function formatDisplayDate(dt) {
    if (!dt) return '—';
    return dt.toLocaleDateString('en-IN', {
      day: '2-digit',
      month: 'short',
      year: 'numeric'
    });
  }

  function calcAge(dobDate, refDate) {
    var age = refDate.getFullYear() - dobDate.getFullYear();
    var mDiff = refDate.getMonth() - dobDate.getMonth();
    if (mDiff < 0 || (mDiff === 0 && refDate.getDate() < dobDate.getDate())) {
      age--;
    }
    return age;
  }

  /* ------------------------------------------------------------------------
     1. Live Clock & Mobile Navigation Toggle
     ------------------------------------------------------------------------ */
  function initClock() {
    var $clock = $('#library-clock');
    if (!$clock.length) return;
    function tick() {
      var now = new Date();
      var dateStr = now.toLocaleDateString('en-IN', {
        timeZone: 'Asia/Kolkata',
        weekday: 'short',
        day: '2-digit',
        month: 'short',
        year: 'numeric'
      });
      var timeStr = now.toLocaleTimeString('en-IN', {
        timeZone: 'Asia/Kolkata',
        hour: '2-digit',
        minute: '2-digit',
        second: '2-digit',
        hour12: true
      });
      $clock.text(dateStr + ' | ' + timeStr + ' IST');
    }
    tick();
    setInterval(tick, 1000);
  }

  function initMobileNav() {
    var $toggle = $('.nav-toggle');
    var $nav = $('#site-nav');
    $toggle.on('click', function () {
      var isOpen = $nav.toggleClass('is-open').hasClass('is-open');
      $toggle.attr('aria-expanded', isOpen ? 'true' : 'false');
    });
  }

  /* ------------------------------------------------------------------------
     2. jQuery $.ajax() Modal — Loads Library Rules from data/rules.txt
     ------------------------------------------------------------------------ */
  function initRulesModal() {
    var $modal = $('#rules-modal');
    var $content = $('#rules-content');
    var rulesLoaded = false;

    function openModal() {
      $modal.removeAttr('hidden').hide().fadeIn(180);
      if (!rulesLoaded) {
        $content.text('Loading library rules via jQuery $.ajax()...');
        $.ajax({
          url: 'data/rules.txt',
          method: 'GET',
          dataType: 'text',
          cache: false
        })
          .done(function (text) {
            rulesLoaded = true;
            $content.text(text);
          })
          .fail(function () {
            $content.text(
              'Could not fetch data/rules.txt over HTTP (for example, if opened directly as file://).\n' +
              'Please run this app through a PHP server (e.g., php -S localhost:8000) to test Ajax loading.'
            );
          });
      }
    }

    function closeModal() {
      $modal.fadeOut(160, function () {
        $modal.attr('hidden', 'hidden');
      });
    }

    $(document).on('click', '.open-rules-btn', openModal);
    $('#close-rules-modal, #rules-ack-btn').on('click', closeModal);
    $modal.on('click', function (e) {
      if (e.target === this) closeModal();
    });
    $(document).on('keydown', function (e) {
      if (e.key === 'Escape' && !$modal.attr('hidden')) {
        closeModal();
      }
    });
  }

  /* ------------------------------------------------------------------------
     3. Print Card Button
     ------------------------------------------------------------------------ */
  function initPrintButton() {
    $(document).on('click', '#print-card-btn', function () {
      window.print();
    });
  }

  /* ------------------------------------------------------------------------
     4. jQuery $.getJSON() Loader for data/plans.json + Dependent Dropdown
     ------------------------------------------------------------------------ */
  function getBootstrapPlans() {
    var el = document.getElementById('plans-bootstrap-data');
    if (!el) return null;
    try {
      return JSON.parse(el.textContent);
    } catch (e) {
      return null;
    }
  }

  function findPlan(planId) {
    if (!plansConfig || !plansConfig.plans) return null;
    for (var i = 0; i < plansConfig.plans.length; i++) {
      if (plansConfig.plans[i].id === planId) return plansConfig.plans[i];
    }
    return null;
  }

  function findDuration(months) {
    if (!plansConfig || !plansConfig.durations) return null;
    for (var i = 0; i < plansConfig.durations.length; i++) {
      if (parseInt(plansConfig.durations[i].months, 10) === months) {
        return plansConfig.durations[i];
      }
    }
    return null;
  }

  function populateSubCategories(planId, preserveValue) {
    var plan = findPlan(planId);
    var $select = $('#sub_category');
    if (!$select.length || !plan) return;

    var currentVal = preserveValue ? $select.val() : '';
    $select.empty();
    $select.append($('<option>', { value: '', text: '-- Select Sub-Category --' }));
    $.each(plan.subCategories || [], function (_, sub) {
      $select.append($('<option>', { value: sub, text: sub }));
    });
    if (currentVal && (plan.subCategories || []).indexOf(currentVal) !== -1) {
      $select.val(currentVal);
    }
  }

  function updateLiveSummary() {
    if (!plansConfig || !$('#membership-form').length) return;

    var planId = $('input[name="membership_type"]:checked').val() || 'student';
    var plan = findPlan(planId) || plansConfig.plans[0];
    var months = parseInt($('#duration').val(), 10) || 12;
    var dur = findDuration(months) || { months: 12, discountPercent: 0 };

    var monthlyRate = Number(plan.monthlyRate) || 0;
    var baseFee = monthlyRate * dur.months;
    var discountPct = Number(dur.discountPercent) || 0;
    var discountAmt = Math.round(baseFee * (discountPct / 100) * 100) / 100;
    var regFee = Number(plansConfig.registrationFee) || 0;
    var deposit = Number(plan.deposit) || 0;

    var addonFee = 0;
    var addonCount = 0;
    $('input[name="addons[]"]:checked').each(function () {
      addonCount++;
      addonFee += Number($(this).data('fee')) || 0;
    });

    var total = baseFee - discountAmt + addonFee + regFee + deposit;

    $('#preview-plan').text(plan.name);
    $('#preview-rate-label').text('₹' + monthlyRate + ' × ' + dur.months + ' mo');
    $('#preview-base').text(formatINR(baseFee));
    $('#preview-discount-pct').text(discountPct + '%');
    $('#preview-discount').text('-' + formatINR(discountAmt));
    $('#preview-addon-count').text(String(addonCount));
    $('#preview-addons').text(formatINR(addonFee));
    $('#preview-reg-fee').text(formatINR(regFee));
    $('#preview-deposit').text(formatINR(deposit));
    $('#preview-total').text(formatINR(total));
    $('#preview-privileges').text(
      'Borrow up to ' + plan.maxBooks + ' books for ' + plan.loanDays + ' days per loan.'
    );

    var startDate = parseLocalDate($('#start_date').val());
    if (startDate) {
      var expiryDate = addMonthsSafe(startDate, dur.months);
      $('#preview-start').text(formatDisplayDate(startDate));
      $('#preview-expiry').text(formatDisplayDate(expiryDate));
    } else {
      $('#preview-start').text('—');
      $('#preview-expiry').text('—');
    }
  }

  function loadPlansViaAjax() {
    var $status = $('#ajax-status');
    if (!$('#membership-form').length) return;

    plansConfig = getBootstrapPlans();
    if (plansConfig) {
      updateLiveSummary();
    }

    $.getJSON('data/plans.json')
      .done(function (data) {
        plansConfig = data;
        $status
          .removeClass('is-fallback')
          .html('&#10003; Plans synced via <code>$.getJSON()</code>');
        populateSubCategories($('input[name="membership_type"]:checked').val(), true);
        updateLiveSummary();
      })
      .fail(function () {
        if (plansConfig) {
          $status
            .addClass('is-fallback')
            .text('Using server-seeded plans (offline)');
          updateLiveSummary();
        }
      });
  }

  /* ------------------------------------------------------------------------
     5. Password Visibility Toggle & Strength Meter
     ------------------------------------------------------------------------ */
  function initPasswordControls() {
    $(document).on('click', '.toggle-pwd-btn', function () {
      var targetId = $(this).data('target');
      var $input = $('#' + targetId);
      var showing = $input.attr('type') === 'text';
      $input.attr('type', showing ? 'password' : 'text');
      $(this).text(showing ? 'Show' : 'Hide');
    });

    $('#password').on('input', function () {
      var val = $(this).val() || '';
      var score = 0;
      if (val.length >= 8) score++;
      if (/[a-z]/.test(val) && /[A-Z]/.test(val)) score++;
      if (/[0-9]/.test(val)) score++;
      if (/[^A-Za-z0-9]/.test(val)) score++;

      var colors = ['#dcd5c7', '#c53030', '#d69e2e', '#2f855a', '#143d32'];
      var labels = ['Strength', 'Weak', 'Fair', 'Good', 'Strong'];
      var $bars = $('.strength-bar');
      $bars.each(function (idx) {
        $(this).css('background-color', idx < score ? colors[score] : '#ede9df');
      });
      $('#strength-label')
        .text(val.length === 0 ? 'Strength' : labels[score])
        .css('color', score > 0 ? colors[score] : '#667370');
    });
  }

  /* ------------------------------------------------------------------------
     6. Live Form Completion Progress Bar (jQuery)
     ------------------------------------------------------------------------ */
  function updateProgress() {
    if (!$('#membership-form').length) return;
    var checks = [
      $.trim($('#full_name').val()).length >= 3,
      $.trim($('#email').val()).length > 0,
      $.trim($('#phone').val()).length === 10,
      Boolean($('#dob').val()),
      $('input[name="gender"]:checked').length > 0,
      $.trim($('#address').val()).length >= 12,
      ($('#password').val() || '').length >= 8,
      ($('#confirm_password').val() || '').length >= 8 && $('#confirm_password').val() === $('#password').val(),
      $('input[name="membership_type"]:checked').length > 0,
      Boolean($('#sub_category').val()),
      Boolean($('#branch').val()),
      Boolean($('#duration').val()),
      Boolean($('#start_date').val()),
      $('#agree_terms').is(':checked')
    ];

    var done = checks.filter(Boolean).length;
    var pct = Math.round((done / checks.length) * 100);
    $('#progress-fill').css('width', pct + '%');
    $('#progress-text').text(pct + '% complete (' + done + '/' + checks.length + ' required)');
    $('#progress-bar-track').attr('aria-valuenow', pct);
  }

  /* ------------------------------------------------------------------------
     7. Comprehensive Client-Side Validation
     ------------------------------------------------------------------------ */
  function setFieldError(fieldName, message, $element) {
    $('#err-' + fieldName).text(message || '');
    if ($element && $element.length) {
      if (message) {
        $element.removeClass('is-valid').addClass('is-invalid');
      } else {
        $element.removeClass('is-invalid').addClass('is-valid');
      }
    }
  }

  function validateField(fieldName) {
    var today = todayLocal();

    switch (fieldName) {
      case 'full_name': {
        var $el = $('#full_name');
        var v = $.trim($el.val());
        if (!v) return setErr(fieldName, 'Full Name is required.', $el);
        if (v.length < 3) return setErr(fieldName, 'Full Name must be at least 3 characters.', $el);
        if (!/^[A-Za-z][A-Za-z\s.'-]{2,119}$/.test(v)) {
          return setErr(fieldName, 'Use only letters, spaces, dots, hyphens, or apostrophes.', $el);
        }
        return clearErr(fieldName, $el);
      }
      case 'email': {
        var $el = $('#email');
        var v = $.trim($el.val());
        var emailRe = /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/;
        if (!v) return setErr(fieldName, 'Email Address is required.', $el);
        if (!emailRe.test(v)) return setErr(fieldName, 'Enter a valid email address (e.g., name@domain.com).', $el);
        return clearErr(fieldName, $el);
      }
      case 'phone': {
        var $el = $('#phone');
        var v = $.trim($el.val());
        if (!v) return setErr(fieldName, 'Mobile Phone Number is required.', $el);
        if (!/^[6-9][0-9]{9}$/.test(v)) {
          return setErr(fieldName, 'Enter a valid 10-digit Indian mobile number starting with 6–9.', $el);
        }
        return clearErr(fieldName, $el);
      }
      case 'dob': {
        var $el = $('#dob');
        var dt = parseLocalDate($el.val());
        if (!dt) return setErr(fieldName, 'Please select a valid Date of Birth.', $el);
        if (dt > today) return setErr(fieldName, 'Date of Birth cannot be in the future.', $el);
        var age = calcAge(dt, today);
        if (age < 16) return setErr(fieldName, 'Applicants must be at least 16 years old.', $el);
        if (age > 110) return setErr(fieldName, 'Please verify your Date of Birth (age exceeds 110).', $el);
        var selectedType = $('input[name="membership_type"]:checked').val();
        if (selectedType === 'senior' && age < 60) {
          return setErr(fieldName, 'Senior Citizen plan requires applicants to be aged 60 or above.', $el);
        }
        return clearErr(fieldName, $el);
      }
      case 'gender': {
        if ($('input[name="gender"]:checked').length === 0) {
          return setErr(fieldName, 'Please select a Gender option.', null);
        }
        return clearErr(fieldName, null);
      }
      case 'address': {
        var $el = $('#address');
        var v = $.trim($el.val());
        if (!v) return setErr(fieldName, 'Residential Address is required.', $el);
        if (v.length < 12) return setErr(fieldName, 'Please enter a complete address (at least 12 characters).', $el);
        return clearErr(fieldName, $el);
      }
      case 'password': {
        var $el = $('#password');
        var v = $el.val() || '';
        if (!v) return setErr(fieldName, 'Password is required.', $el);
        if (v.length < 8) return setErr(fieldName, 'Password must be at least 8 characters long.', $el);
        if (!/[A-Za-z]/.test(v) || !/[0-9]/.test(v) || !/[^A-Za-z0-9]/.test(v)) {
          return setErr(fieldName, 'Include at least 1 letter, 1 number, and 1 special symbol.', $el);
        }
        return clearErr(fieldName, $el);
      }
      case 'confirm_password': {
        var $el = $('#confirm_password');
        var v = $el.val() || '';
        if (!v) return setErr(fieldName, 'Please confirm your password.', $el);
        if (v !== ($('#password').val() || '')) {
          return setErr(fieldName, 'Passwords do not match.', $el);
        }
        return clearErr(fieldName, $el);
      }
      case 'membership_type': {
        if ($('input[name="membership_type"]:checked').length === 0) {
          return setErr(fieldName, 'Please select a Membership Type.', null);
        }
        return clearErr(fieldName, null);
      }
      case 'sub_category': {
        var $el = $('#sub_category');
        if (!$el.val()) return setErr(fieldName, 'Please select a Member Sub-Category.', $el);
        return clearErr(fieldName, $el);
      }
      case 'branch': {
        var $el = $('#branch');
        if (!$el.val()) return setErr(fieldName, 'Please choose an Issuing Branch.', $el);
        return clearErr(fieldName, $el);
      }
      case 'duration': {
        var $el = $('#duration');
        if (!$el.val()) return setErr(fieldName, 'Please choose a Membership Duration.', $el);
        return clearErr(fieldName, $el);
      }
      case 'start_date': {
        var $el = $('#start_date');
        var dt = parseLocalDate($el.val());
        if (!dt) return setErr(fieldName, 'Please pick a valid Membership Start Date.', $el);
        if (dt < today) return setErr(fieldName, 'Start Date cannot be in the past.', $el);
        return clearErr(fieldName, $el);
      }
      case 'agree_terms': {
        if (!$('#agree_terms').is(':checked')) {
          return setErr(fieldName, 'You must agree to the Library Rules before submitting.', null);
        }
        return clearErr(fieldName, null);
      }
    }
    return null;
  }

  function setErr(fieldName, message, $el) {
    setFieldError(fieldName, message, $el);
    return message;
  }

  function clearErr(fieldName, $el) {
    setFieldError(fieldName, '', $el);
    return null;
  }

  function initForm() {
    var $form = $('#membership-form');
    if (!$form.length) return;

    var allFields = [
      'full_name', 'email', 'phone', 'dob', 'gender', 'address',
      'password', 'confirm_password', 'membership_type',
      'sub_category', 'branch', 'duration', 'start_date', 'agree_terms'
    ];

    // Live digit-only stripping on phone input
    $('#phone').on('input', function () {
      var digits = $(this).val().replace(/\D/g, '').slice(0, 10);
      if ($(this).val() !== digits) $(this).val(digits);
    });

    // Update dependent sub-category dropdown when Membership Type changes
    $form.on('change', 'input[name="membership_type"]', function () {
      var planId = $(this).val();
      populateSubCategories(planId, false);
      updateLiveSummary();
      if ($('#dob').val()) validateField('dob');
      updateProgress();
    });

    // Recompute live fee & expiry whenever duration, start date, or add-ons change
    $form.on('change input', '#duration, #start_date, input[name="addons[]"]', function () {
      updateLiveSummary();
      updateProgress();
    });

    // Real-time blur validation + progress update
    $form.on('blur change', 'input, select, textarea', function () {
      var name = ($(this).attr('name') || '').replace(/\[\]$/, '');
      if (allFields.indexOf(name) !== -1 && ($(this).val() !== '' || $(this).is(':checkbox,:radio'))) {
        validateField(name);
      }
      if (name === 'password' && $('#confirm_password').val()) {
        validateField('confirm_password');
      }
      updateProgress();
    });

    $form.on('input', 'input, textarea', updateProgress);

    // Submit handler
    $form.on('submit', function (e) {
      var errors = [];
      var firstBadEl = null;

      $.each(allFields, function (_, fieldName) {
        var msg = validateField(fieldName);
        if (msg) {
          errors.push(msg);
          if (!firstBadEl) {
            firstBadEl = $('#err-' + fieldName).closest('.field-group')[0];
          }
        }
      });

      var $summary = $('#error-summary');
      var $list = $('#error-summary-list');

      if (errors.length > 0) {
        e.preventDefault();
        $list.empty();
        $.each(errors, function (_, msg) {
          $list.append('<li>' + escapeHtml(msg) + '</li>');
        });
        $summary.removeAttr('hidden').hide().slideDown(200);
        if (firstBadEl) {
          $('html, body').animate({ scrollTop: $(firstBadEl).offset().top - 110 }, 300);
        }
      } else {
        $summary.attr('hidden', 'hidden');
      }
    });

    // Reset handler
    $form.on('reset', function () {
      setTimeout(function () {
        $('.field-error').text('');
        $('.form-control').removeClass('is-invalid is-valid');
        $('#error-summary').attr('hidden', 'hidden');
        $('.strength-bar').css('background-color', '#ede9df');
        $('#strength-label').text('Strength').css('color', '#667370');
        populateSubCategories($('input[name="membership_type"]:checked').val(), false);
        updateLiveSummary();
        updateProgress();
      }, 10);
    });

    updateProgress();
  }

  /* ------------------------------------------------------------------------
     8. Members Directory Live Search & Tier Filter (jQuery)
     ------------------------------------------------------------------------ */
  function initDirectoryFilter() {
    var $table = $('#members-table');
    if (!$table.length) return;

    function applyFilters() {
      var query = $.trim($('#member-search').val()).toLowerCase();
      var tier = $('#member-tier-filter').val() || 'all';
      var visible = 0;

      $table.find('tbody tr').each(function () {
        var $row = $(this);
        var rowTier = String($row.data('tier') || '');
        var blob = String($row.data('search') || '');
        var matchesTier = (tier === 'all' || rowTier === tier);
        var matchesQuery = (query === '' || blob.indexOf(query) !== -1);
        var show = matchesTier && matchesQuery;
        $row.toggle(show);
        if (show) visible++;
      });

      $('#directory-count').text('Showing ' + visible + ' record(s)');
      $('#no-match-msg').toggle(visible === 0);
    }

    $('#member-search').on('input', applyFilters);
    $('#member-tier-filter').on('change', applyFilters);
  }

  /* ------------------------------------------------------------------------
     Bootstrap on DOM Ready
     ------------------------------------------------------------------------ */
  $(function () {
    initClock();
    initMobileNav();
    initRulesModal();
    initPrintButton();
    loadPlansViaAjax();
    initForm();
    initPasswordControls();
    initDirectoryFilter();
  });
})(jQuery);
