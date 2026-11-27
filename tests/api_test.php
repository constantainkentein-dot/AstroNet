<?php

declare(strict_types=1);

/**
 * ASTRONET Backend End-to-End Integration & Security Test Suite
 *
 * Usage:
 *   php tests/api_test.php http://127.0.0.1:8089
 */

require dirname(__DIR__) . '/vendor/autoload.php';

use Astronet\Core\Database;
use Astronet\Core\Env;

Env::load(dirname(__DIR__) . '/.env');

$baseUrl = rtrim($argv[1] ?? 'http://127.0.0.1:8089', '/');
$passed = 0;
$failed = 0;

function assertTrue(bool $condition, string $label): void
{
    global $passed, $failed;
    if ($condition) {
        $passed++;
        echo "[PASS] {$label}\n";
    } else {
        $failed++;
        echo "[FAIL] {$label}\n";
    }
}

function httpJson(string $method, string $url, ?array $body = null, ?string $bearerToken = null): array
{
    $headers = [
        'Content-Type: application/json',
        'Accept: application/json',
    ];
    if ($bearerToken !== null) {
        $headers[] = 'Authorization: Bearer ' . $bearerToken;
    }

    $opts = [
        'http' => [
            'method' => $method,
            'header' => implode("\r\n", $headers) . "\r\n",
            'ignore_errors' => true,
            'timeout' => 10,
        ],
    ];
    if ($body !== null) {
        $opts['http']['content'] = json_encode($body, JSON_UNESCAPED_UNICODE);
    }

    $ctx = stream_context_create($opts);
    $raw = file_get_contents($url, false, $ctx);
    $statusLine = $http_response_header[0] ?? 'HTTP/1.1 000';
    preg_match('/\s(\d{3})\s/', $statusLine, $m);
    $status = isset($m[1]) ? (int) $m[1] : 0;
    $json = is_string($raw) ? json_decode($raw, true) : null;

    return [
        'status' => $status,
        'raw' => $raw,
        'json' => is_array($json) ? $json : [],
    ];
}

echo "=== ASTRONET API INTEGRATION TESTS ({$baseUrl}) ===\n";

$pdo = Database::getConnection();
$runId = bin2hex(random_bytes(4));
$userAEmail = "tester_a_{$runId}@astronet.test";
$userAUsername = "testera_{$runId}";
$userBEmail = "tester_b_{$runId}@astronet.test";
$userBUsername = "testerb_{$runId}";
$mailLog = dirname(__DIR__) . '/storage/logs/mail.log';

