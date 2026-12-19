<?php

return [
    'categories' => [
        'fard_salah' => 'ফরজ নামাজ',
        'sunnah_salah' => 'সুন্নাহ ও নফল নামাজ',
        'quran' => 'কুরআন',
        'dhikr' => 'যিকির ও দোয়া',
        'ilm_huquq' => 'ইলম ও হুকুকুল ইবাদ',
        'tazkiyah' => 'আত্মশুদ্ধি',
    ],

    'kinds' => [
        'check' => 'টিক চিহ্ন',
        'counter' => 'গণনা (তাসবীহ)',
    ],

    'schedules' => [
        'daily' => 'প্রতিদিন',
        'weekly' => 'সপ্তাহে একবার',
        'days' => 'নির্দিষ্ট দিনে',
    ],

    /* Carbon dayOfWeek order: 0 = Sunday … 6 = Saturday. */
    'weekdays' => ['রবি', 'সোম', 'মঙ্গল', 'বুধ', 'বৃহঃ', 'শুক্র', 'শনি'],

    'today' => [
        'progress_label' => 'আজকের অগ্রগতি',
        'progress_a11y' => ':done টির মধ্যে :total টি আমল সম্পন্ন',
        'previous_day' => 'আগের দিন',
        'next_day' => 'পরের দিন',
        'back_to_today' => 'আজকে ফিরুন',
        'past_day' => 'আগের দিনের হিসাব',
        'left' => 'আজ বাকি আছে',
        'left_count' => ':nটি আমল',
        'left_past' => 'এই দিনে বাকি ছিল',
        'all_done' => 'সব আমল সম্পন্ন',
        'any_time' => 'সারা দিন',
        'now' => 'এখন',
        'next' => 'পরবর্তী',
        'after' => ':name :time পরে',
        'nothing_due' => 'এই দিনের জন্য কোনো আমল নির্ধারিত নেই।',
        'this_week' => 'এই সপ্তাহে',
        'edit_list' => 'তালিকা সম্পাদনা',
        'swipe_area' => 'দিনের আমলের তালিকা',
        'swipe_hint' => 'আগের বা পরের দিনে যেতে ডানে বা বামে সোয়াইপ করুন',
        'quick_tasbih' => 'দ্রুত তাসবীহ',
        'tap_to_count' => 'গুনতে ট্যাপ করুন',
        'reset' => 'শূন্য করুন',
        'mark_done' => 'সম্পন্ন হিসেবে চিহ্নিত করুন',
        'mark_undone' => 'অসম্পন্ন হিসেবে চিহ্নিত করুন',
        'add_one' => 'একটি যোগ করুন',
        'category_progress' => ':done/:total',
        'state_done' => 'সম্পন্ন',
        'state_not_done' => 'অসম্পন্ন',
        'state_on' => 'চালু',
        'state_off' => 'বন্ধ',
        'selected' => 'নির্বাচিত',
    ],

    'celebration' => [
        'title' => 'আলহামদুলিল্লাহ',
        'body' => 'আজকের সব আমল সম্পন্ন হয়েছে। আল্লাহ কবুল করুন।',
        'close' => 'বন্ধ করুন',
    ],

    'editor' => [
        'title' => 'আমলের তালিকা',
        'add' => 'নতুন আমল',
        'edit' => 'আমল সম্পাদনা',
        'name' => 'আমলের নাম',
        'note' => 'টীকা (ঐচ্ছিক)',
        'category' => 'বিভাগ',
        'kind' => 'ধরন',
        'target' => 'লক্ষ্য সংখ্যা',
        'unit' => 'একক (যেমন বার, পৃষ্ঠা)',
        'schedule' => 'কখন',
        'days' => 'দিনগুলো',
        'save' => 'সংরক্ষণ',
        'delete' => 'মুছে ফেলুন',
        'cancel' => 'বাতিল',
        'move_up' => 'উপরে সরান',
        'move_down' => 'নিচে সরান',
        'paused' => 'বন্ধ',
        'active' => 'চালু',
        'confirm_delete_title' => 'আমলটি মুছবেন?',
        'confirm_delete_body' => 'এর সব পুরোনো হিসাবও মুছে যাবে। শুধু বন্ধ রাখতে চাইলে "চালু" সুইচটি বন্ধ করুন।',
        'errors' => [
            'name_required' => 'আমলের নাম লিখুন',
            'target_invalid' => 'লক্ষ্য ১ বা তার বেশি হতে হবে',
            'days_required' => 'অন্তত একটি দিন বেছে নিন',
        ],
    ],
];
