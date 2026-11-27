<?php

declare(strict_types=1);

use Astronet\Controllers\AuthController;
use Astronet\Controllers\HealthController;
use Astronet\Controllers\MaterialController;
use Astronet\Controllers\PasswordResetController;
use Astronet\Controllers\ProfileController;
use Astronet\Controllers\ProgressController;
use Astronet\Controllers\QuizController;
use Astronet\Controllers\TopicController;
use Astronet\Core\Router;
use Astronet\Middleware\AuthMiddleware;
use Astronet\Middleware\OptionalAuthMiddleware;
use Astronet\Middleware\RateLimitMiddleware;

return static function (Router $router): void {
    // Health check
    $router->get('/api/v1/health', [HealthController::class, 'check']);

    // Authentication (Public with rate limiting on sensitive endpoints)
    $router->post('/api/v1/auth/register', [AuthController::class, 'register'], [
        [RateLimitMiddleware::class, ['register', 10, 600]],
    ]);
    $router->post('/api/v1/auth/login', [AuthController::class, 'login'], [
        [RateLimitMiddleware::class, ['login', 10, 300]],
    ]);
    $router->post('/api/v1/auth/logout', [AuthController::class, 'logout'], [
        AuthMiddleware::class,
    ]);
    $router->get('/api/v1/auth/me', [AuthController::class, 'me'], [
        AuthMiddleware::class,
    ]);

    // Forgot Password & Email Verification Code (OTP)
    $router->post('/api/v1/auth/forgot-password', [PasswordResetController::class, 'forgotPassword'], [
        [RateLimitMiddleware::class, ['forgot_password', 5, 600]],
    ]);
    $router->post('/api/v1/auth/request-verification-code', [PasswordResetController::class, 'requestVerificationCode'], [
        [RateLimitMiddleware::class, ['request_otp', 5, 600]],
    ]);
    $router->post('/api/v1/auth/verify-code', [PasswordResetController::class, 'verifyCode'], [
        [RateLimitMiddleware::class, ['verify_otp', 10, 600]],
    ]);
    $router->post('/api/v1/auth/reset-password', [PasswordResetController::class, 'resetPassword'], [
        [RateLimitMiddleware::class, ['reset_password', 5, 600]],
    ]);

    // Profile & Account Management (Protected)
    $router->get('/api/v1/profile', [ProfileController::class, 'show'], [
        AuthMiddleware::class,
    ]);
    $router->put('/api/v1/profile', [ProfileController::class, 'update'], [
        AuthMiddleware::class,
    ]);
    $router->post('/api/v1/profile/change-password', [ProfileController::class, 'changePassword'], [
        AuthMiddleware::class,
    ]);

    // Learning Topics & Materials (Public read, enriched with user progress if logged in)
    $router->get('/api/v1/topics', [TopicController::class, 'index'], [
        OptionalAuthMiddleware::class,
    ]);
    $router->get('/api/v1/materials', [MaterialController::class, 'index'], [
        OptionalAuthMiddleware::class,
    ]);
    $router->get('/api/v1/materials/{slug}', [MaterialController::class, 'show'], [
        OptionalAuthMiddleware::class,
    ]);
    $router->post('/api/v1/materials/{slug}/progress', [MaterialController::class, 'updateProgress'], [
        AuthMiddleware::class,
    ]);

    // Quizzes, Attempts & Scoring
    $router->get('/api/v1/quizzes', [QuizController::class, 'index'], [
        OptionalAuthMiddleware::class,
    ]);
    $router->get('/api/v1/quizzes/{slug}', [QuizController::class, 'show'], [
        OptionalAuthMiddleware::class,
    ]);
    $router->post('/api/v1/quizzes/{slug}/start', [QuizController::class, 'start'], [
        AuthMiddleware::class,
    ]);
    $router->post('/api/v1/quiz-attempts/{attemptId}/answer', [QuizController::class, 'saveAnswer'], [
        AuthMiddleware::class,
    ]);
    $router->post('/api/v1/quiz-attempts/{attemptId}/submit', [QuizController::class, 'submit'], [
        AuthMiddleware::class,
    ]);
    $router->get('/api/v1/quiz-attempts/{attemptId}/result', [QuizController::class, 'result'], [
        AuthMiddleware::class,
    ]);
    $router->get('/api/v1/quiz-history', [QuizController::class, 'history'], [
        AuthMiddleware::class,
    ]);

    // Learning Progress Summary (Protected)
    $router->get('/api/v1/progress', [ProgressController::class, 'index'], [
        AuthMiddleware::class,
    ]);
};
