<?php

http_response_code(503);
header('Content-Type: text/plain; charset=UTF-8');
header('Cache-Control: no-store');
header('Retry-After: 3600');

echo 'Self-service password recovery is temporarily unavailable. Contact your portal administrator for account assistance.';
exit;
