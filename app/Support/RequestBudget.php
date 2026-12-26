<?php

namespace App\Support;

/**
 * Wall-clock budget helper for outbound HTTP calls within a single request.
 *
 * Ensures multi-step pipelines (OpenFDA, GeoIP, Overpass, Evidence, Groq)
 * fail gracefully with bounded timeouts instead of crashing with PHP's
 * fatal "Maximum execution time of 30 seconds exceeded".
 */
final class RequestBudget
{
    /** Default headroom left before PHP's max_execution_time so JSON errors serialize cleanly. */
    private const SAFETY_MARGIN_SECONDS = 4.0;

    /** Hard ceiling for web requests even if PHP allows longer. */
    private const DEFAULT_WEB_BUDGET_SECONDS = 24.0;

    /** Optional per-stage deadline; scoped with try/finally, including CLI tests. */
    private static ?float $stageDeadline = null;

    /**
     * Run a bounded optional stage without consuming the budget reserved for
     * later safety-critical/report work. Nested stages respect the outer limit.
     */
    public static function within(float $maxSeconds, float $reserveSeconds, callable $callback): mixed
    {
        $previous = self::$stageDeadline;
        $allowance = max(0.0, min($maxSeconds, self::remaining() - max(0.0, $reserveSeconds)));
        self::$stageDeadline = microtime(true) + $allowance;
        try {
            return $callback();
        } finally {
            self::$stageDeadline = $previous;
        }
    }

    /**
     * Seconds remaining in the current PHP request budget.
     * CLI/queue contexts (max_execution_time === 0) get a generous 60s budget.
     */
    public static function remaining(): float
    {
        $stageRemaining = self::$stageDeadline === null
            ? INF
            : max(0.0, self::$stageDeadline - microtime(true));

        if (PHP_SAPI === 'cli') {
            return min(60.0, $stageRemaining);
        }

        $limit = (int) ini_get('max_execution_time');
        $effectiveLimit = $limit > 0
            ? min((float) $limit, self::DEFAULT_WEB_BUDGET_SECONDS + self::SAFETY_MARGIN_SECONDS)
            : self::DEFAULT_WEB_BUDGET_SECONDS + self::SAFETY_MARGIN_SECONDS;

        $start = defined('LARAVEL_START') ? (float) LARAVEL_START : (float) ($_SERVER['REQUEST_TIME_FLOAT'] ?? microtime(true));
        $elapsed = max(0.0, microtime(true) - $start);

        return min($stageRemaining, max(0.0, $effectiveLimit - self::SAFETY_MARGIN_SECONDS - $elapsed));
    }

    /**
     * True when at least $minSeconds remain for another outbound HTTP call.
     */
    public static function hasTime(float $minSeconds = 2.0): bool
    {
        return self::remaining() >= $minSeconds;
    }

    /**
     * Clamp a desired HTTP timeout to the remaining request budget.
     * Always reserves $reserveSeconds so the caller can return a fallback response.
     * Returns 0 when the budget is exhausted (caller should abort before calling HTTP).
     */
    public static function clamp(int $desiredSeconds, int $reserveSeconds = 1): int
    {
        $available = (int) floor(self::remaining() - $reserveSeconds);
        if ($available < 1) {
            return 0;
        }

        return min($desiredSeconds, $available);
    }

    /**
     * Clamp connection timeout so unreachable hosts fail fast.
     */
    public static function connectTimeout(int $desiredSeconds = 3): int
    {
        $available = (int) floor(self::remaining());
        if ($available < 1) {
            return 1;
        }

        return min($desiredSeconds, max(1, $available - 1));
    }
}
