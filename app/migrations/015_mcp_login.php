<?php
// AI tools that connect with "Allow" instead of a key: the tools that asked, and their short-lived tokens (only hashes are stored)
return [
"CREATE TABLE IF NOT EXISTS mcp_clients (id VARCHAR(40) PRIMARY KEY,name VARCHAR(80) NOT NULL DEFAULT '',redirects TEXT NOT NULL,seen_at DATETIME NOT NULL,KEY seen (seen_at)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
"CREATE TABLE IF NOT EXISTS mcp_tokens (hash CHAR(64) PRIMARY KEY,kind VARCHAR(8) NOT NULL,key_id INT UNSIGNED NULL,data TEXT NULL,expires_at DATETIME NOT NULL,used_at DATETIME NULL,KEY conn (key_id),KEY ends (expires_at)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
"ALTER TABLE api_keys ADD COLUMN client_id VARCHAR(40) NULL",
];
