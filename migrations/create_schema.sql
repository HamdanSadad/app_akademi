-- Migrations for schedules and enrollments
CREATE TABLE IF NOT EXISTS `jadwal` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `matakuliah_id` INT NOT NULL,
  `dosen_id` INT DEFAULT NULL,
  `day_of_week` TINYINT NOT NULL, -- 1=Mon .. 7=Sun
  `start_time` TIME NOT NULL,
  `end_time` TIME NOT NULL,
  INDEX(matakuliah_id),
  INDEX(dosen_id)
);

CREATE TABLE IF NOT EXISTS `enrollments` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT NOT NULL,
  `matakuliah_id` INT NOT NULL,
  INDEX(user_id),
  INDEX(matakuliah_id)
);

-- Add file columns to buku (best-effort)
ALTER TABLE buku
  ADD COLUMN IF NOT EXISTS file_path VARCHAR(255) DEFAULT NULL,
  ADD COLUMN IF NOT EXISTS file_name VARCHAR(255) DEFAULT NULL;

-- Add dosen_id to matakuliah if not exists
ALTER TABLE matakuliah
  ADD COLUMN IF NOT EXISTS dosen_id INT DEFAULT NULL;
