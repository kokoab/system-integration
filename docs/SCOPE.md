# Scope

Student Information System (SIS) for the System Integration final requirement. It will be presented live, so every part must be easy to read and explain. The handout asks for six functions: student registration, student profile management, subject enrollment, grade management, database storage and user authentication. Anything beyond them is built only when the system can't work without it.

## Architecture

Three tiers. The interface never talks to the database directly.

| Component | What it does | What we use |
|---|---|---|
| User interface | Pages for students, teachers and administrators, and a mobile app for students | Web browser showing Blade pages styled with Bootstrap; a Flutter app for students on Android |
| Network | Carries requests and responses | HTTP from the browser to nginx at `localhost`, then Docker's internal network between the containers |
| Application server | Checks each request and applies the rules | Laravel (PHP) behind nginx |
| Security | Confirms who the user is and what their role allows | Laravel sign-in with hashed passwords, roles and permissions, policies |
| Database server | Stores the records | MySQL |
| Hardware | Runs everything | The presenter's laptop: it runs the browser and the three Docker containers |

The server side runs in Docker on one laptop: an `nginx` container, an `app` container with PHP, and a `mysql` container. Nothing is deployed online.

The student mobile app is a second client of the same application server. It calls a small JSON API (`/api/...`) with a Sanctum token instead of a browser cookie. In the demo it runs in the Android emulator on the same laptop and reaches the server at `10.0.2.2:8088`, the emulator's address for the laptop, so nothing is opened to the network. The app is built with Flutter on the laptop, outside Docker.

## What each role can do

| Function | Student | Teacher | Administrator |
|---|---|---|---|
| Registration | Registers own account | | Adds teacher accounts |
| Sign in and out | Student ID and password, on the website or the app | Employee ID and password | Employee ID and password |
| Profile | Views own, edits own name (website or app) | | Views and edits all students, including course and student ID |
| Subject enrollment | Joins a subject with its join code (website or app) | Creates subjects, each with a join code, and sees who joined | Views all subjects and who joined |
| Grades | Views own (website or app) | Enters and changes grades in own subjects | Views all, read only |

The first administrator and the demo data come from the database seeder.

## Registration workflow

1. The student fills in name, student ID, course and password.
2. The browser sends the form to Laravel.
3. Laravel checks that the required fields are complete and that the student ID is unused.
4. Laravel saves the student in MySQL.
5. Laravel signs the student in and shows a confirmation that leads to joining a subject.

Missing fields show messages beside the fields. A used student ID says so. If MySQL is unavailable, the page says "Can't connect. Check your connection."

## Joining a subject

Like a class code in Google Classroom. A teacher creates a subject and gets a six-character join code, such as `K7P2QX`. Students type the code to join. A student can join a subject only once.

## Data

| Table | Holds |
|---|---|
| `users` | ID number (unique), name, password hash |
| `courses` | Fixed list: BSIT, BSEd, BEEd, BSTM |
| `students` | user, course |
| `subjects` | code, title, join code (unique), teacher |
| `enrollments` | student, subject, grade (empty until entered). One row per student and subject |
| roles and permissions | From spatie/laravel-permission, as in SIS Projects |

## Rules

- Grades use the 1.00 to 5.00 scale, with two decimal places (confirmed 7 Dec 2026).
- Registration is open and needs no administrator approval (confirmed 7 Dec 2026).
- Teachers can change a posted grade in their own subjects. All edits in a subject are saved together, and changed posted grades are confirmed once, in one list (confirmed 7 Dec 2026).
- A posted grade can be changed but not cleared. An empty grade field means the grade hasn't been entered.
- Students can't change their own course or student ID. Administrators can.
- Every signed-in request is checked on the server: the role's permission, then ownership where a record belongs to someone (a teacher's own subject). Students' pages read only their own record, so they take no ID from the URL.
- The administrator has no "allow everything" rule. Administrators can't enter grades.
- One semester only.
- The demo uses invented people only.

## Validation

The server checks every form; the browser's own checks are off so the server's messages show. Fields also stop typing at their limit. Every limit matches its database column.

