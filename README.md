# আমল মুহাসাবাহ · Amal Muhasabah

An Android app for keeping track of daily deeds (amal) and looking back on them each week (muhasabah). Bengali and English. No ads, no tracking: your records stay on your phone.

[বাংলা](#বাংলা) · [English](#english)

## বাংলা

প্রতিদিনের আমল লিখে রাখা এবং সপ্তাহ শেষে নিজের হিসাব নেওয়ার একটি অ্যান্ড্রয়েড অ্যাপ। বিজ্ঞাপন নেই, ট্র্যাকিং নেই। আপনার সব তথ্য আপনার ফোনেই থাকে।

- **আজকের আমল:** নামাজ, কুরআন, জিকির, ইলম ও আত্মশুদ্ধির তালিকা। টিক দিন বা তাসবিহ গুনুন। তালিকা নিজের মতো সাজানো যায়।
- **সাপ্তাহিক মুহাসাবাহ:** সপ্তাহের স্কোর এবং নিজের কথা লেখার খাতা।
- **মাসিক পর্যালোচনা, লক্ষ্য ও অর্জন:** ধারাবাহিকতা, লক্ষ্য এবং মাইলফলক।
- **নামাজের সময় ও হিজরি তারিখ:** জেলা বা জিপিএস অনুযায়ী, ফোনেই হিসাব করা।
- **রিমাইন্ডার ও আজান:** নামাজের সময় আজানসহ পুরো পর্দার পাতা, তারপর আজানের দোয়া।
- **তাহাজ্জুদ অ্যালার্ম:** তিনটি নকশা, সঙ্গে আয়াত ও হাদিস।
- **পিডিএফ রিপোর্ট:** সপ্তাহ বা মাসের হিসাব পিডিএফ হিসেবে শেয়ার করা যায়।
- **ব্যাকআপ:** সব তথ্য এক ফাইলে সংরক্ষণ ও পুনরুদ্ধার।

## English

### Features

- **Today:** a list of prayers, Quran, dhikr, knowledge and self-purification. Tick a deed or count it like a tasbih, and edit the list to suit you.
- **Weekly muhasabah:** a score for the week and a journal for your own reflection.
- **Monthly review, goals and achievements:** consistency, streaks and milestones.
- **Prayer times and Hijri dates:** by district or GPS, calculated on the phone.
- **Reminders and azan:** a full-screen page at each prayer time, followed by the dua after the azan.
- **Tahajjud alarm:** three designs, with verses and hadiths.
- **PDF reports:** share a week or a month as a PDF.
- **Backup:** save and restore everything as one file.

### Built with

Laravel 13 and [NativePHP Mobile](https://nativephp.com) 4, with native Android screens and SQLite on the phone. The reminders, alarm and azan pages, haptics, bottom bar and device features are Kotlin plugins in [`packages/amal`](packages/amal).

### Build it yourself

You need PHP 8.4, Composer, ffmpeg, the Android SDK and a phone running Android 13 or newer.

```sh
git clone https://github.com/Minhazul-Islam18/amal-muhasabah.git
cd amal-muhasabah
```

Add the azan audio **before** installing. The recording used in the author's own build may not be shared, so it is not in this repository. Convert the included CC0 recording to stand in for it:

```sh
cd packages/amal/reminders/resources/sounds
ffmpeg -i amal_adhan_cc0.ogg amal_adhan.mp3
cd -
```

The same adhan plays for all five prayers, so Fajr does not have the added line "prayer is better than sleep". Update the `credit_adhan` text in `lang/*/settings.php` to match the audio you use.

Then install and run:

```sh
composer run setup
php artisan native:install
php artisan native:run android
```

### Tests

```sh
php artisan test
```

### Religious content

The Quran verses, hadiths and translations have not yet been reviewed by a scholar. If you find a mistake in the wording or a reference, please open an issue.

### Credits

| What | Source |
|---|---|
| "Alhamdulillah" audio | "Ar-الحمد لله" by ArabicAudios, [Wikimedia Commons](https://commons.wikimedia.org), trimmed and levelled, [CC BY-SA 3.0](https://creativecommons.org/licenses/by-sa/3.0/) |
| Azan page photos | rawpixel ([Fajr](https://www.rawpixel.com/image/5918168), [Dhuhr](https://www.rawpixel.com/image/5952060), [Isha](https://www.rawpixel.com/image/5923671)), StockSnap (Asr), Rubel Miah on WordPress.org (Maghrib); all listed as CC0, cropped and adjusted |
| Prayer times, Hijri dates | [islamic-network](https://github.com/islamic-network) |
| Icons | [Lucide](https://lucide.dev), ISC |
| Fonts | Hind Siliguri and Amiri, SIL Open Font License |

### Licence

The code is under the [MIT licence](LICENSE.md) and started from the NativePHP Mobile starter. Audio, photos, fonts and icons keep their own licences, listed above.
