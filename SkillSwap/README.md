# SkillSwap – Skill Barter & Exchange Platform

SkillSwap is a premium web platform designed for collaborative learning, allowing users to exchange skills directly without monetary payment. It bridges the gap between those eager to share their expertise (e.g., coding, design, music, cooking) and those looking to acquire new abilities.

---

## Folder Structure

```text
SkillSwap/
│
├── index.php                 # Landing page with hero, search, features, testimonials
├── login.php                 # User login authentication
├── register.php              # User signup registration
├── logout.php                # Session destroyer
├── dashboard.php             # User overview (stats, progress, matches, incoming requests)
├── profile.php               # User profile edit & CRUD for offered/wanted skills
├── search.php                # Interactive filters & skill exploration search
├── requests.php              # Outgoing & incoming exchange request manager
├── messages.php              # AJAX-based conversation chat room
├── feedback.php              # Rating feedback score (1-5 stars)
│
├── admin/
│   ├── index.php             # Admin panel analytics dashboard
│   ├── login.php             # Admin panel authentication
│   ├── users.php             # Admin user moderator management
│   └── skills.php            # Admin skills listings moderator management
│
├── database/
│   └── schema.sql            # MySQL schema script with pre-seeded categories & test users
│
├── includes/
│   ├── db.php                # PDO connection utility
│   ├── auth.php              # Session checks, helper functions, matching logic
│   ├── header.php            # Common HTML header, navbar, badge counts
│   └── footer.php            # Common HTML footer, toast alerts, scripts
│
├── assets/
│   ├── css/
│   │   └── style.css         # Custom layout styling (gradients, animations, glassmorphism)
│   ├── js/
│   │   └── main.js           # AJAX handlers, search debouncer, polling chats, Chart.js configs
│   └── images/               # Default avatars and vector icons
│
├── api/
│   ├── search_skills.php     # Endpoint for real-time skill search
│   ├── manage_request.php    # Endpoint to accept/reject/request exchanges
│   └── chat.php              # AJAX chat fetch/post handler
│
├── uploads/
│   └── default_avatar.svg    # Default vector icon avatar fallback
└── README.md                 # Project explanation, setup guides, and Viva Q&A
```

---

## Features

1. **User Authentication**: Secure password hashing via `PASSWORD_BCRYPT`, validation, and role-based session control (User vs. Admin).
2. **User Profile System**: Custom avatar image upload (PNG/JPG validation, 2MB limits), profile completeness meter, biography, and social accounts integration.
3. **Skill Management**: Complete CRUD actions for listing skills you want to teach (Offers) and skills you want to learn (Wants) including difficulty levels (Beginner, Intermediate, Expert).
4. **Dynamic Explorer & Search**: AJAX-based live search allowing filters by category, difficulty level, or exchange type.
5. **Barter Proposal Engine**: Create, accept, reject, or complete barter proposals. Checks to ensure duplicates are blocked.
6. **Live Conversational Chat**: Polling-based AJAX messaging room permitting partners to coordinate barter schedules in real-time.
7. **Reputation Engine**: Rate exchange partners out of 5 stars. Submitting reviews dynamically updates target user average rating.
8. **Admin Panel**: Administrator overview displaying counts of users, listings, completed exchanges, and moderation interfaces to add/delete records or flag inappropriate content.

---

## Installation & Setup Guide

