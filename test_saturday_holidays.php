<?php
/**
 * test_saturday_holidays.php
 *
 * Automated tests for the configurable Saturday office schedule.
 * Covers: default behavior, empty config, all-Saturdays, invalid values,
 * Sunday, company-holiday override, and mixed date ranges.
 *
 * Run: c:\xampp\php\php.exe test_saturday_holidays.php
 */

require_once(__DIR__ . '/model/HolidayModel.php');
require_once(__DIR__ . '/model/SystemSettingModel.php');

// ─────────────────────────────────────────────────────────────────────────────
// Test harness helpers
// ─────────────────────────────────────────────────────────────────────────────

$passed  = 0;
$failed  = 0;
$current = '';

function section(string $title): void {
    global $current;
    $current = $title;
    echo "\n── $title\n";
}

function ok(string $label, bool $condition, string $detail = ''): void {
    global $passed, $failed;
    if ($condition) {
        $passed++;
        echo "  [PASS] $label\n";
    } else {
        $failed++;
        echo "  [FAIL] $label" . ($detail ? "  ← $detail" : '') . "\n";
    }
}

function assertDays(string $label, HolidayModel $model, string $from, string $to, int $expected): void {
    $actual = $model->calculateNetLeaveDays($from, $to);
    ok($label, $actual === $expected, "expected=$expected, actual=$actual");
}

function assertReason(string $label, HolidayModel $model, string $date, string $expected, ?array $holidays = null): void {
    $actual = $model->getHolidayReason($date, $holidays);
    ok($label, $actual === $expected, "expected=$expected, actual=$actual");
}

// ─────────────────────────────────────────────────────────────────────────────
// Helper: write a setting, run a callable, restore the original value
// ─────────────────────────────────────────────────────────────────────────────
function withSetting(string $key, string $value, callable $fn): void {
    $obj     = new SystemSetting();
    $old     = $obj->getSetting($key, '__NOT_SET__');
    $obj->updateSetting($key, $value);
    try {
        $fn();
    } finally {
        if ($old === '__NOT_SET__') {
            // Remove the row — just set it back to blank so the DB record is clean
            $obj->updateSetting($key, '');
        } else {
            $obj->updateSetting($key, $old);
        }
    }
}

// ─────────────────────────────────────────────────────────────────────────────
// Test dates reference (August 2026)
//   Sat 01 Aug → 1st Saturday  (week 1)
//   Sat 08 Aug → 2nd Saturday  (week 2)
//   Sat 15 Aug → 3rd Saturday  (week 3) — also India Independence Day
//   Sat 22 Aug → 4th Saturday  (week 4)
//   Sat 29 Aug → 5th Saturday  (week 5)
//   Sun 09 Aug → Sunday
//   Mon 10 Aug → Normal weekday
// ─────────────────────────────────────────────────────────────────────────────

$model = new HolidayModel();

// ─── SECTION 1 ───────────────────────────────────────────────────────────────
section('1. Default Bank-Style Behavior (saturday_holiday_weeks = "2,4")');

withSetting('saturday_holiday_weeks', '2,4', function() use ($model) {
    // Single-day checks (August 2026)
    assertReason('1st Saturday (01-Aug) → WORKING',          $model, '2026-08-01', 'WORKING',          []);
    assertReason('2nd Saturday (08-Aug) → HOLIDAY_SATURDAY', $model, '2026-08-08', 'HOLIDAY_SATURDAY', []);
    assertReason('3rd Saturday (15-Aug) → WORKING',          $model, '2026-08-15', 'WORKING',          []);
    assertReason('4th Saturday (22-Aug) → HOLIDAY_SATURDAY', $model, '2026-08-22', 'HOLIDAY_SATURDAY', []);
    assertReason('5th Saturday (29-Aug) → WORKING',          $model, '2026-08-29', 'WORKING',          []);
    assertReason('Sunday     (09-Aug) → SUNDAY',             $model, '2026-08-09', 'SUNDAY',           []);
    assertReason('Weekday    (10-Aug) → WORKING',            $model, '2026-08-10', 'WORKING',          []);

    // Multi-day range tests crossing Saturdays
    // 1st Saturday (01-Aug, working): Fri 31-Jul + Sat 01-Aug + Sun 02-Aug + Mon 03-Aug = 3 days
    assertDays('Range 31-Jul to 03-Aug (across 1st Sat) → 3 days', $model, '2026-07-31', '2026-08-03', 3);

    // 2nd Saturday (08-Aug, holiday): Fri 07-Aug + Sat 08-Aug (hol) + Sun 09-Aug (sun) + Mon 10-Aug = 2 days
    assertDays('Range 07-Aug to 10-Aug (across 2nd Sat) → 2 days', $model, '2026-08-07', '2026-08-10', 2);

    // 3rd Saturday (19-Sep, working): Fri 18-Sep + Sat 19-Sep + Sun 20-Sep + Mon 21-Sep = 3 days
    assertDays('Range 18-Sep to 21-Sep (across 3rd Sat) → 3 days', $model, '2026-09-18', '2026-09-21', 3);

    // 4th Saturday (22-Aug, holiday): Fri 21-Aug + Sat 22-Aug (hol) + Sun 23-Aug (sun) + Mon 24-Aug = 2 days
    assertDays('Range 21-Aug to 24-Aug (across 4th Sat) → 2 days', $model, '2026-08-21', '2026-08-24', 2);

    // 5th Saturday (29-Aug, working): Fri 28-Aug + Sat 29-Aug + Sun 30-Aug + Mon 31-Aug = 3 days
    assertDays('Range 28-Aug to 31-Aug (across 5th Sat) → 3 days', $model, '2026-08-28', '2026-08-31', 3);
});

