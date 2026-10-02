<?php
/**
 * Kuberam Infotech - Employee Onboarding & Sensitive Data Model
 */

require_once(__DIR__ . "/DbOperationModel.php");

class OnboardingModel extends DbOperation
{
    /**
     * Get bank details for an employee
     */
    public function getBankDetails($employeeCode)
    {
        $sql = "SELECT * FROM `employee_bank_details` WHERE `employee_code` = ? LIMIT 1";
        $res = $this->executePrepared($sql, "s", [$employeeCode]);
        if ($res && ($row = mysqli_fetch_assoc($res))) {
            return $row;
        }
        return null;
    }

    /**
     * Save or update bank details
     */
    public function saveBankDetails($employeeCode, $accountHolder, $bankName, $accountNumber, $ifscCode)
    {
        $sql = "INSERT INTO `employee_bank_details` (`employee_code`, `account_holder_name`, `bank_name`, `account_number`, `ifsc_code`, `created_at`) 
                VALUES (?, ?, ?, ?, ?, NOW()) 
                ON DUPLICATE KEY UPDATE 
                `account_holder_name` = VALUES(`account_holder_name`),
                `bank_name` = VALUES(`bank_name`),
                `account_number` = VALUES(`account_number`),
                `ifsc_code` = VALUES(`ifsc_code`),
                `updated_at` = NOW()";
        return $this->executePrepared($sql, "sssss", [$employeeCode, $accountHolder, $bankName, $accountNumber, $ifscCode]);
    }

    /**
     * Save employee uploaded document record
     */
    public function saveDocument($employeeCode, $docType, $filePath, $fileName, $fileSize, $mimeType)
    {
        $sql = "INSERT INTO `employee_documents` (`employee_code`, `document_type`, `file_path`, `file_name`, `file_size`, `mime_type`, `status`, `uploaded_at`) 
                VALUES (?, ?, ?, ?, ?, ?, 'PENDING', NOW())";
        return $this->executePrepared($sql, "ssssis", [$employeeCode, $docType, $filePath, $fileName, $fileSize, $mimeType]);
    }

    /**
     * Get documents for an employee
     */
    public function getEmployeeDocuments($employeeCode, $docType = null)
    {
        if ($docType) {
            $sql = "SELECT * FROM `employee_documents` WHERE `employee_code` = ? AND `document_type` = ? ORDER BY `id` DESC";
            return $this->executePrepared($sql, "ss", [$employeeCode, $docType]);
        }
        $sql = "SELECT * FROM `employee_documents` WHERE `employee_code` = ? ORDER BY `id` DESC";
        return $this->executePrepared($sql, "s", [$employeeCode]);
    }

    /**
     * Get all documents for Admin management
     */
    public function getAllDocumentsForAdmin($statusFilter = null)
    {
        if ($statusFilter) {
            $sql = "SELECT d.*, e.eFirstName, e.eLastName, e.eEmailAddress, dept.dptName 
                    FROM `employee_documents` d 
                    JOIN `employeeinfo` e ON d.employee_code = e.eEmployeeCodeNumber 
                    LEFT JOIN `employeedepartment` dept ON e.eDptId = dept.dptId 
                    WHERE d.status = ? 
                    ORDER BY d.uploaded_at DESC";
            return $this->executePrepared($sql, "s", [$statusFilter]);
        }
        $sql = "SELECT d.*, e.eFirstName, e.eLastName, e.eEmailAddress, dept.dptName 
                FROM `employee_documents` d 
                JOIN `employeeinfo` e ON d.employee_code = e.eEmployeeCodeNumber 
                LEFT JOIN `employeedepartment` dept ON e.eDptId = dept.dptId 
                ORDER BY d.uploaded_at DESC";
        return $this->executePrepared($sql, "", []);
    }

    /**
     * Update document verification status
     */
    public function updateDocumentStatus($documentId, $status, $verifierCode, $rejectionReason = null)
    {
        $documentId = intval($documentId);
        $sql = "UPDATE `employee_documents` 
                SET `status` = ?, `verified_by` = ?, `verified_at` = NOW(), `rejection_reason` = ? 
                WHERE `id` = ?";
        return $this->executePrepared($sql, "sssi", [$status, $verifierCode, $rejectionReason, $documentId]);
    }

    /**
     * Update employee onboarding status
     */
    public function updateOnboardingStatus($employeeCode, $status)
    {
        $sql = "UPDATE `employeeinfo` SET `onboarding_status` = ? WHERE `eEmployeeCodeNumber` = ?";
        return $this->executePrepared($sql, "ss", [$status, $employeeCode]);
    }

    /**
     * Submit profile/documents for verification
     */
    public function submitForVerification($employeeCode)
    {
        $sql = "UPDATE `employeeinfo` SET `onboarding_status` = 'PENDING_VERIFICATION', `onboarding_rejection_reason` = NULL WHERE `eEmployeeCodeNumber` = ?";
        return $this->executePrepared($sql, "s", [$employeeCode]);
    }

