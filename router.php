<?php
// PHP 내장 서버(php -S)용 라우터
// /data/ 아래 파일(JSON 등)의 직접 접근만 차단하고, 나머지는 평소대로 처리한다.
// (nginx 환경에서는 nginx/default.conf의 deny 규칙이 같은 역할을 한다)
$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
if (preg_match('#^/+data/#', (string)$path)) {
    http_response_code(403);
    echo 'Forbidden';
    return true;            // 여기서 처리 종료 (차단)
}
return false;              // 그 외 요청은 내장 서버 기본 처리 (정적 파일 서빙 / PHP 실행)
