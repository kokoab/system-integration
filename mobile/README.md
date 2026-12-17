# Talaan student app

Flutter Android client for the Laravel student API. Start the project's Docker services, then boot `Talaan_Pixel` and run:

```sh
export JAVA_HOME=/opt/homebrew/opt/openjdk@17
export ANDROID_SDK_ROOT="$HOME/Library/Android/sdk"
~/dev/flutter/bin/flutter pub get
~/dev/flutter/bin/flutter run
```

The default API is `http://10.0.2.2:8088/api`. Override it at build time with `--dart-define=API_URL=...`; allowed hosts are `10.0.2.2`, `localhost`, and `127.0.0.1`, and cleartext is restricted to `10.0.2.2`. The default is for the local emulator demo only.

Run `flutter analyze`, `flutter test`, and `dart format --output=none --set-exit-if-changed lib test` to check the app. Tokens are stored with `flutter_secure_storage`; device backup is disabled. Signing out while offline clears access on the device but cannot confirm server revocation.