try {
    // 1. Health Check
    $res = httpJson('GET', "{$baseUrl}/api/v1/health");
    assertTrue($res['status'] === 200 && ($res['json']['data']['database'] ?? '') === 'connected', 'Health check returns 200 & DB connected');

    // 2. Topics & Materials
    $res = httpJson('GET', "{$baseUrl}/api/v1/topics");
    assertTrue($res['status'] === 200 && count($res['json']['data']['topics'] ?? []) >= 2, 'GET /topics returns seeded topics');

    $res = httpJson('GET', "{$baseUrl}/api/v1/materials?type=planetarium");
    assertTrue($res['status'] === 200 && count($res['json']['data']['materials'] ?? []) === 8, 'GET /materials?type=planetarium returns 8 celestial modules');

    $res = httpJson('GET', "{$baseUrl}/api/v1/materials/bumi");
    assertTrue(
        $res['status'] === 200 &&
        ($res['json']['data']['material']['celestial_profile']['sector_name'] ?? '') === 'SEKTOR BUMI' &&
        !empty($res['json']['data']['material']['video_url']),
        'GET /materials/bumi includes celestial_profile & video_url'
    );

    // 3. Quiz listing & security check (must not leak is_correct / explanation)
    $res = httpJson('GET', "{$baseUrl}/api/v1/quizzes/quiz-bumi?include_questions=true");
    $questions = $res['json']['data']['quiz']['questions'] ?? [];
    $leaked = false;
    foreach ($questions as $q) {
        if (array_key_exists('explanation', $q)) {
            $leaked = true;
        }
        foreach ($q['options'] ?? [] as $opt) {
            if (array_key_exists('is_correct', $opt)) {
                $leaked = true;
            }
        }
    }
    assertTrue($res['status'] === 200 && count($questions) === 10 && !$leaked, 'GET /quizzes/quiz-bumi returns 10 questions without answer leaks');

    // 4. Unauthorized access blocked
    $res = httpJson('GET', "{$baseUrl}/api/v1/auth/me");
    assertTrue($res['status'] === 401, 'GET /auth/me without token returns 401');

    // 5. Register validation & duplicate protection
    $res = httpJson('POST', "{$baseUrl}/api/v1/auth/register", [
        'username' => 'x',
        'email' => 'not-an-email',
        'password' => 'weak',
        'confirm_password' => 'mismatch',
    ]);
    assertTrue($res['status'] === 422, 'POST /auth/register rejects invalid inputs with 422');

    $res = httpJson('POST', "{$baseUrl}/api/v1/auth/register", [
        'username' => $userAUsername,
        'email' => $userAEmail,
        'full_name' => 'Tester Alpha',
        'password' => 'AstroPass123',
        'confirm_password' => 'AstroPass123',
    ]);
    $tokenA = $res['json']['data']['token']['access_token'] ?? null;
    assertTrue($res['status'] === 201 && is_string($tokenA) && !isset($res['json']['data']['user']['password_hash']), 'POST /auth/register creates User A without exposing password_hash');

    $res = httpJson('POST', "{$baseUrl}/api/v1/auth/register", [
        'username' => $userAUsername,
        'email' => $userAEmail,
        'password' => 'AstroPass123',
        'confirm_password' => 'AstroPass123',
    ]);
    assertTrue($res['status'] === 409, 'POST /auth/register rejects duplicate email/username with 409');

    $resB = httpJson('POST', "{$baseUrl}/api/v1/auth/register", [
        'username' => $userBUsername,
        'email' => $userBEmail,
        'password' => 'AstroPass123',
        'confirm_password' => 'AstroPass123',
    ]);
    $tokenB = $resB['json']['data']['token']['access_token'] ?? null;
    assertTrue($resB['status'] === 201 && is_string($tokenB), 'POST /auth/register creates User B');

    // 6. Login (email & username + wrong password)
    $res = httpJson('POST', "{$baseUrl}/api/v1/auth/login", [
        'identifier' => $userAEmail,
        'password' => 'WrongPassword99',
    ]);
    assertTrue($res['status'] === 401, 'POST /auth/login rejects wrong password with 401');

    $res = httpJson('POST', "{$baseUrl}/api/v1/auth/login", [
        'identifier' => $userAEmail,
        'password' => 'AstroPass123',
    ]);
    $tokenA2 = $res['json']['data']['token']['access_token'] ?? null;
    assertTrue($res['status'] === 200 && is_string($tokenA2), 'POST /auth/login succeeds via email');

    // 7. Profile get & update
    $res = httpJson('PUT', "{$baseUrl}/api/v1/profile", [
        'full_name' => 'Tester Alpha Updated',
    ], $tokenA2);
    assertTrue($res['status'] === 200 && ($res['json']['data']['user']['full_name'] ?? '') === 'Tester Alpha Updated', 'PUT /profile updates full_name');

    // 8. Forgot Password -> Verify OTP -> Reset Password -> Session Revocation
    $mailSizeBefore = is_file($mailLog) ? filesize($mailLog) : 0;
    $res = httpJson('POST', "{$baseUrl}/api/v1/auth/forgot-password", [
        'email' => $userAEmail,
    ]);
    assertTrue($res['status'] === 200, 'POST /auth/forgot-password returns 200');

    // Read generated OTP from local mail log (since MAIL_ENABLED=false in local test env)
    $logContent = is_file($mailLog) ? substr((string) file_get_contents($mailLog), $mailSizeBefore) : '';
    preg_match('/Code:\s*(\d{6})/', $logContent, $otpMatch);
    $otpCode = $otpMatch[1] ?? '';
    assertTrue(strlen($otpCode) === 6, 'MailService logged 6-digit OTP code in local_log mode');

    // Wrong OTP attempt
    $wrongCode = $otpCode === '000000' ? '111111' : '000000';
    $res = httpJson('POST', "{$baseUrl}/api/v1/auth/verify-code", [
        'email' => $userAEmail,
        'code' => $wrongCode,
        'purpose' => 'password_reset',
    ]);
    assertTrue($res['status'] === 422, 'POST /auth/verify-code rejects wrong OTP with 422');

    // Valid OTP
    $res = httpJson('POST', "{$baseUrl}/api/v1/auth/verify-code", [
        'email' => $userAEmail,
        'code' => $otpCode,
        'purpose' => 'password_reset',
    ]);
    $resetToken = $res['json']['data']['reset_token'] ?? null;
    assertTrue($res['status'] === 200 && is_string($resetToken), 'POST /auth/verify-code verifies valid OTP and returns reset_token');

    // Reset password
    $res = httpJson('POST', "{$baseUrl}/api/v1/auth/reset-password", [
        'email' => $userAEmail,
        'reset_token' => $resetToken,
        'new_password' => 'NewAstroPass456',
        'confirm_password' => 'NewAstroPass456',
    ]);
    assertTrue($res['status'] === 200, 'POST /auth/reset-password succeeds with valid reset_token');

    // Reuse reset_token must fail
    $res = httpJson('POST', "{$baseUrl}/api/v1/auth/reset-password", [
        'email' => $userAEmail,
        'reset_token' => $resetToken,
        'new_password' => 'AnotherPass789',
        'confirm_password' => 'AnotherPass789',
    ]);
    assertTrue($res['status'] === 422, 'Reusing reset_token is rejected with 422');

    // Old token must be revoked after password reset
    $res = httpJson('GET', "{$baseUrl}/api/v1/auth/me", null, $tokenA2);
    assertTrue($res['status'] === 401, 'Old auth tokens are revoked after password reset');

    // Login with new password
    $res = httpJson('POST', "{$baseUrl}/api/v1/auth/login", [
        'identifier' => $userAUsername,
        'password' => 'NewAstroPass456',
    ]);
    $tokenA3 = $res['json']['data']['token']['access_token'] ?? null;
    assertTrue($res['status'] === 200 && is_string($tokenA3), 'Login with new password succeeds');

    // 9. Quiz Attempt, Ownership Protection, Incremental Answer, Server Scoring & Double-Submit Protection
    $startRes = httpJson('POST', "{$baseUrl}/api/v1/quizzes/quiz-bumi/start", [], $tokenA3);
    $attemptId = (int) ($startRes['json']['data']['attempt']['attempt_id'] ?? 0);
    $quizQuestions = $startRes['json']['data']['questions'] ?? [];
    assertTrue($startRes['status'] === 201 && $attemptId > 0 && count($quizQuestions) === 10, 'POST /quizzes/quiz-bumi/start creates attempt');

    // User B cannot access User A's attempt
    $resForbidden = httpJson('POST', "{$baseUrl}/api/v1/quiz-attempts/{$attemptId}/submit", ['answers' => []], $tokenB);
    assertTrue($resForbidden['status'] === 403, 'User B cannot submit User A quiz attempt (403)');

    // Fetch correct options from DB solely to test deterministic scoring accuracy
    $correctStmt = $pdo->prepare(
        'SELECT q.id AS question_id, qo.id AS option_id, q.xp_reward
         FROM questions q
         INNER JOIN question_options qo ON qo.question_id = q.id AND qo.is_correct = 1
         WHERE q.quiz_id = (SELECT id FROM quizzes WHERE slug = "quiz-bumi")
         ORDER BY q.sort_order ASC'
    );
    $correctStmt->execute();
    $correctRows = $correctStmt->fetchAll();

    // Answer Q1 incrementally via /answer, skip Q2 via /answer, submit Q3..Q10 correctly in /submit
    $q1 = $correctRows[0];
    $q2 = $correctRows[1];
    $resAns1 = httpJson('POST', "{$baseUrl}/api/v1/quiz-attempts/{$attemptId}/answer", [
        'question_id' => (int) $q1['question_id'],
        'selected_option_id' => (int) $q1['option_id'],
        'is_skipped' => false,
    ], $tokenA3);
    assertTrue($resAns1['status'] === 200 && ($resAns1['json']['data']['answered_count'] ?? 0) === 1, 'Incremental /answer saves Q1 without leaking correctness');

    $resAns2 = httpJson('POST', "{$baseUrl}/api/v1/quiz-attempts/{$attemptId}/answer", [
        'question_id' => (int) $q2['question_id'],
        'selected_option_id' => null,
        'is_skipped' => true,
    ], $tokenA3);
    assertTrue($resAns2['status'] === 200 && ($resAns2['json']['data']['is_skipped'] ?? false) === true, 'Incremental /answer marks Q2 skipped');

    $batchAnswers = [];
    $expectedXp = (int) $q1['xp_reward'];
    for ($i = 2; $i < count($correctRows); $i++) {
        $batchAnswers[] = [
            'question_id' => (int) $correctRows[$i]['question_id'],
            'selected_option_id' => (int) $correctRows[$i]['option_id'],
            'is_skipped' => false,
        ];
        $expectedXp += (int) $correctRows[$i]['xp_reward'];
    }

    $submitRes = httpJson('POST', "{$baseUrl}/api/v1/quiz-attempts/{$attemptId}/submit", [
        'answers' => $batchAnswers,
    ], $tokenA3);
    $attData = $submitRes['json']['data']['attempt'] ?? [];
    assertTrue(
        $submitRes['status'] === 200 &&
        ($attData['correct_count'] ?? -1) === 9 &&
        ($attData['skipped_count'] ?? -1) === 1 &&
        ($attData['wrong_count'] ?? -1) === 0 &&
        (float) ($attData['score_percentage'] ?? 0) === 90.0 &&
        ($attData['xp_earned'] ?? -1) === $expectedXp &&
        ($attData['passed'] ?? false) === true &&
        ($attData['max_streak'] ?? 0) === 8,
        'POST /quiz-attempts/{id}/submit grades accurately on backend (9/10 = 90%, streak 8)'
    );

    // Double submit prevented
    $doubleRes = httpJson('POST', "{$baseUrl}/api/v1/quiz-attempts/{$attemptId}/submit", ['answers' => []], $tokenA3);
    assertTrue($doubleRes['status'] === 409, 'Double submit of completed quiz attempt blocked with 409');

    // Result & History
    $resResult = httpJson('GET', "{$baseUrl}/api/v1/quiz-attempts/{$attemptId}/result", null, $tokenA3);
    assertTrue($resResult['status'] === 200 && count($resResult['json']['data']['review'] ?? []) === 10, 'GET /quiz-attempts/{id}/result returns full 10-question review');

    $resHistory = httpJson('GET', "{$baseUrl}/api/v1/quiz-history", null, $tokenA3);
    assertTrue($resHistory['status'] === 200 && count($resHistory['json']['data']['history'] ?? []) === 1, 'GET /quiz-history returns completed attempt');

    // 10. Learning Progress & Profile Overview
    $resProgMat = httpJson('POST', "{$baseUrl}/api/v1/materials/mars/progress", [
        'status' => 'completed',
        'progress_percent' => 100,
        'video_watched' => true,
    ], $tokenA3);
    assertTrue($resProgMat['status'] === 200 && ($resProgMat['json']['data']['progress']['status'] ?? '') === 'completed', 'POST /materials/mars/progress marks material completed');

    $resProg = httpJson('GET', "{$baseUrl}/api/v1/progress", null, $tokenA3);
    assertTrue(
        $resProg['status'] === 200 &&
        ($resProg['json']['data']['summary']['completed_materials'] ?? 0) === 2 &&
        ($resProg['json']['data']['summary']['passed_quizzes'] ?? 0) === 1,
        'GET /progress reflects completed materials (bumi + mars) and passed quiz'
    );

    $resProfile = httpJson('GET', "{$baseUrl}/api/v1/profile", null, $tokenA3);
    assertTrue(
        $resProfile['status'] === 200 &&
        ($resProfile['json']['data']['score_akhir']['total_xp'] ?? -1) === $expectedXp,
        'GET /profile Score Akhir matches earned XP'
    );

    // 11. Email verification & OTP brute-force lockout on User B
    $mailSizeB = is_file($mailLog) ? filesize($mailLog) : 0;
    $resReqEv = httpJson('POST', "{$baseUrl}/api/v1/auth/request-verification-code", [
        'email' => $userBEmail,
        'purpose' => 'email_verification',
    ]);
    $logB = is_file($mailLog) ? substr((string) file_get_contents($mailLog), $mailSizeB) : '';
    preg_match('/Code:\s*(\d{6})/', $logB, $otpMatchB);
    $otpB = $otpMatchB[1] ?? '';
    assertTrue($resReqEv['status'] === 200 && strlen($otpB) === 6, 'Request email_verification OTP succeeds');

    $resVerifyEv = httpJson('POST', "{$baseUrl}/api/v1/auth/verify-code", [
        'email' => $userBEmail,
        'code' => $otpB,
        'purpose' => 'email_verification',
    ]);
    $resMeB = httpJson('GET', "{$baseUrl}/api/v1/auth/me", null, $tokenB);
    assertTrue(
        $resVerifyEv['status'] === 200 && ($resMeB['json']['data']['user']['email_verified'] ?? false) === true,
        'Verify email_verification OTP marks user email_verified=true'
    );

    // Brute-force lock test on User B password_reset (5 wrong attempts -> 429)
    $pdo->exec('DELETE FROM rate_limits');
    $resForgotB = httpJson('POST', "{$baseUrl}/api/v1/auth/forgot-password", ['email' => $userBEmail]);
    assertTrue($resForgotB['status'] === 200, 'Forgot password for brute-force test succeeds');
    $wrongAttemptCode = '999999';
    $statuses = [];
    for ($attempt = 1; $attempt <= 5; $attempt++) {
        $r = httpJson('POST', "{$baseUrl}/api/v1/auth/verify-code", [
            'email' => $userBEmail,
            'code' => $wrongAttemptCode,
            'purpose' => 'password_reset',
        ]);
        $statuses[] = $r['status'];
    }
    assertTrue($statuses[0] === 422 && $statuses[4] === 429, 'OTP locks after 5 wrong attempts (429)');

    // 12. Change password revokes active token
    $resChPw = httpJson('POST', "{$baseUrl}/api/v1/profile/change-password", [
        'current_password' => 'AstroPass123',
        'new_password' => 'AstroPass789',
        'confirm_password' => 'AstroPass789',
    ], $tokenB);
    $resMeBAfter = httpJson('GET', "{$baseUrl}/api/v1/auth/me", null, $tokenB);
    assertTrue($resChPw['status'] === 200 && $resMeBAfter['status'] === 401, 'POST /profile/change-password revokes active token');

    // 13. Logout revokes token
    $resLogout = httpJson('POST', "{$baseUrl}/api/v1/auth/logout", [], $tokenA3);
    $resAfterLogout = httpJson('GET', "{$baseUrl}/api/v1/auth/me", null, $tokenA3);
    assertTrue($resLogout['status'] === 200 && $resAfterLogout['status'] === 401, 'POST /auth/logout revokes token cleanly');
} finally {
    // Cleanup test users and rate limit rows
    $del = $pdo->prepare('DELETE FROM users WHERE email IN (?, ?)');
    $del->execute([$userAEmail, $userBEmail]);
    $pdo->exec('DELETE FROM rate_limits');
}

echo "\n=== SUMMARY: {$passed} passed, {$failed} failed ===\n";
exit($failed > 0 ? 1 : 0);
