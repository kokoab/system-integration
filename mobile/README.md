# Talaan student app

Flutter Android client for the Laravel student API. Start the project's Docker services, then boot `Talaan_Pixel` and run:

```sh
export JAVA_HOME=/opt/homebrew/opt/openjdk@17
export ANDROID_SDK_ROOT="$HOME/Library/Android/sdk"
~/dev/flutter/bin/flutter pub get
~/dev/flutter/bin/flutter run
```

The default API is `http://10.0.2.2:8088/api`. Override it at build time with `--dart-define=API_URL=...`; the value must be `http://10.0.2.2:<port>/api` with an explicit port. The default is for the local emulator demo only.

Run `flutter analyze`, `flutter test`, and `dart format --output=none --set-exit-if-changed lib test` to check the app. Tokens are stored with `flutter_secure_storage`; backup is disabled and the Android extraction rules exclude app data from cloud backup and device transfer. Signing out while offline clears access on the device but cannot confirm server revocation.
