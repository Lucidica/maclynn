-- Run this ONLY if you already imported the v1 install.sql into a live database
-- and want to keep existing data while moving to the v2 codebase.
-- If you have not gone live yet, just use install.sql instead.

ALTER TABLE participants
  ADD COLUMN claim_token VARCHAR(64) NULL AFTER sort_order,
  ADD COLUMN claimed_at DATETIME NULL AFTER claim_token;

ALTER TABLE comments
  ADD KEY idx_target (target_participant_id);
