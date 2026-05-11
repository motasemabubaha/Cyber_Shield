<h1 align="center">🛡️ CyberShield Academy</h1>

<p align="center">
  <strong>Interactive Cybersecurity Training Platform with Hands-On Labs & Gamification</strong>
</p>

<p align="center">
  <img src="https://img.shields.io/badge/PHP-8.x-777BB4?logo=php&logoColor=white" alt="PHP"/>
  <img src="https://img.shields.io/badge/MySQL-8.x-4479A1?logo=mysql&logoColor=white" alt="MySQL"/>
  <img src="https://img.shields.io/badge/MVC-Architecture-blue" alt="MVC"/>
  <img src="https://img.shields.io/badge/Version-1.0.0-brightgreen" alt="Version"/>
  <img src="https://img.shields.io/badge/License-MIT-green" alt="License"/>
</p>

---

## Overview

**CyberShield Academy** is a gamified cybersecurity education platform built with clean MVC architecture. It teaches security concepts through a progressive pipeline: **Theory → Quiz → Lab**. Students earn points and badges as they master modules on phishing, network security, cryptography, and more.

The platform enforces a strict learning flow — students must read theory, pass a quiz (70%+ score), and complete a hands-on lab before progressing.

---

## Features

- **Theory → Quiz → Lab** progressive learning pipeline
- **20+ cybersecurity modules** with difficulty levels (beginner → advanced)
- **Hands-on labs** with real-time scoring and input validation
- **Gamification** — points, badges, leaderboards, and best-score tracking
- **Admin panel** — manage users, modules, and view analytics
- **Security-first** — bcrypt hashing, CSP headers, login throttling, prepared statements
- **Clean MVC** — front controller routing, dedicated controllers/models/views/helpers

---

## Technologies

| Layer | Stack |
|-------|-------|
| **Backend** | PHP 8.x (strict types), MVC Architecture |
| **Database** | MySQL 8.x / MariaDB (InnoDB, utf8mb4) |
| **Frontend** | HTML5, CSS3, JavaScript |
| **Security** | CSP headers, bcrypt, prepared statements, rate limiting |
| **Server** | Apache with `.htaccess` routing |

---

## Installation

```bash
git clone https://github.com/yourusername/Cyber_Shield.git
cd Cyber_Shield

# Create and import database
mysql -u root -p -e "CREATE DATABASE cybershield_db CHARACTER SET utf8mb4;"
mysql -u root -p cybershield_db < database/schema.sql
mysql -u root -p cybershield_db < database/seed.sql

# Configure: edit config/config.php (DB credentials, APP_URL)
# Point Apache document root to /public with mod_rewrite enabled
```

---

## Project Structure

```
Cyber_Shield/
├── config/config.php          # DB, security, session config
├── database/
│   ├── schema.sql             # 10-table normalized schema
│   └── seed.sql               # Module & quiz seed data
├── public/
│   ├── index.php              # Front controller / Router
│   └── assets/                # CSS, JS, images
├── src/
│   ├── controllers/           # Auth, Dashboard, Module, Quiz, Lab, Admin
│   ├── models/                # User, Module, Quiz, Lab, Progress
│   ├── views/                 # auth, dashboard, module, quiz, lab, admin, layout
│   └── helpers/               # Database, Auth, Sanitizer, FileHandler
└── uploads/
```

---

## Database Schema

10 normalized tables: `users`, `modules`, `theory_sections`, `quiz_questions`, `quiz_options`, `quiz_attempts`, `lab_submissions`, `progress`, `badges`, `user_badges`.

---

## Screenshots

| Dashboard | Module Theory | Lab Exercise |
|:---:|:---:|:---:|
| ![Dashboard](screenshots/dashboard.png) | ![Theory](screenshots/theory.png) | ![Lab](screenshots/lab.png) |

---

## Future Improvements

- [ ] CTF challenge mode
- [ ] Video lesson integration
- [ ] Certificate generation
- [ ] REST API for mobile apps
- [ ] Docker deployment
- [ ] Real-time collaborative labs

---

## License

This project is licensed under the **MIT License**.

---

<p align="center"><sub>Built with a security-first mindset</sub></p>
