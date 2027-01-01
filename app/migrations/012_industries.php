<?php
return [
// Industries: created automatically from the categories Google Places returns, or added by hand before a search
"CREATE TABLE IF NOT EXISTS industries (id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,name VARCHAR(120) NOT NULL,keywords VARCHAR(1500) NOT NULL DEFAULT '',auto TINYINT(1) NOT NULL DEFAULT 0,created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,UNIQUE KEY n (name)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
"ALTER TABLE leads ADD industry_id INT UNSIGNED NULL,ADD KEY industry (industry_id)",
"ALTER TABLE proposals ADD industry_id INT UNSIGNED NULL,ADD KEY industry (industry_id)",
fn()=>Industry::install(),
];
