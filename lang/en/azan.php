<?php

/*
 * The full-screen page at prayer times: each prayer's line and hadith, and
 * the dua after the azan.
 */
return [
    'stop' => 'Stop azan',
    'later' => 'Remind me in 10 minutes',
    'ended' => 'The azan has ended. Now the dua',
    'prayed' => 'I have prayed',
    'close' => 'Close',
    'dua' => [
        'ar' => 'اللَّهُمَّ رَبَّ هَذِهِ الدَّعْوَةِ التَّامَّةِ وَالصَّلَاةِ الْقَائِمَةِ، آتِ مُحَمَّدًا الْوَسِيلَةَ وَالْفَضِيلَةَ، وَابْعَثْهُ مَقَامًا مَحْمُودًا الَّذِي وَعَدْتَهُ',
        'text' => 'O Allah, Lord of this perfect call and the prayer to be established, grant Muhammad ﷺ al-Wasilah (the highest station in Paradise) and excellence, and raise him to the praised station You have promised him.',
        'source' => 'Sahih al-Bukhari 614',
    ],
    'prayers' => [
        'fajr' => [
            'line' => 'Prayer is better than sleep',
            'text' => 'The two rakats of Fajr are better than this world and all that is in it.',
            'source' => 'Sahih Muslim 725',
        ],
        'dhuhr' => [
            'line' => 'Pause in the middle of the day',
            'text' => 'Whoever keeps to four rakats before Dhuhr and four after it, Allah forbids the Fire for them.',
            'source' => 'Jami at-Tirmidhi 428',
        ],
        'asr' => [
            'line' => 'Before the day runs out',
            'text' => 'Whoever prays the two cool-time prayers, Fajr and Asr, will enter Paradise.',
            'source' => 'Sahih al-Bukhari 574',
        ],
        'maghrib' => [
            'line' => 'The sun has set',
            'text' => 'My community will remain upon good as long as they do not delay Maghrib until the stars fill the sky.',
            'source' => 'Sunan Abi Dawud 418',
        ],
        'isha' => [
            'line' => 'Night has come',
            'text' => 'Whoever prays Isha in congregation, it is as if they stood half the night in prayer.',
            'source' => 'Sahih Muslim 656',
        ],
    ],
];
