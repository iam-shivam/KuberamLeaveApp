<?php

require_once(__DIR__ . '/ConnectionModel.php');

class LeaveSubmissionException extends RuntimeException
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

class LeaveSubmissionService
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

    public function submit($employeeCode, $submissionKey, array $draft)
    {
        $employeeCode = trim((string) $employeeCode);
        $submissionKey = strtolower(trim((string) $submissionKey));
        $leaveTypeId = intval($draft['leave_type_id'] ?? 0);
        $fromDate = trim((string) ($draft['from_date'] ?? ''));
        $toDate = trim((string) ($draft['to_date'] ?? ''));
        $reason = trim((string) ($draft['reason'] ?? ''));
        $address = trim((string) ($draft['address'] ?? ''));
        $alternativeEmployeeCode = trim((string) ($draft['alternative_employee_code'] ?? ''));
        $documentPath = isset($draft['document_path']) && $draft['document_path'] !== ''
            ? trim((string) $draft['document_path'])
            : null;

        if ($employeeCode === '' || strlen($employeeCode) > 100 || !preg_match('/\A[a-f0-9]{64}\z/', $submissionKey)) {
            return $this->failureResult(400, 'invalid_request', 'A valid employee and submission key are required.');
        }
        if ($leaveTypeId < 1 || !$this->isValidDate($fromDate) || !$this->isValidDate($toDate) || $fromDate > $toDate) {
            return $this->failureResult(400, 'invalid_dates', 'A valid leave type and date range are required.');
        }
        if ($reason === '' || strlen($reason) > 1000 || strlen($address) > 255 || strlen($alternativeEmployeeCode) > 45) {
            return $this->failureResult(400, 'invalid_details', 'The leave application details are invalid.');
        }
        if ($documentPath !== null && strlen($documentPath) > 255) {
            return $this->failureResult(400, 'invalid_attachment', 'The supporting document reference is invalid.');
        }

        $result = $this->runTransaction(function ($connection) use (
            $employeeCode,
            $submissionKey,
            $leaveTypeId,
            $fromDate,
            $toDate,
            $reason,
            $address,
            $alternativeEmployeeCode,
            $documentPath
        ) {
            $employee = $this->lockEmployee($connection, $employeeCode);
            if ($employee === null || intval($employee['eEmployeeVerification']) !== 1) {
                throw new LeaveSubmissionException('The authenticated employee is not eligible to submit leave.', 403, 'ineligible_employee');
            }
            if (in_array(intval($employee['eEmpType']), [1, 2], true) || in_array(intval($employee['role_id']), [1, 2], true)) {
                throw new LeaveSubmissionException('Administrators cannot submit employee leave applications.', 403, 'ineligible_employee');
            }

            $this->invokeTransactionHook('employee_locked', [
                'operation' => 'submit',
                'employee_code' => $employeeCode,
                'leave_type_id' => $leaveTypeId,
            ]);

            $existing = $this->findBySubmissionKey($connection, $employeeCode, $submissionKey);
            if ($existing !== null) {
                return [
                    'success' => true,
                    'http_status' => 302,
                    'code' => 'already_submitted',
                    'message' => 'This leave application was already submitted.',
                    'application_id' => intval($existing['lId']),
                    'employee_code' => $employeeCode,
                    'leave_type_id' => intval($existing['lLeaveId']),
                    'leave_name' => $this->getLeaveName($connection, intval($existing['lLeaveId'])),
                    'days' => round(floatval($existing['lTotalLeaveDays']), 2),
                    'duplicate' => true,
                ];
            }

            $leaveType = $this->getEligibleLeaveType($connection, $employee, $leaveTypeId);
            if ($leaveType === null) {
                throw new LeaveSubmissionException('This leave type is not active and allocated for the employee.', 409, 'leave_type_unavailable');
            }
            if (!empty($leaveType['requires_document']) && $documentPath === null) {
                throw new LeaveSubmissionException('A supporting document is required for this leave type.', 409, 'attachment_required');
            }

            $credit = $this->lockCreditRow($connection, $employeeCode, $leaveTypeId);
            $this->invokeTransactionHook('balance_locked', [
                'operation' => 'submit',
                'employee_code' => $employeeCode,
                'leave_type_id' => $leaveTypeId,
            ]);

            $totalCredited = round(floatval($credit['total_credited']), 2);
            $usedDays = round(floatval($credit['used_days']), 2);
            $currentBalance = round(floatval($credit['current_balance']), 2);
            if (abs(round($totalCredited - $usedDays, 2) - $currentBalance) > 0.009) {
                throw new LeaveSubmissionException('The leave balance is inconsistent and cannot be reserved safely.', 409, 'balance_inconsistent');
            }

            $days = $this->calculateNetLeaveDays($connection, $fromDate, $toDate);
            if ($days <= 0) {
                throw new LeaveSubmissionException('The selected range contains no chargeable working day.', 409, 'zero_chargeable_days');
            }

            $conflict = $this->findOverlap($connection, $employeeCode, $fromDate, $toDate);
            if ($conflict !== null) {
                throw new LeaveSubmissionException('A conflicting leave application already exists for the selected period.', 409, 'overlap_conflict');
            }

            $reservedBefore = $this->getReservedBalance($connection, $employeeCode, $leaveTypeId);
            $availableBefore = round($currentBalance - $reservedBefore, 2);
            if ($availableBefore + 0.009 < $days) {
                throw new LeaveSubmissionException('Insufficient available leave balance.', 409, 'insufficient_balance');
            }
            $availableAfter = round($availableBefore - $days, 2);
            if ($availableAfter < -0.009) {
                throw new LeaveSubmissionException('Insufficient available leave balance.', 409, 'insufficient_balance');
            }

            $applicationStatement = $this->executeStatement(
                $connection,
                'INSERT INTO `employeeleaveapplicationdetails`
                    (`lEmployeeCodeNumberWhoApply`, `lApplyDate`, `lLeaveId`, `lEmployeeImargencyAddress`,
                     `lLeaveFromDate`, `lLeaveToDate`, `lTotalLeaveDays`, `lTotalLeaveDaysRemain`, `lLeaveReason`,
                     `lAlternativeEmployeeCardNumber`, `lIsApproved`, `lIsRecomanded`, `lDocumentPath`, `lSubmissionKey`)
                 VALUES (?, CURDATE(), ?, ?, ?, ?, ?, ?, ?, ?, 0, 0, ?, ?)',
                'sisssddssss',
                [
                    $employeeCode,
                    $leaveTypeId,
                    $address,
                    $fromDate,
                    $toDate,
                    $days,
                    max(0.0, $availableAfter),
                    $reason,
                    $alternativeEmployeeCode,
                    $documentPath,
                    $submissionKey,
                ]
            );
            $applicationStatement->close();
            $applicationId = intval(mysqli_insert_id($connection));
            if ($applicationId < 1) {
                throw new RuntimeException('The leave application identifier was not created.');
            }

            $this->invokeTransactionHook('after_application_insert', [
                'operation' => 'submit',
                'application_id' => $applicationId,
            ]);
            if ($documentPath !== null) {
                $this->invokeTransactionHook('after_attachment_association', [
                    'operation' => 'submit',
                    'application_id' => $applicationId,
                ]);
            }

            $ipAddress = $this->getIpAddress();
            $historyDescription = 'Employee ' . $employeeCode . ' submitted leave application #' . $applicationId
                . ' (' . $this->formatDays($days) . ' days).';
            $historyStatement = $this->executeStatement(
                $connection,
                'INSERT INTO `audit_logs` (`user_code`, `action`, `description`, `ip_address`, `created_at`)
                 VALUES (?, \'LEAVE_SUBMITTED\', ?, ?, NOW())',
                'sss',
                [$employeeCode, $historyDescription, $ipAddress]
            );
            $historyStatement->close();

            $this->invokeTransactionHook('after_history_insert', [
                'operation' => 'submit',
                'application_id' => $applicationId,
            ]);

            $notificationMessage = 'Employee ' . $employeeCode . ' requested ' . $this->formatDays($days)
                . ' days of ' . $leaveType['leave_name'] . ' from ' . $fromDate . ' to ' . $toDate . '.';
            $notificationStatement = $this->executeStatement(
                $connection,
                'INSERT INTO `system_notifications`
                    (`recipient_code`, `event_type`, `leave_application_id`, `title`, `message`, `is_read`, `created_at`)
                 VALUES (\'ADMIN\', \'LEAVE_SUBMITTED\', ?, \'New Leave Request Submitted\', ?, 0, NOW())',
                'is',
                [$applicationId, $notificationMessage]
            );
            $notificationStatement->close();

            $this->invokeTransactionHook('after_notification_insert', [
                'operation' => 'submit',
                'application_id' => $applicationId,
            ]);

            return [
                'success' => true,
                'http_status' => 302,
                'code' => 'submitted',
                'message' => 'Leave application submitted successfully.',
                'application_id' => $applicationId,
                'employee_code' => $employeeCode,
                'leave_type_id' => $leaveTypeId,
                'leave_name' => (string) $leaveType['leave_name'],
                'days' => $days,
                'current_balance' => $currentBalance,
                'reserved_balance_before' => $reservedBefore,
                'reserved_balance_after' => round($reservedBefore + $days, 2),
                'available_balance_before' => max(0.0, $availableBefore),
                'available_balance_after' => max(0.0, $availableAfter),
                'duplicate' => false,
            ];
        });

        if (!empty($result['success']) && empty($result['duplicate']) && $this->afterCommitHook !== null) {
            try {
                call_user_func($this->afterCommitHook, 'submit', $result);
                $result['delivery_warning'] = false;
            } catch (Throwable $exception) {
                error_log('Leave submission post-commit delivery failed: ' . $exception->getMessage());
                $result['delivery_warning'] = true;
            }
        }

        return $result;
    }

    private function runTransaction($callback)
    {
        for ($attempt = 1; $attempt <= $this->maxAttempts; $attempt++) {
            $connection = null;
            $transactionStarted = false;
            try {
                $connectionObject = new Connection();
                $connection = $connectionObject->dbConnection();
                if (!mysqli_query($connection, 'SET TRANSACTION ISOLATION LEVEL READ COMMITTED')) {
                    throw new RuntimeException('Unable to configure the leave submission transaction isolation.', mysqli_errno($connection));
                }
                if (!mysqli_begin_transaction($connection)) {
                    throw new RuntimeException('Unable to start the leave submission transaction.', mysqli_errno($connection));
                }
                $transactionStarted = true;

                $result = call_user_func($callback, $connection);
                $this->invokeTransactionHook('before_commit', [
                    'operation' => 'submit',
                    'application_id' => isset($result['application_id']) ? intval($result['application_id']) : 0,
                ]);

                if (!mysqli_commit($connection)) {
                    throw new RuntimeException('Unable to commit the leave submission transaction.', mysqli_errno($connection));
                }
                $transactionStarted = false;
                $this->closeConnection($connection);
                $result['transaction_attempts'] = $attempt;
                return $result;
            } catch (LeaveSubmissionException $exception) {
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

                error_log('Atomic leave submission failed: ' . $exception->getMessage());
                return $this->failureResult(
                    500,
                    'transaction_failed',
                    'The leave application could not be submitted safely. No changes were committed.',
                    $attempt
                );
            }
        }

        return $this->failureResult(500, 'transaction_failed', 'The leave application could not be submitted safely. No changes were committed.');
    }

    private function lockEmployee($connection, $employeeCode)
    {
        $statement = $this->executeStatement(
            $connection,
            'SELECT `eEmployeeCodeNumber`, `eEmployeeVerification`, `eEmpType`, `role_id`, `eDptId`, `eDesignationId`
             FROM `employeeinfo`
             WHERE `eEmployeeCodeNumber` = ?
             LIMIT 1
             FOR UPDATE',
            's',
            [$employeeCode]
        );
        $result = $statement->get_result();
        $row = $result ? $result->fetch_assoc() : null;
        $statement->close();
        return $row ?: null;
    }

    private function findBySubmissionKey($connection, $employeeCode, $submissionKey)
    {
        $statement = $this->executeStatement(
            $connection,
            'SELECT `lId`, `lLeaveId`, `lTotalLeaveDays`
             FROM `employeeleaveapplicationdetails`
             WHERE `lEmployeeCodeNumberWhoApply` = ? AND `lSubmissionKey` = ?
             LIMIT 1',
            'ss',
            [$employeeCode, $submissionKey]
        );
        $result = $statement->get_result();
        $row = $result ? $result->fetch_assoc() : null;
        $statement->close();
        return $row ?: null;
    }

    private function getEligibleLeaveType($connection, array $employee, $leaveTypeId)
    {
        $statement = $this->executeStatement(
            $connection,
            'SELECT lt.`id`, lt.`leave_name`, lt.`requires_document`
             FROM `leave_types` lt
             WHERE lt.`id` = ?
               AND lt.`is_active` = 1
               AND (
                    lt.`applicable_all` = 1
                    OR EXISTS(SELECT 1 FROM `leave_type_employees` lte WHERE lte.`leave_type_id` = lt.`id` AND lte.`employee_code` = ?)
                    OR EXISTS(SELECT 1 FROM `leave_type_designations` ltd WHERE ltd.`leave_type_id` = lt.`id` AND ltd.`designation_id` = ?)
                    OR EXISTS(SELECT 1 FROM `leave_type_departments` ltp WHERE ltp.`leave_type_id` = lt.`id` AND ltp.`department_id` = ?)
               )
               AND (
                    EXISTS(SELECT 1 FROM `leave_credits` lc WHERE lc.`employee_code` = ? AND lc.`leave_type_id` = lt.`id` AND (lc.`total_credited` > 0 OR lc.`current_balance` > 0))
                    OR EXISTS(SELECT 1 FROM `employee_leave_allocations` ela WHERE ela.`employee_code` = ? AND ela.`leave_type_id` = lt.`id` AND ela.`allocated_days` > 0)
               )
             LIMIT 1',
            'isiiss',
            [
                $leaveTypeId,
                (string) $employee['eEmployeeCodeNumber'],
                intval($employee['eDesignationId']),
                intval($employee['eDptId']),
                (string) $employee['eEmployeeCodeNumber'],
                (string) $employee['eEmployeeCodeNumber'],
            ]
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
             ORDER BY `leave_year` DESC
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

    private function findOverlap($connection, $employeeCode, $fromDate, $toDate)
    {
        $statement = $this->executeStatement(
            $connection,
            'SELECT `lId`, `lLeaveFromDate`, `lLeaveToDate`
             FROM `employeeleaveapplicationdetails`
             WHERE `lEmployeeCodeNumberWhoApply` = ?
               AND (`lIsApproved` = 0 OR `lIsApproved` = 1 OR `lIsApproved` IS NULL)
               AND (`lIsRecomanded` IS NULL OR `lIsRecomanded` != -1)
               AND (? <= `lLeaveToDate` AND ? >= `lLeaveFromDate`)
             LIMIT 1',
            'sss',
            [$employeeCode, $fromDate, $toDate]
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

    private function calculateNetLeaveDays($connection, $fromDate, $toDate)
    {
        $excludeHolidays = $this->getSetting($connection, 'exclude_holidays_from_leave_days', '1') === '1';
        $holidayDates = [];
        if ($excludeHolidays) {
            $holidayStatement = $this->executeStatement($connection, 'SELECT `holiday_date` FROM `company_holidays`');
            $holidayResult = $holidayStatement->get_result();
            if ($holidayResult) {
                while ($row = $holidayResult->fetch_assoc()) {
                    $holidayDates[(string) $row['holiday_date']] = true;
                }
            }
            $holidayStatement->close();
        }

        $saturdayWeeks = $this->getSaturdayHolidayWeeks($connection);
        $current = new DateTimeImmutable($fromDate);
        $end = new DateTimeImmutable($toDate);
        $days = 0;
        while ($current <= $end) {
            if (!$excludeHolidays || !$this->isExcludedHoliday($current, $holidayDates, $saturdayWeeks)) {
                $days++;
            }
            $current = $current->modify('+1 day');
        }
        return $days;
    }

    private function isExcludedHoliday(DateTimeImmutable $date, array $holidayDates, array $saturdayWeeks)
    {
        $dayOfWeek = intval($date->format('w'));
        if ($dayOfWeek === 0) {
            return true;
        }
        if (isset($holidayDates[$date->format('Y-m-d')])) {
            return true;
        }
        if ($dayOfWeek === 6) {
            $saturdayNumber = intval(ceil(intval($date->format('j')) / 7));
            return in_array($saturdayNumber, $saturdayWeeks, true);
        }
        return false;
    }

    private function getSaturdayHolidayWeeks($connection)
    {
        $raw = $this->getSetting($connection, 'saturday_holiday_weeks', '');
        if ($raw === '') {
            return [2, 4];
        }
        $weeks = [];
        foreach (explode(',', $raw) as $token) {
            $week = intval(trim($token));
            if ($week >= 1 && $week <= 5) {
                $weeks[$week] = $week;
            }
        }
        if (empty($weeks)) {
            return [2, 4];
        }
        sort($weeks);
        return array_values($weeks);
    }

    private function getSetting($connection, $key, $default)
    {
        $statement = $this->executeStatement(
            $connection,
            'SELECT `setting_value` FROM `system_settings` WHERE `setting_key` = ? LIMIT 1',
            's',
            [$key]
        );
        $result = $statement->get_result();
        $row = $result ? $result->fetch_assoc() : null;
        $statement->close();
        return $row ? (string) $row['setting_value'] : (string) $default;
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

    private function isValidDate($value)
    {
        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
        return $date && $date->format('Y-m-d') === $value;
    }

    private function executeStatement($connection, $sql, $types = '', array $params = [])
    {
        $statement = mysqli_prepare($connection, $sql);
        if (!$statement) {
            throw new RuntimeException('Unable to prepare a leave submission statement.', mysqli_errno($connection));
        }
        if ($types !== '' && !mysqli_stmt_bind_param($statement, $types, ...$params)) {
            $errorCode = mysqli_stmt_errno($statement);
            $statement->close();
            throw new RuntimeException('Unable to bind a leave submission statement.', $errorCode);
        }
        if (!mysqli_stmt_execute($statement)) {
            $errorCode = mysqli_stmt_errno($statement);
            $statement->close();
            throw new RuntimeException('Unable to execute a leave submission statement.', $errorCode);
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
            mysqli_close($connection);
        }
    }

    private function getIpAddress()
    {
        return substr((string) ($_SERVER['REMOTE_ADDR'] ?? 'CLI'), 0, 45);
    }

    private function formatDays($days)
    {
        return rtrim(rtrim(number_format(floatval($days), 2, '.', ''), '0'), '.');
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
