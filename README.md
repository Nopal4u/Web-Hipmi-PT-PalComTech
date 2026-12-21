# NEXHIP
### Next-Generation Entrepreneurship Experience for HIPMI

**NEXHIP** is a digital platform designed to support the information management, organizational activities, and entrepreneurial ecosystem of **HIPMI PT PalComTech**.

The platform provides an integrated space for students, prospective members, and visitors to discover organizational information, explore programs and activities, learn about member businesses, and access membership information.

NEXHIP also provides an administrative dashboard to help organization administrators manage website content, organizational information, member business submissions, and other operational data more efficiently.

---

## Overview

NEXHIP aims to make organizational information more accessible, improve information management, and strengthen connections between members and the wider campus entrepreneurial community.

Through a centralized platform, visitors can explore the organization while administrators can maintain and update information through a dedicated management system.

## Key Features

### Public Platform

- **Home Page** — Provides an overview of HIPMI PT PalComTech and highlights important information.
- **Organization Profile** — Displays organizational background, identity, and general information.
- **Divisions & Departments** — Introduces organizational divisions and their respective areas of responsibility.
- **Organizational Structure** — Presents the organization's management structure and team members.
- **Work Programs** — Provides information about organizational programs and activities.
- **Announcements & Information** — Publishes organizational updates, announcements, and relevant information.
- **Activity Gallery** — Showcases documentation of organizational activities and events.
- **Member Business Directory** — Provides a catalog of businesses and UMKM managed by members.
- **Membership Registration** — Provides information and access for prospective members who want to join HIPMI PT PalComTech.

### Admin Dashboard

- **Dashboard Overview** — Provides an overview of website and organizational management.
- **Content Management** — Manages organizational information, work programs, gallery content, and organizational structure.
- **Business Management** — Manages member business information and submissions.
- **Submission Management** — Provides access to submitted business information for administrative review.
- **Registration Management** — Manages membership registration data.
- **Account Management** — Manages administrator accounts.
- **Audit Logs** — Provides activity records for administrative monitoring.
- **Settings & Security** — Provides administrative settings and account security management.

---

## Technology Stack

NEXHIP is developed using modern web technologies to support maintainability, responsiveness, and efficient application development.

| Technology | Purpose |
|---|---|
| PHP 8.2+ | Backend programming language |
| Laravel 12 | Backend web framework |
| Livewire | Reactive user interface development |
| Livewire Volt | Component-based development |
| Livewire Flux | UI components |
| Tailwind CSS 4 | Styling and responsive design |
| Vite | Frontend asset bundling |
| SQLite / MySQL | Database management |

---

## Getting Started

Follow these instructions to set up and run NEXHIP locally.

### Prerequisites

Make sure the following tools are installed:

- PHP 8.2 or higher
- Composer
- Node.js and npm
- Git
- SQLite or MySQL

### Installation

**1. Clone the repository**

```bash
git clone https://github.com/Nopal4u/Web-Hipmi-PT-PalComTech.git
```

**2. Navigate to the project directory**

```bash
cd Web-Hipmi-PT-PalComTech
```

**3. Install PHP dependencies**

```bash
composer install
```

**4. Install frontend dependencies**

```bash
npm install
```

**5. Configure environment variables**

Create your environment configuration file:

```bash
cp .env.example .env
```

On Windows Command Prompt, you can use:

```cmd
copy .env.example .env
```

**6. Generate the application key**

```bash
php artisan key:generate
```

**7. Configure the database**

Update the database configuration in your `.env` file according to your local environment.

For SQLite, configure:

```env
DB_CONNECTION=sqlite
```

Make sure the SQLite database file exists at `database/database.sqlite`.

**8. Run database migrations**

```bash
php artisan migrate
```

**9. Build and run the application**

Open two terminal windows.

Terminal 1 — Start the Laravel development server:

```bash
php artisan serve
```

Terminal 2 — Start the frontend development server:

```bash
npm run dev
```

**10. Open the application**

Visit the following URL in your browser:

```text
http://127.0.0.1:8000
```

---

## Project Structure

The project follows Laravel's application structure.

```text
Web-Hipmi-PT-PalComTech/
│
├── app/
│   ├── Livewire/
│   │   ├── Admin/       # Admin dashboard components
│   │   └──             # Public-facing components
│   │
│   └── Models/          # Application data models
│
├── bootstrap/           # Application bootstrapping
├── config/              # Application configuration
├── database/
│   ├── migrations/      # Database migrations
│   ├── factories/       # Model factories
│   └── seeders/         # Database seeders
│
├── public/              # Public assets
├── resources/
│   └── views/           # Blade templates and views
│
├── routes/
│   └── web.php          # Application routes
│
├── storage/             # Application storage
├── tests/               # Automated tests
│
├── .env.example         # Environment configuration template
├── composer.json        # PHP dependencies
├── package.json         # Frontend dependencies
└── vite.config.js       # Vite configuration
```

---

## Project Access

NEXHIP provides two main access areas:

- **Public Website** — Accessible to visitors without administrator authentication.
- **Admin Dashboard** — Restricted to authorized administrators through the login system.

Administrative access is managed through the application's authentication system.

---

## Development

Contributions and improvements are welcome to help NEXHIP evolve.

If you want to contribute:

1. Fork the repository.
2. Create a new feature branch.
3. Commit your changes.
4. Push your branch.
5. Open a Pull Request for review.

Please ensure that your changes are tested before submitting them.

---

## License

This project is currently maintained as a dedicated platform for HIPMI PT PalComTech.

For further information regarding usage, collaboration, or development, please contact the project maintainers.

---

**NEXHIP — Empowering Student Entrepreneurs Through Digital Innovation.**
