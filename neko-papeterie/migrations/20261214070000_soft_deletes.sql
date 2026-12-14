ALTER TABLE client ADD COLUMN deleted_at TEXT;
ALTER TABLE article ADD COLUMN deleted_at TEXT;

CREATE INDEX IF NOT EXISTS idx_client_deleted_at ON client (deleted_at);
CREATE INDEX IF NOT EXISTS idx_article_deleted_at ON article (deleted_at);
