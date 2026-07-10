CREATE TABLE IF NOT EXISTS participants (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL UNIQUE,
  active TINYINT(1) NOT NULL DEFAULT 1,
  sort_order INT NOT NULL DEFAULT 0,
  claim_token VARCHAR(64) NULL,
  claimed_at DATETIME NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS game_settings (
  id INT PRIMARY KEY DEFAULT 1,
  title VARCHAR(150) NOT NULL DEFAULT 'Pass The Paper',
  pin VARCHAR(50) NOT NULL DEFAULT 'SAD2026',
  timer_seconds INT NOT NULL DEFAULT 15,
  anonymous_mode TINYINT(1) NOT NULL DEFAULT 1,
  allow_skip TINYINT(1) NOT NULL DEFAULT 1,
  game_active TINYINT(1) NOT NULL DEFAULT 1,
  results_released TINYINT(1) NOT NULL DEFAULT 0,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS comments (
  id INT AUTO_INCREMENT PRIMARY KEY,
  author_participant_id INT NOT NULL,
  target_participant_id INT NOT NULL,
  comment_text VARCHAR(160) NOT NULL DEFAULT '',
  skipped TINYINT(1) NOT NULL DEFAULT 0,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY unique_author_target (author_participant_id, target_participant_id),
  KEY idx_target (target_participant_id),
  CONSTRAINT fk_comments_author FOREIGN KEY (author_participant_id) REFERENCES participants(id) ON DELETE CASCADE,
  CONSTRAINT fk_comments_target FOREIGN KEY (target_participant_id) REFERENCES participants(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO game_settings (id, title, pin, timer_seconds, anonymous_mode, allow_skip, game_active)
VALUES (1, 'Pass The Paper', 'SAD2026', 15, 1, 1, 1)
ON DUPLICATE KEY UPDATE id = id;

INSERT INTO participants (name, active, sort_order) VALUES
('Ugo',1,1),('Mariana',1,2),('Maria',1,3),('Ali',1,4),('Diana',1,5),('Claudia',1,6),('Rebecca',1,7),('Anastasia',1,8),('Joe',1,9),('Simone',1,10),('Simion',1,11),('Jamal',1,12),('Sean',1,13),('Kunle',1,14),('Mike',1,15),('Andriy',1,16),('Valentyna',1,17),('Olha',1,18),('Gozde',1,19),('Edo',1,20),('Olena',1,21),('Parinaz',1,22),('Larissa',1,23),('Thomas',1,24)
ON DUPLICATE KEY UPDATE active = VALUES(active), sort_order = VALUES(sort_order);
