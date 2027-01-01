<?php
return [
// Proposal library: one proposal per industry or offer, matched to each business automatically
"CREATE TABLE IF NOT EXISTS proposals (id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,kind VARCHAR(12) NOT NULL DEFAULT 'website',name VARCHAR(190) NOT NULL,industry VARCHAR(120) NOT NULL DEFAULT '',keywords VARCHAR(800) NOT NULL DEFAULT '',fit VARCHAR(12) NOT NULL DEFAULT '',headline VARCHAR(250) NOT NULL DEFAULT '',intro TEXT NULL,pages TEXT NULL,features TEXT NULL,timeline VARCHAR(120) NOT NULL DEFAULT '',price DECIMAL(12,2) NULL,yearly DECIMAL(12,2) NULL,customer_value DECIMAL(12,2) NULL,close_rate DECIMAL(5,2) NULL,samples TEXT NULL,pdf VARCHAR(190) NOT NULL DEFAULT '',active TINYINT(1) NOT NULL DEFAULT 1,is_default TINYINT(1) NOT NULL DEFAULT 0,seed VARCHAR(40) NOT NULL DEFAULT '',sent INT UNSIGNED NOT NULL DEFAULT 0,views INT UNSIGNED NOT NULL DEFAULT 0,created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,KEY k (kind,active)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
// Chosen proposal of a business: NULL = best match, 0 = none
"ALTER TABLE leads ADD proposal_id INT NULL,ADD proposal_viewed_at DATETIME NULL",
// Keys for AI tools (MCP). Only a hash of the key is stored
"CREATE TABLE IF NOT EXISTS api_keys (id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,name VARCHAR(120) NOT NULL,hash CHAR(64) NOT NULL,hint VARCHAR(12) NOT NULL DEFAULT '',scopes VARCHAR(120) NOT NULL DEFAULT 'read',user_id INT UNSIGNED NULL,calls INT UNSIGNED NOT NULL DEFAULT 0,last_used DATETIME NULL,created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,UNIQUE KEY h (hash)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
fn()=>Proposal::seed(),
];
