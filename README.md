# Specimen — Kanban Bug Tracker

Specimen is a Trello- and Jira-style bug tracker built with Laravel 9 and Vue 3. It includes user authentication, Kanban boards, issue management, saved filters, dashboards, reports, and AI-assisted issue analysis.

## 1. Setup

### Prerequisites

Install the following before starting:

- PHP 8.0.2 or later, compatible with Laravel 9
- Composer
- Node.js and npm
- Git

Enable these PHP extensions:

- pdo_sqlite
- openssl
- mbstring
- fileinfo
- tokenizer
- xml
- ctype
- json

The project was verified using PHP 8.0.30.

Check your installations:

```bash
php -v
composer --version
node -v
npm -v
git --version
```

### 1.1. Clone the Repository

On Windows, open PowerShell and run:

```powershell
cd $HOME
git clone -b specimen-enhancements https://github.com/rukku23/specimen.git
cd specimen
```

If you already have the project, open a terminal in the project folder and continue with the next step.

### 1.2. Install Backend Dependencies

```bash
composer install
```

### 1.3. Install Frontend Dependencies

```bash
npm ci
```

### 1.4. Configure the Environment

On Windows PowerShell:

```powershell
Copy-Item .env.example .env
php artisan key:generate
```

On macOS or Linux:

```bash
cp .env.example .env
php artisan key:generate
```

Open `.env` and check the database settings:

```env
APP_NAME=Specimen
APP_ENV=local
APP_DEBUG=true
APP_URL=http://127.0.0.1:8000

DB_CONNECTION=sqlite
```

If `DB_DATABASE` is set, make sure it points to the correct SQLite file on your machine. You can also remove or comment out the setting to use Laravel's default database path.

### 1.5. Create the SQLite Database

On Windows PowerShell:

```powershell
New-Item -ItemType File -Path database\database.sqlite
```

On macOS or Linux:

```bash
touch database/database.sqlite
```

Run the database migrations:

```bash
php artisan migrate
```

### 1.6. Build the Frontend

```bash
npm run build
```

### 1.7. Start the Application

```bash
php artisan serve
```

Open the following address in your browser:

```text
http://127.0.0.1:8000
```

Register a new account to start using the application.

### 1.8. Run the Project Again

After the initial setup, you do not need to reinstall dependencies or recreate the database.

Open the project folder and run:

```bash
php artisan serve
```

If you change the Vue frontend, rebuild it with:

```bash
npm run build
```

### 1.9. Development Mode

To work on the frontend with hot reload, use two terminals.

**Terminal 1 — Laravel backend**

```bash
php artisan serve
```

**Terminal 2 — Vue frontend**

```bash
npm run dev
```

Keep both terminals running while developing.

### 1.10. Optional: Email Reminders

Specimen sends email reminders to assigned users when an issue is due within 24 hours or is overdue. This feature requires an SMTP configuration.

#### Configure Email

Add the following settings to `.env`. For Gmail, use an app password instead of your regular account password.

```env
MAIL_MAILER=smtp
MAIL_HOST=smtp.gmail.com
MAIL_PORT=587
MAIL_USERNAME=your-email@gmail.com
MAIL_PASSWORD=your-app-password
MAIL_ENCRYPTION=tls
MAIL_FROM_ADDRESS=your-email@gmail.com
MAIL_FROM_NAME="${APP_NAME}"
```

Clear the configuration cache:

```bash
php artisan config:clear
```

#### Run Reminders Automatically

Keep both processes running in separate terminals during local development.

**Terminal 1 — Scheduler**

```bash
php artisan schedule:work
```

**Terminal 2 — Queue worker**

```bash
php artisan queue:work
```

The scheduler checks for reminders every hour. To run a check immediately, use:

```bash
php artisan specimen:send-reminders
```

The system skips resolved issues, unassigned issues, and issues assigned to users who have disabled reminders. It also records sent reminders to prevent duplicate emails.

### 1.11. Run Tests

```bash
php artisan test
```

## 2. Features

### 2.1. User Authentication

- User registration and login
- Token-based authentication using Laravel Sanctum
- Protected API routes
- Logout and session management

### 2.2. Kanban Boards

- Create and manage boards
- Organize issues into columns
- Create, edit, and move issue cards
- View board summaries
- Track work by status

Default board columns:

- To Do
- In Progress
- Done

Issue statuses:

- To Do
- In Progress
- In Review
- Done

### 2.3. Issue Management

- Create and update issues
- Assign issues to users
- Set priorities and due dates
- Update issue status
- Track issue progress
- Move cards between columns

### 2.4. Search and Saved Filters

- Search for issues
- Filter issues by relevant attributes
- Save frequently used filters
- Reuse saved filters from the filters page

### 2.5. Dashboards and Reports

- Dashboard for tracking board activity
- Configurable dashboard widgets
- Visual reports using Apache ECharts
- Issue distribution and progress tracking
- CSV export

### 2.6. AI-Assisted Issue Analysis

- Ask questions about issue data using the Ask AI feature
- Suggest issue triage details
- Detect potentially duplicate issues using TF-IDF and cosine similarity

### 2.7. Forms and Timeline

- Forms for collecting issue information
- Timeline view for tracking work and deadlines

### 2.8. Notifications and Reminders

