# i-Monitor System Tech Stack Breakdown

This document provides a comprehensive breakdown of all technologies, frameworks, languages, databases, hosting environments, and third-party tools powering the **i-Monitor** platform.

---

## 1. Programming Languages

| Technology | Version / Specification | Usage / Purpose |
| :--- | :--- | :--- |
| **PHP** | `^8.2` | Core backend language handling application logic, routing, API endpoints, and database interactions. |
| **JavaScript (ES6+)** | Modern ECMAScript / ESM | Frontend interactivity, asynchronous AJAX requests, dynamic DOM manipulation, QR scanning, and data visualizations. |
| **Python** | `3.10+ / 3.x` | Dedicated microservice runtime powering OCR (Optical Character Recognition) and computer vision parsing tasks. |
| **HTML5 & CSS3** | Standard Web Specifications | Structural markup (Blade templates) and responsive UI styling. |
| **SQL** | MySQL dialect | Relational database schema definitions, queries, migrations, and indexing. |

---

## 2. Databases & Storage

| Component | Technology | Configuration / Usage |
| :--- | :--- | :--- |
| **Primary Relational DB** | **MySQL / MariaDB** (Default port `3306`) | Stores all relational models: Users, Vehicles, Fuel Logs, Document Expirations, Trip Records, Roles/Permissions. |
| **ORM / Query Builder** | **Laravel Eloquent ORM** | Object-relational mapping, database migrations, model relationships, and seeders. |
| **Session & Cache Storage** | **MySQL (Database driver)** / **File** | Configured via `SESSION_DRIVER=database` and `CACHE_STORE=database` (with support for Redis/Memcached). |
| **Queue & Background Jobs** | **MySQL Database Queue** | Asynchronous job execution via `QUEUE_CONNECTION=database`. |
| **File Storage** | **Local Disk / Public Storage** (expandable to **AWS S3**) | Vehicle documents, OR/CR scanned images, profile avatars, and exported Excel files. |

---

## 3. Frameworks & Runtimes

### Back-End Frameworks & Microservices
* **[Laravel 12](https://laravel.com)** (`^12.0`): Modern full-stack PHP framework providing routing, MVC architecture, middleware authentication, Eloquent ORM, job queues, and security protections.
* **[FastAPI](https://fastapi.tiangolo.com)** (`0.115.6`): High-performance, asynchronous Python web framework running the microservice for vehicle OR/CR document parsing.
* **[Uvicorn](https://www.uvicorn.org)** (`0.34.0`): Lightning-fast ASGI web server implementation running the Python OCR API service.

### Front-End Frameworks & Templating
* **[Laravel Blade](https://laravel.com/docs/blade)**: Server-side templating engine for modular layouts, reusable components, and dynamic UI rendering.
* **[Tailwind CSS v4](https://tailwindcss.com)** (`^4.0.0` with `@tailwindcss/vite`): Modern utility-first CSS styling framework compiled via Vite.

---

## 4. Build Tools, Bundlers & Asset Pipeline

* **[Vite](https://vitejs.dev)** (`^7.0.7`): Fast next-generation frontend build tool and module bundler.
* **[Laravel Vite Plugin](https://laravel.com/docs/vite)** (`^2.0.0`): Seamless integration between Laravel Blade views and Vite asset compilation.
* **[Composer](https://getcomposer.org)**: Dependency manager for PHP packages.
* **[NPM](https://www.npmjs.com)**: Package manager for JavaScript and frontend tooling.
* **[Concurrently](https://www.npmjs.com/package/concurrently)** (`^9.0.1`): Runs Laravel HTTP server, queue listeners, log streaming (Pail), and Vite dev server simultaneously during development.

---

## 5. Machine Learning, Computer Vision & OCR Stack

The dedicated Python OCR microservice (`/python/ocr_service`) consists of:
* **[PaddleOCR](https://github.com/PaddlePaddle/PaddleOCR)** (`2.9.1`): Deep learning-based Optical Character Recognition engine for reading text and vehicle document numbers.
* **[PaddlePaddle](https://www.paddlepaddle.org.cn/)** (`3.0.0`): End-to-end open-source deep learning platform powering the OCR inference engine.
* **[OpenCV Headless](https://opencv.org/)** (`opencv-python-headless 4.10.0.84`): Image preprocessing, transformation, perspective correction, and enhancement.
* **[PyMuPDF / FitZ](https://pymupdf.readthedocs.io/)** (`1.25.2`): PDF document parsing and rasterization into images.
* **[Pillow (PIL)](https://pillow.readthedocs.io/)** (`11.1.0`): Python imaging library for format conversion and image manipulation.
* **[NumPy](https://numpy.org/)** (`1.26.4`): Array computation for image matrices and numerical OCR bounding boxes.

---

## 6. Key Libraries & Third-Party Packages

### PHP / Composer Packages
* **`maatwebsite/excel`** (`^3.1`): Automated Excel/CSV spreadsheet export and import for vehicle reports and audit logs.
* **`simplesoftwareio/simple-qrcode`** (`^4.2`): Server-side QR code generator for vehicle and equipment tracking.
* **`symfony/http-client`** (`^7.4`): HTTP client connecting Laravel to the Python OCR microservice.
* **`symfony/mailjet-mailer`** (`^7.4`): Email dispatch integration for automated document expiration alerts.
* **`laravel/tinker`** (`^2.10.1`): Interactive REPL console for debugging Laravel applications.

### Front-End JavaScript & UI Libraries
* **[Axios](https://axios-http.com/)** (`^1.11.0`): Promise-based HTTP client for API and background requests.
* **[Chart.js](https://www.chartjs.org/) & [chartjs-plugin-datalabels](https://chartjs-plugin-datalabels.netlify.app/)**: Interactive dashboard charts and analytical visual reports.
* **[html5-qrcode](https://github.com/mebjas/html5-qrcode)**: In-browser camera QR code scanner for mobile and desktop web browsers.
* **[Font Awesome 6](https://fontawesome.com/)**: Icon library across all dashboard views.
* **[Google Fonts (Poppins)](https://fonts.google.com/specimen/Poppins)**: Typography and font hierarchy.

---

## 7. Hosting Platforms, Servers & Infrastructure

| Layer | Environment / Provider | Details |
| :--- | :--- | :--- |
| **Local Development Server** | **XAMPP (Apache / MariaDB / PHP 8.2+)** | Hosted under `c:\xampp\htdocs\i-Monitor`, using Apache Web Server (`.htaccess` URL rewriting). |
| **Production Web Server** | **Nginx** or **Apache HTTP Server** with **PHP-FPM** | Standard production deployment setup for Laravel 12 applications. |
| **Python Microservice Host** | **Systemd / Windows Service / Docker container** | Runs FastAPI on Uvicorn (default internal endpoint `http://127.0.0.1:8090`). |
| **Cloud Hosting Options (Supported)** | **AWS (EC2 / S3 / RDS)**, **Laravel Cloud / Forge**, **DigitalOcean**, or **VPS** | Built with standard environment variables (`.env`) for cloud deployment and S3 storage adapters. |
| **Operating System** | **Windows / Linux (Ubuntu/Debian)** | Cross-platform compatibility for both PHP and Python services. |
