-- © 2026 NullTack — nulltack.com
-- For authorised use only. See LICENSE.
--
-- NullTack File Inclusion Lab — SQLite schema v1
-- Applied by bin/install.php. Module and task IDs are strings owned by the
-- content catalogue (modules/labNN/module.json); the database stores state only.

PRAGMA foreign_keys = ON;

CREATE TABLE IF NOT EXISTS schema_version (
    version     INTEGER NOT NULL PRIMARY KEY,
    applied_at  TEXT    NOT NULL DEFAULT (strftime('%Y-%m-%dT%H:%M:%SZ','now'))
);

CREATE TABLE IF NOT EXISTS profiles (
    id          INTEGER PRIMARY KEY AUTOINCREMENT,
    name        TEXT    NOT NULL UNIQUE
                CHECK (length(name) BETWEEN 1 AND 40),
    created_at  TEXT    NOT NULL DEFAULT (strftime('%Y-%m-%dT%H:%M:%SZ','now'))
);

-- One row per (profile, module, task). Status machine:
-- available -> attempted -> completed (locked is derived, not stored)
CREATE TABLE IF NOT EXISTS task_progress (
    profile_id    INTEGER NOT NULL REFERENCES profiles(id) ON DELETE CASCADE,
    module_id     TEXT    NOT NULL CHECK (module_id GLOB '0[1-8]'),
    task_id       TEXT    NOT NULL CHECK (length(task_id) BETWEEN 1 AND 16),
    status        TEXT    NOT NULL DEFAULT 'available'
                  CHECK (status IN ('available','attempted','completed')),
    attempts      INTEGER NOT NULL DEFAULT 0 CHECK (attempts >= 0),
    hints_used    INTEGER NOT NULL DEFAULT 0 CHECK (hints_used BETWEEN 0 AND 3),
    score         INTEGER NOT NULL DEFAULT 0 CHECK (score >= 0),
    max_score     INTEGER NOT NULL DEFAULT 0 CHECK (max_score >= 0),
    completed_at  TEXT,
    updated_at    TEXT    NOT NULL DEFAULT (strftime('%Y-%m-%dT%H:%M:%SZ','now')),
    PRIMARY KEY (profile_id, module_id, task_id)
);

CREATE TABLE IF NOT EXISTS hint_reveals (
    profile_id   INTEGER NOT NULL REFERENCES profiles(id) ON DELETE CASCADE,
    module_id    TEXT    NOT NULL,
    task_id      TEXT    NOT NULL,
    level        INTEGER NOT NULL CHECK (level BETWEEN 1 AND 3),
    revealed_at  TEXT    NOT NULL DEFAULT (strftime('%Y-%m-%dT%H:%M:%SZ','now')),
    PRIMARY KEY (profile_id, module_id, task_id, level)
);

-- Every submission, kept for self-review. Always rendered escaped.
CREATE TABLE IF NOT EXISTS attempts (
    id           INTEGER PRIMARY KEY AUTOINCREMENT,
    profile_id   INTEGER NOT NULL REFERENCES profiles(id) ON DELETE CASCADE,
    module_id    TEXT    NOT NULL,
    task_id      TEXT    NOT NULL,
    submitted    TEXT    NOT NULL CHECK (length(submitted) <= 512),
    correct      INTEGER NOT NULL CHECK (correct IN (0,1)),
    created_at   TEXT    NOT NULL DEFAULT (strftime('%Y-%m-%dT%H:%M:%SZ','now'))
);
CREATE INDEX IF NOT EXISTS ix_attempts_task
    ON attempts (profile_id, module_id, task_id, created_at);

-- Playground history; the service prunes to the newest 50 per profile.
CREATE TABLE IF NOT EXISTS playground_runs (
    id            INTEGER PRIMARY KEY AUTOINCREMENT,
    profile_id    INTEGER NOT NULL REFERENCES profiles(id) ON DELETE CASCADE,
    sim_profile   TEXT    NOT NULL CHECK (length(sim_profile) <= 64),
    os_model      TEXT    NOT NULL CHECK (os_model IN ('linux','windows')),
    input         TEXT    NOT NULL CHECK (length(input) <= 512),
    outcome       TEXT    NOT NULL CHECK (outcome IN (
                      'read','would_execute','blocked_by_filter','blocked_by_ini',
                      'not_found','permission_denied','php_error')),
    resolved_path TEXT             CHECK (resolved_path IS NULL OR length(resolved_path) <= 1024),
    created_at    TEXT    NOT NULL DEFAULT (strftime('%Y-%m-%dT%H:%M:%SZ','now'))
);
CREATE INDEX IF NOT EXISTS ix_playground_profile
    ON playground_runs (profile_id, id DESC);

CREATE TABLE IF NOT EXISTS assessment_attempts (
    id           INTEGER PRIMARY KEY AUTOINCREMENT,
    profile_id   INTEGER NOT NULL REFERENCES profiles(id) ON DELETE CASCADE,
    seed         INTEGER NOT NULL,
    started_at   TEXT    NOT NULL DEFAULT (strftime('%Y-%m-%dT%H:%M:%SZ','now')),
    finished_at  TEXT,
    score        INTEGER CHECK (score IS NULL OR score >= 0),
    max_score    INTEGER CHECK (max_score IS NULL OR max_score >= 0)
);

CREATE TABLE IF NOT EXISTS assessment_answers (
    attempt_id    INTEGER NOT NULL REFERENCES assessment_attempts(id) ON DELETE CASCADE,
    question_id   TEXT    NOT NULL CHECK (length(question_id) <= 32),
    module_id     TEXT    NOT NULL CHECK (module_id GLOB '0[1-8]'),
    answer        TEXT    NOT NULL CHECK (length(answer) <= 256),  -- option IDs / line numbers, comma-separated
    correct       INTEGER NOT NULL CHECK (correct IN (0,1)),
    answered_at   TEXT    NOT NULL DEFAULT (strftime('%Y-%m-%dT%H:%M:%SZ','now')),
    PRIMARY KEY (attempt_id, question_id)
);

CREATE TABLE IF NOT EXISTS settings (
    key    TEXT NOT NULL PRIMARY KEY CHECK (length(key) <= 64),
    value  TEXT NOT NULL CHECK (length(value) <= 1024)
);

INSERT OR IGNORE INTO schema_version (version) VALUES (1);
INSERT OR IGNORE INTO profiles (name) VALUES ('student');
