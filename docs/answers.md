# Answers to the handout

Student Information System (Talaan) for the System Integration laboratory activity, "Designing a Simple Integrated Information System". The answers follow the handout's order. They describe the system as built: a website in Laravel with Blade, Bootstrap and MySQL, running in Docker on the presenter's laptop, and a Flutter Android app for students that uses the same server through an API.

- Source code: [https://github.com/kokoab/system-integration](https://github.com/kokoab/system-integration)
- Designs and diagrams: [Figma file](https://www.figma.com/design/w12KakUxxfp1HjL4D7NrIL/Untitled)

---

## Part A. Identify the System Components

| Component | Description | Example in our system |
|---|---|---|
| User Interface | Allows students, teachers and administrators to interact with the system. It shows data and collects input, but makes no decisions. | Two clients. The website: a web browser showing Blade pages styled with Bootstrap, used by all three roles (registration, sign-in, My subjects, the teacher's class list, the administrator's students list). The student app: a Flutter Android app with Sign in, My subjects, Join a subject and Profile. |
| Application Layer | Processes every user request and applies the rules of the system. | Laravel (PHP 8.4) in the `app` container, behind the nginx web server in the `web` container. Routes receive requests, Form Requests validate input, services apply the rules and Eloquent models read and write the data. The same Laravel application answers the website with HTML pages and the student app with JSON through an API under `/api`, using the same Form Requests and services. |
| Database Layer | Stores student records and everything linked to them. | MySQL 8.4 in the `mysql` container. Tables: `users`, `students`, `courses`, `subjects`, `enrollments`, plus the role and permission tables. The data is kept in a Docker volume, so it survives a restart. |
| Network Layer | Connects the system components so requests and responses can travel between them. | HTTP from the browser to nginx on port 8088 of the laptop. The student app runs in the Android emulator and reaches the same server at `10.0.2.2:8088`, the emulator's address for the laptop. Inside Docker, nginx passes PHP requests to the `app` container, and Laravel connects to MySQL on port 3306, over Docker's internal network. In the demo everything is on one laptop, so no LAN or Internet is needed. |
| Hardware Layer | Provides the computing resources that run the system. | The presenter's laptop, which runs Docker with all three containers, the browser and the Android emulator used in the demo. |
| Security Layer | Protects system information by checking who the user is and what their role allows. | Sign-in with an ID number and a hashed password, roles and named permissions from spatie/laravel-permission checked on every signed-in page that shows or changes records, ownership checks (a teacher works only in their own subjects), and a limit of five sign-in attempts a minute. The website remembers a signed-in user with a session cookie; the student app gets a Laravel Sanctum token at sign-in and sends it with every request. |

### Guide question 1. Why is each component important in the development of an integrated information system?

Each component does one job, and the system works only when all six do theirs. The **user interface** shows data and collects input, but holds no rules, because anything in the browser can be changed. The **application layer** holds the rules and checks every request in one place. The **database layer** keeps records permanent and consistent, for example one enrollment per student and subject. The **network layer** carries requests, the **hardware layer** runs the software, and the **security layer** limits each role to what it needs.

---

## Part B. System Architecture Diagram

Our diagram, `Student_System_Architecture`, shows the Student Information System as three tiers read from left to right, like the handout's sample. The users are on the left. In the middle are two clients: the web browser, used by all three roles, and the student app, used by students. On the right, inside one laptop running Docker, are the application server and the database server. Both clients talk to the same application server, which is the only part that talks to the database.

| Element | Function in our system |
|---|---|
| Student, Teacher and Administrator | The three users. Students register on the website, and join subjects, view their own grades and edit their name on the website or in the app. Teachers create subjects and enter grades. Administrators manage students and teachers and view all grades. |
| User Interface | Two clients. The web browser shows Blade pages styled with Bootstrap. The student app (Flutter, Android) shows the same student data in its own screens. Both show data and collect input, and neither holds rules. |
| Network Connection | HTTP from the browser and from the app to nginx, and Docker's internal network between the containers. |
| Application Server | nginx and Laravel (PHP 8.4). Receives requests, validates input and applies the rules. It answers the browser with HTML pages and the app with JSON through its API. |
| Authentication Module | Part of the application server. Signs users in with an ID number and password: the browser keeps a session cookie, the app keeps a token. Then it checks the role's permission on every signed-in request, and ownership on a teacher's subject pages. |
| Database Server | MySQL 8.4. Stores users, students, courses, subjects, enrollments and grades. |

### How information travels

The numbered arrows show the path of one request:

1. **HTTP request.** A user fills in a form in the browser, or taps a button in the student app. The client sends an HTTP request to the application server. The app adds its token to every request.
2. **Authentication and permission check.** The request passes through the Authentication Module. A signed-in request needs a signed-in user whose role holds the right permission; if the check fails, the request stops here and the user is refused. Sign-in and registration are open pages, so they skip this check and are validated instead.
3. **Data query.** Laravel validates the input and applies the rules, then sends a query to the database server.
4. **Data response.** MySQL returns the rows asked for, or confirms that the new record was saved.
5. **HTTP response.** Laravel sends the result back: an HTML page to the browser, or JSON to the app, which draws its own screen from it.

Neither client connects to the Database Server directly. Every request goes through the Application Server.

---

## Part C. Demonstrate System Integration

### How our registration follows the five workflow steps

| Handout step | What happens in our system |
|---|---|
| 1. Student submits registration information | The student opens the registration page (`/register`) in the browser and fills in the form: full name, student ID, course (chosen from a fixed list of four courses), password and Confirm password. As they type their name, it appears above the form in handwriting. They press **Create account**. |
| 2. Application receives the information | The browser sends the form over HTTP as a POST request to `/register`. nginx passes it to Laravel, and the route sends it to `RegistrationController@store`. |
| 3. System validates the information | The Form Request `RegisterRequest` checks every field on the server: the full name is 2 to 100 characters of letters, spaces, hyphens, apostrophes and periods, starting with a letter (extra spaces are removed first); the student ID is four digits, a dash and five digits, such as 2026-01458, and isn't already used; the course is one of the four on the list; and the password is 8 to 72 characters and matches its confirmation. More than 10 registration attempts a minute from one address are refused (HTTP 429). If a check fails, Laravel sends the form back with a message beside each field that needs fixing, and the student's typing is kept. |
| 4. Database stores the information | The service `StudentRegistration` saves the student in MySQL inside one transaction: a row in `users` (student ID, name and the hashed password, never the plain password), the student role, and a row in `students` linking the account to the course. If any part fails, none of it is saved. |
| 5. System displays confirmation | Laravel signs the student in and redirects to the confirmation page (`/register/done`). It shows the student's name, ID and course, and its **Join a subject** button opens My subjects with the join dialog (`/my-subjects?join=1`). |

Unlike the handout's optional HTML and JavaScript form, which only displays the typed values on the page, our form sends the data to a real application server and saves it in a real database. That makes it a full demonstration of all three tiers working together. Its source is `resources/views/registration/create.blade.php`, with the rules in `RegisterRequest` and `StudentRegistration`.

---

## Part D. Analyze System Integration

### 1. How does the user interface communicate with the application server?

The browser communicates with the application server through HTTP requests and responses. When a user opens a page, the browser sends a GET request; when they submit a form, it sends a POST request with the form data, and Laravel treats some of these as PUT for updates. nginx receives the request and passes it to Laravel, which checks it and returns a new HTML page built with Blade. The student app uses HTTP too, but through the API: it sends its token with each request and gets JSON back instead of a page. In our demo, everything runs on one laptop: the browser reaches the server at `localhost:8088`, and the app in the Android emulator reaches it at `10.0.2.2:8088`.

### 2. What is the role of the database server in the system?

The MySQL database server stores every record permanently: the user accounts, students and their courses, subjects with their join codes, enrollments and grades. It also protects the data with its own rules, such as unique student IDs, unique join codes and one enrollment per student and subject. Laravel is the only part that talks to it; the browser never connects to MySQL directly.

### 3. What might happen if the database server becomes unavailable?

Nothing can be read or saved, so users can't register, join subjects or see grades, on the website or in the app. In our system, Laravel detects that MySQL can't be reached, and the user sees "Can't connect. Check your connection." with a Try again button instead of a technical error. Records saved before the failure are kept in a Docker volume, so nothing already stored is lost, and the system works again as soon as MySQL is back. We show this live by stopping the MySQL container during the demo.

### 4. Why is authentication important in an integrated information system?

Authentication confirms who the user is before the system shows or changes any data. Our users sign in with their student or employee ID number and a password that is stored only as a hash; the student app then gets a token, so the server knows who sends each request. Once the system knows who the user is, it can decide what that person may do (authorization), so a student sees only their own grades and a teacher can change grades only in their own subjects. Without authentication, anyone could read or change academic records.

### 5. How does system integration improve the overall performance of an organization?

Integration lets everyone work from the same data instead of separate copies. In our system, a student joins a subject with a code on the website or in the app, the teacher sees them on the class list at once, and the grade the teacher enters is what the student sees in either place and what the administrator sees; nobody has to retype or pass on lists. This saves time, reduces errors from copying records by hand, and gives the school one accurate record of each student.

---

## VIII. Guide Questions and Reflection

### 1. What is the difference between system integration and system architecture?

System architecture is the plan: it defines the components of a system, what each one does and how they are arranged. System integration is the work of making those components communicate and exchange information so they function as one system. In our project, the architecture is three tiers: the website and the student app, the Laravel server, and MySQL. The integration is the HTTP requests, the API, the database connection and the checks that make them work together.

### 2. Why should system architects consider scalability when designing an information system?

A system that works for ten users may fail with thousands if growth wasn't planned. A school adds students every year, so pages and queries must keep working as the records grow. In our system, the administrator's students list shows 20 students per page with a search instead of loading every student at once, and MySQL indexes the columns used to look up and link records, such as the student ID and the join code. Because the web server, the application and the database run in separate containers, each tier could later move to its own machine by changing settings, not code.

### 3. What are the possible challenges encountered when integrating different software applications?

Each application may store data differently, so they must agree on one format; our website and student app are two separate applications that share one server and one database, and the app reads JSON from an API. Each application also needs its own way to prove who the user is, which is why the app uses a token instead of the website's cookie. The connection between them can fail, so both must handle the server being unavailable. The rules must not split either: our API reuses the website's own validation and services, so a join code or a name is checked the same way in both.

### 4. How can proper system architecture improve system security and reliability?

Separating the system into tiers puts the rules and checks on the server, where users can't change them, and keeps the database away from the clients. In our system, the student app holds no rules of its own, every signed-in request from the website or the app passes a permission check before it reaches MySQL, and passwords are stored only as hashes. For reliability, each part has one job, so a failure is easy to find and to handle; when MySQL stops, the application shows a clear message instead of crashing, and the data in MySQL stays safe.

### 5. What did you learn from designing and demonstrating an integrated information system?

We learned that a system is easier to build when we plan the whole thing first. We split it into three tiers, and we learned that the server has to check every rule, because anything on the screen can be changed. We saw integration for real when our website and our student app used the same server and the same database. When we stopped MySQL during the demo, the system showed a clear message instead of crashing, which showed us that the parts are separate. We also learned to test every rule and to keep every part simple enough to explain.

---

## IX. Conclusion

Designing Talaan showed us how the parts of an information system fit together. We made one plan first and split the system into three tiers: the user interface, the application server and the database. The website and our student app both send requests to the same Laravel server, which checks who the user is and every rule before it reads or saves anything in MySQL. The app reaches the server through an API, so two separate applications share one server and one database. When we stopped MySQL, users saw a clear message instead of a crash, which showed us that the parts are separate. We tested every rule and kept every part simple enough to explain. This is why architecture and integration matter: a clear plan keeps each part simple, and good integration lets separate parts work as one reliable system.

---

## Expected output 5. How the components are integrated

Talaan is a three-tier system. The server runs in Docker on the presenter's laptop, in three containers: `web` (nginx), `app` (Laravel on PHP) and `mysql`.

The **user interface** has two clients. All three roles use the website in a browser, and students can also use a Flutter Android app. Neither holds rules. Both send HTTP requests over the **network** to nginx, which passes them to the **application server**, Laravel. The browser gets HTML pages back; the app gets JSON through an API.

Laravel handles each signed-in request in the same order. First the **security layer** checks who the user is, by session cookie or app token, and that their role holds the permission the route needs; a teacher's subject pages also check ownership. Next, a Form Request validates the input, and a service applies the rules. The website and the API use the same Form Requests and services, so both follow the same rules. Eloquent models then read from and write to the **database server**, MySQL. Sign-in and registration are open pages, so they are validated without a permission check.

Neither client connects to MySQL directly. If MySQL stops, users see "Can't connect. Check your connection." instead of a crash.

---

## Notes for the presenter (not submitted)

Leave this section out of the PDF export.

### Diagram brief for the designer

Save the diagram as `Student_System_Architecture` (PNG or PDF). It must match Part B.

A three-tier layout read from left to right, like the handout's sample, with the users on the far left.

| Element | What to draw | Label (component and function) |
|---|---|---|
| Student, Teacher and Administrator | Three user figures, stacked | **Users.** Student: registers, joins subjects, views own grades. Teacher: creates subjects, enters grades. Administrator: manages students and teachers, views all grades. |
| User Interface | A browser window and a phone, side by side | **User Interface.** Web browser: Blade pages with Bootstrap, all three roles. Student app: Flutter on Android, students only. Both show data and collect input. |
| Network Connection | The arrows between the tiers, labeled | **Network Connection.** HTTP from the browser (`localhost:8088`) and from the app (`10.0.2.2:8088`) to the server; Docker's internal network between the containers. |
| Application Server | A box containing nginx and Laravel | **Application Server (nginx + Laravel).** Receives requests, validates input, applies the rules. HTML pages to the browser, JSON through the API to the app. |
| Authentication Module | A box inside the application server, on the request path | **Authentication Module.** Signs users in with an ID number and password (session cookie for the browser, token for the app), then checks the role's permission, and ownership on a teacher's subject pages. |
| Database Server | A database cylinder | **Database Server (MySQL).** Stores users, students, courses, subjects, enrollments and grades. |

Draw a dashed border around the application server and the database server, labeled **"Docker on the presenter's laptop"**, to show where they run. Draw the two clients' arrows meeting at the same application server; on the way back, label the browser's arrow "HTML page" and the app's arrow "JSON".

Wording rules for the diagram:

- Label the arrows with the handout's names: **HTTP request**, **Data query**, **Data response**, **HTTP response**. Not "Request", "Query", "Result" or "Reply".
- Say "website" or "browser" and "student app" exactly, so it's always clear which client is meant.
- Don't say "securely" or "HTTPS" on the Network Connection. The demo uses plain HTTP on one laptop.
- Nothing from the old design: no Cloudflare, no Internet, and no app for teachers or administrators.

### Demo script

Before the presentation: run `docker compose up -d`, then `docker compose exec app php artisan migrate:fresh --seed` for clean demo data. Open `http://localhost:8088/register`. Keep a terminal open in the project folder.

**1. Successful registration (about one minute)**

- Say: "A new student registers. This form is the user interface."
- Type an invented student: name **Ana Dela Rosa**, student ID **2026-01520**, course **BSIT**, and a password.
- Press **Create account**.
- Say: "The browser sent the form to Laravel. Laravel checked it, saved the student in MySQL and signed her in. This is the confirmation, and it leads straight to joining a subject."
- Optional: join a subject with the code `K7P2QX` to show the next step.

**2. Missing fields**

- Sign out and open `/register` again. Leave the name and the course empty, then press **Create account**.
- Say: "The server checked the form and found missing fields. Each message sits beside the field to fix, and nothing was saved."
- If asked about browser checks, say: "The form has no browser checks, so the server does all the checking."

**3. A student ID that's already used**

- Fill in the form with the student ID **2026-01458**, which belongs to the demo student Lia Mercado.
- Say: "Laravel asked MySQL whether this student ID exists. It does, so the form says the ID is already used, and no second account is created."

**4. MySQL stopped**

- With the registration form open and filled in, run in the terminal:

  ```sh
  docker compose stop mysql
  ```

- Press **Create account**.
- Say: "The database server is down. Instead of crashing, the application shows 'Can't connect. Check your connection.' with a Try again button, and nothing was saved."
- Run `docker compose start mysql`, wait a few seconds for MySQL to be ready, and press **Try again**. The form opens again; fill it in and press **Create account**.
- Say: "The database is back, so registration works again. The interface, the application server and the database are separate parts, and the application handles one of them failing."
