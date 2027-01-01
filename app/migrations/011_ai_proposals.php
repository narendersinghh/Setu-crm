<?php
return [
// Proposals written by the AI: for an industry, or for one business (lead_id). status: '' ready | writing | failed
"ALTER TABLE proposals ADD lead_id INT UNSIGNED NULL,ADD status VARCHAR(10) NOT NULL DEFAULT '',ADD error VARCHAR(400) NOT NULL DEFAULT '',ADD benefits TEXT NULL,ADD faq TEXT NULL,ADD KEY lead_id (lead_id)",
];
