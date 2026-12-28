<?php

use App\NativeComponents\AchievementEditor;
use App\NativeComponents\Achievements;
use App\NativeComponents\Adhkar;
use App\NativeComponents\AdhkarReader;
use App\NativeComponents\AmalList;
use App\NativeComponents\Credits;
use App\NativeComponents\GoalEditor;
use App\NativeComponents\Goals;
use App\NativeComponents\MonthReview;
use App\NativeComponents\Muhasabah;
use App\NativeComponents\MuhasabahHistory;
use App\NativeComponents\PrayerSettings;
use App\NativeComponents\ReminderSettings;
use App\NativeComponents\Settings;
use App\NativeComponents\SettingsChoice;
use App\NativeComponents\Today;
use App\NativeComponents\Week;
use App\NativeComponents\Welcome;
use App\NativeLayouts\MainLayout;
use Illuminate\Support\Facades\Route;

Route::nativeGroup(MainLayout::class, function (): void {
    Route::native('/', Today::class);
    Route::native('/week', Week::class);
    Route::native('/goals', Goals::class);
    Route::native('/achievements', Achievements::class);
    Route::native('/settings', Settings::class);
    Route::native('/settings/credits', Credits::class);
    Route::native('/settings/choose/{choice}', SettingsChoice::class);
    Route::native('/amal', AmalList::class);
    Route::native('/week/{week}/muhasabah', Muhasabah::class);
    Route::native('/muhasabah', MuhasabahHistory::class);
    Route::native('/goals/{goal}', GoalEditor::class);
    Route::native('/review/{month}', MonthReview::class);
    Route::native('/achievements/{achievement}', AchievementEditor::class);
    Route::native('/prayer', PrayerSettings::class);
    Route::native('/reminders', ReminderSettings::class);
    Route::native('/welcome', Welcome::class);
    Route::native('/adhkar/{set}', Adhkar::class);
    Route::native('/adhkar/{set}/{dhikr}', AdhkarReader::class);
});
