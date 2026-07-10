-- Run this only if you already imported install.sql for v2 before this feature
-- was added, and don't want to re-import from scratch.

ALTER TABLE game_settings
  ADD COLUMN results_released TINYINT(1) NOT NULL DEFAULT 0 AFTER game_active;