| Field | Rule | Message |
|---|---|---|
| Full name | 2 to 100 characters; letters (any language), spaces, hyphens, apostrophes and periods, starting with a letter; extra spaces removed | "Enter your full name.", "Use at least 2 characters.", "Use 100 characters or fewer.", "Use letters, spaces, hyphens, apostrophes and periods only." |
| Student ID | Four digits, a dash, five digits; not already used | "Use the format 2026-01458.", "This student ID is already used." |
| Employee ID | T, a dash, four digits; not already used | "Use the format T-1001.", "This employee ID is already used." |
| Course | One of the four courses | "Choose a course." |
| Password | 8 to 72 characters (bcrypt reads only 72 bytes), typed twice | "Use at least 8 characters.", "Use 72 characters or fewer.", "The passwords don't match." |
| Subject code | Letters, a space and a number, up to 20 characters; saved in capitals ("it221" becomes "IT 221") | "Use letters, a space and a number, for example IT 221." |
| Subject title | 3 to 150 characters | "Use at least 3 characters.", "A subject title has up to 150 characters." |
| Join code | Six characters from the join-code alphabet; trimmed and upper-cased | "A join code has 6 characters.", "No subject has this join code." |
| Grade | Empty, or 1.00 to 5.00 with up to two decimals; a posted grade can't be cleared | "1.00 to 5.00", "Can't be removed" |
| Search | Text only, cut to 100 characters | (no message) |

## Out of scope

Mobile app for teachers and administrators, registering from the app, iPad layouts, announcements, dashboards and charts, teacher and administrator profile pages, changing or resetting passwords, deleting subjects, filters and sorting, email, payments, schedules, file uploads, more than one semester, deployment online.

## Decisions

- **Laravel, Blade, Bootstrap and MySQL in Docker (17 Dec 2026).** With the mobile app cut, nothing needs Cloudflare, so the owner chose Laravel with Blade. MySQL matches the handout's example. Plain Docker Compose (nginx, PHP, MySQL), following SIS Projects, rather than Laravel Sail. Bootstrap for styling, with Talaan's tokens.
- **Eloquent models (17 Dec 2026).** Chosen by the owner over plain SQL.
- **Sign in with an ID number, not email (17 Dec 2026).** Students use their student ID, staff their employee ID. A password stays, because student IDs are widely known and authentication is one of the six graded functions.
- **Join codes instead of an administrator assigning subjects (17 Dec 2026).** Teachers create subjects, as in Google Classroom.
- **Permissions follow SIS Projects (17 Dec 2026).** Named permissions per role, seeded, checked by route middleware. Policies are added for ownership, which SIS doesn't check.
- **Announcements and dashboards cut (17 Dec 2026).** Not in the handout. Each role lands on its main page instead of a dashboard.
- **Student mobile app added back (17 Dec 2026).** The owner asked for it so the system shows two separate applications, a website and a phone app, sharing one API and database: integration between applications, not only between tiers. Students only: sign in, My subjects with grades, join a subject, edit their name. Registration, teachers and administrators stay on the website. Flutter on Android, run in the emulator; the API uses Laravel Sanctum tokens. Android SDK installed with the command-line tools, not Android Studio (owner's choice).
- **Students list pages through results (17 Dec 2026).** 20 per page with search, so it keeps working with thousands of students.
- **Seeded and documented for anyone who pulls the repository (17 Dec 2026).** The database seeder creates roles, permissions, courses, the administrator and demo data. The README explains setup.
- **No agent runs above high effort (17 Dec 2026).**
- Earlier decisions on Cloudflare, Flutter and the mobile app are superseded.

## Submission

| Output | File |
|---|---|
| Diagram | `Student_System_Architecture` (PNG or PDF) |
| Components table, answers, conclusion, documentation | `Batiancela_SystemIntegration_LabActivity.pdf`, exported from Figma |
| Demonstration | Live on the presenter's laptop, plus the source code |
| Source code | [GitHub](https://github.com/kokoab/system-integration) |
| Designs and diagrams | [Figma](https://www.figma.com/design/w12KakUxxfp1HjL4D7NrIL/Untitled) |

"What did you learn" and the conclusion are written from the owner's own notes.
