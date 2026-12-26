<?php
/**
 * Lightweight tests for business rules that do not require MySQL.
 * Run from hotel-booking/ with: php tests/run.php
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/functions.php';

$checks = 0;

function check(bool $condition, string $message): void
{
    global $checks;
    $checks++;

    if (!$condition) {
        fwrite(STDERR, "FAIL: {$message}\n");
        exit(1);
    }
}

check(nightsBetween('2026-12-26', '2026-12-29') === 3, 'valid stay calculates nights');
check(nightsBetween('2026-12-29', '2026-12-26') === 0, 'reversed stay has no nights');
check(nightsBetween('2026-02-30', '2026-03-02') === 0, 'invalid calendar dates are rejected');
check(validateDates('2026-02-30', '2026-03-02') !== null, 'invalid calendar date has a validation error');
check(validateDates('2026-12-26', '2026-12-26') !== null, 'same-day checkout is rejected');
check(validateDates('2026-12-26', '2027-01-26') !== null, 'stays above 30 nights are rejected');
check(strictDate('2026-12-26') instanceof DateTimeImmutable, 'YYYY-MM-DD date parses');
check(strictDate('2026-12-26 trailing') === null, 'trailing date input is rejected');
check(statusBadge('confirmed') === 'success', 'confirmed status maps to success badge');
check(labelize('checked_in') === 'Checked In', 'status labels are human readable');
check(e('<script>') === '&lt;script&gt;', 'HTML output is escaped');
check(money('1250') === CURRENCY . '1,250.00', 'currency formatting is stable');

echo "Passed {$checks} business-rule checks.\n";
