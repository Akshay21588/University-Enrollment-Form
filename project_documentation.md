# University Student Registration Form — LEMP Stack on AWS EC2

A full-stack **University Student Registration** web application hosted on an **AWS EC2 (Amazon Linux 2023)** instance using the **LEMP** stack (**Linux, Nginx, MariaDB, PHP 8.2+**). The project automates server package installation via a Bash script (`lemp.sh`), serves a multi-section HTML/CSS admission form through Nginx, validates inputs on both client and server sides, and persists student records into a MariaDB database (`studentdata`) using **PHP PDO prepared statements**.

## Architecture & Request Flow

```
+-------------------------------------------------------------------+
|                     AWS Cloud (us-east-1)                         |
|               EC2 Instance (t3.micro | Amazon Linux 2023)         |
|                                                                   |
|   +-------------+      FastCGI       +------------------------+   |
|   |             | -----------------> |                        |   |
|   |    Nginx    |                    |     PHP-FPM (v8.2+)    |   |
|   |  (Port 80)  |                    |    + php-mysqlnd       |   |
|   |             |                    |                        |   |
|   +-------------+                    +------------------------+   |
|         ^                                        |                |
|         | HTTP (Port 80)                         | TCP (127.0.0.1)|
|         |                                        v                |
|   +-------------+                    +------------------------+   |
|   |   Browser   |                    |   MariaDB (v10.5.29)   |   |
|   |  (Student)  |                    |   DB: studentdata      |   |
|   +-------------+                    |   Table: students      |   |
|                                      +------------------------+   |
+-------------------------------------------------------------------+
```

**Future Roadmap (Stage 2):** Decouple the database tier by migrating MariaDB onto a separate private EC2 instance or **Amazon RDS** inside a custom VPC private subnet.

## AWS Services & Tech Stack

| Layer | Technology / Service | Configuration Details |
| :--- | :--- | :--- |
| **Compute** | Amazon EC2 | `t3.micro`, Amazon Linux 2023 AMI (`kernel-6.18`, Free Tier eligible) |
| **Networking & Security** | Default VPC & Security Group | Inbound rules allowing SSH (`Port 22`) and HTTP (`Port 80`) |
| **Web Server** | Nginx (`1.30.8`) | Serves static files from `/usr/share/nginx/html/` and routes `.php` requests |
| **Backend Runtime** | PHP (`php-fpm`) | Handles `POST` form processing, validation, and `php-mysqlnd` PDO queries |
| **Database** | MariaDB `10.5.29` | Relational database (`studentdata`) storing student enrollment records |
| **Automation & UI** | Bash (`lemp.sh`), HTML5, CSS3 | Automated LEMP setup script and responsive 4-section form UI |

## Repository Structure

```
University-Enrollment-Form/
├── index.html                                  # 4-section student registration frontend form
├── style.css                                   # Responsive grid layout, +91 prefix, and receipt styling
├── registration.php                            # Server-side validation & MariaDB PDO connector
├── lemp.sh                                     # Automated Bash installation script for LEMP stack
├── images/                                     # Deployment & verification screenshots
│   ├── Screenshot 2026-12-13 173532.png
│   ├── Screenshot 2026-12-13 173606.png
│   ├── Screenshot 2026-12-13 174558.png
│   ├── Screenshot 2026-12-13 183432.png
│   ├── Screenshot 2026-12-13 184041.png
│   ├── Screenshot 2026-12-13 185546.png
│   └── Screenshot 2026-12-13 190022.png
└── README.md
```

## Key Features

* **Structured 4-Section Enrollment Form:**
  1. **Personal Details:** Full name, unique email address, 10-digit mobile number with fixed `+91` prefix, date of birth, and gender.
  2. **Program & Department:** Degree program (`B.Tech`, `B.Sc`, `M.Tech`, `MCA`, `MBA`), department, and admission category (`Regular`, `Lateral Entry`, `Transfer`).
  3. **Previous Qualification:** Previous institution name, aggregate percentage (`0–100`), and passing year (`2000–2026`).
  4. **Guardian & Residential Address:** Parent/guardian name and `+91` contact number, city, state, 6-digit PIN code, and street address.
* **Dual-Layer Input Validation:** Prevents negative numbers, non-numeric characters, and out-of-range values in real time on the frontend while enforcing strict sanitization in PHP.
* **SQL Injection Protection:** Uses **PHP PDO** with prepared statements (`ATTR_EMULATE_PREPARES => false`) and gracefully handles duplicate email submissions (`SQLSTATE 23000`).
* **Instant Enrollment Receipt:** Displays a formatted confirmation table with an auto-generated enrollment ID (`#UNI-<ID>`) immediately after saving to MariaDB.

## Step-by-Step Deployment Guide

