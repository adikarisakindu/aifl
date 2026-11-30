-- Migration 004: private client<->freelancer messaging.
-- Apply to existing databases only. Fresh installs from db/coursework.sql
-- already contain these tables; do NOT apply this migration on top.
--
-- Rollback (only if no messages need to be kept):
--   DROP TABLE messages;
--   DROP TABLE conversations;

CREATE TABLE conversations (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  client_id BIGINT UNSIGNED NOT NULL,
  freelancer_id BIGINT UNSIGNED NOT NULL,
  created_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
  updated_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6),
  UNIQUE KEY uq_conversations_pair (client_id, freelancer_id),
  KEY ix_conversations_freelancer (freelancer_id, updated_at, id),
  CONSTRAINT fk_conversations_client FOREIGN KEY (client_id) REFERENCES client_profiles(user_id),
  CONSTRAINT fk_conversations_freelancer FOREIGN KEY (freelancer_id) REFERENCES freelancer_profiles(user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE messages (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  conversation_id BIGINT UNSIGNED NOT NULL,
  sender_id BIGINT UNSIGNED NOT NULL,
  body VARCHAR(2000) NOT NULL,
  read_at DATETIME(6) NULL,
  created_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
  KEY ix_messages_conversation (conversation_id, id),
  KEY ix_messages_unread (conversation_id, sender_id, read_at),
  CONSTRAINT fk_messages_conversation FOREIGN KEY (conversation_id) REFERENCES conversations(id),
  CONSTRAINT fk_messages_sender FOREIGN KEY (sender_id) REFERENCES users(id),
  CONSTRAINT chk_messages_body CHECK (CHAR_LENGTH(body) BETWEEN 1 AND 2000)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;