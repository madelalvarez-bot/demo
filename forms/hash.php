<?php
echo "Admin password (1234): " . password_hash('1234', PASSWORD_DEFAULT) . "\n";
echo "User password (user123): " . password_hash('user123', PASSWORD_DEFAULT) . "\n";
//dont mind this
?> 