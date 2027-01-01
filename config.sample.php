<?php
// install.php creates config.php automatically. Use this only for manual setup.
// Optional: 'allow_private_hosts'=>['10.0.0.5'] lets Setu call an own AI, voice, WhatsApp or webhook server in the local network.
return ['db'=>['host'=>'localhost','port'=>3306,'name'=>'setu','user'=>'setu','pass'=>'change-me'],'app_key'=>'generate-a-64-char-random-hex-string','url'=>'https://leads.example.com','debug'=>false];
