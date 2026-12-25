-- ===========================================================
-- Database Schema & Master Data: Daily Report Supervisor RWWD
-- Compatible with MySQL 8 / MariaDB 10+
-- ===========================================================
CREATE DATABASE IF NOT EXISTS `dailyreport_rwwd` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `dailyreport_rwwd`;

CREATE TABLE IF NOT EXISTS `master_equipments` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `no_equipment` VARCHAR(50) NOT NULL,
  `equipment_name` VARCHAR(255) NOT NULL,
  `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `master_equipments_no_equipment_unique` (`no_equipment`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `master_personnels` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `badge_no` VARCHAR(50) NULL,
  `full_name` VARCHAR(150) NOT NULL,
  `role` ENUM('supervisor','foreman','operator') NOT NULL,
  `job_title` VARCHAR(150) NULL,
  `default_equipment` VARCHAR(50) NULL,
  `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `master_personnels_full_name_role_unique` (`full_name`, `role`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `raw_report_logs` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `source` ENUM('ai_paste','whatsapp_bot') NOT NULL DEFAULT 'ai_paste',
  `sender_info` VARCHAR(150) NULL,
  `raw_text` LONGTEXT NOT NULL,
  `parsed_rows_count` INT UNSIGNED NOT NULL DEFAULT 0,
  `status` ENUM('success','failed') NOT NULL DEFAULT 'success',
  `error_message` TEXT NULL,
  `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `daily_reports` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `raw_log_id` BIGINT UNSIGNED NULL,
  `report_date` DATE NOT NULL,
  `supervisor` VARCHAR(150) NOT NULL,
  `foreman` VARCHAR(150) NULL,
  `sap_no` TEXT NULL,
  `lokasi_kerja` TEXT NULL,
  `job_description` TEXT NULL,
  `operator` VARCHAR(150) NULL,
  `equipment` VARCHAR(255) NULL,
  `no_equipment` VARCHAR(50) NULL,
  `progress_productivity` VARCHAR(50) NULL,
  `working_gps` VARCHAR(30) NULL,
  `working` VARCHAR(30) NULL DEFAULT '-',
  `work_ccms` VARCHAR(30) NULL,
  `stand_by` VARCHAR(30) NULL DEFAULT '-',
  `non_billable` VARCHAR(30) NULL DEFAULT '-',
  `keterangan` TEXT NULL,
  `status` ENUM('draft','approved') NOT NULL DEFAULT 'approved',
  `source` ENUM('manual','ai_paste','whatsapp_bot') NOT NULL DEFAULT 'manual',
  `needs_review` TINYINT(1) NOT NULL DEFAULT 0,
  `review_note` TEXT NULL,
  `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `daily_reports_report_date_index` (`report_date`),
  KEY `daily_reports_supervisor_index` (`supervisor`),
  KEY `daily_reports_status_index` (`status`),
  CONSTRAINT `daily_reports_raw_log_id_foreign` FOREIGN KEY (`raw_log_id`) REFERENCES `raw_report_logs` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- INSERT 96 MASTER EQUIPMENTS
INSERT IGNORE INTO `master_equipments` (`no_equipment`, `equipment_name`) VALUES ('RDP-349003', 'CABLE LOCATOR');
INSERT IGNORE INTO `master_equipments` (`no_equipment`, `equipment_name`) VALUES ('RDP-349004', 'CABLE LOCATOR');
INSERT IGNORE INTO `master_equipments` (`no_equipment`, `equipment_name`) VALUES ('RDP-449001', 'Lifting Truck (6x4) complete with Crane');
INSERT IGNORE INTO `master_equipments` (`no_equipment`, `equipment_name`) VALUES ('RDP-449002', 'Lifting Truck (6x4) complete with Crane');
INSERT IGNORE INTO `master_equipments` (`no_equipment`, `equipment_name`) VALUES ('RDP-549001', 'Dumptruck (6x4)');
INSERT IGNORE INTO `master_equipments` (`no_equipment`, `equipment_name`) VALUES ('RDP-549002', 'Dumptruck (6x4)');
INSERT IGNORE INTO `master_equipments` (`no_equipment`, `equipment_name`) VALUES ('RDP-549003', 'Dumptruck (6x4)');
INSERT IGNORE INTO `master_equipments` (`no_equipment`, `equipment_name`) VALUES ('RDP-549004', 'Dumptruck (6x4)');
INSERT IGNORE INTO `master_equipments` (`no_equipment`, `equipment_name`) VALUES ('RDP-549005', 'Dumptruck (6x4)');
INSERT IGNORE INTO `master_equipments` (`no_equipment`, `equipment_name`) VALUES ('RDP-549006', 'Dumptruck (6x4)');
INSERT IGNORE INTO `master_equipments` (`no_equipment`, `equipment_name`) VALUES ('RDP-549007', 'Dumptruck (6x4)');
INSERT IGNORE INTO `master_equipments` (`no_equipment`, `equipment_name`) VALUES ('RDP-549008', 'Dumptruck (6x4)');
INSERT IGNORE INTO `master_equipments` (`no_equipment`, `equipment_name`) VALUES ('RDP-549009', 'Dumptruck (6x4)');
INSERT IGNORE INTO `master_equipments` (`no_equipment`, `equipment_name`) VALUES ('RDP-549010', 'Dumptruck (6x4)');
INSERT IGNORE INTO `master_equipments` (`no_equipment`, `equipment_name`) VALUES ('RDP-549011', 'Dumptruck (6x4)');
INSERT IGNORE INTO `master_equipments` (`no_equipment`, `equipment_name`) VALUES ('RDP-549012', 'Dumptruck (6x4)');
INSERT IGNORE INTO `master_equipments` (`no_equipment`, `equipment_name`) VALUES ('RDP-549013', 'Dumptruck (6x4)');
INSERT IGNORE INTO `master_equipments` (`no_equipment`, `equipment_name`) VALUES ('RDP-549014', 'Dumptruck (6x4)');
INSERT IGNORE INTO `master_equipments` (`no_equipment`, `equipment_name`) VALUES ('RDP-649002', 'Prime Mover 6X4 & Trailer Flatbed/Lowboy (3 axles) with ramp, Ramp door equiped with Hydraulic');
INSERT IGNORE INTO `master_equipments` (`no_equipment`, `equipment_name`) VALUES ('RDP-649003', 'Prime Mover 6X4 & Trailer Flatbed/Lowboy (4 axles) with ramp, Ramp door equiped with Hydraulic');
INSERT IGNORE INTO `master_equipments` (`no_equipment`, `equipment_name`) VALUES ('RDP-649004', 'Prime Mover 6X4 & Trailer Flatbed/Lowboy (4 axles) with ramp, Ramp door equiped with Hydraulic');
INSERT IGNORE INTO `master_equipments` (`no_equipment`, `equipment_name`) VALUES ('RDP-649010', 'Prime Mover 6X4 & Trailer Flatbed/Lowboy (3 axles) with ramp, Ramp door equiped with Hydraulic');
INSERT IGNORE INTO `master_equipments` (`no_equipment`, `equipment_name`) VALUES ('RDP-649011', 'Prime Mover 6X4 & Trailer Flatbed/Lowboy (3 axles) with ramp, Ramp door equiped with Hydraulic');
INSERT IGNORE INTO `master_equipments` (`no_equipment`, `equipment_name`) VALUES ('RDP-749001', 'Track Excavator');
INSERT IGNORE INTO `master_equipments` (`no_equipment`, `equipment_name`) VALUES ('RDP-749002', 'Track Excavator');
INSERT IGNORE INTO `master_equipments` (`no_equipment`, `equipment_name`) VALUES ('RDP-749003', 'Track Excavator');
INSERT IGNORE INTO `master_equipments` (`no_equipment`, `equipment_name`) VALUES ('RDP-749004', 'Track Excavator');
INSERT IGNORE INTO `master_equipments` (`no_equipment`, `equipment_name`) VALUES ('RDP-749005', 'Track Excavator');
INSERT IGNORE INTO `master_equipments` (`no_equipment`, `equipment_name`) VALUES ('RDP-749006', 'Track Excavator');
INSERT IGNORE INTO `master_equipments` (`no_equipment`, `equipment_name`) VALUES ('RDP-749008', 'Track Excavator');
INSERT IGNORE INTO `master_equipments` (`no_equipment`, `equipment_name`) VALUES ('RDP-749009', 'Track Excavator');
INSERT IGNORE INTO `master_equipments` (`no_equipment`, `equipment_name`) VALUES ('RDP-749010', 'Track Excavator');
INSERT IGNORE INTO `master_equipments` (`no_equipment`, `equipment_name`) VALUES ('RDP-749011', 'Track-LR Excavator');
INSERT IGNORE INTO `master_equipments` (`no_equipment`, `equipment_name`) VALUES ('RDP-749012', 'Track-LR Excavator');
INSERT IGNORE INTO `master_equipments` (`no_equipment`, `equipment_name`) VALUES ('RDP-749013', 'Track-LR Excavator');
INSERT IGNORE INTO `master_equipments` (`no_equipment`, `equipment_name`) VALUES ('RDP-749014', 'Track-LR Excavator');
INSERT IGNORE INTO `master_equipments` (`no_equipment`, `equipment_name`) VALUES ('RDP-749015', 'Track-LR Excavator');
INSERT IGNORE INTO `master_equipments` (`no_equipment`, `equipment_name`) VALUES ('RDP-749016', 'Track-LR Excavator');
INSERT IGNORE INTO `master_equipments` (`no_equipment`, `equipment_name`) VALUES ('RDP-749017', 'Track-LR Excavator');
INSERT IGNORE INTO `master_equipments` (`no_equipment`, `equipment_name`) VALUES ('RDP-749018', 'Track-LR Excavator');
INSERT IGNORE INTO `master_equipments` (`no_equipment`, `equipment_name`) VALUES ('RDP-749019', 'Amphibious Excavator');
INSERT IGNORE INTO `master_equipments` (`no_equipment`, `equipment_name`) VALUES ('RDP-749020', 'Small Amphibious Excavator');
INSERT IGNORE INTO `master_equipments` (`no_equipment`, `equipment_name`) VALUES ('RDP-749021', 'Wheel Backhoe Loader');
INSERT IGNORE INTO `master_equipments` (`no_equipment`, `equipment_name`) VALUES ('RDP-749022', 'Wheel Backhoe Loader');
INSERT IGNORE INTO `master_equipments` (`no_equipment`, `equipment_name`) VALUES ('RDP-749023', 'Wheel Backhoe Loader');
INSERT IGNORE INTO `master_equipments` (`no_equipment`, `equipment_name`) VALUES ('RDP-749024', 'Wheel Backhoe Loader');
INSERT IGNORE INTO `master_equipments` (`no_equipment`, `equipment_name`) VALUES ('RDP-749025', 'Wheel Backhoe Loader');
INSERT IGNORE INTO `master_equipments` (`no_equipment`, `equipment_name`) VALUES ('RDP-749026', 'Wheel Backhoe Loader');
INSERT IGNORE INTO `master_equipments` (`no_equipment`, `equipment_name`) VALUES ('RDP-749027', 'Whell Loader');
INSERT IGNORE INTO `master_equipments` (`no_equipment`, `equipment_name`) VALUES ('RDP-749028', 'Bulldozer');
INSERT IGNORE INTO `master_equipments` (`no_equipment`, `equipment_name`) VALUES ('RDP-749029', 'Bulldozer');
INSERT IGNORE INTO `master_equipments` (`no_equipment`, `equipment_name`) VALUES ('RDP-749030', 'Bulldozer');
INSERT IGNORE INTO `master_equipments` (`no_equipment`, `equipment_name`) VALUES ('RDP-749031', 'Bulldozer');
INSERT IGNORE INTO `master_equipments` (`no_equipment`, `equipment_name`) VALUES ('RDP-749032', 'Bulldozer');
INSERT IGNORE INTO `master_equipments` (`no_equipment`, `equipment_name`) VALUES ('RDP-749033', 'Bulldozer');
INSERT IGNORE INTO `master_equipments` (`no_equipment`, `equipment_name`) VALUES ('RDP-749034', 'Compactor - Pad/Sheep Foot');
INSERT IGNORE INTO `master_equipments` (`no_equipment`, `equipment_name`) VALUES ('RDP-749035', 'Compactor - Pad/Sheep Foot');
INSERT IGNORE INTO `master_equipments` (`no_equipment`, `equipment_name`) VALUES ('RDP-749036', 'Compactor - Pad/Sheep Foot');
INSERT IGNORE INTO `master_equipments` (`no_equipment`, `equipment_name`) VALUES ('RDP-749037', 'Smooth Drum/Tire Compactor');
INSERT IGNORE INTO `master_equipments` (`no_equipment`, `equipment_name`) VALUES ('RDP-749038', 'Smooth Drum/Tire Compactor');
INSERT IGNORE INTO `master_equipments` (`no_equipment`, `equipment_name`) VALUES ('RDP-749039', 'Smooth Drum/Tire Compactor');
INSERT IGNORE INTO `master_equipments` (`no_equipment`, `equipment_name`) VALUES ('RDP-749040', 'Smooth Drum/Tire Compactor');
INSERT IGNORE INTO `master_equipments` (`no_equipment`, `equipment_name`) VALUES ('RDP-749041', 'Smooth Drum/Tire Compactor');
INSERT IGNORE INTO `master_equipments` (`no_equipment`, `equipment_name`) VALUES ('RDP-749042', 'Smooth Drum/Tire Compactor');
INSERT IGNORE INTO `master_equipments` (`no_equipment`, `equipment_name`) VALUES ('RDP-749043', 'Motor Grader');
INSERT IGNORE INTO `master_equipments` (`no_equipment`, `equipment_name`) VALUES ('RDP-749044', 'Motor Grader');
INSERT IGNORE INTO `master_equipments` (`no_equipment`, `equipment_name`) VALUES ('RDP-749045', 'Motor Grader');
INSERT IGNORE INTO `master_equipments` (`no_equipment`, `equipment_name`) VALUES ('RDP-749046', 'Motor Grader');
INSERT IGNORE INTO `master_equipments` (`no_equipment`, `equipment_name`) VALUES ('RDP-749047', 'Motor Grader');
INSERT IGNORE INTO `master_equipments` (`no_equipment`, `equipment_name`) VALUES ('RDP-749048', 'Motor Grader');
INSERT IGNORE INTO `master_equipments` (`no_equipment`, `equipment_name`) VALUES ('RDP-749049', 'Track-LR Excavator');
INSERT IGNORE INTO `master_equipments` (`no_equipment`, `equipment_name`) VALUES ('RDP-749050', 'Track Excavator');
INSERT IGNORE INTO `master_equipments` (`no_equipment`, `equipment_name`) VALUES ('RDP-749051', 'Track Excavator');
INSERT IGNORE INTO `master_equipments` (`no_equipment`, `equipment_name`) VALUES ('RDP-749052', 'Track Excavator');
INSERT IGNORE INTO `master_equipments` (`no_equipment`, `equipment_name`) VALUES ('RDP-749053', 'Track Excavator');
INSERT IGNORE INTO `master_equipments` (`no_equipment`, `equipment_name`) VALUES ('RDP-749054', 'Track Excavator');
INSERT IGNORE INTO `master_equipments` (`no_equipment`, `equipment_name`) VALUES ('RDP-749055', 'Track Excavator');
INSERT IGNORE INTO `master_equipments` (`no_equipment`, `equipment_name`) VALUES ('RDP-749056', 'Track Excavator');
INSERT IGNORE INTO `master_equipments` (`no_equipment`, `equipment_name`) VALUES ('RDP-749057', 'Track Excavator');
INSERT IGNORE INTO `master_equipments` (`no_equipment`, `equipment_name`) VALUES ('RDP-749058', 'Track Excavator');
INSERT IGNORE INTO `master_equipments` (`no_equipment`, `equipment_name`) VALUES ('RDP-749059', 'Track Excavator');
INSERT IGNORE INTO `master_equipments` (`no_equipment`, `equipment_name`) VALUES ('RDP-749060', 'Track Excavator');
INSERT IGNORE INTO `master_equipments` (`no_equipment`, `equipment_name`) VALUES ('RDP-749061', 'Smooth Drum/Tire Compactor');
INSERT IGNORE INTO `master_equipments` (`no_equipment`, `equipment_name`) VALUES ('RDP-749062', 'Smooth Drum/Tire Compactor');
INSERT IGNORE INTO `master_equipments` (`no_equipment`, `equipment_name`) VALUES ('RDP-749063', 'Smooth Drum/Tire Compactor');
INSERT IGNORE INTO `master_equipments` (`no_equipment`, `equipment_name`) VALUES ('RDP-749064', 'Smooth Drum/Tire Compactor');
INSERT IGNORE INTO `master_equipments` (`no_equipment`, `equipment_name`) VALUES ('RDP-749065', 'Smooth Drum/Tire Compactor');
INSERT IGNORE INTO `master_equipments` (`no_equipment`, `equipment_name`) VALUES ('RDP-749066', 'Smooth Drum/Tire Compactor');
INSERT IGNORE INTO `master_equipments` (`no_equipment`, `equipment_name`) VALUES ('RDP-749067', 'Smooth Drum/Tire Compactor');
INSERT IGNORE INTO `master_equipments` (`no_equipment`, `equipment_name`) VALUES ('RDP-749068', 'Motor Grader');
INSERT IGNORE INTO `master_equipments` (`no_equipment`, `equipment_name`) VALUES ('RDP-749069', 'Motor Grader');
INSERT IGNORE INTO `master_equipments` (`no_equipment`, `equipment_name`) VALUES ('RDP-749070', 'Bulldozer');
INSERT IGNORE INTO `master_equipments` (`no_equipment`, `equipment_name`) VALUES ('RDP-749071', 'Bulldozer');
INSERT IGNORE INTO `master_equipments` (`no_equipment`, `equipment_name`) VALUES ('RDP-749072', 'Track Excavator');
INSERT IGNORE INTO `master_equipments` (`no_equipment`, `equipment_name`) VALUES ('RDP-849001', 'Water Tank Truck (6x4)');
INSERT IGNORE INTO `master_equipments` (`no_equipment`, `equipment_name`) VALUES ('RDP-849002', 'Water Tank Truck (6x4)');

-- INSERT MASTER PERSONNELS (22 SUPERVISORS, 72 FOREMEN, 115 OPERATORS)
INSERT IGNORE INTO `master_personnels` (`badge_no`, `full_name`, `role`, `job_title`, `default_equipment`) VALUES (NULL, 'ADE HILMAN', 'supervisor', 'Supervisor', NULL);
INSERT IGNORE INTO `master_personnels` (`badge_no`, `full_name`, `role`, `job_title`, `default_equipment`) VALUES (NULL, 'ADEK YEER', 'supervisor', 'Supervisor', NULL);
INSERT IGNORE INTO `master_personnels` (`badge_no`, `full_name`, `role`, `job_title`, `default_equipment`) VALUES (NULL, 'AFDHAL', 'supervisor', 'Supervisor', NULL);
INSERT IGNORE INTO `master_personnels` (`badge_no`, `full_name`, `role`, `job_title`, `default_equipment`) VALUES (NULL, 'AMRI', 'supervisor', 'Supervisor', NULL);
INSERT IGNORE INTO `master_personnels` (`badge_no`, `full_name`, `role`, `job_title`, `default_equipment`) VALUES (NULL, 'ANTONIUS HAMZAH', 'supervisor', 'Supervisor', NULL);
INSERT IGNORE INTO `master_personnels` (`badge_no`, `full_name`, `role`, `job_title`, `default_equipment`) VALUES (NULL, 'ARUS YANTO', 'supervisor', 'Supervisor', NULL);
INSERT IGNORE INTO `master_personnels` (`badge_no`, `full_name`, `role`, `job_title`, `default_equipment`) VALUES (NULL, 'BETMAN SINAGA', 'supervisor', 'Supervisor', NULL);
INSERT IGNORE INTO `master_personnels` (`badge_no`, `full_name`, `role`, `job_title`, `default_equipment`) VALUES (NULL, 'DIO DELFIREZA', 'supervisor', 'Supervisor', NULL);
INSERT IGNORE INTO `master_personnels` (`badge_no`, `full_name`, `role`, `job_title`, `default_equipment`) VALUES (NULL, 'FEBRIANTO', 'supervisor', 'Supervisor', NULL);
INSERT IGNORE INTO `master_personnels` (`badge_no`, `full_name`, `role`, `job_title`, `default_equipment`) VALUES (NULL, 'FENDI JONATHAN PANGGABEAN', 'supervisor', 'Supervisor', NULL);
INSERT IGNORE INTO `master_personnels` (`badge_no`, `full_name`, `role`, `job_title`, `default_equipment`) VALUES (NULL, 'GANDA SISWANTO SEMBIRING', 'supervisor', 'Supervisor', NULL);
INSERT IGNORE INTO `master_personnels` (`badge_no`, `full_name`, `role`, `job_title`, `default_equipment`) VALUES (NULL, 'GILBERT HOUTMAN PURBA', 'supervisor', 'Supervisor', NULL);
INSERT IGNORE INTO `master_personnels` (`badge_no`, `full_name`, `role`, `job_title`, `default_equipment`) VALUES (NULL, 'GUNAWAN S', 'supervisor', 'Supervisor', NULL);
INSERT IGNORE INTO `master_personnels` (`badge_no`, `full_name`, `role`, `job_title`, `default_equipment`) VALUES (NULL, 'LAMBAS ROHA SITUMEANG', 'supervisor', 'Supervisor', NULL);
INSERT IGNORE INTO `master_personnels` (`badge_no`, `full_name`, `role`, `job_title`, `default_equipment`) VALUES (NULL, 'M. ARIF', 'supervisor', 'Supervisor', NULL);
INSERT IGNORE INTO `master_personnels` (`badge_no`, `full_name`, `role`, `job_title`, `default_equipment`) VALUES (NULL, 'MISRAN DENNY', 'supervisor', 'Supervisor', NULL);
INSERT IGNORE INTO `master_personnels` (`badge_no`, `full_name`, `role`, `job_title`, `default_equipment`) VALUES (NULL, 'NOFI BOY', 'supervisor', 'Supervisor', NULL);
INSERT IGNORE INTO `master_personnels` (`badge_no`, `full_name`, `role`, `job_title`, `default_equipment`) VALUES (NULL, 'RAVI ISWANTO', 'supervisor', 'Supervisor', NULL);
INSERT IGNORE INTO `master_personnels` (`badge_no`, `full_name`, `role`, `job_title`, `default_equipment`) VALUES (NULL, 'ROY HANSEN. P', 'supervisor', 'Supervisor', NULL);
INSERT IGNORE INTO `master_personnels` (`badge_no`, `full_name`, `role`, `job_title`, `default_equipment`) VALUES (NULL, 'RUDI HARTO', 'supervisor', 'Supervisor', NULL);
INSERT IGNORE INTO `master_personnels` (`badge_no`, `full_name`, `role`, `job_title`, `default_equipment`) VALUES (NULL, 'SLAMAT SURANTO', 'supervisor', 'Supervisor', NULL);
INSERT IGNORE INTO `master_personnels` (`badge_no`, `full_name`, `role`, `job_title`, `default_equipment`) VALUES (NULL, 'WAHUDI', 'supervisor', 'Supervisor', NULL);
INSERT IGNORE INTO `master_personnels` (`badge_no`, `full_name`, `role`, `job_title`, `default_equipment`) VALUES (NULL, 'WILTON B', 'supervisor', 'Supervisor', NULL);
INSERT IGNORE INTO `master_personnels` (`badge_no`, `full_name`, `role`, `job_title`, `default_equipment`) VALUES (NULL, 'ZAINUL ARIF', 'supervisor', 'Supervisor', NULL);
INSERT IGNORE INTO `master_personnels` (`badge_no`, `full_name`, `role`, `job_title`, `default_equipment`) VALUES (NULL, 'ABIMANYU PRASETIO', 'foreman', 'Foreman / PA', NULL);
INSERT IGNORE INTO `master_personnels` (`badge_no`, `full_name`, `role`, `job_title`, `default_equipment`) VALUES (NULL, 'ADRIANOF AGUSTINO', 'foreman', 'Foreman / PA', NULL);
INSERT IGNORE INTO `master_personnels` (`badge_no`, `full_name`, `role`, `job_title`, `default_equipment`) VALUES (NULL, 'AFDHAL', 'foreman', 'Foreman / PA', NULL);
INSERT IGNORE INTO `master_personnels` (`badge_no`, `full_name`, `role`, `job_title`, `default_equipment`) VALUES (NULL, 'AFRIWAN', 'foreman', 'Foreman / PA', NULL);
INSERT IGNORE INTO `master_personnels` (`badge_no`, `full_name`, `role`, `job_title`, `default_equipment`) VALUES (NULL, 'ALBETS', 'foreman', 'Foreman / PA', NULL);
INSERT IGNORE INTO `master_personnels` (`badge_no`, `full_name`, `role`, `job_title`, `default_equipment`) VALUES (NULL, 'ALIF RAMADHAN', 'foreman', 'Foreman / PA', NULL);
INSERT IGNORE INTO `master_personnels` (`badge_no`, `full_name`, `role`, `job_title`, `default_equipment`) VALUES (NULL, 'ANDIKA', 'foreman', 'Foreman / PA', NULL);
INSERT IGNORE INTO `master_personnels` (`badge_no`, `full_name`, `role`, `job_title`, `default_equipment`) VALUES (NULL, 'ANDRA GUNAWAN', 'foreman', 'Foreman / PA', NULL);
INSERT IGNORE INTO `master_personnels` (`badge_no`, `full_name`, `role`, `job_title`, `default_equipment`) VALUES (NULL, 'ANDRE KURNIAWAN', 'foreman', 'Foreman / PA', NULL);
INSERT IGNORE INTO `master_personnels` (`badge_no`, `full_name`, `role`, `job_title`, `default_equipment`) VALUES (NULL, 'ANNUAR FIKRI', 'foreman', 'Foreman / PA', NULL);
INSERT IGNORE INTO `master_personnels` (`badge_no`, `full_name`, `role`, `job_title`, `default_equipment`) VALUES (NULL, 'ARJUN JAMES SIMBOLON', 'foreman', 'Foreman / PA', NULL);
INSERT IGNORE INTO `master_personnels` (`badge_no`, `full_name`, `role`, `job_title`, `default_equipment`) VALUES (NULL, 'ARMEN', 'foreman', 'Foreman / PA', NULL);
INSERT IGNORE INTO `master_personnels` (`badge_no`, `full_name`, `role`, `job_title`, `default_equipment`) VALUES (NULL, 'AZHARI AULIA ISMAIL', 'foreman', 'Foreman / PA', NULL);
INSERT IGNORE INTO `master_personnels` (`badge_no`, `full_name`, `role`, `job_title`, `default_equipment`) VALUES (NULL, 'BEDRI GUSMAN', 'foreman', 'Foreman / PA', NULL);
INSERT IGNORE INTO `master_personnels` (`badge_no`, `full_name`, `role`, `job_title`, `default_equipment`) VALUES (NULL, 'CHAIRUL AMRI', 'foreman', 'Foreman / PA', NULL);
INSERT IGNORE INTO `master_personnels` (`badge_no`, `full_name`, `role`, `job_title`, `default_equipment`) VALUES (NULL, 'DEBI HARDI', 'foreman', 'Foreman / PA', NULL);
INSERT IGNORE INTO `master_personnels` (`badge_no`, `full_name`, `role`, `job_title`, `default_equipment`) VALUES (NULL, 'DEKO RAHMADI AGUSTINO', 'foreman', 'Foreman / PA', NULL);
INSERT IGNORE INTO `master_personnels` (`badge_no`, `full_name`, `role`, `job_title`, `default_equipment`) VALUES (NULL, 'DONI BUSTAMI', 'foreman', 'Foreman / PA', NULL);
INSERT IGNORE INTO `master_personnels` (`badge_no`, `full_name`, `role`, `job_title`, `default_equipment`) VALUES (NULL, 'DZAKYY DWI FIRMANSYAH', 'foreman', 'Foreman / PA', NULL);
INSERT IGNORE INTO `master_personnels` (`badge_no`, `full_name`, `role`, `job_title`, `default_equipment`) VALUES (NULL, 'EFRIANDI', 'foreman', 'Foreman / PA', NULL);
INSERT IGNORE INTO `master_personnels` (`badge_no`, `full_name`, `role`, `job_title`, `default_equipment`) VALUES (NULL, 'EKO PUTRA', 'foreman', 'Foreman / PA', NULL);
INSERT IGNORE INTO `master_personnels` (`badge_no`, `full_name`, `role`, `job_title`, `default_equipment`) VALUES (NULL, 'EKO WAHYUDI', 'foreman', 'Foreman / PA', NULL);
INSERT IGNORE INTO `master_personnels` (`badge_no`, `full_name`, `role`, `job_title`, `default_equipment`) VALUES (NULL, 'FADLI KURNIAWAN', 'foreman', 'Foreman / PA', NULL);
INSERT IGNORE INTO `master_personnels` (`badge_no`, `full_name`, `role`, `job_title`, `default_equipment`) VALUES (NULL, 'FAHRIANO', 'foreman', 'Foreman / PA', NULL);
INSERT IGNORE INTO `master_personnels` (`badge_no`, `full_name`, `role`, `job_title`, `default_equipment`) VALUES (NULL, 'FRANS SUSANDI', 'foreman', 'Foreman / PA', NULL);
INSERT IGNORE INTO `master_personnels` (`badge_no`, `full_name`, `role`, `job_title`, `default_equipment`) VALUES (NULL, 'FREDY JANUARSYAH', 'foreman', 'Foreman / PA', NULL);
INSERT IGNORE INTO `master_personnels` (`badge_no`, `full_name`, `role`, `job_title`, `default_equipment`) VALUES (NULL, 'FRENKI SIREGAR', 'foreman', 'Foreman / PA', NULL);
INSERT IGNORE INTO `master_personnels` (`badge_no`, `full_name`, `role`, `job_title`, `default_equipment`) VALUES (NULL, 'GUSTRI YONO', 'foreman', 'Foreman / PA', NULL);
INSERT IGNORE INTO `master_personnels` (`badge_no`, `full_name`, `role`, `job_title`, `default_equipment`) VALUES (NULL, 'HANAFI', 'foreman', 'Foreman / PA', NULL);
INSERT IGNORE INTO `master_personnels` (`badge_no`, `full_name`, `role`, `job_title`, `default_equipment`) VALUES (NULL, 'HENDRA SUCIPTO', 'foreman', 'Foreman / PA', NULL);
INSERT IGNORE INTO `master_personnels` (`badge_no`, `full_name`, `role`, `job_title`, `default_equipment`) VALUES (NULL, 'HENDRI FORD HT GALUNG', 'foreman', 'Foreman / PA', NULL);
INSERT IGNORE INTO `master_personnels` (`badge_no`, `full_name`, `role`, `job_title`, `default_equipment`) VALUES (NULL, 'HENDRIANTO', 'foreman', 'Foreman / PA', NULL);
INSERT IGNORE INTO `master_personnels` (`badge_no`, `full_name`, `role`, `job_title`, `default_equipment`) VALUES (NULL, 'HERMAN', 'foreman', 'Foreman / PA', NULL);
INSERT IGNORE INTO `master_personnels` (`badge_no`, `full_name`, `role`, `job_title`, `default_equipment`) VALUES (NULL, 'JEFRI', 'foreman', 'Foreman / PA', NULL);
INSERT IGNORE INTO `master_personnels` (`badge_no`, `full_name`, `role`, `job_title`, `default_equipment`) VALUES (NULL, 'JEFRI PANJAITAN', 'foreman', 'Foreman / PA', NULL);
INSERT IGNORE INTO `master_personnels` (`badge_no`, `full_name`, `role`, `job_title`, `default_equipment`) VALUES (NULL, 'JEFRI UTAMA PUTRA', 'foreman', 'Foreman / PA', NULL);
INSERT IGNORE INTO `master_personnels` (`badge_no`, `full_name`, `role`, `job_title`, `default_equipment`) VALUES (NULL, 'JOHANNES AURI SITANGGANG', 'foreman', 'Foreman / PA', NULL);
INSERT IGNORE INTO `master_personnels` (`badge_no`, `full_name`, `role`, `job_title`, `default_equipment`) VALUES (NULL, 'JONI', 'foreman', 'Foreman / PA', NULL);
INSERT IGNORE INTO `master_personnels` (`badge_no`, `full_name`, `role`, `job_title`, `default_equipment`) VALUES (NULL, 'KHAIDIR', 'foreman', 'Foreman / PA', NULL);
INSERT IGNORE INTO `master_personnels` (`badge_no`, `full_name`, `role`, `job_title`, `default_equipment`) VALUES (NULL, 'LAKSAMANA MUJADDIL BILADIE', 'foreman', 'Foreman / PA', NULL);
INSERT IGNORE INTO `master_personnels` (`badge_no`, `full_name`, `role`, `job_title`, `default_equipment`) VALUES (NULL, 'M. ARIF', 'foreman', 'Foreman / PA', NULL);
INSERT IGNORE INTO `master_personnels` (`badge_no`, `full_name`, `role`, `job_title`, `default_equipment`) VALUES (NULL, 'M. REZKI', 'foreman', 'Foreman / PA', NULL);
INSERT IGNORE INTO `master_personnels` (`badge_no`, `full_name`, `role`, `job_title`, `default_equipment`) VALUES (NULL, 'M. TAUFIK BUPI', 'foreman', 'Foreman / PA', NULL);
INSERT IGNORE INTO `master_personnels` (`badge_no`, `full_name`, `role`, `job_title`, `default_equipment`) VALUES (NULL, 'MARTAHAN SITOMPUL', 'foreman', 'Foreman / PA', NULL);
INSERT IGNORE INTO `master_personnels` (`badge_no`, `full_name`, `role`, `job_title`, `default_equipment`) VALUES (NULL, 'MUHAMMAD AIDIL SYAHRI', 'foreman', 'Foreman / PA', NULL);
INSERT IGNORE INTO `master_personnels` (`badge_no`, `full_name`, `role`, `job_title`, `default_equipment`) VALUES (NULL, 'MUHAMMAD ALI LUBIS', 'foreman', 'Foreman / PA', NULL);
INSERT IGNORE INTO `master_personnels` (`badge_no`, `full_name`, `role`, `job_title`, `default_equipment`) VALUES (NULL, 'MUHAMMAD ALIF RAFIE', 'foreman', 'Foreman / PA', NULL);
INSERT IGNORE INTO `master_personnels` (`badge_no`, `full_name`, `role`, `job_title`, `default_equipment`) VALUES (NULL, 'MUHAMMAD FADEL', 'foreman', 'Foreman / PA', NULL);
INSERT IGNORE INTO `master_personnels` (`badge_no`, `full_name`, `role`, `job_title`, `default_equipment`) VALUES (NULL, 'MUHAMMAD JONI', 'foreman', 'Foreman / PA', NULL);
INSERT IGNORE INTO `master_personnels` (`badge_no`, `full_name`, `role`, `job_title`, `default_equipment`) VALUES (NULL, 'MUHAMMAD RANDHI ISMAIL', 'foreman', 'Foreman / PA', NULL);
INSERT IGNORE INTO `master_personnels` (`badge_no`, `full_name`, `role`, `job_title`, `default_equipment`) VALUES (NULL, 'MUHAMMAD YASIN', 'foreman', 'Foreman / PA', NULL);
INSERT IGNORE INTO `master_personnels` (`badge_no`, `full_name`, `role`, `job_title`, `default_equipment`) VALUES (NULL, 'NASRUL', 'foreman', 'Foreman / PA', NULL);
INSERT IGNORE INTO `master_personnels` (`badge_no`, `full_name`, `role`, `job_title`, `default_equipment`) VALUES (NULL, 'PUJIONO', 'foreman', 'Foreman / PA', NULL);
INSERT IGNORE INTO `master_personnels` (`badge_no`, `full_name`, `role`, `job_title`, `default_equipment`) VALUES (NULL, 'REYFAN MILLER T', 'foreman', 'Foreman / PA', NULL);
INSERT IGNORE INTO `master_personnels` (`badge_no`, `full_name`, `role`, `job_title`, `default_equipment`) VALUES (NULL, 'RIKI ARDIANSYAH', 'foreman', 'Foreman / PA', NULL);
INSERT IGNORE INTO `master_personnels` (`badge_no`, `full_name`, `role`, `job_title`, `default_equipment`) VALUES (NULL, 'RIO IRFAN MAULANA', 'foreman', 'Foreman / PA', NULL);
INSERT IGNORE INTO `master_personnels` (`badge_no`, `full_name`, `role`, `job_title`, `default_equipment`) VALUES (NULL, 'RIZKI FAJAR RAMADHAN', 'foreman', 'Foreman / PA', NULL);
INSERT IGNORE INTO `master_personnels` (`badge_no`, `full_name`, `role`, `job_title`, `default_equipment`) VALUES (NULL, 'ROCHMAT SUSYANTO', 'foreman', 'Foreman / PA', NULL);
INSERT IGNORE INTO `master_personnels` (`badge_no`, `full_name`, `role`, `job_title`, `default_equipment`) VALUES (NULL, 'ROY MAIKEL P', 'foreman', 'Foreman / PA', NULL);
INSERT IGNORE INTO `master_personnels` (`badge_no`, `full_name`, `role`, `job_title`, `default_equipment`) VALUES (NULL, 'ROYNALDI ROMODHAN', 'foreman', 'Foreman / PA', NULL);
INSERT IGNORE INTO `master_personnels` (`badge_no`, `full_name`, `role`, `job_title`, `default_equipment`) VALUES (NULL, 'SAMUEL ANDREAS', 'foreman', 'Foreman / PA', NULL);
INSERT IGNORE INTO `master_personnels` (`badge_no`, `full_name`, `role`, `job_title`, `default_equipment`) VALUES (NULL, 'SEPTIADI SAPUTRA', 'foreman', 'Foreman / PA', NULL);
INSERT IGNORE INTO `master_personnels` (`badge_no`, `full_name`, `role`, `job_title`, `default_equipment`) VALUES (NULL, 'SOELIONO SASMITA', 'foreman', 'Foreman / PA', NULL);
INSERT IGNORE INTO `master_personnels` (`badge_no`, `full_name`, `role`, `job_title`, `default_equipment`) VALUES (NULL, 'SOPAN SOPIAN', 'foreman', 'Foreman / PA', NULL);
INSERT IGNORE INTO `master_personnels` (`badge_no`, `full_name`, `role`, `job_title`, `default_equipment`) VALUES (NULL, 'SULAIMAN', 'foreman', 'Foreman / PA', NULL);
INSERT IGNORE INTO `master_personnels` (`badge_no`, `full_name`, `role`, `job_title`, `default_equipment`) VALUES (NULL, 'SURIJAL', 'foreman', 'Foreman / PA', NULL);
INSERT IGNORE INTO `master_personnels` (`badge_no`, `full_name`, `role`, `job_title`, `default_equipment`) VALUES (NULL, 'SURRIYADI', 'foreman', 'Foreman / PA', NULL);
INSERT IGNORE INTO `master_personnels` (`badge_no`, `full_name`, `role`, `job_title`, `default_equipment`) VALUES (NULL, 'TARMIZI', 'foreman', 'Foreman / PA', NULL);
INSERT IGNORE INTO `master_personnels` (`badge_no`, `full_name`, `role`, `job_title`, `default_equipment`) VALUES (NULL, 'TAUFIK HIDAYAT MUNTHE', 'foreman', 'Foreman / PA', NULL);
INSERT IGNORE INTO `master_personnels` (`badge_no`, `full_name`, `role`, `job_title`, `default_equipment`) VALUES (NULL, 'TIMOTY', 'foreman', 'Foreman / PA', NULL);
INSERT IGNORE INTO `master_personnels` (`badge_no`, `full_name`, `role`, `job_title`, `default_equipment`) VALUES (NULL, 'TRINOVENDRA', 'foreman', 'Foreman / PA', NULL);
INSERT IGNORE INTO `master_personnels` (`badge_no`, `full_name`, `role`, `job_title`, `default_equipment`) VALUES (NULL, 'YOHANES APRIDHO SIDABUTAR', 'foreman', 'Foreman / PA', NULL);
INSERT IGNORE INTO `master_personnels` (`badge_no`, `full_name`, `role`, `job_title`, `default_equipment`) VALUES (NULL, 'ZULFIKAR', 'foreman', 'Foreman / PA', NULL);
INSERT IGNORE INTO `master_personnels` (`badge_no`, `full_name`, `role`, `job_title`, `default_equipment`) VALUES ('470142', 'ADE DIMAS FERNANDO', 'operator', 'Operator Compactor Smooth Drum', 'RDP-749039');
INSERT IGNORE INTO `master_personnels` (`badge_no`, `full_name`, `role`, `job_title`, `default_equipment`) VALUES (NULL, 'AGAM S', 'operator', 'Operator', 'RDP-349003');
INSERT IGNORE INTO `master_personnels` (`badge_no`, `full_name`, `role`, `job_title`, `default_equipment`) VALUES ('470374', 'AGUS SALIM', 'operator', 'Operator Backhoe Loader', 'RDP-749023');
INSERT IGNORE INTO `master_personnels` (`badge_no`, `full_name`, `role`, `job_title`, `default_equipment`) VALUES ('470141', 'ALBERT LOLYOS', 'operator', 'Operator Compactor Smooth Drum', 'RDP-749063');
INSERT IGNORE INTO `master_personnels` (`badge_no`, `full_name`, `role`, `job_title`, `default_equipment`) VALUES (NULL, 'ALDI SAPUTRA', 'operator', 'Operator', 'RDP-749067');
INSERT IGNORE INTO `master_personnels` (`badge_no`, `full_name`, `role`, `job_title`, `default_equipment`) VALUES ('470172', 'ALFONSO SIMANGUNSONG', 'operator', 'Operator Small Amphibi', 'RDP-749020');
INSERT IGNORE INTO `master_personnels` (`badge_no`, `full_name`, `role`, `job_title`, `default_equipment`) VALUES ('470164', 'ALI IMRON HARAHAP', 'operator', 'Operator Excavator', 'RDP-749001');
INSERT IGNORE INTO `master_personnels` (`badge_no`, `full_name`, `role`, `job_title`, `default_equipment`) VALUES ('470134', 'AMRIN', 'operator', 'Operator Bulldozer', 'RDP-749031');
INSERT IGNORE INTO `master_personnels` (`badge_no`, `full_name`, `role`, `job_title`, `default_equipment`) VALUES ('470156', 'AMRIZAN HARAHAP', 'operator', 'Operator Excavator', 'RDP-749013');
INSERT IGNORE INTO `master_personnels` (`badge_no`, `full_name`, `role`, `job_title`, `default_equipment`) VALUES ('470182', 'ANDRE ISKANDAR', 'operator', 'Operator Motor Grader', 'RDP-749045');
INSERT IGNORE INTO `master_personnels` (`badge_no`, `full_name`, `role`, `job_title`, `default_equipment`) VALUES ('470130', 'ARNOL PAKPAHAN', 'operator', NULL, NULL);
INSERT IGNORE INTO `master_personnels` (`badge_no`, `full_name`, `role`, `job_title`, `default_equipment`) VALUES (NULL, 'ARNOLD PAKPAHAN', 'operator', 'Operator', 'RDP-749069');
INSERT IGNORE INTO `master_personnels` (`badge_no`, `full_name`, `role`, `job_title`, `default_equipment`) VALUES (NULL, 'ATRIONO HANDOYO', 'operator', 'Operator', 'RDP-749059');
INSERT IGNORE INTO `master_personnels` (`badge_no`, `full_name`, `role`, `job_title`, `default_equipment`) VALUES ('470121', 'BAMBANG HERMANTO', 'operator', 'Operator Backhoe Loader', 'RDP-749022');
INSERT IGNORE INTO `master_personnels` (`badge_no`, `full_name`, `role`, `job_title`, `default_equipment`) VALUES (NULL, 'BERLIN JONATHAN PANGARIBUAN', 'operator', 'Operator', 'RDP-549009');
INSERT IGNORE INTO `master_personnels` (`badge_no`, `full_name`, `role`, `job_title`, `default_equipment`) VALUES (NULL, 'BESRIN BENYAMIN SIMANULLANG', 'operator', 'Operator', 'RDP-749062');
INSERT IGNORE INTO `master_personnels` (`badge_no`, `full_name`, `role`, `job_title`, `default_equipment`) VALUES (NULL, 'BORKAT MULIA TUA', 'operator', 'Operator', 'RDP-749060');
INSERT IGNORE INTO `master_personnels` (`badge_no`, `full_name`, `role`, `job_title`, `default_equipment`) VALUES ('470161', 'BUDI FIRDAUS', 'operator', 'Operator Excavator', 'RDP-749016');
INSERT IGNORE INTO `master_personnels` (`badge_no`, `full_name`, `role`, `job_title`, `default_equipment`) VALUES ('470389', 'CANRO SIPAYUNG', 'operator', 'Operator Compactor Smooth Drum', 'RDP-749037');
INSERT IGNORE INTO `master_personnels` (`badge_no`, `full_name`, `role`, `job_title`, `default_equipment`) VALUES ('470414', 'CHARLES NAINGGOLAN', 'operator', 'Operator Lowboy', 'RDP-649002');
INSERT IGNORE INTO `master_personnels` (`badge_no`, `full_name`, `role`, `job_title`, `default_equipment`) VALUES ('470179', 'CHRISTIAN RYNALDI. S', 'operator', 'Operator Motor Grader', 'RDP-749047');
INSERT IGNORE INTO `master_personnels` (`badge_no`, `full_name`, `role`, `job_title`, `default_equipment`) VALUES (NULL, 'DAAN HANAFI', 'operator', 'Operator', 'RDP-549012');
INSERT IGNORE INTO `master_personnels` (`badge_no`, `full_name`, `role`, `job_title`, `default_equipment`) VALUES ('470154', 'DANIEL SIDABUTAR', 'operator', 'Operator Excavator', 'RDP-749002');
INSERT IGNORE INTO `master_personnels` (`badge_no`, `full_name`, `role`, `job_title`, `default_equipment`) VALUES ('470162', 'DARWIN SULIANSO HUTABARAT', 'operator', 'Operator Excavator', NULL);
INSERT IGNORE INTO `master_personnels` (`badge_no`, `full_name`, `role`, `job_title`, `default_equipment`) VALUES ('470180', 'DENI NOVIALDI', 'operator', 'Operator Motor Grader', 'RDP-749044');
INSERT IGNORE INTO `master_personnels` (`badge_no`, `full_name`, `role`, `job_title`, `default_equipment`) VALUES ('470139', 'DERMAGA HATOGUAN RUMAPEA', 'operator', 'Operator Compactor Smooth Drum', 'RDP-749034');
INSERT IGNORE INTO `master_personnels` (`badge_no`, `full_name`, `role`, `job_title`, `default_equipment`) VALUES (NULL, 'DERMAWAN SIANTURI', 'operator', 'Operator', 'RDP-749064');
INSERT IGNORE INTO `master_personnels` (`badge_no`, `full_name`, `role`, `job_title`, `default_equipment`) VALUES ('470199', 'DEVIT RIANTO', 'operator', 'Operator Water Tank', 'RDP-849001');
INSERT IGNORE INTO `master_personnels` (`badge_no`, `full_name`, `role`, `job_title`, `default_equipment`) VALUES ('470144', 'DICKY FERNANDES', 'operator', 'Operator Compactor Smooth Drum', 'RDP-749041');
INSERT IGNORE INTO `master_personnels` (`badge_no`, `full_name`, `role`, `job_title`, `default_equipment`) VALUES ('470189', 'DODI FEBRIANDI', 'operator', 'Operator Dumptruck', 'RDP-549010');
INSERT IGNORE INTO `master_personnels` (`badge_no`, `full_name`, `role`, `job_title`, `default_equipment`) VALUES ('470360', 'EKO SETIAWAN', 'operator', 'Operator Lowboy', NULL);
INSERT IGNORE INTO `master_personnels` (`badge_no`, `full_name`, `role`, `job_title`, `default_equipment`) VALUES ('470135', 'ENDRI CAN', 'operator', 'Operator Bulldozer', 'RDP-749033');
INSERT IGNORE INTO `master_personnels` (`badge_no`, `full_name`, `role`, `job_title`, `default_equipment`) VALUES ('470351', 'EXCO PUTRA', 'operator', 'Operator Dumptruck', NULL);
INSERT IGNORE INTO `master_personnels` (`badge_no`, `full_name`, `role`, `job_title`, `default_equipment`) VALUES (NULL, 'GIAN JOVI MARBUN', 'operator', 'Operator', 'RDP-749061');
INSERT IGNORE INTO `master_personnels` (`badge_no`, `full_name`, `role`, `job_title`, `default_equipment`) VALUES ('470284', 'GUNAWAN SIMAMORA', 'operator', 'Operator Amphibi Excavator', 'RDP-749019');
INSERT IGNORE INTO `master_personnels` (`badge_no`, `full_name`, `role`, `job_title`, `default_equipment`) VALUES ('470146', 'GUSWEDI HENDRA', 'operator', 'Operator Compactor Sheep Foot', 'RDP-749035');
INSERT IGNORE INTO `master_personnels` (`badge_no`, `full_name`, `role`, `job_title`, `default_equipment`) VALUES ('470184', 'HAFLAN MULIA', 'operator', 'Operator Motor Grader', 'RDP-749043');
INSERT IGNORE INTO `master_personnels` (`badge_no`, `full_name`, `role`, `job_title`, `default_equipment`) VALUES (NULL, 'HENDRA KURNIAWAN', 'operator', 'Operator', 'RDP-749041');
INSERT IGNORE INTO `master_personnels` (`badge_no`, `full_name`, `role`, `job_title`, `default_equipment`) VALUES ('470201', 'HENDRI', 'operator', 'Operator Dumptruck', NULL);
INSERT IGNORE INTO `master_personnels` (`badge_no`, `full_name`, `role`, `job_title`, `default_equipment`) VALUES ('470159', 'HERMAN', 'operator', 'Operator Excavator LR', NULL);
INSERT IGNORE INTO `master_personnels` (`badge_no`, `full_name`, `role`, `job_title`, `default_equipment`) VALUES (NULL, 'HERMAN SIBARANI', 'operator', 'Operator', 'RDP-749058');
INSERT IGNORE INTO `master_personnels` (`badge_no`, `full_name`, `role`, `job_title`, `default_equipment`) VALUES ('470198', 'IBNU SYAMRI', 'operator', 'Operator Water Tank', 'RDP-849002');
INSERT IGNORE INTO `master_personnels` (`badge_no`, `full_name`, `role`, `job_title`, `default_equipment`) VALUES (NULL, 'IDODY PASARIBU', 'operator', 'Operator', 'RDP-749052');
INSERT IGNORE INTO `master_personnels` (`badge_no`, `full_name`, `role`, `job_title`, `default_equipment`) VALUES (NULL, 'ILHAM RAMADHAN', 'operator', 'Operator', 'RDP-749024');
INSERT IGNORE INTO `master_personnels` (`badge_no`, `full_name`, `role`, `job_title`, `default_equipment`) VALUES ('470137', 'INDERA WIJAYA NASUTION', 'operator', 'Operator Compactor Sheep Foot', 'RDP-749038');
INSERT IGNORE INTO `master_personnels` (`badge_no`, `full_name`, `role`, `job_title`, `default_equipment`) VALUES ('470122', 'INDRA SAPUTRA', 'operator', 'Operator Backhoe Loader', NULL);
INSERT IGNORE INTO `master_personnels` (`badge_no`, `full_name`, `role`, `job_title`, `default_equipment`) VALUES (NULL, 'IRFAN', 'operator', 'Operator', 'RDP-749058');
INSERT IGNORE INTO `master_personnels` (`badge_no`, `full_name`, `role`, `job_title`, `default_equipment`) VALUES (NULL, 'IRFAN GULTOM', 'operator', 'Operator', 'RDP-649002');
INSERT IGNORE INTO `master_personnels` (`badge_no`, `full_name`, `role`, `job_title`, `default_equipment`) VALUES (NULL, 'IRSAL NURFA', 'operator', 'Operator', 'RDP-449001');
INSERT IGNORE INTO `master_personnels` (`badge_no`, `full_name`, `role`, `job_title`, `default_equipment`) VALUES ('470181', 'IRVAN JURIO', 'operator', 'Operator Motor Grader', 'RDP-749048');
INSERT IGNORE INTO `master_personnels` (`badge_no`, `full_name`, `role`, `job_title`, `default_equipment`) VALUES ('470169', 'JANSEN SIBURIAN', 'operator', 'Operator Excavator', 'RDP-749005');
INSERT IGNORE INTO `master_personnels` (`badge_no`, `full_name`, `role`, `job_title`, `default_equipment`) VALUES ('470151', 'JHONDRA FIRMA', 'operator', 'Operator Excavator', 'RDP-749004');
INSERT IGNORE INTO `master_personnels` (`badge_no`, `full_name`, `role`, `job_title`, `default_equipment`) VALUES (NULL, 'JOHAN MARBUN', 'operator', 'Operator', 'RDP-749055');
INSERT IGNORE INTO `master_personnels` (`badge_no`, `full_name`, `role`, `job_title`, `default_equipment`) VALUES ('470332', 'JOOS FRANDI SIMORANGKIR', 'operator', 'Operator Wheel Loader', 'RDP-749027');
INSERT IGNORE INTO `master_personnels` (`badge_no`, `full_name`, `role`, `job_title`, `default_equipment`) VALUES ('470194', 'KIKY YOLANDA', 'operator', 'Operator Dumptruck', 'RDP-549013');
INSERT IGNORE INTO `master_personnels` (`badge_no`, `full_name`, `role`, `job_title`, `default_equipment`) VALUES (NULL, 'M FADIL', 'operator', 'Operator', 'RDP-749069');
INSERT IGNORE INTO `master_personnels` (`badge_no`, `full_name`, `role`, `job_title`, `default_equipment`) VALUES (NULL, 'M. HENDRA', 'operator', 'Operator', 'RDP-549003');
INSERT IGNORE INTO `master_personnels` (`badge_no`, `full_name`, `role`, `job_title`, `default_equipment`) VALUES ('470200', 'M. JEFRI', 'operator', 'Operator Lowboy', 'RDP-649004');
INSERT IGNORE INTO `master_personnels` (`badge_no`, `full_name`, `role`, `job_title`, `default_equipment`) VALUES ('470153', 'MANTO MANURUNG', 'operator', 'Operator Excavator LR', 'RDP-749012');
INSERT IGNORE INTO `master_personnels` (`badge_no`, `full_name`, `role`, `job_title`, `default_equipment`) VALUES (NULL, 'MARIO SAHAT', 'operator', 'Operator', 'RDP-749068');
INSERT IGNORE INTO `master_personnels` (`badge_no`, `full_name`, `role`, `job_title`, `default_equipment`) VALUES (NULL, 'MARTIN E', 'operator', 'Operator', 'RDP-649003');
INSERT IGNORE INTO `master_personnels` (`badge_no`, `full_name`, `role`, `job_title`, `default_equipment`) VALUES ('470187', 'MARTIN EBIGAEL GULTOM', 'operator', 'Operator Dumptruck', NULL);
INSERT IGNORE INTO `master_personnels` (`badge_no`, `full_name`, `role`, `job_title`, `default_equipment`) VALUES (NULL, 'MARUDUT SIBARANI', 'operator', 'Operator', 'RDP-749053');
INSERT IGNORE INTO `master_personnels` (`badge_no`, `full_name`, `role`, `job_title`, `default_equipment`) VALUES (NULL, 'MASHUR ADI PUTRA', 'operator', 'Operator', 'RDP-749051');
INSERT IGNORE INTO `master_personnels` (`badge_no`, `full_name`, `role`, `job_title`, `default_equipment`) VALUES (NULL, 'MAULLUDIN', 'operator', 'Operator', 'RDP-649010');
INSERT IGNORE INTO `master_personnels` (`badge_no`, `full_name`, `role`, `job_title`, `default_equipment`) VALUES (NULL, 'MUHAMMAD ABDUL LATIF', 'operator', 'Operator', 'RDP-749065');
INSERT IGNORE INTO `master_personnels` (`badge_no`, `full_name`, `role`, `job_title`, `default_equipment`) VALUES (NULL, 'MUHAMMAD DAFFA', 'operator', 'Operator', 'RDP-749070');
INSERT IGNORE INTO `master_personnels` (`badge_no`, `full_name`, `role`, `job_title`, `default_equipment`) VALUES ('470163', 'MUHAMMAD HABIBI', 'operator', 'Operator Excavator', 'RDP-749010');
INSERT IGNORE INTO `master_personnels` (`badge_no`, `full_name`, `role`, `job_title`, `default_equipment`) VALUES ('470119', 'MUHAMMAD HIDAYAT', 'operator', NULL, 'RDP-749006');
INSERT IGNORE INTO `master_personnels` (`badge_no`, `full_name`, `role`, `job_title`, `default_equipment`) VALUES ('470192', 'MUHAMMAD NUR ANSYAR', 'operator', 'Operator Dumptruck', NULL);
INSERT IGNORE INTO `master_personnels` (`badge_no`, `full_name`, `role`, `job_title`, `default_equipment`) VALUES ('470183', 'MUHAMMAD RIAN HIDAYAT', 'operator', 'Operator Motor Grader', 'RDP-749046');
INSERT IGNORE INTO `master_personnels` (`badge_no`, `full_name`, `role`, `job_title`, `default_equipment`) VALUES (NULL, 'MUHAMMAD RIZKI', 'operator', 'Operator', 'RDP-749072');
INSERT IGNORE INTO `master_personnels` (`badge_no`, `full_name`, `role`, `job_title`, `default_equipment`) VALUES ('470175', 'NAJRA', 'operator', 'Operator Focotruck', NULL);
INSERT IGNORE INTO `master_personnels` (`badge_no`, `full_name`, `role`, `job_title`, `default_equipment`) VALUES ('470378', 'NASIB SIMANJUNTAK', 'operator', NULL, NULL);
INSERT IGNORE INTO `master_personnels` (`badge_no`, `full_name`, `role`, `job_title`, `default_equipment`) VALUES ('470136', 'NELSON', 'operator', 'Operator Bulldozer', 'RDP-749030');
INSERT IGNORE INTO `master_personnels` (`badge_no`, `full_name`, `role`, `job_title`, `default_equipment`) VALUES (NULL, 'NIKO SAULUS', 'operator', 'Operator', 'RDP-549014');
INSERT IGNORE INTO `master_personnels` (`badge_no`, `full_name`, `role`, `job_title`, `default_equipment`) VALUES (NULL, 'NOVA HARDY', 'operator', 'Operator', 'RDP-749018');
INSERT IGNORE INTO `master_personnels` (`badge_no`, `full_name`, `role`, `job_title`, `default_equipment`) VALUES ('470406', 'NOVEM HARIONO HUTAGAOL', 'operator', 'Operator Bulldozer', 'RDP-749028');
INSERT IGNORE INTO `master_personnels` (`badge_no`, `full_name`, `role`, `job_title`, `default_equipment`) VALUES ('470152', 'NURDIN', 'operator', 'Operator Excavator', 'RDP-749014');
INSERT IGNORE INTO `master_personnels` (`badge_no`, `full_name`, `role`, `job_title`, `default_equipment`) VALUES ('470155', 'PANIEL EKO PRIMA', 'operator', 'Operator Excavator', 'RDP-749050');
INSERT IGNORE INTO `master_personnels` (`badge_no`, `full_name`, `role`, `job_title`, `default_equipment`) VALUES ('470173', 'PARMEN', 'operator', 'Operator Excavator', 'RDP-749017');
INSERT IGNORE INTO `master_personnels` (`badge_no`, `full_name`, `role`, `job_title`, `default_equipment`) VALUES ('470356', 'PEBRIANTO', 'operator', 'Operator Backhoe Loader', 'RDP-749021');
INSERT IGNORE INTO `master_personnels` (`badge_no`, `full_name`, `role`, `job_title`, `default_equipment`) VALUES ('470124', 'RAHMAT SAHPUTRA', 'operator', 'Operator Backhoe Loader', 'RDP-749026');
INSERT IGNORE INTO `master_personnels` (`badge_no`, `full_name`, `role`, `job_title`, `default_equipment`) VALUES ('470150', 'RESLON GULTOM', 'operator', 'Operator Excavator', 'RDP-749003');
INSERT IGNORE INTO `master_personnels` (`badge_no`, `full_name`, `role`, `job_title`, `default_equipment`) VALUES ('470391', 'RICO HARIONO HUTAURUK', 'operator', 'Operator Excavator', 'RDP-749056');
INSERT IGNORE INTO `master_personnels` (`badge_no`, `full_name`, `role`, `job_title`, `default_equipment`) VALUES ('470158', 'RICO STYAWAN', 'operator', 'Operator Excavator LR', 'RDP-749015');
INSERT IGNORE INTO `master_personnels` (`badge_no`, `full_name`, `role`, `job_title`, `default_equipment`) VALUES ('470188', 'RINALDI', 'operator', 'Operator Dumptruck', 'RDP-549004');
INSERT IGNORE INTO `master_personnels` (`badge_no`, `full_name`, `role`, `job_title`, `default_equipment`) VALUES (NULL, 'RINALDI SIPAHUTAR', 'operator', 'Operator', 'RDP-749057');
INSERT IGNORE INTO `master_personnels` (`badge_no`, `full_name`, `role`, `job_title`, `default_equipment`) VALUES ('470197', 'RINTO EFENDI SINAGA', 'operator', 'Operator Dumptruck', 'RDP-549011');
INSERT IGNORE INTO `master_personnels` (`badge_no`, `full_name`, `role`, `job_title`, `default_equipment`) VALUES ('470268', 'RINTO HUTABARAT', 'operator', 'Operator Dumptruck', 'RDP-549008');
INSERT IGNORE INTO `master_personnels` (`badge_no`, `full_name`, `role`, `job_title`, `default_equipment`) VALUES ('470190', 'RIZKI NANDA PRIANTO', 'operator', 'Operator Dumptruck', 'RDP-549007');
INSERT IGNORE INTO `master_personnels` (`badge_no`, `full_name`, `role`, `job_title`, `default_equipment`) VALUES (NULL, 'ROBERTO', 'operator', 'Operator', 'RDP-749054');
INSERT IGNORE INTO `master_personnels` (`badge_no`, `full_name`, `role`, `job_title`, `default_equipment`) VALUES ('470312', 'RUSKA', 'operator', 'Operator Bulldozer', 'RDP-749029');
INSERT IGNORE INTO `master_personnels` (`badge_no`, `full_name`, `role`, `job_title`, `default_equipment`) VALUES ('470145', 'SABRI KAULI', 'operator', 'Operator Compactor Smooth Drum', 'RDP-749042');
INSERT IGNORE INTO `master_personnels` (`badge_no`, `full_name`, `role`, `job_title`, `default_equipment`) VALUES (NULL, 'SAMUEL MARPAUNG', 'operator', 'Operator', 'RDP-749008');
INSERT IGNORE INTO `master_personnels` (`badge_no`, `full_name`, `role`, `job_title`, `default_equipment`) VALUES (NULL, 'SAUT MARULI SIANTURI', 'operator', 'Operator', 'RDP-749066');
INSERT IGNORE INTO `master_personnels` (`badge_no`, `full_name`, `role`, `job_title`, `default_equipment`) VALUES (NULL, 'SAUT PARULIAN', 'operator', 'Operator', 'RDP-749071');
INSERT IGNORE INTO `master_personnels` (`badge_no`, `full_name`, `role`, `job_title`, `default_equipment`) VALUES ('470131', 'SUPIANTO', 'operator', 'Operator Bulldozer', 'RDP-749032');
INSERT IGNORE INTO `master_personnels` (`badge_no`, `full_name`, `role`, `job_title`, `default_equipment`) VALUES ('470193', 'SUPRAPTO', 'operator', 'Operator Dumptruck', NULL);
INSERT IGNORE INTO `master_personnels` (`badge_no`, `full_name`, `role`, `job_title`, `default_equipment`) VALUES ('470191', 'SUSANDA', 'operator', 'Operator Dumptruck', 'RDP-549006');
INSERT IGNORE INTO `master_personnels` (`badge_no`, `full_name`, `role`, `job_title`, `default_equipment`) VALUES (NULL, 'SUSMA S PRADANI', 'operator', 'Operator', 'RDP-749009');
INSERT IGNORE INTO `master_personnels` (`badge_no`, `full_name`, `role`, `job_title`, `default_equipment`) VALUES ('470203', 'SYAH PRIJONIUS', 'operator', 'Operator Dumptruck', 'RDP-549005');
INSERT IGNORE INTO `master_personnels` (`badge_no`, `full_name`, `role`, `job_title`, `default_equipment`) VALUES (NULL, 'SYAHBUDDIN', 'operator', 'Operator', 'RDP-649011');
INSERT IGNORE INTO `master_personnels` (`badge_no`, `full_name`, `role`, `job_title`, `default_equipment`) VALUES (NULL, 'TOMMY EDWARD', 'operator', 'Operator', 'RDP-749053');
INSERT IGNORE INTO `master_personnels` (`badge_no`, `full_name`, `role`, `job_title`, `default_equipment`) VALUES ('470125', 'TRI PUTRA', 'operator', 'Operator Backhoe Loader', 'RDP-749025');
INSERT IGNORE INTO `master_personnels` (`badge_no`, `full_name`, `role`, `job_title`, `default_equipment`) VALUES (NULL, 'TRI SUSANTO', 'operator', 'Operator', 'RDP-349004');
INSERT IGNORE INTO `master_personnels` (`badge_no`, `full_name`, `role`, `job_title`, `default_equipment`) VALUES ('470147', 'UJI DWI NATA', 'operator', 'Operator Compactor Smooth Drum', 'RDP-749040');
INSERT IGNORE INTO `master_personnels` (`badge_no`, `full_name`, `role`, `job_title`, `default_equipment`) VALUES ('470395', 'VIKTOR FRENGKI', 'operator', 'Operator Excavator', 'RDP-749011');
INSERT IGNORE INTO `master_personnels` (`badge_no`, `full_name`, `role`, `job_title`, `default_equipment`) VALUES (NULL, 'WAHYUDI', 'operator', 'Operator', 'RDP-549002');
INSERT IGNORE INTO `master_personnels` (`badge_no`, `full_name`, `role`, `job_title`, `default_equipment`) VALUES ('470165', 'WANDA', 'operator', 'Operator Excavator', 'RDP-749049');
INSERT IGNORE INTO `master_personnels` (`badge_no`, `full_name`, `role`, `job_title`, `default_equipment`) VALUES ('470186', 'WANDERFUL JIMKA', 'operator', 'Operator Dumptruck', 'RDP-549001');
INSERT IGNORE INTO `master_personnels` (`badge_no`, `full_name`, `role`, `job_title`, `default_equipment`) VALUES ('470176', 'YOSEF HAMONANGAN L TOBING', 'operator', 'Operator Focotruck', 'RDP-449002');
INSERT IGNORE INTO `master_personnels` (`badge_no`, `full_name`, `role`, `job_title`, `default_equipment`) VALUES ('470123', 'YUHAR EFENDI', 'operator', 'Operator Compactor Sheep Foot', 'RDP-749036');
INSERT IGNORE INTO `master_personnels` (`badge_no`, `full_name`, `role`, `job_title`, `default_equipment`) VALUES ('470202', 'ZEL VIDRA', 'operator', 'Operator Lowboy', NULL);
INSERT IGNORE INTO `master_personnels` (`badge_no`, `full_name`, `role`, `job_title`, `default_equipment`) VALUES (NULL, 'ZULFIKAR', 'operator', 'Operator', 'RDP-749032');
