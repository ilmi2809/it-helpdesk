# IT Helpdesk System

An internal IT ticketing web application built during an IT internship at PT Kereta Cepat Indonesia China (KCIC). Employees report IT issues, helpdesk agents route them to the right technician, and admins monitor workload and SLA performance.

## Roles & Features

**User (employee)**
- Create tickets with category, priority (low / medium / high), location, description, and multiple attachments
- Track ticket status: *New → On going → Resolved*

**Helpdesk Agent**
- Dashboard of incoming tickets
- Assign tickets to IT support technicians, including a manual-assignment queue

**IT Support (Technician)**
- Dashboard of assigned tickets, with SLA-breached tickets highlighted
- Update ticket status and reply to users; every action is recorded in a ticket log

**Admin**
- Dashboard with ticket and SLA overview
- Manage users and roles
- Manage ticket categories and map technicians to categories
- View all tickets and their details

**Data model highlights**
- SLA policies per category, with a breach flag on each ticket
- Organization structure: directorates → departments → users
- Ticket logs as an audit trail of status changes and replies

## Tech Stack

| Layer | Technology |
|---|---|
| Backend | Laravel 12, PHP 8.2 |
| Frontend | Blade, Tailwind CSS |
| Database | MySQL (SQLite works for local dev and tests) |
| Build | Vite |
| Process | Scrum, 12-week development cycle |

## Getting Started

```bash
git clone https://github.com/ilmi2809/it-helpdesk.git
cd it-helpdesk
composer install
npm install
cp .env.example .env
php artisan key:generate
```

Set your database credentials in `.env`, then run:

```bash
php artisan migrate --seed
npm run dev
php artisan serve
```

Open http://127.0.0.1:8000. The seeders create sample directorates, departments, categories, SLA policies, users, and tickets.

## Team

- **Ilmi Syahbana Hasanudin**: [@ilmi2809](https://github.com/ilmi2809)
- **Ahmad Alifi**: [@ahmadaalifi](https://github.com/ahmadaalifi)
