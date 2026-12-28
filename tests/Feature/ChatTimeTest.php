<?php

use App\Support\ChatTime;
use Carbon\CarbonImmutable;

test('a UTC timestamp is shown in Iran time and the Persian calendar', function () {
    $at = CarbonImmutable::parse('2026-12-28 20:00:00', 'UTC');

    expect(ChatTime::clock($at))->toBe('23:30');
    expect(ChatTime::dateTime($at))->toBe('1405/10/07 23:30');
});

test('a message near midnight in UTC falls on the next Persian day in Iran', function () {
    $at = CarbonImmutable::parse('2026-12-28 21:00:00', 'UTC');

    expect(ChatTime::dayKey($at))->toBe('1405/10/08');
});

test('the purge deadline is read and written as Iran time', function () {
    $at = ChatTime::parseInput('2026-12-28T23:30');

    expect($at->utc()->format('Y-m-d H:i'))->toBe('2026-12-28 20:00');
    expect(ChatTime::inputValue($at))->toBe('2026-12-28T23:30');
});
