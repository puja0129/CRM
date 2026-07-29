<?php
/**
 * db_check.php
 * Silently ensures all HR module tables exist to prevent SQL errors.
 */

try {
    // 1. employee_emails
    $pdo->exec("CREATE TABLE IF NOT EXISTS `employee_emails` (
      `id` int NOT NULL AUTO_INCREMENT,
      `user_id` int DEFAULT NULL,
      `name` varchar(100) NOT NULL,
      `email` varchar(100) NOT NULL,
      `department` varchar(50) DEFAULT NULL,
      `phone` varchar(20) DEFAULT NULL,
      `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
      PRIMARY KEY (`id`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

    // 2. hr_candidates
    $pdo->exec("CREATE TABLE IF NOT EXISTS `hr_candidates` (
      `id` int NOT NULL AUTO_INCREMENT,
      `full_name` varchar(100) NOT NULL,
      `email` varchar(100) NOT NULL,
      `designation` varchar(100) DEFAULT NULL,
      `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
      PRIMARY KEY (`id`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

    // 3. email_logs
    $pdo->exec("CREATE TABLE IF NOT EXISTS `email_logs` (
      `id` int NOT NULL AUTO_INCREMENT,
      `sent_by` int NOT NULL,
      `to_name` varchar(100) NOT NULL,
      `to_email` varchar(100) NOT NULL,
      `subject` varchar(255) NOT NULL,
      `body` text NOT NULL,
      `status` enum('Sent','Failed') DEFAULT 'Failed',
      `sent_at` datetime DEFAULT CURRENT_TIMESTAMP,
      PRIMARY KEY (`id`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

    // 4. email_templates
    $pdo->exec("CREATE TABLE IF NOT EXISTS `email_templates` (
      `id` int NOT NULL AUTO_INCREMENT,
      `designation` varchar(100) NOT NULL,
      `email_type` varchar(50) NOT NULL,
      `subject_line` varchar(255) NOT NULL,
      `template_body` text NOT NULL,
      `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
      PRIMARY KEY (`id`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

    // 5. attendance
    $pdo->exec("CREATE TABLE IF NOT EXISTS `attendance` (
      `id` int NOT NULL AUTO_INCREMENT,
      `user_id` int NOT NULL,
      `date` date NOT NULL,
      `check_in` time DEFAULT NULL,
      `check_out` time DEFAULT NULL,
      `status` varchar(20) DEFAULT 'Present',
      PRIMARY KEY (`id`),
      UNIQUE KEY `uk_user_date` (`user_id`, `date`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

    // 6. leaves
    $pdo->exec("CREATE TABLE IF NOT EXISTS `leaves` (
      `id` int NOT NULL AUTO_INCREMENT,
      `user_id` int NOT NULL,
      `leave_type` varchar(50) NOT NULL,
      `start_date` date NOT NULL,
      `end_date` date NOT NULL,
      `reason` text,
      `status` enum('Pending','Approved','Rejected') DEFAULT 'Pending',
      `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
      PRIMARY KEY (`id`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

    // 7. payroll
    $pdo->exec("CREATE TABLE IF NOT EXISTS `payroll` (
      `id` int NOT NULL AUTO_INCREMENT,
      `user_id` int NOT NULL,
      `month` int NOT NULL,
      `year` int NOT NULL,
      `basic_salary` decimal(10,2) NOT NULL,
      `allowances` decimal(10,2) DEFAULT '0.00',
      `deductions` decimal(10,2) DEFAULT '0.00',
      `net_salary` decimal(10,2) NOT NULL,
      `status` enum('Unpaid','Paid') DEFAULT 'Unpaid',
      `paid_at` datetime DEFAULT NULL,
      PRIMARY KEY (`id`),
      UNIQUE KEY `uk_user_month_year` (`user_id`, `month`, `year`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

} catch (PDOException $e) {
    // Silently fail or log error if needed
    // error_log("HR DB Check Failed: " . $e->getMessage());
}
