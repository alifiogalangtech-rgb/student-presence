# Student Presence System

A web-based **student attendance system** built with **PHP and MySQL**.  
Students can mark attendance with **photo upload and location tracking**, or submit leave/permission requests with photo evidence.  
Admins can manage students, classes, attendance records, and reports through an admin panel.

This project is intended for learning purposes, portfolios, and small-scale attendance systems.

---

## Live Demo

http://student-presence.rf.gd  

> Note: The live demo is hosted on free hosting.  
> Browser security warnings (especially in Chrome) may appear due to free domain reputation or SSL activation delays.  
> The system itself is safe and functional.

---

## Demo Account
Admin:
- Username: admin1
- Password: 123

Student:
- Username: siswa1, siswa2
- Password: 111

---

## Features

- Student attendance with **photo upload and location tracking**
- Student leave / permission submission with **photo evidence**
- Admin panel to manage:
  - Students
  - Classes
  - Attendance records
  - Reports
- Simple role separation between **admin** and **student**

---

## Setup

1. Clone the repository  
   `git clone https://github.com/alifiogalangtech-rgb/student-presence.git`

2. Create a database  
   - Name: `db_absensi` (or any name you prefer)

3. Import database  
   - Open phpMyAdmin or your MySQL tool  
   - Import `sql/student-presence.sql`

4. Configure project  
   - Copy `config.example.php` → `config.php`  
   - Update database credentials if needed

5. Run project locally  
   - Use XAMPP/LAMP/MAMP  
   - Open `index.php` in browser

---

## Folder Notes

* `uploads/` → stores attendance images (empty by default)  
* `uploads/izin/` → stores leave request images (empty by default)  
* `sql/` → database export file  
* `config.php` → local database config (do **not** push real config)  
* `config.example.php` → safe example for GitHub

---

## Requirements

* PHP 7+  
* MySQL  
* Local server environment (XAMPP/LAMP/MAMP)
