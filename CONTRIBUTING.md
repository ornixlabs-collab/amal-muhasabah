# Contributing

Thanks for wanting to help with Amal Muhasabah. Bug reports, fixes,
translations and corrections to the religious texts are all welcome.

## Reporting

- **Bugs:** open an issue with your Android version, what you did, what you
  expected and what happened. A screenshot helps.
- **Wording of a verse, hadith or translation:** open an issue with the
  reference (surah and ayah, or the hadith collection and number) and the
  correction. These texts have not yet been reviewed by a scholar, so this
  help matters most.
- **Security problems:** don't open an issue. See [SECURITY.md](SECURITY.md).

## Setting up

You need PHP 8.4, Composer, the Android SDK and a phone running Android 13 or
newer.

```sh
composer run setup
php artisan test
```

To run the app on a phone, see "Build it yourself" in the [README](README.md).

## Making a change

1. Fork the repository and make a branch from `main`.
2. Write a test for the change first, then the code. Tests use
   [Pest](https://pestphp.com) and live in `tests/`.
3. Run `php artisan test` and `vendor/bin/pint` before you commit.
4. Open a pull request that says what changed and why. Add a screenshot for
   anything you can see.

## House rules

- **Native screens only.** Screens are NativePHP EDGE components styled with
  Tailwind classes. No web views, no inline styles.
- **Both languages.** Every text the user sees goes in `lang/bn` and
  `lang/en` with the same keys; a test checks that they match.
- **No emoji in the interface.** Use the Lucide icons in `resources/icons`.
- **Offline first.** Don't add anything that sends the user's data off the
  phone.
- **Database changes** go in migrations, including any seed data, because the
  phone runs migrations on start and has no `db:seed`.
- **Commit messages** follow [Conventional Commits](https://www.conventionalcommits.org):
  `feat: ...`, `fix: ...`, `docs: ...`.

By contributing, you agree that your work is released under the
[MIT licence](LICENSE.md).
