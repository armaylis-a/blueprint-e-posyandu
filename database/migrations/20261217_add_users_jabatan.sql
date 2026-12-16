USE `e_posyandu_mvp`;

SET @users_jabatan_exists = (
  SELECT COUNT(*)
  FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE()
    AND TABLE_NAME = 'users'
    AND COLUMN_NAME = 'jabatan'
);

SET @users_jabatan_ddl = IF(
  @users_jabatan_exists = 0,
  'ALTER TABLE `users` ADD COLUMN `jabatan` ENUM(''ketua'',''anggota'') NULL DEFAULT ''anggota'' AFTER `role`',
  'SELECT ''Kolom users.jabatan sudah tersedia'' AS migration_status'
);

PREPARE users_jabatan_statement FROM @users_jabatan_ddl;
EXECUTE users_jabatan_statement;
DEALLOCATE PREPARE users_jabatan_statement;

UPDATE `users`
SET `role` = 'kader',
    `jabatan` = 'ketua'
WHERE `username` = 'titik' AND `is_active` = 1;
