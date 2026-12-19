# Talaan user and operator manual

On-screen words are in **bold**. Commands go in a terminal opened in the project folder.

The source code is on [GitHub](https://github.com/kokoab/system-integration). The screens and diagrams are in the [Figma file](https://www.figma.com/design/w12KakUxxfp1HjL4D7NrIL/Untitled).

---

## 1. What the system is

Talaan is a small Student Information System for one school semester. Students register and join their subjects with a join code, teachers enter grades, and administrators look after the student and teacher records. It runs on one laptop, in three Docker containers: nginx (the web server), Laravel (the application) and MySQL (the database). Everyone uses the website. Students can also use the student app, an Android app that runs in the Android emulator on the same laptop and uses the same server and data (section 7). The system isn't online, and it sends no email.

| Role | What they do | Main page after signing in |
|---|---|---|
| Student | Registers, joins subjects with a join code, reads their grades, edits their own name | **My subjects** |
| Teacher | Creates subjects, shares join codes, enters and changes grades in their own subjects | **Subjects** |
| Administrator | Views and edits students, adds teachers, views every subject and grade (read only) | **Students** |

Each person sees only the menu items their role allows. The menu is on the left; on a narrow window it hides behind the **Open menu** button at the top.

---

## 2. Setting it up

You need a laptop with [Docker Desktop](https://www.docker.com/products/docker-desktop/). Nothing else needs installing: PHP, Laravel and MySQL all come inside the containers.

### First time

1. Install Docker Desktop and open it. Wait until it says Docker is running.
2. Open a terminal in the project folder and copy the settings file:

   ```sh
   cp .env.example .env
   ```

3. Open `.env` in a text editor and fill in two passwords:
   - `DB_PASSWORD`: the password Laravel uses to connect to MySQL. Choose anything; nobody types it on any page.
   - `ADMIN_PASSWORD`: the administrator's sign-in password. The administrator's ID number is `ADMIN_ID_NUMBER`, which is `ADMIN-0001` unless you change it.
4. Build and start the containers. The first time takes a few minutes.

   ```sh
   docker compose up -d --build
   ```

5. Install Laravel's packages, create the tables and fill them with demo data:

   ```sh
   docker compose exec app composer setup
   ```

6. Open [http://localhost:8088](http://localhost:8088) in a browser. The **Sign in** page appears.

### Every day after that

| To | Run |
|---|---|
| Start | `docker compose up -d` |
| Stop | `docker compose down` (the data is kept) |
| Start again with fresh demo data | `docker compose exec app php artisan migrate:fresh --seed` |
| Delete everything, including the data | `docker compose down -v` |

Starting again with fresh demo data deletes every change made in the system, such as new students and grades. Running `composer setup` again does the same.

### If port 8088 is taken

Another program may already use port 8088. In `.env`, change both lines to a free port, for example 8090:

```
APP_PORT=8090
APP_URL=http://localhost:8090
```

Then run `docker compose up -d` and open the new address.

The site only answers on the laptop itself (`localhost`). Other devices on the network can't open it.

---

## 3. Signing in

Everyone signs in with an ID number, not an email address.

| Role | ID number format | Example |
|---|---|---|
| Student | Student ID: 4 digits, a dash, 5 digits | `2026-01458` |
| Teacher | Employee ID: T, a dash, 4 digits | `T-1001` |
| Administrator | Set in `.env` as `ADMIN_ID_NUMBER` | `ADMIN-0001` |

1. Open [http://localhost:8088](http://localhost:8088).
2. Type your **ID number** and **Password**.
3. Press **Sign in**. You land on your role's main page.

To sign out, press **Sign out** at the bottom of the menu.

### Demo accounts

All of these people are invented. Students and teachers share the password `demo-password`.

| Role | ID number | Name | Useful for showing |
|---|---|---|---|
| Student | `2026-01458` | Lia Mercado | Five subjects, four grades posted |
| Student | `2026-01499` | Rey Uy | No subjects yet |
| Student | `2026-01463` | Maria Cristina Evangelista-Villanueva | A long name |
| Teacher | `T-1001` | Ramon Villanueva | Three subjects: fully graded, part graded, not graded |
| Teacher | `T-1007` | Elena Catindig | No subjects yet |
| Administrator | `ADMIN-0001` (or your `.env` value) | Teresita Abelardo | Everything, read only for grades |

The administrator's password is the `ADMIN_PASSWORD` you set in `.env`.

### Sign-in messages

| Message | Meaning | What to do |
|---|---|---|
| **Enter your ID number.** | The ID number box is empty. | Type your ID number. |
| **Enter your password.** | The password box is empty. | Type your password. |
| **Use 72 characters or fewer.** | The password is longer than any password the system accepts. | Check that you typed your password, not something pasted by mistake. |
| **Wrong ID number or password.** | No account matches. The app doesn't say which one is wrong, so nobody can find out which ID numbers exist. | Check both and try again. |
| **Too many attempts. Wait a minute, then try again.** | Five sign-in attempts in one minute for the same ID number. This slows down anyone guessing passwords. | Wait one minute, then press **Go back** and sign in. |

If you're already signed in, the **Sign in** and **Create account** pages send you to your main page. Sign out first to use them.

---

## 4. For students

### Register

1. On the **Sign in** page, press **Create account**.
2. Fill in:
   - **Full name**
   - **Student ID**, for example `2026-01458`
   - **Course**: choose BS Information Technology, Bachelor of Secondary Education, Bachelor of Elementary Education or BS Tourism Management
   - **Password**, at least 8 characters, and the same password again in **Confirm password**
3. Press **Create account**.

If something needs fixing, a message appears under the field. Everything you typed stays, except the passwords:

| Message | What to do |
|---|---|
| **Enter your full name.** / **Enter your student ID.** / **Choose a course.** / **Enter a password.** | Fill in the empty field. |
| **Use at least 2 characters.** (name) | Type your full name. |
| **Use 100 characters or fewer.** (name) | Shorten the name, for example by using an initial for a middle name. |
| **Use letters, spaces, hyphens, apostrophes and periods only.** | Remove digits and symbols. The name must start with a letter. Names such as "Ma. Cristina O'Brien-Santos" and letters such as ñ and é are fine. |
| **Use the format 2026-01458.** | Type the student ID as 4 digits, a dash and 5 digits. |
| **This student ID is already used.** | Someone has already registered this ID. Check your ID; if it's yours, ask the administrator. |
| **Use at least 8 characters.** | Choose a longer password. |
| **Use 72 characters or fewer.** | Choose a shorter password. The system can't use more than 72 characters of a password. |
| **The passwords don't match.** | Type the same password in both boxes. |

Extra spaces in a name are removed when it's saved, so "  Ana   Dela Rosa " becomes "Ana Dela Rosa". Each box also stops accepting typing at its limit.

### The Account created page

After registering, you're signed in and see **Account created**, with your **Student ID** and **Course**. Press **Join a subject** to go to **My subjects** with the join box already open.

### Join a subject

Your teacher gives you a six-character join code, such as `K7P2QX`.

1. On **My subjects**, press **Join a subject**.
2. Type the code in **Join code**. Small letters and spaces before or after are fine.
3. Press **Join**. The subject appears in your list and **Joined** with the subject's name shows briefly at the top.

| Message | What to do |
|---|---|
| **Enter the join code.** | Type the code. |
| **A join code has 6 characters.** | Check the code; it has exactly six letters and digits. |
| **No subject has this join code.** | Check the code with your teacher. Codes use only capital letters and digits, and never 0, O, 1 or I, so a character that looks like one of those is another. |
| **You already joined this subject.** | Nothing to do. It's already in your list. |

### Read your grades

**My subjects** lists each subject with its code, its teacher and your **Grade**. Grades run from 1.00 to 5.00. **Not yet** means your teacher hasn't entered a grade.

### Edit your name

1. Press **Profile** in the menu.
2. Change **Full name** and press **Save changes**. **Profile saved.** appears.

The name follows the same rules as on registration: 2 to 100 characters, made of letters, spaces, hyphens, apostrophes and periods.

Your student ID and course are shown but can't be changed here. If they're wrong, ask the administrator.

---

## 5. For teachers

### Create a subject and share its join code

1. On **Subjects**, press **Create subject**.
2. Type the **Code** and the **Title**.
   - **Code:** 2 to 6 letters, a space and a number of 2 to 4 digits, with an optional letter at the end, such as `IT 311` or `CS 101A`. It's saved in capitals, and the space is added for you: `it221` is saved as `IT 221`.
   - **Title:** 3 to 150 characters.
3. Press **Create subject**.

| Message | What to do |
|---|---|
| **Enter the subject code.** / **Enter the subject title.** | Fill in the empty field. |
| **Use letters, a space and a number, for example IT 221.** | Type the code as letters, then the number, such as `IT 221`. |
| **A subject code has up to 20 characters.** | Shorten the code. |
| **Use at least 3 characters.** | Type the full subject title. |
| **A subject title has up to 150 characters.** | Shorten the title. |

The app opens the new subject's class list and creates its join code. Until students join, the page shows **No students yet** with the join code in large letters. Read or show this code to your class; they type it under **Join a subject**. The code also stays on your **Subjects** list, in the **Join code** column, and at the top of the class list once students have joined.

Join codes are random and can't be guessed, so only people you give the code to can join.

### The class list

On **Subjects**, each row shows the subject, its join code, the number of **Students** and how many are **Graded**, such as **3 of 5**. Click a subject to open its class list: every student who joined, with their **Grade**, **Student ID** and **Course**.

Type in **Search students** to show only the students whose name or student ID matches. It filters as you type and keeps any grades you've typed but not saved. **No student matches that search.** means no one matched.

### Enter grades

1. Click a student's grade. The field opens with its value selected, so typing replaces it.
2. Type a grade from 1.00 to 5.00, with up to two decimal places, such as `1.75` or `2`.
3. Move to the next student with the keys below. Changed grades are marked as changed.
4. When you're done, press **Save grades** at the top. It stays grayed out until you change something.

| Key | Does |
|---|---|
| **Enter** or **Down arrow** | Next student |
| **Up arrow** | Previous student |
| **Esc** | Puts the saved grade back in this field |

**Enter** never saves. All your changes in the subject are saved together when you press **Save grades**. **Grades saved** appears at the top.

If a grade is wrong, nothing is saved. The class list comes back with everything you typed, and **1.00 to 5.00** appears under each wrong grade. The cursor goes to the first one. Fix it and press **Save grades** again.

### Change a posted grade

A posted grade is one that was already saved. You can change it:

1. Type the new grade over it and press **Save grades**.
2. A box opens titled **1 posted grade will change** (or **3 posted grades will change**, and so on). It lists each student with the old grade struck through and the new grade beside it.
3. Press **Save grades** to save everything, or **Keep editing** to go back with your typing kept.

New grades for students who had none don't need this confirmation. Nothing is saved until you confirm.

### Why a posted grade can't be removed

An empty grade field means "not entered yet". If a posted grade could be emptied, a student who had a grade would look as if they'd never been graded. So if you clear a posted grade and save, **Can't be removed** appears under it and nothing is saved. To correct a grade, type the right one instead.

---

## 6. For administrators

### Students

**Students** lists every student, newest first, 20 to a page, with their **Student ID**, **Course** and number of **Subjects**.

- **Search:** type a name or student ID in **Search students** and press Enter. **No students match** with your search shows when nothing matches; press **Clear search** to see everyone again.
- **Paging:** the bottom of the list shows, for example, **1 to 20 of 121**, with page links.
- **Edit:** click a student. Change **Full name**, **Student ID** or **Course**, then press **Save changes**. **Student saved.** appears. **Cancel** goes back without saving. The name, student ID and course messages are the same as on registration (section 4), except that an empty name shows **Enter the full name.**

Only administrators can change a student's ID or course.

### Teachers

**Teachers** lists every teacher with their **Employee ID** and number of **Subjects**.

To add a teacher:

1. Press **Add teacher**.
2. Fill in **Employee ID**, **Full name**, **Password** and **Confirm password**.
3. Press **Add teacher**. **Added** with the teacher's name appears.
4. Tell the teacher their employee ID and password. The app has no way to change or reset passwords, so choose one you can pass on safely.

The employee ID must be a capital T, a dash and four digits, such as `T-1001`. Otherwise **Use the format T-1001.** appears. **This employee ID is already used.** means another account has it. Student IDs use a different format, so a teacher can't take a student's ID.

The name and password follow the same rules as on registration (section 4): a name of 2 to 100 characters, made of letters, spaces, hyphens, apostrophes and periods, and a password of 8 to 72 characters, typed twice. An empty name shows **Enter the full name.**, and an empty employee ID shows **Enter the employee ID.**

### Subjects

**Subjects** lists every subject in the school, with its teacher, number of **Students** and how many are **Graded**.

- **Search:** type part of a code, title or teacher's name in **Search subjects** and press Enter. Searches longer than 100 characters are cut to 100. **Clear search** shows everything again.
- **Paging:** 20 subjects to a page, with page links at the bottom.
- **Class list:** click a subject to see its teacher, join code and every student with their grade. This page is read only: administrators can see grades but can't enter or change them. Grades belong to the teacher of the subject.

---

## 7. Student app

The student app is for students only. It does four things: sign in, show **My subjects** with grades, join a subject, and change your name. To create an account, use the website (section 4). Teachers and administrators use the website.

### Setting it up

The app runs in the Android emulator on the same laptop as the server. Start the server first (section 2), then start the emulator and the app. See the README for the exact commands. The app reaches the server at `10.0.2.2:8088`, which is how the emulator reaches the laptop's port 8088. If you changed `APP_PORT`, see the README for pointing the app at the new port.

### Sign in

1. Type your **ID number** and **Password**. Tap the eye to show or hide the password.
2. Tap **Sign in**.

New students tap **New student? Create an account on the website**.

| Message | What to do |
|---|---|
| **Wrong ID number or password.** | Check both and try again. |
| **Too many attempts. Wait a minute, then try again.** | Wait one minute. The limit is five sign-in attempts a minute, as on the website. |
| **Can't connect. Check your connection.** | The app can't reach the server. Check that the containers are running, then tap **Try again**. |
| **Teachers and administrators sign in on the website.** | A teacher or administrator ID was used. Sign in on the website instead. |

### My subjects

Your name is at the top, then each subject with its code, teacher and grade. **Not yet** means no grade has been entered. Pull the list down to refresh it. A new student sees **No subjects yet**.

If the server can't be reached, the list shows **Can't connect. Check your connection.** Tap **Try again**.

### Join a subject

1. Tap **Join a subject**.
2. Type the **Join code** from your teacher, such as `N3TW4K`.
3. Tap **Join**. The subject appears in the list, and **Joined** with the subject's name shows at the bottom, such as **Joined IT 221 Networking 1**.

The messages are the same as on the website: **No subject has this join code.**, **You already joined this subject.**, **A join code has 6 characters.** and **Enter the join code.**

### Profile

Tap **Profile** at the bottom. It shows your student ID and course, which only the administrator can change.

1. Change **Full name**.
2. Tap **Save changes**. **Profile saved.** appears.

The name rules and messages are the same as on the website, such as **Use letters, spaces, hyphens, apostrophes and periods only.** and **Use 100 characters or fewer.**

To sign out, tap **Sign out** on the Profile screen. This signs out only this app; the website stays as it was.

The app and the website show the same data. A subject joined in the app appears on the website, and a grade a teacher saves appears in the app after you refresh.

---

## 8. When something goes wrong

Full-page messages always have a button with the next step.

| Message | Why it appears | What to do |
|---|---|---|
| **Can't connect. Check your connection.** | The application can't reach the MySQL database. Usually MySQL is stopped. The **Sign in** page still opens, but signing in and every page with data shows this message. | Run `docker compose start mysql` (or `docker compose up -d`), wait a few seconds, then press **Try again**. |
| **Can't connect. Check your connection.** even with MySQL running | `DB_PASSWORD` in `.env` doesn't match the password MySQL was first created with. MySQL reads it only on its very first start. | Put back the original password in `.env`. Or, if you don't need the data, run `docker compose down -v` (this deletes all data), then `docker compose up -d` and `docker compose exec app composer setup`. The exact error is in `storage/logs/laravel.log`. |
| **Too many attempts. Wait a minute, then try again.** | Too many tries in one minute: five sign-ins, or ten registrations or join attempts. | Wait one minute, then press **Go back**. |
| **This page expired. Go back and try again.** | The form was open too long (about two hours) or you signed out in another tab. | Press **Go back**, reload the page and send the form again. |
| **You can't open this page.** | Your role isn't allowed on this page, such as a teacher opening another teacher's subject. | Press **Go to your main page**. |
| **This page doesn't exist.** | The address is wrong or the record no longer exists. | Press **Go to your main page**. |
| **Something went wrong. Try again.** | An unexpected error in the application. | Press **Try again**. If it happens again, check `storage/logs/laravel.log`. |
| **Reload the page and try again.** | The grades sent didn't match the class list on the page. | Reload the class list and enter the grades again. |
| **Some of these students are not in this subject. Reload the page and try again.** | The saved grades didn't match this subject's class list. | Reload the class list and enter the grades again. |
| The student app shows **Can't connect. Check your connection.** | The app can't reach the server, or MySQL is stopped. | Check that the containers are running, then tap **Try again**. |
| The browser can't open `localhost:8088` at all | The containers aren't running, or Docker Desktop is closed. | Open Docker Desktop and run `docker compose up -d`. |

### Form messages

A form message appears under the field to fix. Nothing is saved until every field is right, and what you typed stays, except passwords. The browser doesn't check the forms; the server checks every one.

| Field | Message | What to do |
|---|---|---|
| Any required field | **Enter your full name.**, **Enter the full name.**, **Enter your student ID.**, **Enter the employee ID.**, **Choose a course.**, **Enter a password.**, **Enter the subject code.**, **Enter the subject title.**, **Enter the join code.**, **Enter your ID number.**, **Enter your password.** | Fill in the field. |
| Full name | **Use at least 2 characters.** / **Use 100 characters or fewer.** | Use a name of 2 to 100 characters. |
| Full name | **Use letters, spaces, hyphens, apostrophes and periods only.** | Remove digits and symbols, and start with a letter. |
| Student ID | **Use the format 2026-01458.** / **This student ID is already used.** | Four digits, a dash, five digits, not used by anyone else. |
| Employee ID | **Use the format T-1001.** / **This employee ID is already used.** | T, a dash, four digits, not used by anyone else. |
| Password | **Use at least 8 characters.** / **Use 72 characters or fewer.** / **The passwords don't match.** | 8 to 72 characters, the same in both boxes. |
| Subject code | **Use letters, a space and a number, for example IT 221.** / **A subject code has up to 20 characters.** | Letters, a space, a number. Small letters are fine: `it221` is saved as `IT 221`. |
| Subject title | **Use at least 3 characters.** / **A subject title has up to 150 characters.** | A title of 3 to 150 characters. |
| Join code | **A join code has 6 characters.** / **No subject has this join code.** / **You already joined this subject.** | Check the code with your teacher. |
| Grade | **1.00 to 5.00** | A grade from 1.00 to 5.00, with up to two decimals. |
| Grade | **Can't be removed** | A posted grade can be changed but not emptied. Type the correct grade. |

Each role's section (3 to 6) explains these messages in context.

---

## 9. Presentation checklist

### Before the demo

1. Open Docker Desktop and run `docker compose up -d`.
2. Reset to fresh demo data: `docker compose exec app php artisan migrate:fresh --seed`.
3. Open these tabs:
   - [http://localhost:8088/register](http://localhost:8088/register), signed out, for the registration demo.
   - A private window signed in as teacher `T-1001`, on **Subjects**.
   - Another browser or profile signed in as the administrator, on **Students**. Sign-ins are per browser, so one window can hold only one person at a time.
4. Start the Android emulator and open the student app, signed in as `2026-01458` (see the README for the commands).
5. Keep a terminal open in the project folder for stopping MySQL.
6. Have the demo script ready: `docs/answers.md`, "Notes for the presenter", Demo script.
7. Check that the student ID you'll register, such as `2026-01520`, isn't already in **Students**.

### The database-down moment

1. With the registration form filled in, run:

   ```sh
   docker compose stop mysql
   ```

2. Press **Create account**. The page shows **Can't connect. Check your connection.** Nothing was saved.
3. Bring MySQL back:

   ```sh
   docker compose start mysql
   ```

4. Wait about ten seconds for MySQL to be ready, press **Try again**, fill in the form and press **Create account**. It works again.

### After the demo

Run `docker compose down` to stop. Run `migrate:fresh --seed` before the next rehearsal.
