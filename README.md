# Talaan: Student Information System

A small three-tier system for students, teachers and administrators, built for the System Integration final requirement. Students register and join subjects with a join code, teachers enter grades, and administrators manage students and teachers.

| Find | Where |
|---|---|
| Submission (components table, answers, diagrams, manual) | [`deliverables/Batiancela_SystemIntegration_LabActivity.pdf`](deliverables/Batiancela_SystemIntegration_LabActivity.pdf) |
| Architecture diagram on its own | [`Student_System_Architecture.png`](deliverables/Student_System_Architecture.png), [`.pdf`](deliverables/Student_System_Architecture.pdf) |
| Designs, diagrams and the submission pages | [Figma file](https://www.figma.com/design/w12KakUxxfp1HjL4D7NrIL/Untitled) |
| Answers and manual as text | [`docs/answers.md`](docs/answers.md), [`docs/manual.md`](docs/manual.md) |

| Tier | What runs it | Who uses it |
|---|---|---|
| User interface: website | Web browser showing Laravel Blade pages styled with Bootstrap | Students, teachers and administrators |
| User interface: student app | Flutter app on Android | Students |
| Application server | Laravel (PHP 8.4) behind nginx. It answers the website with HTML pages and the student app with JSON from `/api`, using the same rules for both. | Both clients |
| Database server | MySQL 8.4 | The application server only |

The server side runs in Docker: `web` (nginx), `app` (PHP and Laravel) and `mysql`. The student app runs in the Android emulator and talks to the same server.

![System architecture: students, teachers and administrators use the website, students also use the Android app; both send HTTP requests to nginx, which passes them to Laravel, which checks the request and reads and writes MySQL.](docs/images/architecture.png)

## Run it

You need [Docker Desktop](https://www.docker.com/products/docker-desktop/) on macOS or Windows. Nothing else needs installing. On Windows, Docker Desktop uses WSL 2 (its installer sets it up); keep the project in a normal Windows folder such as `C:\Users\<you>\talaan`.

1. Copy the settings file:

   | macOS (Terminal) | Windows (PowerShell) |
   |---|---|
   | `cp .env.example .env` | `Copy-Item .env.example .env` |

   Open `.env` in any text editor and choose two passwords, `DB_PASSWORD` and `ADMIN_PASSWORD`.

2. Start the containers (the same command on both):

   ```sh
   docker compose up -d --build
   ```

3. Install, create the tables and fill them with demo data:

   ```sh
   docker compose exec app composer setup
   ```

4. Open [http://localhost:8088](http://localhost:8088).

To start again with fresh demo data, run `docker compose exec app php artisan migrate:fresh --seed`. Running `composer setup` again does the same and wipes your changes; `db:seed` on its own fails because the demo people already exist. To stop, run `docker compose down`. The data stays in a Docker volume until you run `docker compose down -v`.

MySQL reads `DB_PASSWORD` only on its first start. To change it later, run `docker compose down -v` (this deletes the data) and start again. If the password in `.env` doesn't match, any page that reads data (including pressing **Sign in**) shows "Can't connect. Check your connection.", the same page as when MySQL is stopped; the real error is in `storage/logs/laravel.log`.

If port 8088 is taken, set `APP_PORT` and `APP_URL` in `.env` and start again.

If a page shows "Permission denied" for `storage` (this happens when the project sits inside a Linux or WSL folder instead of a Windows or macOS one), run `docker compose exec app chmod -R a+rwX storage bootstrap/cache`.

On Windows the first `composer setup` takes a few minutes, because Docker reads the project folder through WSL.

## Student app (Android)

Students can also use a phone app: sign in, see their subjects and grades, join a subject with a code and edit their name. It talks to the same Laravel server through a small JSON API (`/api`, signed in with a Laravel Sanctum token). Teachers, administrators and registration stay on the website.

Docker runs the server only. The app is built with Flutter and runs in the Android emulator on the same computer, outside Docker. The emulator reaches the computer at `10.0.2.2`, so the server stays on `127.0.0.1` and nothing is opened to the network.

### One-time setup on macOS

1. Install [Flutter](https://docs.flutter.dev/get-started/install/macos) and [Homebrew](https://brew.sh).
2. Install Java 17 and the Android command-line tools:

   ```sh
   brew install openjdk@17
   brew install --cask android-commandlinetools
   ```

3. Download the Android SDK, the emulator and one system image (about 5 GB), and create the emulator `Talaan_Pixel`:

   ```sh
   export JAVA_HOME=/opt/homebrew/opt/openjdk@17
   export ANDROID_SDK_ROOT="$HOME/Library/Android/sdk"
   SDKMANAGER=/opt/homebrew/share/android-commandlinetools/cmdline-tools/latest/bin/sdkmanager
   yes | "$SDKMANAGER" --sdk_root="$ANDROID_SDK_ROOT" --licenses
   "$SDKMANAGER" --sdk_root="$ANDROID_SDK_ROOT" "cmdline-tools;latest" "platform-tools" "emulator" \
     "platforms;android-36" "platforms;android-35" "build-tools;35.0.0" "system-images;android-35;google_apis;arm64-v8a"
   "$ANDROID_SDK_ROOT/cmdline-tools/latest/bin/avdmanager" create avd -n Talaan_Pixel \
     -k "system-images;android-35;google_apis;arm64-v8a" -d pixel_8
   flutter config --android-sdk "$ANDROID_SDK_ROOT" --jdk-dir "$JAVA_HOME"
   yes | flutter doctor --android-licenses
   ```

   On an Intel Mac, use `x86_64` instead of `arm64-v8a`.

### One-time setup on Windows

1. Install [Flutter](https://docs.flutter.dev/get-started/install/windows) and [Android Studio](https://developer.android.com/studio). Android Studio brings Java and the Android SDK (in `%LOCALAPPDATA%\Android\Sdk`).
2. In Android Studio, open **More Actions → SDK Manager** and install Android 15 (API 35) and, under **SDK Tools**, the Android SDK Command-line Tools.
3. Open **More Actions → Virtual Device Manager**, create a **Pixel 8** with the **API 35 x86_64** image and name it `Talaan_Pixel`. Turn on Windows Hypervisor Platform if Android Studio asks.
4. In PowerShell, accept the licences:

   ```powershell
   flutter doctor --android-licenses
   ```

### Run it

1. Start the server as above (`docker compose up -d`).
2. Start the emulator and wait for the home screen:

   | macOS (Terminal) | Windows (PowerShell) |
   |---|---|
   | `"$HOME/Library/Android/sdk/emulator/emulator" -avd Talaan_Pixel &` | `& "$env:LOCALAPPDATA\Android\Sdk\emulator\emulator.exe" -avd Talaan_Pixel` |

   On Windows you can also press the play button next to `Talaan_Pixel` in Android Studio's Virtual Device Manager.

3. Run the app (the same commands on both):

   ```sh
   cd mobile
   flutter pub get
   flutter run
   ```

The app calls `http://10.0.2.2:8088/api`. If you changed `APP_PORT`, run `flutter run --dart-define=API_URL=http://10.0.2.2:<port>/api`. Sign in as the demo student `2026-01458` with `demo-password`.

App checks: `cd mobile && flutter analyze && flutter test`.

## Demo accounts

The seeder creates these invented people. Students and teachers share the password `demo-password`. The administrator uses the ID number and password you set in `.env` (`ADMIN_ID_NUMBER`, `ADMIN_PASSWORD`).

| Role | ID number | Name | Shows |
|---|---|---|---|
| Student | `2026-01458` | Lia Mercado | Five subjects, four grades posted |
| Student | `2026-01499` | Rey Uy | Just registered, no subjects yet |
| Student | `2026-01463` | Maria Cristina Evangelista-Villanueva | The longest name |
| Teacher | `T-1001` | Ramon Villanueva | Three subjects: fully graded, part graded, not graded |
| Teacher | `T-1007` | Elena Catindig | No subjects yet |
| Administrator | from `.env` | Teresita Abelardo by default | All students, teachers and subjects |

Join codes for trying the student side: `K7P2QX` (IT 311), `N3TW4K` (IT 221), `CMP7VB` (IT 101).

## Checks

```sh
docker compose exec app php artisan test        # feature tests
docker compose exec app vendor/bin/pint --test  # code style
docker compose exec app vendor/bin/phpstan analyse --memory-limit=1G
```

## How the code is organised

| Path | Contents |
|---|---|
| `routes/<feature>.php` | One route file per feature; signed-in routes are guarded by a permission |
| `app/Http/Controllers/<Feature>/` | Request handling |
| `app/Http/Requests/<Feature>/` | Input validation |
| `app/Services/<Feature>/` | The rules |
| `app/Models/`, `app/Policies/` | Eloquent models and ownership checks |
| `app/Enums/` | Roles and permissions |
| `database/seeders/` | Roles, one permission seeder per feature, courses, the administrator, demo data |
| `resources/views/components/` | Shared Blade components: layouts, sidebar, buttons, fields, tables, dialogs |
| `public/css/talaan.css` | The one stylesheet on top of Bootstrap |
| `routes/api.php`, `app/Http/Controllers/Api/` | The student app's JSON API (Sanctum tokens) |
| `mobile/` | The student app (Flutter, Android) |
| `docker/`, `docker-compose.yml` | nginx, PHP and MySQL containers |
| `docs/` | Scope, design rules, plan, manual and answers |

## Permissions

Each role holds named permissions, created by the seeders in `database/seeders/*PermissionSeeder.php` and checked with `permission:` middleware on every signed-in page except the home redirect and sign-out (spatie/laravel-permission). A test fails if a new route has no such check. Teachers also pass an ownership check (`app/Policies/SubjectPolicy.php`), so they work only in their own subjects. Administrators can't enter grades.

| Role | Permissions |
|---|---|
| Student | `view_own_subjects`, `join_subject`, `edit_own_profile` |
| Teacher | `manage_own_subjects`, `enter_grades` |
| Administrator | `view_students`, `edit_students`, `view_teachers`, `add_teachers`, `view_all_subjects`, `view_all_grades` |

## Notes

- Demo data only. Every person in the seeder is invented.
- Runs on one laptop and isn't meant to be put online as it is. Anyone can register a student ID nobody has used yet.
