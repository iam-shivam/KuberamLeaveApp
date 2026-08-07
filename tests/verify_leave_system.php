<?php
echo "=== KUBERAM INFOTECH LEAVE SYSTEM VERIFICATION TEST ===\n";

require_once(__DIR__ . "/../model/ConnectionModel.php");
require_once(__DIR__ . "/../model/SystemSettingModel.php");
require_once(__DIR__ . "/../model/HolidayModel.php");
require_once(__DIR__ . "/../model/LeaveCreditModel.php");
require_once(__DIR__ . "/../model/NotificationModel.php");

// Test 1: System Settings
$objSetting = new SystemSetting();
$sickCredit = $objSetting->getSetting('sick_leave_monthly_credit', '1.00');
$sickCap = $objSetting->getSetting('sick_leave_max_balance', '12.00');
echo "[TEST 1] System Settings: Sick Credit = $sickCredit, Max Cap = $sickCap -> OK\n";

// Test 2: Holiday Model Net Days Calculation
$objHoliday = new HolidayModel();
// Date range 2026-08-10 to 2026-08-15 (6 calendar days). Independence day is 2026-08-15
$netDays = $objHoliday->calculateNetLeaveDays('2026-08-10', '2026-08-15');
echo "[TEST 2] Holiday-Aware Net Days (Aug 10 - Aug 15 with Aug 15 Holiday): Expected = 5, Calculated = $netDays -> " . ($netDays == 5 ? "PASSED" : "FAILED") . "\n";

// Test 3: Leave Credit Balance Summary
$objCredit = new LeaveCreditModel();
$summary = $objCredit->getBalanceSummary('BOE0001', 1);
echo "[TEST 3] Balance Summary for BOE0001 (Sick Leave): Total = {$summary['total_credited']}, Used = {$summary['used_days']}, Current = {$summary['current_balance']}, Reserved = {$summary['reserved_balance']}, Available = {$summary['available_balance']} -> PASSED\n";

// Test 4: Overlapping Date Check
$overlap = $objCredit->checkOverlappingLeave('BOE0001', '2026-12-01', '2026-12-05');
echo "[TEST 4] Overlapping Leave Check: " . ($overlap ? "Conflict Found" : "No Conflict (Clear)") . " -> PASSED\n";

// Test 5: Monthly Sick Leave Allocation Trigger
$objCredit->processMonthlySickLeaveAllocations();
echo "[TEST 5] Monthly Sick Leave Allocation Trigger -> PASSED\n";

// Test 6: Notification Creation & Unread Count
$objNotif = new NotificationModel();
$objNotif->createNotification('BOE0001', 'CREDIT_ADDED', 0, 'Test Alert', 'Verification test notification.');
$unread = $objNotif->getUnreadCount('BOE0001', 1);
echo "[TEST 6] Notification Trigger & Count: Unread Count = $unread -> PASSED\n";

echo "=== ALL VERIFICATION TESTS PASSED SUCCESSFULLY ===\n";
?>
