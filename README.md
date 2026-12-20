# আমল মুহাসাবাহ · Amal Muhasabah

An Android app for keeping track of daily deeds (amal) and looking back on them each week (muhasabah). Bengali and English. No ads, no tracking: your records stay on your phone.

**Install / ইনস্টল:** add this repository in [F-Droid](https://f-droid.org) (Settings → Repositories → +), refresh, and install Amal Muhasabah. Updates come automatically.  
F-Droid-এ (সেটিংস → রিপোজিটরি → +) এই লিংক যোগ করুন, রিফ্রেশ করে Amal Muhasabah ইনস্টল করুন। আপডেট নিজে থেকেই আসবে।

```
https://minhazul-islam18.github.io/amal-muhasabah/repo?fingerprint=6EE1D2C2E2F3942D92E4B2A8EF7598556DC3ACB44E1909BBF2825389FE247D12
```

On your phone you can also open the [repository page](https://minhazul-islam18.github.io/amal-muhasabah/repo/) and tap its link or scan its QR code. The APK is attached to each [GitHub Release](https://github.com/Minhazul-Islam18/amal-muhasabah/releases) as well. Needs Android 13 or later on a 64-bit (arm64) phone.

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
- **Prayer times and Hijri dates:** by district or GPS, calculated on the phone. With GPS, the name of the place is looked up online through Android's address service (Google).
- **Reminders and azan:** a full-screen page at each prayer time, followed by the dua after the azan.
- **Tahajjud alarm:** three designs, with verses and hadiths.
- **PDF reports:** share a week or a month as a PDF.
- **Backup:** save and restore everything as one file.

### Built with

Laravel 13 and [NativePHP Mobile](https://nativephp.com) 4, with native Android screens and SQLite on the phone. The reminders, alarm and azan pages, haptics, bottom bar and device features are Kotlin plugins in [`packages/amal`](packages/amal).

### Build it yourself

You need PHP 8.4, Composer, the Android SDK and a phone running Android 13 or newer.

```sh
git clone https://github.com/Minhazul-Islam18/amal-muhasabah.git
cd amal-muhasabah
composer run setup
php artisan native:install
php artisan native:run android
```

The azan comes with the source, so there is no audio to add. The build warns that `amal_adhan.mp3` was not found; that is expected, and the bundled recording is used.

### Releasing

Releases are signed APKs attached to GitHub Releases. A GitHub Action then adds them to the app's own F-Droid repository (see below). The store text and icon are in [`fastlane/metadata/android`](fastlane/metadata/android).

1. **Signing key (once).** Create it outside the repo and keep a backup: without it the app can never be updated.
   ```sh
   keytool -genkeypair -v -keystore ~/keys/amal-release.jks -alias amal -keyalg RSA -keysize 4096 -validity 10000
   ```
   Then add to `.env` (never committed; the build strips `ANDROID_*` keys from the copy inside the APK):
   ```
   ANDROID_KEYSTORE_FILE=/home/you/keys/amal-release.jks
   ANDROID_KEYSTORE_PASSWORD=...
   ANDROID_KEY_ALIAS=amal
   ANDROID_KEY_PASSWORD=...
   ```
2. **Version.** Raise `NATIVEPHP_APP_VERSION` in `.env` (for example `1.0.1`) and add `fastlane/metadata/android/*/changelogs/<versionCode>.txt`. The APK gets the `NATIVEPHP_APP_VERSION_CODE` that `.env` holds when the build starts; `native:package` then raises the number in `.env` for the next build. So name the changelog after the code in `.env` before you build.
3. **Only distributable audio.** Move any personal azan recording out of the project. The build reads plugin files from Composer's copy in `vendor/amal`, and leaves copies in the Android project, so clear all three places:
   ```sh
   for d in packages/amal/reminders/resources/sounds vendor/amal/reminders/resources/sounds nativephp/android/app/src/main/res/raw; do
     rm -f "$d/amal_adhan.mp3" "$d/amal_adhan_fajr.ogg"
   done
   ```
   Release builds also need code shrinking, or the APK is about 90 MB. In `.env` (leave resource shrinking off: it would drop widget icons, photos and sounds that the code loads by name):
   ```
   NATIVEPHP_ANDROID_MINIFY_ENABLED=true
   NATIVEPHP_ANDROID_SHRINK_RESOURCES=false
   ```
4. **Build.** Composer must run on PHP 8.4:
   ```sh
   PATH="$HOME/.local/php84-bin:$PATH" php8.4 artisan native:package android --build-type=release
   ```
5. **Check the APK** before uploading: no personal audio, no signing keys.
   ```sh
   $ANDROID_HOME/build-tools/36.0.0/aapt2 dump resources path/to/app-release.apk | grep raw/   # only amal_adhan_cc0
   unzip -p path/to/app-release.apk assets/laravel_bundle.zip > /tmp/b.zip && unzip -p /tmp/b.zip .env | grep -i android   # nothing
   ```
6. **Publish.** Tag the commit (`v1.0.1`) and create a GitHub Release with the APK attached. The F-Droid repository updates within a few minutes, and F-Droid offers the update to everyone who added it.

### F-Droid repository

Install from F-Droid and get updates automatically:

1. In F-Droid, open **Settings → Repositories → +**.
2. Enter `https://minhazul-islam18.github.io/amal-muhasabah/repo?fingerprint=6EE1D2C2E2F3942D92E4B2A8EF7598556DC3ACB44E1909BBF2825389FE247D12` (or scan the QR code on [that page](https://minhazul-islam18.github.io/amal-muhasabah/repo/)). The fingerprint lets F-Droid check that the index really comes from this repository.
3. Refresh, then search for **Amal Muhasabah**.

**One-time setup for the maintainer.** The repository has its own signing key, separate from the APK key: it signs the index so F-Droid can trust it.

1. Create the repo key outside the project and keep a backup. Changing it later makes every user re-add the repository.
   ```sh
   keytool -genkeypair -storetype PKCS12 -keystore ~/keys/amal-fdroid-repo.p12 -alias repo -keyalg RSA -keysize 4096 -validity 10000 -dname "CN=Amal Muhasabah"
   base64 -w0 ~/keys/amal-fdroid-repo.p12   # value for FDROID_KEYSTORE
   ```
2. On GitHub, under **Settings → Secrets and variables → Actions**, add `FDROID_KEYSTORE`, `FDROID_KEYSTORE_PASSWORD`, `FDROID_KEY_ALIAS` (`repo`) and `FDROID_KEY_PASSWORD`.
3. Under **Settings → Pages**, set **Source** to **GitHub Actions**.
4. Publish a release, or run **Actions → F-Droid repository → Run workflow**. The workflow is [`.github/workflows/fdroid-repo.yml`](.github/workflows/fdroid-repo.yml); it keeps the newest three releases.
5. Keep the fingerprint in the link above in step with the repository key. The workflow log prints it as "Creating signed index with this key".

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
| Azan | The bundled recording is CC0. The author's own build uses a different one that is not in this repository |
| Azan page photos | rawpixel ([Fajr](https://www.rawpixel.com/image/5918168), [Dhuhr](https://www.rawpixel.com/image/5952060), [Isha](https://www.rawpixel.com/image/5923671)), StockSnap (Asr), Rubel Miah on WordPress.org (Maghrib); all listed as CC0, cropped and adjusted, with sky added above the Fajr photo |
| Prayer times, Hijri dates | [islamic-network](https://github.com/islamic-network) |
| Icons | [Lucide](https://lucide.dev), ISC |
| Fonts | Baloo Da 2 and Amiri, SIL Open Font License |

### Licence

The code is under the [MIT licence](LICENSE.md) and started from the NativePHP Mobile starter. Audio, photos, fonts and icons keep their own licences, listed above.
