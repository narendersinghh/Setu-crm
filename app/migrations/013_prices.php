<?php
return [
// Prices per industry and per business. NULL = not set (the next price in the order is used), 0 is a real price
"ALTER TABLE industries ADD price DECIMAL(12,2) NULL,ADD yearly DECIMAL(12,2) NULL,ADD customer_value DECIMAL(12,2) NULL",
"ALTER TABLE leads ADD price DECIMAL(12,2) NULL,ADD price_yearly DECIMAL(12,2) NULL",
];
