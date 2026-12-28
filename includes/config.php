<?php
declare(strict_types=1);

/**
 * Granthalaya Central Library — Shared Configuration & Data Helpers
 * BCSL504 Web Technology Lab | Assignment 2 | Question 5: Library Membership
 */

// Always operate in Indian Standard Time for accurate date arithmetic.
date_default_timezone_set('Asia/Kolkata');

// Optional Challenge: MySQL persistence toggle.
// Set DB_ENABLED to true after importing sql/schema.sql in phpMyAdmin / MySQL.
// When false (or if MySQL is unavailable), records safely persist to data/members.json.
define('DB_ENABLED', false);
define('DB_HOST', getenv('DB_HOST') ?: '127.0.0.1');
define('DB_NAME', getenv('DB_NAME') ?: 'library_membership_db');
define('DB_USER', getenv('DB_USER') ?: 'root');
define('DB_PASS', getenv('DB_PASS') ?: '');

define('PLANS_FILE', __DIR__ . '/../data/plans.json');
define('MEMBERS_JSON_FILE', __DIR__ . '/../data/members.json');

// Student Metadata (edit your Name & USN here once — updates across all pages)
define('STUDENT_NAME', '[Your Name]');
define('STUDENT_USN', '[Your USN]');
define('ASSIGNMENT_LABEL', 'BCSL504 • Assignment 2 • Q5: Library Membership');

/**
 * Safe HTML output escaping to prevent XSS.
 */
