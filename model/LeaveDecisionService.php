<?php

require_once(__DIR__ . '/ConnectionModel.php');

class LeaveDecisionException extends RuntimeException
{
    private $httpStatus;
    private $resultCode;

    public function __construct($message, $httpStatus, $resultCode)
    {
        parent::__construct($message);
        $this->httpStatus = intval($httpStatus);
        $this->resultCode = (string) $resultCode;
    }

    public function getHttpStatus()
    {
        return $this->httpStatus;
    }

    public function getResultCode()
    {
        return $this->resultCode;
    }
}

class LeaveDecisionService
{
    private $transactionHook;
    private $afterCommitHook;
    private $maxAttempts;

    public function __construct($transactionHook = null, $afterCommitHook = null, $maxAttempts = 3)
    {
        if ($transactionHook !== null && !is_callable($transactionHook)) {
            throw new InvalidArgumentException('The transaction hook must be callable.');
        }
        if ($afterCommitHook !== null && !is_callable($afterCommitHook)) {
            throw new InvalidArgumentException('The after-commit hook must be callable.');
        }

        $this->transactionHook = $transactionHook;
        $this->afterCommitHook = $afterCommitHook;
        $this->maxAttempts = max(1, min(3, intval($maxAttempts)));
    }

    public function approveFinal($applicationId, $approvedBy)
    {
        $applicationId = intval($applicationId);
        $approvedBy = trim((string) $approvedBy);
        if ($applicationId < 1 || $approvedBy === '') {
            return $this->failureResult(400, 'invalid_request', 'A valid leave application and approver are required.');
        }

        $result = $this->runTransaction('approve', function ($connection) use ($applicationId, $approvedBy) {
            if (!$this->hasPermissionOnConnection($connection, $approvedBy, 'leave.approve')) {
                throw new LeaveDecisionException('You do not have permission to approve leave applications.', 403, 'forbidden');
            }

            $application = $this->lockApplication($connection, $applicationId);
            if ($application === null) {
                throw new LeaveDecisionException('Leave application was not found.', 404, 'not_found');
            }

            $applicantCode = (string) $application['lEmployeeCodeNumberWhoApply'];
            $leaveTypeId = intval($application['lLeaveId']);
            $days = round(floatval($application['lTotalLeaveDays']), 2);
            $approvedStatus = intval($application['lIsApproved']);
            $recommendedStatus = intval($application['lIsRecomanded']);

            $this->invokeTransactionHook('application_locked', [
                'operation' => 'approve',
                'application_id' => $applicationId,
                'employee_code' => $applicantCode,
                'leave_type_id' => $leaveTypeId,
            ]);

            if ($applicantCode === '' || $leaveTypeId < 1 || $days <= 0) {
                throw new LeaveDecisionException('The leave application has invalid accounting data.', 409, 'invalid_accounting_data');
            }
            if (hash_equals($approvedBy, $applicantCode)) {
                throw new LeaveDecisionException('You cannot approve your own leave application.', 403, 'self_decision');
            }
            if ($approvedStatus !== 0 || $recommendedStatus !== 1) {
                throw new LeaveDecisionException('The leave application is not awaiting final approval.', 409, 'already_processed');
            }

            $credit = $this->lockCreditRow($connection, $applicantCode, $leaveTypeId);
            $this->invokeTransactionHook('balance_locked', [
                'operation' => 'approve',
                'application_id' => $applicationId,
                'employee_code' => $applicantCode,
                'leave_type_id' => $leaveTypeId,
            ]);

            $totalCredited = round(floatval($credit['total_credited']), 2);
            $usedDays = round(floatval($credit['used_days']), 2);
            $currentBalance = round(floatval($credit['current_balance']), 2);
            $calculatedBalance = round($totalCredited - $usedDays, 2);
            if (abs($calculatedBalance - $currentBalance) > 0.009) {
                throw new LeaveDecisionException('The leave balance is inconsistent and cannot be approved safely.', 409, 'balance_inconsistent');
            }

            $reservedBefore = $this->getReservedBalance($connection, $applicantCode, $leaveTypeId);
            if ($reservedBefore + 0.009 < $days) {
                throw new LeaveDecisionException('The leave reservation is missing or inconsistent.', 409, 'reservation_inconsistent');
            }
            if ($currentBalance + 0.009 < $days) {
                throw new LeaveDecisionException('Insufficient current leave balance for final approval.', 409, 'insufficient_balance');
            }

            $newUsedDays = round($usedDays + $days, 2);
            $newCurrentBalance = round($totalCredited - $newUsedDays, 2);
            if ($newCurrentBalance < -0.009) {
                throw new LeaveDecisionException('Insufficient current leave balance for final approval.', 409, 'insufficient_balance');
            }

            $stateStatement = $this->executeStatement(
                $connection,
                'UPDATE `employeeleaveapplicationdetails`
                 SET `lIsApproved` = 1, `lWhoApproved` = ?
                 WHERE `lId` = ? AND `lIsApproved` = 0 AND `lIsRecomanded` = 1
                   AND `lEmployeeCodeNumberWhoApply` <> ?',
                'sis',
                [$approvedBy, $applicationId, $approvedBy]
            );
            $stateChanged = $stateStatement->affected_rows === 1;
            $stateStatement->close();
            if (!$stateChanged) {
                throw new LeaveDecisionException('The leave application state changed before approval could complete.', 409, 'state_conflict');
            }

            $this->invokeTransactionHook('after_state_update', [
                'operation' => 'approve',
                'application_id' => $applicationId,
            ]);

            $ledgerReason = 'Leave Application Approved (Ref #' . $applicationId . ')';
            $ledgerStatement = $this->executeStatement(
                $connection,
                'INSERT INTO `leave_ledger`
                    (`employee_code`, `leave_type_id`, `transaction_type`, `days`, `balance_after`, `reason`, `created_by`, `created_at`)
                 VALUES (?, ?, \'DEBIT\', ?, ?, ?, ?, NOW())',
                'siddss',
                [$applicantCode, $leaveTypeId, $days, $newCurrentBalance, $ledgerReason, $approvedBy]
            );
            $ledgerStatement->close();

            $this->invokeTransactionHook('after_ledger_insert', [
                'operation' => 'approve',
                'application_id' => $applicationId,
            ]);

            $balanceStatement = $this->executeStatement(
                $connection,
                'UPDATE `leave_credits`
                 SET `used_days` = ?, `current_balance` = ?
                 WHERE `id` = ?',
                'ddi',
                [$newUsedDays, $newCurrentBalance, intval($credit['id'])]
            );
            $balanceChanged = $balanceStatement->affected_rows === 1;
            $balanceStatement->close();
            if (!$balanceChanged) {
                throw new RuntimeException('The locked leave balance row was not updated.');
            }

            $this->invokeTransactionHook('after_balance_update', [
                'operation' => 'approve',
                'application_id' => $applicationId,
            ]);

            $ipAddress = $this->getIpAddress();
            $balanceAuditDetails = 'Application Ref #' . $applicationId . ' approved & ' . $this->formatDays($days) . ' days deducted';
            $balanceAuditStatement = $this->executeStatement(
                $connection,
                'INSERT INTO `leave_balance_audit`
                    (`action`, `created_by`, `target_employee`, `leave_type_id`, `previous_value`, `new_value`, `details`, `ip_address`)
                 VALUES (\'LEAVE_APPROVED_DEDUCTION\', ?, ?, ?, ?, ?, ?, ?)',
                'ssiddss',
                [$approvedBy, $applicantCode, $leaveTypeId, $currentBalance, $newCurrentBalance, $balanceAuditDetails, $ipAddress]
            );
            $balanceAuditStatement->close();

            $this->invokeTransactionHook('after_balance_audit', [
                'operation' => 'approve',
                'application_id' => $applicationId,
            ]);

            $historyDescription = 'Approved leave application #' . $applicationId . ' for employee ' . $applicantCode . ' (' . $this->formatDays($days) . ' days).';
            $historyStatement = $this->executeStatement(
                $connection,
                'INSERT INTO `audit_logs` (`user_code`, `action`, `description`, `ip_address`, `created_at`)
                 VALUES (?, \'LEAVE_APPROVED\', ?, ?, NOW())',
                'sss',
                [$approvedBy, $historyDescription, $ipAddress]
            );
            $historyStatement->close();

            $this->invokeTransactionHook('after_history_insert', [
                'operation' => 'approve',
                'application_id' => $applicationId,
            ]);

            $leaveName = $this->getLeaveName($connection, $leaveTypeId);
            $notificationMessage = 'Your request for ' . $this->formatDays($days) . ' days of ' . $leaveName . ' (Ref #' . $applicationId . ') has been approved.';
            $notificationStatement = $this->executeStatement(
                $connection,
                'INSERT INTO `system_notifications`
                    (`recipient_code`, `event_type`, `leave_application_id`, `title`, `message`, `is_read`, `created_at`)
                 VALUES (?, \'LEAVE_APPROVED\', ?, \'Leave Application Approved\', ?, 0, NOW())',
                'sis',
                [$applicantCode, $applicationId, $notificationMessage]
            );
            $notificationStatement->close();

            $this->invokeTransactionHook('after_notification_insert', [
                'operation' => 'approve',
                'application_id' => $applicationId,
            ]);

            $reservedAfter = max(0.0, round($reservedBefore - $days, 2));

            return [
                'success' => true,
                'http_status' => 302,
                'code' => 'approved',
                'message' => 'Leave application approved successfully.',
                'application_id' => $applicationId,
                'employee_code' => $applicantCode,
                'leave_type_id' => $leaveTypeId,
                'leave_name' => $leaveName,
                'days' => $days,
                'used_days_before' => $usedDays,
                'used_days_after' => $newUsedDays,
                'current_balance_before' => $currentBalance,
                'current_balance_after' => $newCurrentBalance,
                'reserved_balance_before' => $reservedBefore,
                'reserved_balance_after' => $reservedAfter,
                'available_balance_before' => max(0.0, round($currentBalance - $reservedBefore, 2)),
                'available_balance_after' => max(0.0, round($newCurrentBalance - $reservedAfter, 2)),
            ];
        });

        if (!empty($result['success']) && $this->afterCommitHook !== null) {
            try {
                call_user_func($this->afterCommitHook, 'approve', $result);
                $result['delivery_warning'] = false;
            } catch (Throwable $exception) {
                error_log('Post-commit leave approval delivery failed: ' . $exception->getMessage());
                $result['delivery_warning'] = true;
            }
        }

        return $result;
    }

    public function cancel($applicationId, $cancelledBy, $reason = '', $canCancelOthers = false)
    {
        $applicationId = intval($applicationId);
        $cancelledBy = trim((string) $cancelledBy);
        $reason = trim((string) $reason);
        if ($applicationId < 1 || $cancelledBy === '') {
            return $this->failureResult(400, 'invalid_request', 'A valid leave application and cancelling user are required.');
        }
        if (strlen($reason) > 255) {
            return $this->failureResult(400, 'invalid_reason', 'The cancellation reason must not exceed 255 characters.');
        }
        if ($reason === '') {
            $reason = 'User Cancelled';
        }

        return $this->runTransaction('cancel', function ($connection) use ($applicationId, $cancelledBy, $reason, $canCancelOthers) {
            $application = $this->lockApplication($connection, $applicationId);
            if ($application === null) {
                throw new LeaveDecisionException('Leave application not found.', 404, 'not_found');
            }

            $applicantCode = (string) $application['lEmployeeCodeNumberWhoApply'];
            $leaveTypeId = intval($application['lLeaveId']);
            $days = round(floatval($application['lTotalLeaveDays']), 2);
            $approvedStatus = intval($application['lIsApproved']);
            $recommendedStatus = intval($application['lIsRecomanded']);

            $this->invokeTransactionHook('application_locked', [
                'operation' => 'cancel',
                'application_id' => $applicationId,
                'employee_code' => $applicantCode,
                'leave_type_id' => $leaveTypeId,
            ]);

            $isOwner = hash_equals($applicantCode, $cancelledBy);
            if (!$isOwner && (!$canCancelOthers || !$this->canCancelOthersOnConnection($connection, $cancelledBy))) {
                throw new LeaveDecisionException('You are not authorized to cancel this leave application.', 403, 'forbidden');
            }
            if ($approvedStatus === -2) {
                throw new LeaveDecisionException('This leave application has already been cancelled.', 409, 'already_cancelled');
            }
            if ($approvedStatus === -1) {
                throw new LeaveDecisionException('Cannot cancel a rejected leave application.', 409, 'rejected');
            }
            if ($applicantCode === '' || $leaveTypeId < 1 || $days <= 0) {
                throw new LeaveDecisionException('The leave application has invalid accounting data.', 409, 'invalid_accounting_data');
            }

            $credit = null;
            $usedDays = null;
            $currentBalance = null;
            $newUsedDays = null;
            $newCurrentBalance = null;
            if ($approvedStatus === 1) {
                $credit = $this->lockCreditRow($connection, $applicantCode, $leaveTypeId);
                $this->invokeTransactionHook('balance_locked', [
                    'operation' => 'cancel',
                    'application_id' => $applicationId,
                    'employee_code' => $applicantCode,
                    'leave_type_id' => $leaveTypeId,
                ]);

                $totalCredited = round(floatval($credit['total_credited']), 2);
                $usedDays = round(floatval($credit['used_days']), 2);
                $currentBalance = round(floatval($credit['current_balance']), 2);
                $calculatedBalance = round($totalCredited - $usedDays, 2);
                if (abs($calculatedBalance - $currentBalance) > 0.009 || $usedDays + 0.009 < $days) {
                    throw new LeaveDecisionException('The approved leave balance is inconsistent and cannot be restored safely.', 409, 'balance_inconsistent');
                }

                $newUsedDays = round($usedDays - $days, 2);
                $newCurrentBalance = round($totalCredited - $newUsedDays, 2);
            }

            $stateStatement = $this->executeStatement(
                $connection,
                'UPDATE `employeeleaveapplicationdetails`
                 SET `lIsApproved` = -2, `lIsRecomanded` = -2, `lCancelledBy` = ?, `lCancelDate` = NOW(), `lCancelReason` = ?
                 WHERE `lId` = ?
                   AND COALESCE(`lIsApproved`, 0) = ?
                   AND COALESCE(`lIsRecomanded`, 0) = ?',
                'ssiii',
                [$cancelledBy, $reason, $applicationId, $approvedStatus, $recommendedStatus]
            );
            $stateChanged = $stateStatement->affected_rows === 1;
            $stateStatement->close();
            if (!$stateChanged) {
                throw new LeaveDecisionException('The leave application state changed before cancellation could complete.', 409, 'state_conflict');
            }

            $this->invokeTransactionHook('after_state_update', [
                'operation' => 'cancel',
                'application_id' => $applicationId,
            ]);

            $ipAddress = $this->getIpAddress();
            if ($approvedStatus === 1) {
                $ledgerReason = 'Approved Application Ref #' . $applicationId . ' Cancelled & Balance Restored';
                $ledgerStatement = $this->executeStatement(
                    $connection,
                    'INSERT INTO `leave_ledger`
                        (`employee_code`, `leave_type_id`, `transaction_type`, `days`, `balance_after`, `reason`, `created_by`, `created_at`)
                     VALUES (?, ?, \'CREDIT\', ?, ?, ?, ?, NOW())',
                    'siddss',
                    [$applicantCode, $leaveTypeId, $days, $newCurrentBalance, $ledgerReason, $cancelledBy]
                );
                $ledgerStatement->close();

                $this->invokeTransactionHook('after_ledger_insert', [
                    'operation' => 'cancel',
                    'application_id' => $applicationId,
                ]);

                $balanceStatement = $this->executeStatement(
                    $connection,
                    'UPDATE `leave_credits`
                     SET `used_days` = ?, `current_balance` = ?
                     WHERE `id` = ?',
                    'ddi',
                    [$newUsedDays, $newCurrentBalance, intval($credit['id'])]
                );
                $balanceChanged = $balanceStatement->affected_rows === 1;
                $balanceStatement->close();
                if (!$balanceChanged) {
                    throw new RuntimeException('The locked leave balance row was not restored.');
                }

                $this->invokeTransactionHook('after_balance_update', [
                    'operation' => 'cancel',
                    'application_id' => $applicationId,
                ]);

                $auditDetails = 'Application Ref #' . $applicationId . ' cancelled & ' . $this->formatDays($days) . ' days restored';
                $auditStatement = $this->executeStatement(
                    $connection,
                    'INSERT INTO `leave_balance_audit`
                        (`action`, `created_by`, `target_employee`, `leave_type_id`, `previous_value`, `new_value`, `details`, `ip_address`)
                     VALUES (\'LEAVE_CANCELLED_RESTORE\', ?, ?, ?, ?, ?, ?, ?)',
                    'ssiddss',
                    [$cancelledBy, $applicantCode, $leaveTypeId, $currentBalance, $newCurrentBalance, $auditDetails, $ipAddress]
                );
                $auditStatement->close();
            } else {
                $auditDetails = 'Pending Application Ref #' . $applicationId . ' cancelled by ' . $cancelledBy . '. Reason: ' . $reason;
                $auditStatement = $this->executeStatement(
                    $connection,
                    'INSERT INTO `leave_balance_audit`
                        (`action`, `created_by`, `target_employee`, `leave_type_id`, `details`, `ip_address`)
                     VALUES (\'LEAVE_CANCELLED\', ?, ?, ?, ?, ?)',
                    'ssiss',
                    [$cancelledBy, $applicantCode, $leaveTypeId, $auditDetails, $ipAddress]
                );
                $auditStatement->close();
            }

            return [
                'success' => true,
                'http_status' => 302,
                'code' => 'cancelled',
                'message' => 'Leave application cancelled successfully.',
                'application_id' => $applicationId,
                'employee_code' => $applicantCode,
                'leave_type_id' => $leaveTypeId,
                'days' => $days,
                'restored' => $approvedStatus === 1,
                'used_days_before' => $usedDays,
                'used_days_after' => $newUsedDays,
                'current_balance_before' => $currentBalance,
                'current_balance_after' => $newCurrentBalance,
            ];
        });
    }

    private function runTransaction($operation, $callback)
    {
        for ($attempt = 1; $attempt <= $this->maxAttempts; $attempt++) {
            $connection = null;
            $transactionStarted = false;
            try {
                $connectionObject = new Connection();
                $connection = $connectionObject->dbConnection();
                if (!mysqli_begin_transaction($connection)) {
                    throw new RuntimeException('Unable to start the leave decision transaction.', mysqli_errno($connection));
                }
                $transactionStarted = true;

                $result = call_user_func($callback, $connection);
                $this->invokeTransactionHook('before_commit', [
                    'operation' => $operation,
                    'application_id' => isset($result['application_id']) ? intval($result['application_id']) : 0,
                ]);

                if (!mysqli_commit($connection)) {
                    throw new RuntimeException('Unable to commit the leave decision transaction.', mysqli_errno($connection));
                }
                $transactionStarted = false;
                $this->closeConnection($connection);
                $result['transaction_attempts'] = $attempt;
                return $result;
            } catch (LeaveDecisionException $exception) {
                if ($transactionStarted) {
                    $this->rollbackQuietly($connection);
                }
                $this->closeConnection($connection);
                return $this->failureResult(
                    $exception->getHttpStatus(),
                    $exception->getResultCode(),
                    $exception->getMessage(),
                    $attempt
                );
            } catch (Throwable $exception) {
                if ($transactionStarted) {
                    $this->rollbackQuietly($connection);
                }
                $this->closeConnection($connection);

                if ($this->isTransientDatabaseConflict($exception) && $attempt < $this->maxAttempts) {
                    usleep(50000 * $attempt);
                    continue;
                }

                error_log('Atomic leave ' . $operation . ' failed: ' . $exception->getMessage());
                return $this->failureResult(
                    500,
                    'transaction_failed',
                    'The leave decision could not be completed safely. No changes were committed.',
                    $attempt
                );
            }
        }

        return $this->failureResult(500, 'transaction_failed', 'The leave decision could not be completed safely. No changes were committed.');
    }

    private function hasPermissionOnConnection($connection, $employeeCode, $permissionKey)
    {
        $authorization = $this->getAuthorizationState($connection, $employeeCode, $permissionKey);
        if ($authorization === null || intval($authorization['eEmployeeVerification']) !== 1) {
            return false;
        }
        if ($authorization['user_override'] !== null) {
            return intval($authorization['user_override']) === 1;
        }
        return intval($authorization['role_granted']) === 1;
    }

    private function canCancelOthersOnConnection($connection, $employeeCode)
    {
        $authorization = $this->getAuthorizationState($connection, $employeeCode, 'leave.approve');
        if ($authorization === null || intval($authorization['eEmployeeVerification']) !== 1) {
            return false;
        }
        $hasPermission = $authorization['user_override'] !== null
            ? intval($authorization['user_override']) === 1
            : intval($authorization['role_granted']) === 1;
        return $hasPermission || intval($authorization['role_id']) === 1 || intval($authorization['eEmpType']) === 1;
    }

    private function getAuthorizationState($connection, $employeeCode, $permissionKey)
    {
        $statement = $this->executeStatement(
            $connection,
            'SELECT e.`eEmployeeVerification`, e.`role_id`, e.`eEmpType`,
                    (SELECT up.`is_granted`
                     FROM `user_permissions` up
                     INNER JOIN `permissions` up_permission ON up_permission.`permission_id` = up.`permission_id`
                     WHERE up.`employee_code` = e.`eEmployeeCodeNumber`
                       AND up_permission.`permission_key` = ?
                     LIMIT 1) AS `user_override`,
                    EXISTS(
                        SELECT 1
                        FROM `role_permissions` rp
                        INNER JOIN `permissions` role_permission ON role_permission.`permission_id` = rp.`permission_id`
                        WHERE rp.`role_id` = e.`role_id`
                          AND role_permission.`permission_key` = ?
                    ) AS `role_granted`
             FROM `employeeinfo` e
             WHERE e.`eEmployeeCodeNumber` = ?
             LIMIT 1',
            'sss',
            [$permissionKey, $permissionKey, $employeeCode]
        );
        $result = $statement->get_result();
        $row = $result ? $result->fetch_assoc() : null;
        $statement->close();
        return $row ?: null;
    }

    private function lockApplication($connection, $applicationId)
    {
        $statement = $this->executeStatement(
            $connection,
            'SELECT `lId`, `lEmployeeCodeNumberWhoApply`, `lLeaveId`, `lTotalLeaveDays`, `lIsApproved`, `lIsRecomanded`
             FROM `employeeleaveapplicationdetails`
             WHERE `lId` = ?
             LIMIT 1
             FOR UPDATE',
            'i',
            [$applicationId]
        );
        $result = $statement->get_result();
        $row = $result ? $result->fetch_assoc() : null;
        $statement->close();
        return $row ?: null;
    }

    private function lockCreditRow($connection, $employeeCode, $leaveTypeId)
    {
        $credit = $this->findLockedCreditRow($connection, $employeeCode, $leaveTypeId);
        if ($credit !== null) {
            return $credit;
        }

        $allocationStatement = $this->executeStatement(
            $connection,
            'SELECT `allocated_days`
             FROM `employee_leave_allocations`
             WHERE `employee_code` = ? AND `leave_type_id` = ?
             LIMIT 1',
            'si',
            [$employeeCode, $leaveTypeId]
        );
        $allocationResult = $allocationStatement->get_result();
        $allocationRow = $allocationResult ? $allocationResult->fetch_assoc() : null;
        $allocationStatement->close();
        $allocatedDays = $allocationRow ? round(floatval($allocationRow['allocated_days']), 2) : 0.0;

        $insertStatement = $this->executeStatement(
            $connection,
            'INSERT IGNORE INTO `leave_credits`
                (`employee_code`, `leave_type_id`, `total_credited`, `used_days`, `current_balance`)
             VALUES (?, ?, ?, 0.00, ?)',
            'sidd',
            [$employeeCode, $leaveTypeId, $allocatedDays, $allocatedDays]
        );
        $insertStatement->close();

        $credit = $this->findLockedCreditRow($connection, $employeeCode, $leaveTypeId);
        if ($credit === null) {
            throw new RuntimeException('Unable to initialize the leave balance row.');
        }
        return $credit;
    }

    private function findLockedCreditRow($connection, $employeeCode, $leaveTypeId)
    {
        $statement = $this->executeStatement(
            $connection,
            'SELECT `id`, `total_credited`, `used_days`, `current_balance`
             FROM `leave_credits`
             WHERE `employee_code` = ? AND `leave_type_id` = ?
             LIMIT 1
             FOR UPDATE',
            'si',
            [$employeeCode, $leaveTypeId]
        );
        $result = $statement->get_result();
        $row = $result ? $result->fetch_assoc() : null;
        $statement->close();
        return $row ?: null;
    }

    private function getReservedBalance($connection, $employeeCode, $leaveTypeId)
    {
        $statement = $this->executeStatement(
            $connection,
            'SELECT COALESCE(SUM(`lTotalLeaveDays`), 0.00) AS `reserved`
             FROM `employeeleaveapplicationdetails`
             WHERE `lEmployeeCodeNumberWhoApply` = ?
               AND `lLeaveId` = ?
               AND (`lIsApproved` = 0 OR `lIsApproved` IS NULL)
               AND (`lIsRecomanded` IS NULL OR `lIsRecomanded` != -1)',
            'si',
            [$employeeCode, $leaveTypeId]
        );
        $result = $statement->get_result();
        $row = $result ? $result->fetch_assoc() : null;
        $statement->close();
        return round(floatval($row ? $row['reserved'] : 0.0), 2);
    }

    private function getLeaveName($connection, $leaveTypeId)
    {
        $statement = $this->executeStatement(
            $connection,
            'SELECT COALESCE(
                (SELECT `leave_name` FROM `leave_types` WHERE `id` = ? LIMIT 1),
                (SELECT `lType` FROM `leavedetails` WHERE `lId` = ? LIMIT 1),
                \'Leave\'
             ) AS `leave_name`',
            'ii',
            [$leaveTypeId, $leaveTypeId]
        );
        $result = $statement->get_result();
        $row = $result ? $result->fetch_assoc() : null;
        $statement->close();
        return $row && trim((string) $row['leave_name']) !== '' ? (string) $row['leave_name'] : 'Leave';
    }

    private function executeStatement($connection, $sql, $types = '', array $params = [])
    {
        $statement = mysqli_prepare($connection, $sql);
        if (!$statement) {
            throw new RuntimeException('Unable to prepare a leave decision statement.', mysqli_errno($connection));
        }

        if ($types !== '' && !mysqli_stmt_bind_param($statement, $types, ...$params)) {
            $errorCode = mysqli_stmt_errno($statement);
            $statement->close();
            throw new RuntimeException('Unable to bind a leave decision statement.', $errorCode);
        }

        if (!mysqli_stmt_execute($statement)) {
            $errorCode = mysqli_stmt_errno($statement);
            $statement->close();
            throw new RuntimeException('Unable to execute a leave decision statement.', $errorCode);
        }

        return $statement;
    }

    private function invokeTransactionHook($stage, array $context)
    {
        if ($this->transactionHook !== null) {
            call_user_func($this->transactionHook, $stage, $context);
        }
    }

    private function isTransientDatabaseConflict($exception)
    {
        $errorCode = intval($exception->getCode());
        if (in_array($errorCode, [1205, 1213], true)) {
            return true;
        }
        if (method_exists($exception, 'getSqlState')) {
            return (string) $exception->getSqlState() === '40001';
        }
        return false;
    }

    private function rollbackQuietly($connection)
    {
        if ($connection instanceof mysqli) {
            try {
                mysqli_rollback($connection);
            } catch (Throwable $ignored) {
            }
        }
    }

    private function closeConnection($connection)
    {
        if ($connection instanceof mysqli) {
            try {
                mysqli_close($connection);
            } catch (Throwable $ignored) {
            }
        }
    }

    private function getIpAddress()
    {
        return substr((string) ($_SERVER['REMOTE_ADDR'] ?? '127.0.0.1'), 0, 45);
    }

    private function formatDays($days)
    {
        $days = round(floatval($days), 2);
        if (floor($days) == $days) {
            return (string) intval($days);
        }
        return rtrim(rtrim(number_format($days, 2, '.', ''), '0'), '.');
    }

    private function failureResult($httpStatus, $code, $message, $attempts = 0)
    {
        return [
            'success' => false,
            'http_status' => intval($httpStatus),
            'code' => (string) $code,
            'message' => (string) $message,
            'transaction_attempts' => intval($attempts),
        ];
    }
}
