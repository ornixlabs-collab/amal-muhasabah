<?php

use App\Support\SaveFeedback;

it('is hidden before anything is saved', function () {
    expect(SaveFeedback::phase(null, 5_000))->toBe(SaveFeedback::HIDDEN);
});

it('enters, shows, leaves and hides over time', function (int $elapsed, string $phase) {
    expect(SaveFeedback::phase(10_000, 10_000 + $elapsed))->toBe($phase);
})->with([
    [0, SaveFeedback::ENTERING],
    [119, SaveFeedback::ENTERING],
    [120, SaveFeedback::SHOWN],
    [2_799, SaveFeedback::SHOWN],
    [2_800, SaveFeedback::LEAVING],
    [3_299, SaveFeedback::LEAVING],
    [3_300, SaveFeedback::HIDDEN],
    [60_000, SaveFeedback::HIDDEN],
]);

it('says when the confirmation is on screen and when the button shows it', function () {
    expect(SaveFeedback::isVisible(SaveFeedback::LEAVING))->toBeTrue()
        ->and(SaveFeedback::isVisible(SaveFeedback::HIDDEN))->toBeFalse()
        ->and(SaveFeedback::isConfirming(SaveFeedback::SHOWN))->toBeTrue()
        ->and(SaveFeedback::isConfirming(SaveFeedback::LEAVING))->toBeFalse();
});