    /**
     * Approve employee onboarding profile & documents
     */
    public function approveOnboarding($employeeCode, $verifierCode)
    {
        $sql = "UPDATE `employeeinfo` SET `onboarding_status` = 'APPROVED', `onboarding_rejection_reason` = NULL, `onboarding_verified_by` = ?, `onboarding_verified_at` = NOW() WHERE `eEmployeeCodeNumber` = ?";
        $res = $this->executePrepared($sql, "ss", [$verifierCode, $employeeCode]);

        // Mark associated pending documents as VERIFIED
        $docSql = "UPDATE `employee_documents` SET `status` = 'VERIFIED', `verified_by` = ?, `verified_at` = NOW() WHERE `employee_code` = ? AND `status` = 'PENDING'";
        $this->executePrepared($docSql, "ss", [$verifierCode, $employeeCode]);

        return $res;
    }

    /**
     * Reject employee onboarding submission with reason
     */
    public function rejectOnboarding($employeeCode, $verifierCode, $rejectionReason)
    {
        $sql = "UPDATE `employeeinfo` SET `onboarding_status` = 'REJECTED', `onboarding_rejection_reason` = ?, `onboarding_verified_by` = ?, `onboarding_verified_at` = NOW() WHERE `eEmployeeCodeNumber` = ?";
        $res = $this->executePrepared($sql, "sss", [$rejectionReason, $verifierCode, $employeeCode]);

        // Mark associated pending documents as REJECTED
        $docSql = "UPDATE `employee_documents` SET `status` = 'REJECTED', `verified_by` = ?, `verified_at` = NOW(), `rejection_reason` = ? WHERE `employee_code` = ? AND `status` = 'PENDING'";
        $this->executePrepared($docSql, "sss", [$verifierCode, $rejectionReason, $employeeCode]);

        return $res;
    }

    /**
     * Get list of employees for Admin Verification Queue
     */
    public function getPendingVerifications($statusFilter = null)
    {
        if ($statusFilter) {
            $sql = "SELECT e.*, dpt.dptName, desi.desiDesignationName
                    FROM `employeeinfo` e
                    LEFT JOIN `employeedepartment` dpt ON e.eDptId = dpt.dptId
                    LEFT JOIN `employeedesignation` desi ON e.eDesignationId = desi.desiId
                    WHERE e.onboarding_status = ?
                    ORDER BY e.eId DESC";
            return $this->executePrepared($sql, "s", [$statusFilter]);
        }
        $sql = "SELECT e.*, dpt.dptName, desi.desiDesignationName
                FROM `employeeinfo` e
                LEFT JOIN `employeedepartment` dpt ON e.eDptId = dpt.dptId
                LEFT JOIN `employeedesignation` desi ON e.eDesignationId = desi.desiId
                WHERE e.onboarding_status IN ('PENDING_VERIFICATION', 'REJECTED', 'APPROVED', 'INCOMPLETE')
                ORDER BY CASE e.onboarding_status
                    WHEN 'PENDING_VERIFICATION' THEN 1
                    WHEN 'REJECTED' THEN 2
                    WHEN 'INCOMPLETE' THEN 3
                    WHEN 'APPROVED' THEN 4
                    ELSE 5 END, e.eId DESC";
        return $this->executePrepared($sql, "", []);
    }

    /**
     * Get complete details for single employee verification review
     */
    public function getOnboardingDetails($employeeCode)
    {
        $sql = "SELECT e.*, dpt.dptName, desi.desiDesignationName
                FROM `employeeinfo` e
                LEFT JOIN `employeedepartment` dpt ON e.eDptId = dpt.dptId
                LEFT JOIN `employeedesignation` desi ON e.eDesignationId = desi.desiId
                WHERE e.eEmployeeCodeNumber = ? LIMIT 1";
        $res = $this->executePrepared($sql, "s", [$employeeCode]);
        $empData = ($res && ($row = mysqli_fetch_assoc($res))) ? $row : null;

        if (!$empData) {
            return null;
        }

        $bankData = $this->getBankDetails($employeeCode);
        $docsRes = $this->getEmployeeDocuments($employeeCode);
        $docs = [];
        if ($docsRes) {
            while ($doc = mysqli_fetch_assoc($docsRes)) {
                $docs[] = $doc;
            }
        }

        return [
            'employee' => $empData,
            'bank' => $bankData,
            'documents' => $docs
        ];
    }

    /**
     * Mask bank account number helper (e.g. XXXX XXXX 4521)
     */
    public static function maskAccountNumber($accountNumber)
    {
        $clean = preg_replace('/\s+/', '', $accountNumber);
        $len = strlen($clean);
        if ($len <= 4) {
            return $clean;
        }
        $last4 = substr($clean, -4);
        return 'XXXX XXXX ' . $last4;
    }
}
