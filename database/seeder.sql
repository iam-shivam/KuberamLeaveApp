-- ==========================================================================
-- Kuberam Infotech Leave Management System - Production Database Seeder
-- Resets existing sample user data and seeds Vinay Patel (Admin User)
-- ==========================================================================

SET FOREIGN_KEY_CHECKS = 0;

-- Clear previous user application details & sample users
TRUNCATE TABLE `employeeleaveapplicationdetails`;
TRUNCATE TABLE `employeeinfo`;

-- Reset Department & Designation Tables if empty
INSERT IGNORE INTO `employeedepartment` (`dptId`, `dptName`, `dptEmployeeCodeNumberWhoAddDept`) VALUES
(1, 'Development', 'BOE0001'),
(2, 'Information Technology', 'BOE0001'),
(3, 'Human Resources', 'BOE0001'),
(4, 'Executive Board', 'BOE0001');

INSERT IGNORE INTO `employeedesignation` (`desiId`, `desiDptId`, `desiDesignationName`, `desiEmployeeCodeNumberWhoAddDesi`) VALUES
(1, 1, 'Senior Developer', 'BOE0001'),
(2, 1, 'Software Engineer', 'BOE0001'),
(3, 2, 'System Administrator', 'BOE0001'),
(4, 3, 'HR Manager', 'BOE0001');

INSERT IGNORE INTO `employeeblood` (`bId`, `bName`) VALUES
(1, 'AB+'), (2, 'AB-'), (3, 'A+'), (4, 'A-'),
(5, 'B+'), (6, 'B-'), (7, 'O+'), (8, 'O-');

-- Insert Main Admin Users (Vinay Patel & Jay Mehta)
INSERT INTO `employeeinfo` (
  `eId`,
  `eEmployeeCodeNumber`,
  `eFirstName`,
  `eLastName`,
  `eDateOfBirth`,
  `eBloodGroup`,
  `eGender`,
  `ePhoneNumberPersonal`,
  `ePhoneNumberOffice`,
  `eParmanentAddress`,
  `ePresentAddress`,
  `eDptId`,
  `eDesignationId`,
  `eEmailAddress`,
  `ePassword`,
  `eEmployeeCodeNumberWhoAddEmployee`,
  `eEmployeeVerification`,
  `eWhoVerifytheEmployee`,
  `eLastLogin`,
  `eEmpType`
) VALUES 
(
  1,
  'BOE0001',
  'Vinay',
  'Patel',
  '1995-01-01',
  1,
  'Male',
  '7359414155',
  '7359414155',
  'Kuberam Infotech Headquarters',
  'Kuberam Infotech Headquarters',
  1,
  1,
  'vinaypatel.vp4141@gmail.com',
  '7359414155V&vinay',
  'BOE0001',
  1,
  'BOE0001',
  NOW(),
  1
),
(
  2,
  'BOE0002',
  'Jay',
  'Mehta',
  '1996-02-02',
  1,
  'Male',
  '8155943833',
  '8155943833',
  'Kuberam Infotech Headquarters',
  'Kuberam Infotech Headquarters',
  1,
  1,
  'jmehta721@gmail.com',
  '81559 43833J&jay',
  'BOE0001',
  1,
  'BOE0001',
  NOW(),
  1
);

SET FOREIGN_KEY_CHECKS = 1;
