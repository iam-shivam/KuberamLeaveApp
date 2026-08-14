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
section('1. Default behavior (saturday_holiday_weeks = "1,3,5")');

withSetting('saturday_holiday_weeks', '1,3,5', function() use ($model) {
    // Single-day checks
    assertReason('1st Saturday (01-Aug) → HOLIDAY_SATURDAY', $model, '2026-08-01', 'HOLIDAY_SATURDAY', []);
    assertReason('2nd Saturday (08-Aug) → WORKING',          $model, '2026-08-08', 'WORKING',          []);
    assertReason('3rd Saturday (15-Aug) → HOLIDAY_SATURDAY', $model, '2026-08-15', 'HOLIDAY_SATURDAY', []);
    assertReason('4th Saturday (22-Aug) → WORKING',          $model, '2026-08-22', 'WORKING',          []);
    assertReason('5th Saturday (29-Aug) → HOLIDAY_SATURDAY', $model, '2026-08-29', 'HOLIDAY_SATURDAY', []);
    assertReason('Sunday     (09-Aug) → SUNDAY',             $model, '2026-08-09', 'SUNDAY',           []);
    assertReason('Weekday    (10-Aug) → WORKING',            $model, '2026-08-10', 'WORKING',          []);

    // Multi-day range: Fri 07 + Sat 08 (2nd, working) + Sun 09 + Mon 10 = 3 chargeable
    assertDays('Range 07-10 Aug (Fri+2ndSat+Sun+Mon) → 3 days', $model, '2026-08-07', '2026-08-10', 3);
});

// ─── SECTION 2 ───────────────────────────────────────────────────────────────
section('2. Empty configuration → all Saturdays are working days');

withSetting('saturday_holiday_weeks', '', function() use ($model) {
    assertReason('1st Saturday → WORKING (no holiday weeks configured)', $model, '2026-08-01', 'WORKING',  []);
    assertReason('3rd Saturday → WORKING',                               $model, '2026-08-15', 'WORKING',  []);
    assertReason('5th Saturday → WORKING',                               $model, '2026-08-29', 'WORKING',  []);
    assertReason('Sunday       → SUNDAY (unchanged)',                    $model, '2026-08-09', 'SUNDAY',   []);
    assertReason('Weekday      → WORKING (unchanged)',                   $model, '2026-08-10', 'WORKING',  []);
    // With no Saturday holidays the range gains the extra Saturday
    // Fri 07 + Sat 08 + Sun 09 + Mon 10 = 3; Sat is working here → still 3
    assertDays('Range 07-10 Aug (all Sat working) → 3 days', $model, '2026-08-07', '2026-08-10', 3);
    // Single 1st Saturday → 1 chargeable day (no longer a holiday)
    assertDays('Single 1st Sat (01-Aug) → 1 day',            $model, '2026-08-01', '2026-08-01', 1);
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
section('4. Invalid values are stripped; fallback to [1,3,5]');

// String with out-of-range, non-numeric, and duplicate tokens
withSetting('saturday_holiday_weeks', '0,6,abc,3,3,99', function() use ($model) {
    // Only "3" is valid; the rest are discarded.
    // parseSaturdayHolidayWeeks() would yield [3] which is not empty, so fallback
    // does NOT kick in. The result is that only the 3rd Saturday is a holiday.
    assertReason('1st Sat → WORKING (only week 3 valid after strip)', $model, '2026-08-01', 'WORKING',          []);
    assertReason('3rd Sat → HOLIDAY_SATURDAY (week 3 remains)',       $model, '2026-08-15', 'HOLIDAY_SATURDAY', []);
    assertReason('5th Sat → WORKING',                                 $model, '2026-08-29', 'WORKING',          []);
});

// Fully-invalid string → fallback [1,3,5]
withSetting('saturday_holiday_weeks', 'xyz,0,100', function() use ($model) {
    assertReason('1st Sat → HOLIDAY_SATURDAY (fallback 1,3,5)',       $model, '2026-08-01', 'HOLIDAY_SATURDAY', []);
    assertReason('2nd Sat → WORKING (fallback 1,3,5)',                $model, '2026-08-08', 'WORKING',          []);
    assertReason('3rd Sat → HOLIDAY_SATURDAY (fallback)',             $model, '2026-08-15', 'HOLIDAY_SATURDAY', []);
});

// Duplicates are deduplicated before storage (test model-side parsing)
withSetting('saturday_holiday_weeks', '2,2,4,4,2', function() use ($model) {
    assertReason('2nd Sat → HOLIDAY_SATURDAY (dedup 2,4)',            $model, '2026-08-08', 'HOLIDAY_SATURDAY', []);
    assertReason('4th Sat → HOLIDAY_SATURDAY (dedup 2,4)',            $model, '2026-08-22', 'HOLIDAY_SATURDAY', []);
    assertReason('1st Sat → WORKING (not in dedup list)',             $model, '2026-08-01', 'WORKING',          []);
});

// ─── SECTION 5 ───────────────────────────────────────────────────────────────
section('5. Company-holiday override takes precedence over Saturday schedule');

withSetting('saturday_holiday_weeks', '2,4', function() use ($model) {
    // 2nd Saturday (08-Aug) is a working day per schedule.
    // Inject it as a company holiday — it should become PUBLIC_HOLIDAY, not WORKING.
    $companyHolidays = ['2026-08-08'];
    assertReason(
        '2nd Sat (working by schedule) + company holiday → PUBLIC_HOLIDAY',
        $model, '2026-08-08', 'PUBLIC_HOLIDAY', $companyHolidays
    );

    // 1st Saturday (01-Aug) is a holiday by schedule.
    // Inject as company holiday too — still PUBLIC_HOLIDAY (company wins either way).
    $companyHolidays2 = ['2026-08-01'];
    assertReason(
        '1st Sat (holiday by schedule) + company holiday → PUBLIC_HOLIDAY',
        $model, '2026-08-01', 'PUBLIC_HOLIDAY', $companyHolidays2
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
    assertReason('Sun 09-Aug → SUNDAY (even with all-Sat-working config)', $model, '2026-08-09', 'SUNDAY', []);
});
withSetting('saturday_holiday_weeks', '1,2,3,4,5', function() use ($model) {
    assertReason('Sun 09-Aug → SUNDAY (even with all-Sat-holiday config)', $model, '2026-08-09', 'SUNDAY', []);
});

// ─── SECTION 7 ───────────────────────────────────────────────────────────────
section('7. Mixed date range cross-checks');

withSetting('saturday_holiday_weeks', '1,3,5', function() use ($model) {
    // 03-Aug (Mon) to 09-Aug (Sun): Mon Tue Wed Thu Fri 2ndSat Sun
    // Chargeable: Mon Tue Wed Thu Fri 2ndSat = 6 (Sun excluded)
    assertDays('03-09 Aug → 6 chargeable days', $model, '2026-08-03', '2026-08-09', 6);

    // 01-Aug (1st Sat, holiday) single day
    assertDays('01-Aug single → 0 days (1st Sat holiday)', $model, '2026-08-01', '2026-08-01', 0);

    // 08-Aug (2nd Sat, working) single day
    assertDays('08-Aug single → 1 day (2nd Sat working)', $model, '2026-08-08', '2026-08-08', 1);
});

// ─────────────────────────────────────────────────────────────────────────────
// Summary
// ─────────────────────────────────────────────────────────────────────────────

echo "\n────────────────────────────────────────────\n";
echo "  TOTAL: " . ($passed + $failed) . "  |  PASSED: $passed  |  FAILED: $failed\n";
echo "────────────────────────────────────────────\n";

exit($failed > 0 ? 1 : 0);