// ─── SECTION 2 ───────────────────────────────────────────────────────────────
section('2. Fallback when unconfigured → Bank-Style [2, 4]');

withSetting('saturday_holiday_weeks', '', function() use ($model) {
    assertReason('1st Saturday → WORKING',          $model, '2026-08-01', 'WORKING',          []);
    assertReason('2nd Saturday → HOLIDAY_SATURDAY', $model, '2026-08-08', 'HOLIDAY_SATURDAY', []);
    assertReason('3rd Saturday → WORKING',          $model, '2026-08-15', 'WORKING',          []);
    assertReason('4th Saturday → HOLIDAY_SATURDAY', $model, '2026-08-22', 'HOLIDAY_SATURDAY', []);
    assertReason('5th Saturday → WORKING',          $model, '2026-08-29', 'WORKING',          []);
    assertReason('Sunday       → SUNDAY',           $model, '2026-08-09', 'SUNDAY',           []);
    assertReason('Weekday      → WORKING',          $model, '2026-08-10', 'WORKING',          []);
});

// ─── SECTION 3 ───────────────────────────────────────────────────────────────
section('3. All five Saturdays are holidays ("1,2,3,4,5")');

withSetting('saturday_holiday_weeks', '1,2,3,4,5', function() use ($model) {
    assertReason('1st Sat → HOLIDAY_SATURDAY', $model, '2026-08-01', 'HOLIDAY_SATURDAY', []);
    assertReason('2nd Sat → HOLIDAY_SATURDAY', $model, '2026-08-08', 'HOLIDAY_SATURDAY', []);
    assertReason('3rd Sat → HOLIDAY_SATURDAY', $model, '2026-08-15', 'HOLIDAY_SATURDAY', []);
    assertReason('4th Sat → HOLIDAY_SATURDAY', $model, '2026-08-22', 'HOLIDAY_SATURDAY', []);
    assertReason('5th Sat → HOLIDAY_SATURDAY', $model, '2026-08-29', 'HOLIDAY_SATURDAY', []);
    // Fri 07 + Sat 08 (holiday) + Sun 09 + Mon 10 → only Fri + Mon = 2
    assertDays('Range 07-10 Aug (all Sat holiday) → 2 days', $model, '2026-08-07', '2026-08-10', 2);
});

// ─── SECTION 4 ───────────────────────────────────────────────────────────────
section('4. Token stripping & deduplication');

// String with out-of-range, non-numeric, and duplicate tokens
withSetting('saturday_holiday_weeks', '0,6,abc,3,3,99', function() use ($model) {
    // Only "3" is valid; result is 3rd Saturday holiday.
    assertReason('1st Sat → WORKING',                                 $model, '2026-08-01', 'WORKING',          []);
    assertReason('3rd Sat → HOLIDAY_SATURDAY (week 3 remains)',       $model, '2026-08-15', 'HOLIDAY_SATURDAY', []);
    assertReason('5th Sat → WORKING',                                 $model, '2026-08-29', 'WORKING',          []);
});

// Fully-invalid string → fallback [2,4]
withSetting('saturday_holiday_weeks', 'xyz,0,100', function() use ($model) {
    assertReason('1st Sat → WORKING (fallback 2,4)',                   $model, '2026-08-01', 'WORKING',          []);
    assertReason('2nd Sat → HOLIDAY_SATURDAY (fallback 2,4)',          $model, '2026-08-08', 'HOLIDAY_SATURDAY', []);
    assertReason('4th Sat → HOLIDAY_SATURDAY (fallback 2,4)',          $model, '2026-08-22', 'HOLIDAY_SATURDAY', []);
});

