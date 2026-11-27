
# University Centralised Procurement Management System (UCPMS)

![Status](https://img.shields.io/badge/Status-Active_Development-orange)
![Laravel](https://img.shields.io/badge/Laravel-12-FF2D20)
![PHP](https://img.shields.io/badge/PHP-8.2-777BB4)
![MySQL](https://img.shields.io/badge/Database-MySQL-4479A1)
![AI](https://img.shields.io/badge/AI-Google_Gemini-4285F4)

## Project Overview

UCPMS is a web-based procurement management system developed as a Final Year Project at Universiti Malaysia Pahang Al-Sultan Abdullah (UMPSA).

The system aims to centralise and digitise university direct purchase procurement workflows, from procurement request submission and vendor quotation evaluation to approval, local order generation, delivery confirmation and payment recording.

## Problem Statement

Traditional university procurement workflows face several challenges:

- Fragmented procurement processes across multiple systems.
- Manual comparison and evaluation of vendor quotations.
- Limited visibility of procurement request status.
- Inefficient approval and document management workflows.
- Difficulties in tracking departmental budget allocations.

UCPMS addresses these challenges through a centralised platform with structured approval workflows, automated validation and AI-assisted decision support.

## Key Features

- **Role-Based Access Control (RBAC)**  
  Role-specific access, permissions and dashboards for procurement stakeholders and administrators.

- **Procurement Request Management**  
  Digital procurement submission, item management and vendor quotation recording.

- **AI-Assisted Vendor Evaluation**  
  Google Gemini AI evaluates vendor quotations based on price, warranty, delivery lead time and payment terms.

- **Asynchronous AI Processing**  
  Laravel background queues handle AI evaluation without blocking procurement submissions.

- **Multi-Level Approval Workflow**  
  Structured verification and approval processes with procurement value-based routing.

- **Departmental Budget Management**  
  Budget tracking, reservation and release mechanisms.

- **Local Order Management**  
  Digital local order preparation and PDF generation.

- **Delivery Confirmation**  
  Management of delivery records, invoices and supporting documents.

- **Payment Management**  
  Simulated payment recording and procurement completion.

- **Reporting and Audit Trails**  
  Procurement reports, transaction history and user activity tracking.

## Technical Challenges and Solutions

| Challenge | Solution |
|---|---|
| AI API delays and failures | Implemented asynchronous Laravel queue jobs with failure handling and manual evaluation fallback. |
| Incorrect procurement approval routing | Applied backend validation using the higher value between the estimated amount and selected quotation. |
| Budget reservation for returned requests | Implemented budget release when procurement requests are returned for amendment. |
| Unauthorised system access | Enforced role-based middleware and backend authorisation. |
| Manual procurement document preparation | Implemented structured PDF generation using DOMPDF. |

AI-generated recommendations are advisory only. Final procurement decisions remain under authorised human control.

## Technology Stack

| Category | Technology |
|---|---|
| Backend | Laravel 12, PHP 8.2 |
| Frontend | Blade, HTML5, CSS3, JavaScript, Bootstrap |
| Database | MySQL / MariaDB |
| Authentication | Laravel Breeze |
| Artificial Intelligence | Google Gemini API |
| Background Processing | Laravel Database Queue |
| PDF Generation | Laravel DOMPDF |
| Development Environment | VS Code, XAMPP |
| Version Control | Git, GitHub |

## My Contributions

As the developer of this Final Year Project, my responsibilities include:

- Requirements gathering and stakeholder consultation.
- Software requirements and system design documentation.
- Relational database design and implementation.
- Frontend and backend development.
- REST-based AI integration and asynchronous processing.
- Business rule implementation and validation.
- Role-based authentication and authorisation.
- Functional testing, debugging and system refinement.

## Installation and Setup

### Prerequisites

- PHP 8.2 or above
- Composer
- Node.js and npm
- MySQL or MariaDB
- Google Gemini API key

### Installation

1. Clone the repository.

2. Install dependencies:

   ```bash
   composer install
   npm install
   ```

3. Create the environment configuration:

   ```bash
   cp .env.example .env
   php artisan key:generate
   ```

   On Windows Command Prompt, use:

   ```cmd
   copy .env.example .env
   ```

4. Configure your database connection and Gemini API key in the `.env` file.

5. Run database migrations:

   ```bash
   php artisan migrate
   ```

6. Start the Laravel development server:

   ```bash
   php artisan serve
   ```

7. Start the frontend development server in a separate terminal:

   ```bash
   npm run dev
   ```

8. Start the background queue worker in another terminal:

   ```bash
   php artisan queue:work
   ```

## Development Status

This project is currently under active development and refinement as part of the Final Year Project programme.

The application is an academic prototype and does not process actual financial transactions.

---
Developed as a Bachelor of Computer Science
(Software Engineering) Final Year Project at UMPSA.
