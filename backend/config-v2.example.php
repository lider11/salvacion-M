<?php
declare(strict_types=1);
// Copiar fuera de public_html como private/intake-v2-prod.php; completar por entorno.
return [
    'environment'=>'production', 'mode'=>'disabled', 'approved'=>false, 'retention_enabled'=>false,
    'dsn'=>'', 'db_user'=>'', 'db_password'=>'', 'rate_key'=>'', 'qa_key_sha256'=>'',
    'allowed_origin'=>'https://salvacionm.site', 'privacy_version'=>'sm-intake-v2-1.0',
    'per_phone_hour'=>5, 'per_network_hour'=>30,
];