// Duplicates are deduplicated
withSetting('saturday_holiday_weeks', '2,2,4,4,2', function() use ($model) {
    assertReason('2nd Sat → HOLIDAY_SATURDAY (dedup 2,4)',            $model, '2026-08-08', 'HOLIDAY_SATURDAY', []);
    assertReason('4th Sat → HOLIDAY_SATURDAY (dedup 2,4)',            $model, '2026-08-22', 'HOLIDAY_SATURDAY', []);
    assertReason('1st Sat → WORKING (not in dedup list)',             $model, '2026-08-01', 'WORKING',          []);
});

// ─── SECTION 5 ───────────────────────────────────────────────────────────────
section('5. Company-holiday override takes precedence over Saturday schedule');

withSetting('saturday_holiday_weeks', '2,4', function() use ($model) {
    // 1st Saturday (01-Aug) is a working day per schedule.
    // Inject it as a company holiday — it should become PUBLIC_HOLIDAY.
    $companyHolidays = ['2026-08-01'];
    assertReason(
        '1st Sat (working by schedule) + company holiday → PUBLIC_HOLIDAY',
        $model, '2026-08-01', 'PUBLIC_HOLIDAY', $companyHolidays
    );

    // 2nd Saturday (08-Aug) is a holiday by schedule.
    // Inject as company holiday too — still PUBLIC_HOLIDAY (company wins either way).
    $companyHolidays2 = ['2026-08-08'];
    assertReason(
        '2nd Sat (holiday by schedule) + company holiday → PUBLIC_HOLIDAY',
        $model, '2026-08-08', 'PUBLIC_HOLIDAY', $companyHolidays2
    );

    // A weekday company holiday
    $companyHolidays3 = ['2026-08-10'];
    assertReason(
        'Weekday (10-Aug Mon) marked as company holiday → PUBLIC_HOLIDAY',
        $model, '2026-08-10', 'PUBLIC_HOLIDAY', $companyHolidays3
    );

    // Without the holiday override, 10-Aug is WORKING
    assertReason(
        'Same weekday (10-Aug Mon) without company holiday → WORKING',
        $model, '2026-08-10', 'WORKING', []
    );
});

// ─── SECTION 6 ───────────────────────────────────────────────────────────────
section('6. Sunday is always a holiday — unaffected by any configuration');

withSetting('saturday_holiday_weeks', '', function() use ($model) {
    assertReason('Sun 09-Aug → SUNDAY (even with blank config)', $model, '2026-08-09', 'SUNDAY', []);
});
withSetting('saturday_holiday_weeks', '1,2,3,4,5', function() use ($model) {
    assertReason('Sun 09-Aug → SUNDAY (even with all-Sat-holiday config)', $model, '2026-08-09', 'SUNDAY', []);
});

// ─── SECTION 7 ───────────────────────────────────────────────────────────────
section('7. Public Holiday + Saturday combination cross-checks');

withSetting('saturday_holiday_weeks', '2,4', function() use ($model) {
    // 01-Aug (1st Sat, working) single day
    assertDays('01-Aug single → 1 day (1st Sat working)', $model, '2026-08-01', '2026-08-01', 1);

    // 08-Aug (2nd Sat, holiday) single day
    assertDays('08-Aug single → 0 days (2nd Sat holiday)', $model, '2026-08-08', '2026-08-08', 0);

    // 15-Aug (3rd Sat, working schedule, but if Independence Day holiday is added)
    $holidays = ['2026-08-15'];
    // Test calculateNetLeaveDays with holiday override: Aug 14 to Aug 17 with Aug 15 public holiday:
    // Aug 14 (Fri: 1) + Aug 15 (Sat 3rd: PUBLIC_HOLIDAY - 0) + Aug 16 (Sun - 0) + Aug 17 (Mon: 1) = 2 days
    $netDays = 0;
    $curr = strtotime('2026-08-14');
    $to = strtotime('2026-08-17');
    while ($curr <= $to) {
        if (!$model->isHolidayDate(date('Y-m-d', $curr), $holidays)) {
            $netDays++;
        }
        $curr = strtotime('+1 day', $curr);
    }
    ok('Range 14-17 Aug with 15-Aug Public Holiday → 2 days', $netDays === 2, "expected=2, actual=$netDays");
});

// ─────────────────────────────────────────────────────────────────────────────
// Summary
// ─────────────────────────────────────────────────────────────────────────────

echo "\n────────────────────────────────────────────\n";
echo "  TOTAL: " . ($passed + $failed) . "  |  PASSED: $passed  |  FAILED: $failed\n";
echo "────────────────────────────────────────────\n";

exit($failed > 0 ? 1 : 0);