### 1. Launch AWS EC2 Instance

1. Open the **AWS EC2 Console** (`us-east-1`) and click **Launch instances**.
2. Configure the instance details:
   * **Name:** `project`
   * **AMI:** Amazon Linux 2023 (`kernel-6.18`, Free tier eligible)
   * **Instance Type:** `t3.micro`
   * **Key Pair:** Select or create a `.pem` key pair for SSH access.
   * **Network / Security Group:** Enable **Auto-assign public IP** and allow **SSH (`22`)** and **HTTP (`80`)** traffic.

![EC2 AMI and Instance Type](./images/Screenshot%202026-12-13%20173532.png)

![EC2 Network and Security Group](./images/Screenshot%202026-12-13%20173606.png)

---

### 2. Automate LEMP Stack Installation (`lemp.sh`)

Connect to the EC2 instance via SSH, switch to root (`sudo -i`), and execute `lemp.sh` to install Nginx, PHP-FPM (`php-mysqlnd`), and MariaDB `10.5`:

```bash
vim lemp.sh
chmod 777 lemp.sh
./lemp.sh
```

![Executing LEMP Setup Script](./images/Screenshot%202026-12-13%20183432.png)

*Verification:* Confirm `Complete!` appears in the terminal along with systemd symlinks created for `nginx.service` and `mariadb.service`.

![LEMP Installation Complete](./images/Screenshot%202026-12-13%20174558.png)

---

### 3. Deploy Web Application Files

Navigate to the Nginx web root directory (`/usr/share/nginx/html/`) and create the frontend and backend application files:

```bash
cd /usr/share/nginx/html/
vim index.html
vim style.css
vim registration.php
chmod 644 index.html style.css registration.php
```

*Verification:* Run `ls` inside `/usr/share/nginx/html/` to verify all web assets are in place.

![Web Root Files Verification](./images/Screenshot%202026-12-13%20184041.png)

---

### 4. Configure MariaDB & Create Database Schema

Log into the MariaDB monitor, configure password authentication, and verify login:

```sql
mysql
ALTER USER root@localhost IDENTIFIED BY 'root';
EXIT;
```

![MariaDB Root Authentication Setup](./images/Screenshot%202026-12-13%20185546.png)

Reconnect with password authentication (`mysql -u root -p`), create the `studentdata` database, and initialize the `students` table:

```sql
CREATE DATABASE IF NOT EXISTS studentdata;
USE studentdata;

CREATE TABLE IF NOT EXISTS students (
    id INT AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(100) NOT NULL,
    email VARCHAR(120) NOT NULL UNIQUE,
    phone VARCHAR(20) NOT NULL,
    dob DATE NOT NULL,
    gender VARCHAR(20) NOT NULL,
    program VARCHAR(50) NOT NULL,
    department VARCHAR(80) NOT NULL,
    admission_type VARCHAR(40) NOT NULL,
    previous_institute VARCHAR(150) NOT NULL,
    percentage DECIMAL(5,2) NOT NULL,
    passing_year YEAR NOT NULL,
    guardian_name VARCHAR(100) NOT NULL,
    guardian_phone VARCHAR(20) NOT NULL,
    city VARCHAR(60) NOT NULL,
    state VARCHAR(60) NOT NULL,
    pincode VARCHAR(10) NOT NULL,
    address TEXT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
```

![Creating studentdata Database](./images/Screenshot%202026-12-13%20190022.png)

---

### 5. Restart Services & Verify End-to-End Flow

Restart Nginx, PHP-FPM, and MariaDB to apply all configurations, open `http://<EC2-Public-IP>/` in your browser, submit a student registration, and verify the saved record in MariaDB:

```bash
systemctl restart nginx php-fpm mariadb
mariadb -u root -proot -D studentdata -e "SELECT id, full_name, email, program, department, city, created_at FROM students;"
```

## Issues Resolved During Deployment

| Issue Encountered | Root Cause | Resolution |
| :--- | :--- | :--- |
| **`could not find driver` in PHP PDO** | Base PHP installation lacked the version-specific MySQL native driver. | Installed matching `php-mysqlnd` driver and restarted `php-fpm`. |
| **Nginx 404 on Form Submission** | Form `action` target differed from the initial PHP handler filename on the server. | Aligned `<form action="registration.php" method="POST">` with `/usr/share/nginx/html/registration.php`. |
| **`Unknown database` Connection Error** | Database was initialized as `studentdata` while connector referenced a different name. | Updated `$db = 'studentdata';` in `registration.php` and verified connectivity via CLI `php -r` PDO check. |

## Resource Cleanup (Avoid AWS Charges)

Once testing and verification are complete:

1. Open the **AWS EC2 Console** → **Instances**.
2. Select the `project` instance → **Instance state** → **Terminate instance**.