<?php

return [
    'categories' => [
        'fard_salah' => 'Fard prayers',
        'sunnah_salah' => 'Sunnah & nafl prayers',
        'quran' => 'Quran',
        'dhikr' => 'Dhikr & dua',
        'ilm_huquq' => 'Knowledge & rights of others',
        'tazkiyah' => 'Self-purification',
    ],

    'kinds' => [
        'check' => 'Tick',
        'counter' => 'Counter (tasbih)',
    ],

    'schedules' => [
        'daily' => 'Every day',
        'weekly' => 'Once a week',
        'days' => 'On set days',
    ],

    /* Carbon dayOfWeek order: 0 = Sunday … 6 = Saturday. */
    'weekdays' => ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'],

    'today' => [
        'progress_label' => "Today's progress",
        'progress_a11y' => ':done of :total amal done',
        'previous_day' => 'Previous day',
        'next_day' => 'Next day',
        'back_to_today' => 'Back to today',
        'past_day' => 'A past day',
        'left' => 'Left for today',
        'left_count' => ':n amal',
        'left_past' => 'Left on that day',
        'all_done' => 'All amal done',
        'any_time' => 'Any time',
        'now' => 'Now',
        'next' => 'Next',
        'after' => ':name in :time',
        'nothing_due' => 'No amal is scheduled for this day.',
        'this_week' => 'This week',
        'edit_list' => 'Edit list',
        'swipe_area' => "The day's amal",
        'swipe_hint' => 'Swipe right or left for the previous or next day',
        'quick_tasbih' => 'Quick tasbih',
        'tap_to_count' => 'Tap to count',
        'reset' => 'Reset to zero',
        'mark_done' => 'Mark as done',
        'mark_undone' => 'Mark as not done',
        'add_one' => 'Add one',
        'category_progress' => ':done/:total',
        'state_done' => 'done',
        'state_not_done' => 'not done',
        'state_on' => 'on',
        'state_off' => 'off',
        'selected' => 'selected',
    ],

    'celebration' => [
        'title' => 'Alhamdulillah',
        'body' => "All of today's amal are done. May Allah accept them.",
        'close' => 'Close',
    ],

    'editor' => [
        'title' => 'Amal list',
        'add' => 'New amal',
        'edit' => 'Edit amal',
        'name' => 'Name',
        'note' => 'Note (optional)',
        'category' => 'Category',
        'kind' => 'Type',
        'target' => 'Target',
        'unit' => 'Unit (e.g. times, pages)',
        'schedule' => 'When',
        'days' => 'Days',
        'save' => 'Save',
        'delete' => 'Delete',
        'cancel' => 'Cancel',
        'move_up' => 'Move up',
        'move_down' => 'Move down',
        'paused' => 'Paused',
        'active' => 'Active',
        'confirm_delete_title' => 'Delete this amal?',
        'confirm_delete_body' => 'Its whole history is deleted too. To only pause it, turn off "Active".',
        'errors' => [
            'name_required' => 'Enter a name for the amal',
            'target_invalid' => 'The target must be 1 or more',
            'days_required' => 'Pick at least one day',
        ],
    ],
];
