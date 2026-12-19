# Talaan student app

Flutter Android client for the Laravel student API. Setup for macOS and Windows is in the [project README](../README.md#student-app-android). With the Docker services and the `Talaan_Pixel` emulator running:

```sh
flutter pub get
flutter run
```

The default API is `http://10.0.2.2:8088/api`. Override it at build time with `--dart-define=API_URL=...`; the value must be `http://10.0.2.2:<port>/api` with an explicit port. The default is for the local emulator demo only.

Run `flutter analyze`, `flutter test`, and `dart format --output=none --set-exit-if-changed lib test` to check the app. Tokens are stored with `flutter_secure_storage`; backup is disabled and the Android extraction rules exclude app data from cloud backup and device transfer. Signing out while offline clears access on the device but cannot confirm server revocation.
