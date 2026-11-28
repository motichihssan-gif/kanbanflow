-- KanbanFlow - Phase 1 (PHP natif) - Schéma MySQL
CREATE DATABASE IF NOT EXISTS kanbanflow CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE kanbanflow;

DROP TABLE IF EXISTS comments;
DROP TABLE IF EXISTS tasks;
DROP TABLE IF EXISTS project_columns;
DROP TABLE IF EXISTS project_user;
DROP TABLE IF EXISTS projects;
DROP TABLE IF EXISTS users;

CREATE TABLE users (
  id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name          VARCHAR(100)  NOT NULL,
  email         VARCHAR(190)  NOT NULL UNIQUE,
  password_hash VARCHAR(255)  NOT NULL,
  avatar_path   VARCHAR(255) NULL,
  created_at    TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE projects (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name        VARCHAR(150) NOT NULL,
  description TEXT NULL,
  start_date  DATE NULL,
  end_date    DATE NULL,
  owner_id    INT UNSIGNED NOT NULL,
  created_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_projects_owner FOREIGN KEY (owner_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Table pivot : appartenance + rôle dans le projet
CREATE TABLE project_user (
  project_id INT UNSIGNED NOT NULL,
  user_id    INT UNSIGNED NOT NULL,
  role       ENUM('admin','member') NOT NULL DEFAULT 'member',
  joined_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (project_id, user_id),
  CONSTRAINT fk_pu_project FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE CASCADE,
  CONSTRAINT fk_pu_user    FOREIGN KEY (user_id)    REFERENCES users(id)    ON DELETE CASCADE
) ENGINE=InnoDB;

-- Colonnes du Kanban (personnalisables par projet)
CREATE TABLE project_columns (
  id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  project_id INT UNSIGNED NOT NULL,
  name       VARCHAR(60) NOT NULL,
  position   INT NOT NULL DEFAULT 0,
  is_done    TINYINT(1) NOT NULL DEFAULT 0,  -- 1 = colonne "terminé" (sert aux statistiques)
  CONSTRAINT fk_col_project FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE tasks (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  project_id  INT UNSIGNED NOT NULL,
  column_id   INT UNSIGNED NOT NULL,
  title       VARCHAR(200) NOT NULL,
  description TEXT NULL,
  deadline    DATE NULL,
  priority    ENUM('basse','moyenne','haute') NOT NULL DEFAULT 'moyenne',
  assigned_to INT UNSIGNED NULL,
  created_by  INT UNSIGNED NOT NULL,
  position    INT NOT NULL DEFAULT 0,
  created_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_task_project  FOREIGN KEY (project_id)  REFERENCES projects(id)         ON DELETE CASCADE,
  CONSTRAINT fk_task_column   FOREIGN KEY (column_id)   REFERENCES project_columns(id)  ON DELETE RESTRICT,
  CONSTRAINT fk_task_assignee FOREIGN KEY (assigned_to) REFERENCES users(id)            ON DELETE SET NULL,
  CONSTRAINT fk_task_creator  FOREIGN KEY (created_by)  REFERENCES users(id)            ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE comments (
  id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  task_id    INT UNSIGNED NOT NULL,
  user_id    INT UNSIGNED NOT NULL,
  content    TEXT NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_com_task FOREIGN KEY (task_id) REFERENCES tasks(id) ON DELETE CASCADE,
  CONSTRAINT fk_com_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE INDEX idx_tasks_project ON tasks(project_id, column_id, position);
CREATE INDEX idx_tasks_assignee ON tasks(project_id, assigned_to);
CREATE INDEX idx_columns_project_position ON project_columns(project_id, position);
CREATE INDEX idx_comments_task_created ON comments(task_id, created_at);


CREATE TABLE notifications (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  type VARCHAR(40) NOT NULL DEFAULT 'task_assigned',
  title VARCHAR(180) NOT NULL,
  message VARCHAR(500) NOT NULL,
  link VARCHAR(255) NULL,
  is_read TINYINT(1) NOT NULL DEFAULT 0,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_notifications_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  INDEX idx_notifications_user_read (user_id, is_read, created_at),
  INDEX idx_notifications_user_created (user_id, created_at)
) ENGINE=InnoDB;
