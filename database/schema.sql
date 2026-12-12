-- ========== 1. ACCOUNTS ==========

-- One row per player
CREATE TABLE users (
  user_id    INT AUTO_INCREMENT PRIMARY KEY,
  username   VARCHAR(30) NOT NULL UNIQUE,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
);

-- Login info, kept separate. The password is stored scrambled (hashed), never as plain text
CREATE TABLE auth_credentials (
  user_id       INT PRIMARY KEY,
  password_hash VARCHAR(255) NOT NULL,
  last_login_at DATETIME NULL,
  FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE
);

-- The name other players see
CREATE TABLE profiles (
  user_id      INT PRIMARY KEY,
  display_name VARCHAR(50) NOT NULL,
  FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE
);

-- Settings the player picks
CREATE TABLE preferences (
  user_id     INT PRIMARY KEY,
  theme_mode  ENUM('day','night') NOT NULL DEFAULT 'night',
  picture_set ENUM('moonlit_village','candlelit_window','frosted_pines') NOT NULL DEFAULT 'moonlit_village',
  board_size  TINYINT NOT NULL DEFAULT 4 CHECK (board_size IN (3,4,6,8,10)),
  FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE
);

-- ========== 2. GAMES ==========

-- Every scrambled board PHP makes
CREATE TABLE puzzles (
  puzzle_id     INT AUTO_INCREMENT PRIMARY KEY,
  board_size    TINYINT NOT NULL CHECK (board_size IN (3,4,6,8,10)),
  level         TINYINT NOT NULL CHECK (level BETWEEN 1 AND 4),
  start_board   TEXT NOT NULL,   -- tiles in order, like "10,2,7,3,6,13,9,0,..." (0 = empty spot)
  solution_path TEXT NOT NULL,   -- the tile moves that undo the scramble
  par           INT NOT NULL,    -- how many scramble slides were used
  created_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
);

-- One row per game played
CREATE TABLE game_sessions (
  session_id    INT AUTO_INCREMENT PRIMARY KEY,
  user_id       INT NOT NULL,
  puzzle_id     INT NOT NULL,
  board_size    TINYINT NOT NULL,
  level         TINYINT NOT NULL,
  picture_set   VARCHAR(30) NOT NULL,
  status        ENUM('in_progress','completed','abandoned') NOT NULL DEFAULT 'in_progress',
  started_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  ended_at      DATETIME NULL,
  moves         INT NULL,
  seconds       INT NULL,
  hints_used    TINYINT NOT NULL DEFAULT 0,
  previews_used TINYINT NOT NULL DEFAULT 0,
  charms_used   TINYINT NOT NULL DEFAULT 0,
  assisted      BOOLEAN NOT NULL DEFAULT FALSE,
  move_log      TEXT NULL,
  FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE,
  FOREIGN KEY (puzzle_id) REFERENCES puzzles(puzzle_id),
  INDEX idx_last3 (user_id, board_size, level, status, ended_at),
  INDEX idx_leaderboard (board_size, level, assisted, status, moves, seconds)
);

-- Each player's current level for each board size
CREATE TABLE skill_levels (
  user_id    INT NOT NULL,
  board_size TINYINT NOT NULL,
  level      TINYINT NOT NULL DEFAULT 2 CHECK (level BETWEEN 1 AND 4),
  PRIMARY KEY (user_id, board_size),
  FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE
);

-- One line every time a level changes
CREATE TABLE skill_history (
  history_id INT AUTO_INCREMENT PRIMARY KEY,
  user_id    INT NOT NULL,
  board_size TINYINT NOT NULL,
  old_level  TINYINT NOT NULL,
  new_level  TINYINT NOT NULL,
  avg_score  DECIMAL(5,2) NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE
);

-- Tracks what players do, which modes are popular, and how fast the API is
CREATE TABLE analytics_events (
  event_id    INT AUTO_INCREMENT PRIMARY KEY,
  user_id     INT NULL,
  event_type  VARCHAR(40) NOT NULL,
  board_size  TINYINT NULL,
  picture_set VARCHAR(30) NULL,
  api_ms      INT NULL,
  created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE SET NULL,
  INDEX idx_type_time (event_type, created_at)
);

-- ========== 3. EXTRAS ==========

-- Festive themes: which theme turns on at which level
CREATE TABLE theme_rules (
  min_level TINYINT PRIMARY KEY,
  theme_key VARCHAR(30) NOT NULL
);

-- The list of gifts that exist
CREATE TABLE gifts (
  gift_id     INT AUTO_INCREMENT PRIMARY KEY,
  code        VARCHAR(30) NOT NULL UNIQUE,
  name        VARCHAR(50) NOT NULL,
  description VARCHAR(255) NOT NULL
);

-- Who earned which gift. The PRIMARY KEY blocks earning the same gift twice
CREATE TABLE user_gifts (
  user_id    INT NOT NULL,
  gift_id    INT NOT NULL,
  session_id INT NULL,
  earned_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (user_id, gift_id),
  FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE,
  FOREIGN KEY (gift_id) REFERENCES gifts(gift_id),
  FOREIGN KEY (session_id) REFERENCES game_sessions(session_id) ON DELETE SET NULL
);

-- Starlight Charm balance. CHECK stops it from ever going below 0
CREATE TABLE user_charms (
  user_id INT PRIMARY KEY,
  balance INT NOT NULL DEFAULT 0 CHECK (balance >= 0),
  FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE
);

-- The story chapters
CREATE TABLE story_chapters (
  chapter_no TINYINT PRIMARY KEY,
  title      VARCHAR(80) NOT NULL,
  body       TEXT NOT NULL
);

-- How far each player has gotten in the story
CREATE TABLE story_progress (
  user_id          INT PRIMARY KEY,
  highest_unlocked TINYINT NOT NULL DEFAULT 1,
  last_read        TINYINT NOT NULL DEFAULT 1,
  FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE
);