### 1. XAMPP Localhost Execution Steps
1. **Download and Install XAMPP** from [Apache Friends](https://www.apachefriends.org/) (Choose version supporting PHP 8+).
2. Open the **XAMPP Control Panel**.
3. Start **Apache** and **MySQL** services by clicking the "Start" buttons next to them.
4. Copy the entire `SkillSwap/` directory and paste it inside the XAMPP `htdocs` directory (typically located at `C:\xampp\htdocs\`).
   - The path will be `C:\xampp\htdocs\SkillSwap\`.

### 2. Database Import Process
1. Open your web browser and navigate to `http://localhost/phpmyadmin/`.
2. Click on **New** in the left sidebar to create a new database.
3. Name the database **`skillswap`** and select collation `utf8mb4_general_ci`, then click **Create**.
4. Click on the newly created `skillswap` database, then select the **Import** tab at the top menu bar.
5. Click **Choose File** and locate `database/schema.sql` inside the project folder.
6. Scroll down and click **Import** (or **Go**).
7. The database tables (`users`, `categories`, `skills`, `exchange_requests`, `messages`, `feedback`, `notifications`) and seed data will be imported successfully.

### 3. VS Code Configuration
1. Open **VS Code**.
2. Go to `File > Open Folder...` and select `C:\xampp\htdocs\SkillSwap\`.
3. Recommended VS Code extensions for editing and debugging:
   - **PHP Intelephense** (Code completion and syntax highlighting)
   - **MySQL** by Weijan Chen (Direct database management within VS Code)
   - **Live Server** (For local testing of styling modifications)

### 4. Running the Platform
1. Ensure XAMPP services are running.
2. In your browser, navigate to:
   `http://localhost/SkillSwap/index.php`
3. Log in with any of the pre-seeded users:
   - **Regular Users** (Password for all is `password123`):
     - `john_doe`
     - `jane_smith`
     - `alex_j`
     - `sarah_l`
   - **Administrator Account**:
     - Username: `admin`
     - Password: `admin123`

---

## Project Walkthrough

1. **Matching Engine**: When John Doe logs in, the platform calculates his profile completeness and analyzes what category skills he offers. It checks other users (e.g. Jane Smith who offers Spanish but wants coding) and lists them under **Suggested Matches** on his dashboard.
2. **Proposing a Swap**: John navigates to Jane's profile (`profile.php?id=2`), clicks "Request Skill Swap", selects "Spanish" as what he wants to learn and "Web Development" as what he offers, writes a message, and submits.
3. **Accepting**: Jane receives a header notification. She opens her dashboard, sees the incoming proposal, and accepts.
4. **Chatting**: Once accepted, they can chat live (`messages.php`) to schedule their classes.
5. **Rating**: When done, John clicks "Complete Swap" on his dashboard, then clicks "Rate Swap" to leave Jane a 5-star review, updating her public reputation rating score.

---

## Academic Viva Questions and Answers

### Q1: What is PHP PDO and why did you use it instead of mysqli?
**A**: PDO (PHP Data Objects) is a database access layer providing a uniform API for multiple databases (MySQL, PostgreSQL, SQLite, etc.). We chose PDO because it supports **Prepared Statements** natively, protecting the application against **SQL Injection attacks** by separating the SQL queries from user-submitted inputs.

### Q2: How did you implement real-time chat in this project?
**A**: The chat messaging features use an **AJAX Polling** architecture. In the frontend, Javascript uses the `fetch()` API to call the backend endpoint `api/chat.php?request_id=X` every 3 seconds to fetch new messages and render them dynamically in the DOM. New messages are posted using a POST AJAX request without reloading the page.

### Q3: Explain how the skill matching algorithm functions.
**A**: The matching algorithm works by querying the database to find other users where there is a crossover:
- Other users who are **offering** a skill in a category that the current user **wants**.
- Other users who are **wanting** a skill in a category that the current user **offers**.
It compiles these overlaps and ranks suggested matching users on the user's dashboard based on their reputation score.

### Q4: How is security handled on password storage?
**A**: Passwords are never stored as plain text. We use PHP's native `password_hash()` function with the `PASSWORD_BCRYPT` algorithm to securely hash passwords before storing them. During authentication, `password_verify()` is used to compare the user's input with the stored hash, protecting against database leak vulnerabilities.

### Q5: How does the profile completeness meter calculate its progress?
**A**: The profile completeness score is computed as a weighted percentage:
- Full Name is filled = 15%
- Custom Avatar uploaded (non-default avatar) = 15%
- Biography is filled = 20%
- Has at least one offered skill = 25%
- Has at least one wanted skill = 25%
Total = 100%. We query these counts and update the dashboard progress bar dynamically.
