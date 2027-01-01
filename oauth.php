<?php
// Sign-in for AI tools: the "Allow" screen and the exchange behind it. See app/lib/McpLogin.php
require __DIR__.'/app/bootstrap.php';
Migrator::auto();
McpLogin::serve();
