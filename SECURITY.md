# Security policy

Amal Muhasabah keeps everything on the phone: deeds, notes, goals and
settings live in a local SQLite database, and nothing is sent to a server.
The app goes online only to look up the name of a GPS location (Android's
geocoder, which asks Google), and only after you tap "Use GPS location".

## Reporting a problem

Please don't open a public issue for a security problem.

Report it privately through GitHub: open the repository's **Security** tab
and choose **Report a vulnerability**. Include the app version, your Android
version, and the steps that show the problem.

You'll get a reply as soon as possible. Once a fix is out, the report can be
made public, with credit to you if you'd like.

## What counts

- A way for another app or a website to read or change the app's data
- Backup or PDF files written somewhere other apps can read without permission
- The app sending data off the phone that it shouldn't
- Anything that crashes or locks the app from outside it

Mistakes in the wording of a verse, hadith or translation aren't security
problems: please open a normal issue for those.

## Supported versions

Only the latest release on the `main` branch gets fixes.