function h(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Format Indian Rupee amount nicely.
 */
function formatINR(float $amount): string
{
    return '₹' . number_format($amount, 2);
}

/**
 * Load plans, durations, add-ons, and branches from data/plans.json.
 */
function loadPlansConfig(): array
{
    if (!file_exists(PLANS_FILE)) {
        throw new RuntimeException('Configuration file data/plans.json is missing.');
    }
    $raw = file_get_contents(PLANS_FILE);
    $decoded = json_decode($raw ?: '', true);
    if (!is_array($decoded)) {
        throw new RuntimeException('Unable to parse data/plans.json.');
    }
    return $decoded;
}

/**
 * Look up a single plan by its ID.
 */
function findPlan(array $config, string $planId): ?array
{
    foreach ($config['plans'] ?? [] as $plan) {
        if (($plan['id'] ?? '') === $planId) {
            return $plan;
        }
    }
    return null;
}

/**
 * Look up a duration entry by months.
 */
function findDuration(array $config, int $months): ?array
{
    foreach ($config['durations'] ?? [] as $duration) {
        if ((int) ($duration['months'] ?? 0) === $months) {
            return $duration;
        }
    }
    return null;
}

/**
 * Compute authoritative fees & expiry date using PHP DateTimeImmutable date arithmetic.
 */
function calculateMembership(array $config, array $plan, array $duration, array $selectedAddonIds, DateTimeImmutable $startDate): array
{
    $months = (int) $duration['months'];
    $monthlyRate = (float) $plan['monthlyRate'];
    $discountPercent = (float) $duration['discountPercent'];
    $registrationFee = (float) ($config['registrationFee'] ?? 0);
    $depositAmount = (float) $plan['deposit'];

    $baseFee = $monthlyRate * $months;
    $discountAmount = round($baseFee * ($discountPercent / 100), 2);
    $discountedSubtotal = $baseFee - $discountAmount;

    $addonMap = [];
    foreach ($config['addons'] ?? [] as $addon) {
        $addonMap[$addon['id']] = $addon;
    }

    $chosenAddons = [];
    $addonsFee = 0.0;
    foreach (array_unique($selectedAddonIds) as $addonId) {
        if (isset($addonMap[$addonId])) {
            $chosenAddons[] = $addonMap[$addonId];
            $addonsFee += (float) $addonMap[$addonId]['fee'];
        }
    }

    $totalFee = round($discountedSubtotal + $addonsFee + $registrationFee + $depositAmount, 2);

    // Date arithmetic for expiry date handling month-end rollover safely (e.g., Jan 31 + 1m -> Feb 28/29).
    $startDay = (int) $startDate->format('j');
    $targetYear = (int) $startDate->format('Y');
    $targetMonth = (int) $startDate->format('n') + $months;
    $targetYear += intdiv($targetMonth - 1, 12);
    $targetMonth = (($targetMonth - 1) % 12) + 1;
    $daysInTargetMonth = (int) (new DateTimeImmutable(sprintf('%04d-%02d-01', $targetYear, $targetMonth)))->format('t');
    $expiryDay = min($startDay, $daysInTargetMonth);

    $expiryDate = $startDate->setDate($targetYear, $targetMonth, $expiryDay);
    $reminderDate = $expiryDate->sub(new DateInterval('P14D'));
    $daysValid = (int) $startDate->diff($expiryDate)->days;

    return [
        'months'          => $months,
        'duration_label'  => (string) $duration['label'],
        'discount_pct'    => $discountPercent,
        'monthly_rate'    => $monthlyRate,
        'base_fee'        => $baseFee,
        'discount_amount' => $discountAmount,
        'addons'          => $chosenAddons,
        'addons_fee'      => $addonsFee,
        'registration_fee'=> $registrationFee,
        'deposit_amount'  => $depositAmount,
        'total_fee'       => $totalFee,
        'start_date'      => $startDate->format('Y-m-d'),
        'expiry_date'     => $expiryDate->format('Y-m-d'),
        'reminder_date'   => $reminderDate->format('Y-m-d'),
        'days_valid'      => $daysValid,
    ];
}

/**
 * Generate a unique readable Library Member ID.
 */
function generateMemberId(string $planId): string
{
    $prefixMap = [
        'student' => 'STU',
        'faculty' => 'FAC',
        'general' => 'GEN',
        'alumni'  => 'ALU',
        'senior'  => 'SEN',
    ];
    $prefix = $prefixMap[$planId] ?? 'MEM';
    $year = date('Y');
    $rand = strtoupper(substr(bin2hex(random_bytes(3)), 0, 5));
    return "GCL-{$year}-{$prefix}-{$rand}";
}

/**
 * Attempt to open a MySQL PDO connection when DB_ENABLED is true.
 */
function getDbConnection(): ?PDO
{
    if (!DB_ENABLED || !extension_loaded('pdo_mysql')) {
        return null;
    }
    try {
        $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4';
        return new PDO($dsn, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);
    } catch (Throwable $e) {
        return null;
    }
}

/**
 * Persist a registered member record to MySQL (if enabled & reachable)
 * or safely fall back to data/members.json.
 *
 * Returns ['backend' => 'MySQL'|'JSON', 'saved' => bool].
 */
function saveMemberRecord(array $record): array
{
    $pdo = getDbConnection();
    if ($pdo !== null) {
        $sql = 'INSERT INTO library_members (
                    member_id, full_name, email, phone, password_hash, dob, gender,
                    membership_type, membership_label, sub_category, branch,
                    duration_months, start_date, expiry_date, reminder_date, days_valid,
                    max_books, loan_days, addons_json, address,
                    base_fee, discount_amount, addons_fee, registration_fee, deposit_amount, total_fee
                ) VALUES (
                    :member_id, :full_name, :email, :phone, :password_hash, :dob, :gender,
                    :membership_type, :membership_label, :sub_category, :branch,
                    :duration_months, :start_date, :expiry_date, :reminder_date, :days_valid,
                    :max_books, :loan_days, :addons_json, :address,
                    :base_fee, :discount_amount, :addons_fee, :registration_fee, :deposit_amount, :total_fee
                )';
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            ':member_id'        => $record['member_id'],
            ':full_name'        => $record['full_name'],
            ':email'            => $record['email'],
            ':phone'            => $record['phone'],
            ':password_hash'    => $record['password_hash'],
            ':dob'              => $record['dob'],
            ':gender'           => $record['gender'],
            ':membership_type'  => $record['membership_type'],
            ':membership_label' => $record['membership_label'],
            ':sub_category'     => $record['sub_category'],
            ':branch'           => $record['branch'],
            ':duration_months'  => $record['duration_months'],
            ':start_date'       => $record['start_date'],
            ':expiry_date'      => $record['expiry_date'],
            ':reminder_date'    => $record['reminder_date'],
            ':days_valid'       => $record['days_valid'],
            ':max_books'        => $record['max_books'],
            ':loan_days'        => $record['loan_days'],
            ':addons_json'      => json_encode($record['addons'], JSON_UNESCAPED_UNICODE),
            ':address'          => $record['address'],
            ':base_fee'         => $record['base_fee'],
            ':discount_amount'  => $record['discount_amount'],
            ':addons_fee'       => $record['addons_fee'],
            ':registration_fee' => $record['registration_fee'],
            ':deposit_amount'   => $record['deposit_amount'],
            ':total_fee'        => $record['total_fee'],
        ]);
        return ['backend' => 'MySQL', 'saved' => true];
    }

    // Zero-config local JSON fallback storage (never exposes password hashes in UI)
    $existing = [];
    if (file_exists(MEMBERS_JSON_FILE)) {
        $decoded = json_decode((string) file_get_contents(MEMBERS_JSON_FILE), true);
        if (is_array($decoded)) {
            $existing = $decoded;
        }
    }
    array_unshift($existing, $record);
    $written = @file_put_contents(
        MEMBERS_JSON_FILE,
        json_encode($existing, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE),
        LOCK_EX
    );
    return ['backend' => 'JSON', 'saved' => ($written !== false)];
}

/**
 * Retrieve all registered member records (most recent first).
 *
 * Returns ['backend' => 'MySQL'|'JSON', 'members' => array].
 */
function getMemberRecords(): array
{
    $pdo = getDbConnection();
    if ($pdo !== null) {
        $stmt = $pdo->query('SELECT * FROM library_members ORDER BY created_at DESC');
        $rows = $stmt->fetchAll();
        foreach ($rows as &$row) {
            $row['addons'] = json_decode((string) ($row['addons_json'] ?? '[]'), true) ?: [];
        }
        unset($row);
        return ['backend' => 'MySQL', 'members' => $rows];
    }

    $members = [];
    if (file_exists(MEMBERS_JSON_FILE)) {
        $decoded = json_decode((string) file_get_contents(MEMBERS_JSON_FILE), true);
        if (is_array($decoded)) {
            $members = $decoded;
        }
    }
    return ['backend' => 'JSON', 'members' => $members];
}

/**
 * Find a single registered member record by Member ID.
 */
function findMemberById(string $memberId): ?array
{
    $data = getMemberRecords();
    foreach ($data['members'] as $member) {
        if (($member['member_id'] ?? '') === $memberId) {
            return $member;
        }
    }
    return null;
}
