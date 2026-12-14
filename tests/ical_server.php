<?php

date_default_timezone_set('Europe/Paris');
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
if (preg_match('#^/redirect/(\d+)$#', $path, $match)) {
    $remaining = (int) $match[1];
    header('Location: ' . ($remaining > 1 ? '/redirect/' . ($remaining - 1) : '/calendar'), true, 302);
    return;
}
if ($path === '/other-protocol') {
    header('Location: file:///etc/passwd', true, 302);
    return;
}
if ($path === '/large') {
    echo str_repeat('x', 2097153);
    return;
}
if ($path === '/invalid') {
    echo 'invalid calendar';
    return;
}
if ($path !== '/calendar') {
    http_response_code(404);
    return;
}
$today = date('Ymd');
header('Content-Type: text/calendar; charset=utf-8');
echo "BEGIN:VCALENDAR\nBEGIN:VEVENT\nDTSTART;VALUE=DATE:$today\nDURATION:P1D\nSUMMARY:Télétra\n vail\nEND:VEVENT\nEND:VCALENDAR\n";