- In-app notifications
- Email reminders for upcoming due dates
- Overdue issue reminders
- Duplicate reminder prevention

### 2.9. Integrations

The Apps page provides a place for external integrations such as GitHub and GitLab.

These integrations are shown as disconnected until configured.

## 3. Technology Stack

| Component | Technology |
|---|---|
| Backend | Laravel 9 |
| Language | PHP |
| Frontend | Vue 3 |
| State Management | Pinia |
| Routing | Vue Router |
| Build Tool | Vite |
| Database | SQLite |
| Authentication | Laravel Sanctum |
| Charts | Apache ECharts |
| AI Analysis | TF-IDF and cosine similarity for duplicate detection |
| Email | Laravel Mail and Queues |

## 4. Application Structure

```text
specimen/
├── app/                    # Backend application code
├── bootstrap/              # Laravel bootstrap files
├── config/                 # Application configuration
├── database/               # Migrations and SQLite database
├── public/                 # Public entry point and built assets
├── resources/              # Vue components, pages, and frontend assets
├── routes/                 # Web, API, and console routes
├── storage/                # Logs, cache, and application storage
├── tests/                  # Automated tests
├── .env.example            # Environment configuration template
├── artisan                 # Laravel command-line interface
├── composer.json           # PHP dependencies
├── composer.lock           # Locked PHP dependencies
├── package.json            # Frontend dependencies and scripts
├── package-lock.json       # Locked frontend dependencies
└── README.md               # Project documentation
```

## 5. Application Pages

| Page | Purpose |
|---|---|
| `/login` | Sign in to an existing account |
| `/register` | Create a new account |
| `/` | Main dashboard |
| `/filters` | Manage saved filters |
| `/dashboards` | View and configure dashboards |
| `/apps` | View external integrations |
| `/settings` | Manage application and user settings |

Board-level views include Summary, Work, Board, Development, Forms, Timeline, and Reports.

## 6. API Overview

The Laravel backend exposes a REST API used by the Vue frontend.

The API supports:

- User registration and authentication
- Board and column management
- Issue creation and updates
- Issue assignment and status changes
- Search and saved filters
- Dashboard and report data
- AI-assisted issue analysis
- Notifications and reminders

To view the registered API routes:

```bash
php artisan route:list --path=api
```

Protected endpoints require a valid Sanctum bearer token.

```http
Authorization: Bearer <token>
Accept: application/json
```

## 7. Design Decisions

### Laravel and Vue

Laravel handles authentication, database operations, validation, and business logic. Vue provides an interactive interface for boards, issue management, dashboards, and reports.

### SQLite

SQLite keeps local setup simple. Reviewers can run the application without installing or configuring a separate database server.

### Pinia

Pinia manages shared frontend state, including authentication and application data.

### Duplicate Detection

The application uses TF-IDF to represent issue text and cosine similarity to identify potentially similar issues.

### Reminder Scheduling

Laravel's scheduler checks for upcoming and overdue issues. Queued email delivery keeps reminder processing separate from normal user requests.

## 8. Troubleshooting

### PHP or Composer Is Not Recognized

Check that PHP and Composer are installed and available in your system PATH.

If you use XAMPP on Windows, PHP may be located at:

```text
C:\xampp\php\php.exe
```

You can run Artisan commands directly with:

```powershell
C:\xampp\php\php.exe artisan serve
```

### SQLite Driver Error

Enable the following extensions in your active `php.ini` file:

```ini
extension=pdo_sqlite
extension=sqlite3
```

Restart your terminal and check the loaded extensions:

```bash
php -m
```

### Database File Not Found

Make sure `database/database.sqlite` exists and that the database path in `.env` is correct.

Then run:

```bash
php artisan config:clear
php artisan migrate
```

### Application Key Missing

```bash
php artisan key:generate
```

### Frontend Changes Are Not Visible

Rebuild the frontend:

```bash
npm run build
```

Alternatively, use `npm run dev` during development.

### Port 8000 Is Already in Use

Start Laravel on another port:

```bash
php artisan serve --port=8001
```

Open:

```text
http://127.0.0.1:8001
```

### Email Reminders Are Not Sending

Check the SMTP settings in `.env` and make sure both the scheduler and queue worker are running.

After changing mail settings:

```bash
php artisan config:clear
```

## 9. Security and Configuration

- Do not commit `.env` or real credentials to the repository.
- Keep API keys and SMTP passwords in environment variables.
- Use `APP_DEBUG=false` in production.
- Review dependency security advisories before deployment.
- Keep authentication and authorization checks enabled for protected routes.

To review frontend dependency advisories:

```bash
npm audit
```

To review PHP dependency advisories:

```bash
composer audit
```

Review suggested dependency updates before applying them, especially updates that introduce breaking changes.

## 10. AI Tool Usage

AI-assisted development was used to support implementation, debugging, UI refinement, and documentation.

The application also includes AI-assisted issue analysis and duplicate detection as product features.

## 11. Future Improvements

- Real-time board updates
- More granular board and project permissions
- GitHub and GitLab integration
- Additional report widgets
- Expanded automated test coverage
- Production deployment with a managed database

## 12. Project Status

The project was tested from a fresh clone using the setup steps above. Backend dependencies, frontend dependencies, database migrations, and the production frontend build completed successfully.

The application runs locally using Laravel's development server.
