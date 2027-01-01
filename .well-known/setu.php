<?php
// Tells AI tools where to sign in. Opened through the .htaccess in this folder
require dirname(__DIR__).'/app/bootstrap.php';
McpLogin::serve();
