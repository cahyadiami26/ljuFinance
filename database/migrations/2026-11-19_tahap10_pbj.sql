-- ---------------------------------------------------------------------
-- Tahap 10 — integrasi Pengadaan Barang & Jasa (PBJ)
--
-- Aplikasi hanya membaca database PBJ; file ini menambah kolom penaut pada
-- PO lokal agar satu rencana PBJ tidak ditarik dua kali. Idempotent.
-- ---------------------------------------------------------------------
SET NAMES utf8mb4;

SET @sql := (SELECT IF(COUNT(*) = 0,
    'ALTER TABLE `purchase_orders` ADD COLUMN `pbj_plan_id` INT UNSIGNED NULL AFTER `ap_invoice_id`',
    'SELECT 1')
  FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'purchase_orders' AND COLUMN_NAME = 'pbj_plan_id');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @sql := (SELECT IF(COUNT(*) = 0,
    'ALTER TABLE `purchase_orders` ADD UNIQUE KEY `uq_po_pbj_plan` (`pbj_plan_id`)',
    'SELECT 1')
  FROM information_schema.STATISTICS
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'purchase_orders' AND INDEX_NAME = 'uq_po_pbj_plan');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
