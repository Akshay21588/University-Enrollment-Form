# University Enrollment Form — LEMP Stack on AWS EC2

A full-stack **University Student Registration** web application deployed on an **AWS EC2 (Amazon Linux 2023)** instance using the **LEMP** stack (**Linux, Nginx, MariaDB, PHP 8.6**). The project automates server package installation via a Bash script (`lemp.sh`), serves a responsive 4-section HTML/CSS registration interface through Nginx, validates inputs on both client and server sides, and persists enrollment records into a MariaDB database (`studentdata`) using **PHP PDO prepared statements**.

---

## Architecture & Request Flow

```text
+-------------------------------------------------------------------+
|                     AWS Cloud (us-east-1)                         |
|               EC2 Instance (t3.micro | Amazon Linux 2023)         |
|                                                                   |
|   +-------------+      FastCGI       +------------------------+   |
|   |             |  (unix socket)     |                        |   |
|   |    Nginx    | -----------------> |     PHP-FPM (v8.6)     |   |
|   |  (Port 80)  |                    |    + php8.6-mysqlnd    |   |
|   |             |                    |                        |   |
|   +-------------+                    +------------------------+   |
|         ^                                        |                |
|         | HTTP POST / GET                        | TCP (127.0.0.1)|
|         |                                        v                |
|   +-------------+                    +------------------------+   |
|   |   Browser   |                    |   MariaDB (v10.5.29)   |   |
|   |  (Student)  |                    |   DB: studentdata      |   |
|   +-------------+                    |   Table: students      |   |
|                                      +------------------------+   |
+-------------------------------------------------------------------+
```

1. **Client Request:** A student opens `http://<EC2-Public-IP>/` over HTTP (Port 80), allowed through the EC2 Security Group.
2. **Web Server Routing:** **Nginx** serves static frontend files (`index.html`, `style.css`) directly from `/usr/share/nginx/html/` and forwards `POST` requests for `register.php` to **PHP-FPM** via FastCGI.
3. **Validation & Persistence:** `register.php` sanitizes and validates all 17 form fields, inserts the record into the `studentdata.students` table in **MariaDB** via PDO prepared statements, and renders an instant `#UNI-<ID>` enrollment receipt.

---

## AWS Services & Tech Stack

| Layer | Technology | Configuration / Role |
| :--- | :--- | :--- |
| **Compute** | Amazon EC2 | `t3.micro` instance running **Amazon Linux 2023** (`kernel-6.18`, x86_64) |
| **Networking & Firewall** | Default VPC & Security Group | Inbound rules allowing **SSH (`22`)** and **HTTP (`80`)** |
| **Web Server** | Nginx (`1.30.8`) | Serves frontend assets and routes `.php` traffic to PHP-FPM |
| **Backend Runtime** | PHP `8.6.0` (`php-fpm`) | Handles form validation, sanitization, and database transactions |
| **Database Driver** | `php8.6-mysqlnd` | Native MySQL/MariaDB PDO extension for PHP 8.6 |
| **Database Engine** | MariaDB (`10.5.29`) | Relational database (`studentdata`) storing student enrollment records |
| **Frontend & Automation** | HTML5, CSS3, Bash (`lemp.sh`) | Responsive 4-section form UI and automated LEMP installation script |

---

## Repository Structure

```text
University-Enrollment-Form/
├── index.html                 # 4-section student registration form with client validation
├── style.css                  # Responsive grid layout, +91 prefix styling, & receipt CSS
├── register.php               # Server-side validation & MariaDB PDO connector
├── lemp.sh                    # Automated Bash setup script for Nginx, PHP, and MariaDB
├── Images/                    # Deployment & verification screenshots
│   ├── Screenshot 2026-12-13 173333.png
│   ├── Screenshot 2026-12-13 173349.png
│   ├── Screenshot 2026-12-13 173453.png
│   ├── Screenshot 2026-12-13 173532.png
│   ├── Screenshot 2026-12-13 173606.png
│   ├── Screenshot 2026-12-13 174558.png
│   ├── Screenshot 2026-12-13 183432.png
│   ├── Screenshot 2026-12-13 184041.png
│   ├── Screenshot 2026-12-13 185546.png
│   ├── Screenshot 2026-12-13 190022.png
│   ├── Screenshot 2026-12-13 190920.png
│   ├── Screenshot 2026-12-13 190939.png
│   ├── Screenshot 2026-12-13 191238.png
│   ├── Screenshot 2026-12-13 192735.png
│   ├── Screenshot 2026-12-13 193540.png
│   ├── Screenshot 2026-12-13 193550.png
│   ├── Screenshot 2026-12-13 194727.png
│   ├── Screenshot 2026-12-13 195253.png
│   ├── Screenshot 2026-12-13 195311.png
│   ├── Screenshot 2026-12-13 195945.png
│   ├── Screenshot 2026-12-13 200138.png
│   └── Screenshot 2026-12-13 200206.png
└── README.md
```

---

## Key Features

* **Structured 4-Section Enrollment Form:**
  1. **Personal Details:** Full name, unique email address, 10-digit mobile number with fixed `+91` prefix, date of birth, and gender.
  2. **Program & Department:** Degree program (`B.Tech`, `B.Sc`, `M.Tech`, `MCA`, `MBA`), academic department, and admission type (`Regular`, `Lateral Entry`, `Transfer`).
  3. **Previous Qualification:** Previous institution name, aggregate percentage (`0–100`), and passing year (`2000–2026`).
  4. **Guardian & Residential Address:** Parent/guardian name and `+91` phone number, city, state, 6-digit PIN code, and street address.
* **Dual-Layer Input Validation:** Blocks non-numeric characters, negative values, and out-of-range numbers in real time via HTML5/JavaScript constraints while enforcing strict server-side checks in `register.php`.
* **SQL Injection Protection:** Uses **PHP PDO** with parameterized prepared statements (`ATTR_EMULATE_PREPARES => false`) and catches duplicate email entries (`SQLSTATE 23000`) cleanly.
* **Instant Enrollment Receipt:** Displays a formatted confirmation table with the auto-generated database primary key (`#UNI-<ID>`) immediately after submission.

---

## Prerequisites

* An **AWS Account** with permissions to launch EC2 instances and configure Security Groups.
* An **EC2 Key Pair (`.pem`)** for SSH access.
* Basic familiarity with Linux terminal commands and SQL.

---

## Step-by-Step Deployment Guide

### Step 1: Launch an AWS EC2 Instance
1. Sign in to the **AWS Management Console** (`us-east-1`) and navigate to **EC2 → Instances → Launch instances**.

![EC2 Instances Dashboard](./Images/Screenshot%202026-12-13%20173333.png)

2. Configure the instance details:
   * **Name:** `project`
   * **AMI:** Amazon Linux 2023 (`kernel-6.18`, Free tier eligible)
   * **Instance Type:** `t3.micro`

![Select Amazon Linux 2023 AMI](./Images/Screenshot%202026-12-13%20173349.png)
![Instance Type and Storage Summary](./Images/Screenshot%202026-12-13%20173453.png)

3. Select or create a **Key Pair** for SSH login and configure the **Security Group** inbound rules:
   * **SSH (`22`):** Allow from your IP (or `0.0.0.0/0` for lab testing)
   * **HTTP (`80`):** Allow from `0.0.0.0/0`

![Key Pair and Security Group Settings](./Images/Screenshot%202026-12-13%20173532.png)

4. Review the summary panel (`Name: project`, `t3.micro`, `8 GiB` gp3 storage) and click **Launch instance**.

![Final EC2 Launch Summary](./Images/Screenshot%202026-12-13%20173606.png)

5. Copy the assigned **Public IPv4 address** from the EC2 instance details panel to access the web application in the browser:

![Copied EC2 Public IPv4 Address](./Images/Screenshot%202026-12-13%20200206.png)

---

### Step 2: Connect via SSH & Automate LEMP Setup (`lemp.sh`)
1. Connect to your running EC2 instance over SSH and switch to the root user:
```bash
ssh -i "your-key.pem" ec2-user@<your-ec2-public-ip>
sudo -i
```

2. Create the automated installation script ([lemp.sh](./lemp.sh)), make it executable, and run it:
```bash
vim lemp.sh
chmod +x lemp.sh
./lemp.sh
```

![Running lemp.sh Script](./Images/Screenshot%202026-12-13%20183432.png)

3. Ensure the version-matching PHP MySQL PDO driver (`php8.6-mysqlnd`) is installed and all services are enabled:
```bash
dnf install -y php8.6-mysqlnd
systemctl enable --now nginx php-fpm mariadb
```

*Verification:* Confirm `Complete!` appears in the package manager output alongside systemd symlinks for `nginx.service` and `mariadb.service`.

![LEMP Package Installation Complete](./Images/Screenshot%202026-12-13%20174558.png)

---

### Step 3: Deploy Web Application Files
1. Navigate to the Nginx web root (`/usr/share/nginx/html/`) and create [index.html](./index.html), [style.css](./style.css), and [register.php](./register.php):
```bash
cd /usr/share/nginx/html/
vim index.html
vim style.css
vim register.php
```

2. Set standard read permissions so Nginx and PHP-FPM can serve the files:
```bash
chmod 644 /usr/share/nginx/html/index.html /usr/share/nginx/html/style.css /usr/share/nginx/html/register.php
```

*Verification:* List the directory contents (`ls`) to verify `index.html`, `style.css`, and `register.php` exist directly inside `/usr/share/nginx/html/`.

![Initial Web Root Files](./Images/Screenshot%202026-12-13%20184041.png)
![Standardized register.php in Web Root](./Images/Screenshot%202026-12-13%20192735.png)

---

### Step 4: Configure MariaDB & Initialize Database Schema
1. Open the MariaDB monitor and configure password authentication for `root@localhost`:
```sql
mysql
ALTER USER 'root'@'localhost' IDENTIFIED VIA mysql_native_password USING PASSWORD('your_db_password');
FLUSH PRIVILEGES;
EXIT;
```

![MariaDB User Authentication Setup](./Images/Screenshot%202026-12-13%20185546.png)

2. Log back into MariaDB (`mysql -u root -p`) and create the `studentdata` database:
```sql
SHOW DATABASES;
CREATE DATABASE IF NOT EXISTS studentdata;
USE studentdata;
```

![Creating studentdata Database in MariaDB](./Images/Screenshot%202026-12-13%20190022.png)

3. Create the `students` table with all 19 columns and inspect the schema (`SHOW TABLES;` and `DESC students;`):
```sql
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

SHOW TABLES;
DESC students;
```

![Creating students Table in MariaDB](./Images/Screenshot%202026-12-13%20190920.png)
![Verifying students Table Schema](./Images/Screenshot%202026-12-13%20190939.png)

*(Security Note: Before pushing `register.php` to a public GitHub repository, replace any real database password with a placeholder and consider using a dedicated least-privilege database user instead of `root` in production.)*

---

### Step 5: Restart Services & Verify End-to-End
Restart Nginx, PHP-FPM, and MariaDB to load all configuration and driver updates:
```bash
systemctl restart nginx php-fpm mariadb
```

---

## Application Output & Verification

### 1. Empty Student Registration Form (`index.html`)
Accessing `http://<your-ec2-public-ip>/` renders the responsive 4-section registration interface served by Nginx:

![Empty Student Registration Form](./Images/Screenshot%202026-12-13%20191238.png)

### 2. Populated Form Sections (Client-Side Validation Active)
Filling out Personal Details, Program & Department, Previous Qualification, and Guardian & Residential Address with `+91` phone prefixes and numeric constraints:

![Populated Form Sections 1 to 3](./Images/Screenshot%202026-12-13%20193540.png)
![Populated Form Section 4 and Submit](./Images/Screenshot%202026-12-13%20193550.png)

### 3. Enrollment Confirmation Receipt (`register.php`)
Upon submission, `register.php` inserts the student record into MariaDB and displays an instant confirmation receipt with auto-generated ID `#UNI-1`:

![Registration Confirmation Receipt](./Images/Screenshot%202026-12-13%20194727.png)
![Confirmed Enrollment Receipt View](./Images/Screenshot%202026-12-13%20200138.png)

### 4. Persisted Records in MariaDB (`studentdata.students`)
Querying the `students` table in MariaDB confirms the record is stored accurately with its `CURRENT_TIMESTAMP`:
```sql
USE studentdata;
SELECT * FROM students;
```

![MariaDB Query Session and Output](./Images/Screenshot%202026-12-13%20195253.png)
![MariaDB SELECT Result Table](./Images/Screenshot%202026-12-13%20195311.png)
![Full Table Verification in MariaDB](./Images/Screenshot%202026-12-13%20195945.png)

---

## Troubleshooting & Issues Resolved

| Issue Encountered | Root Cause | Resolution |
| :--- | :--- | :--- |
| **`could not find driver` in PHP PDO** | PHP 8.6 CLI/FPM lacked the version-matched MySQL native driver. | Installed `php8.6-mysqlnd` via `dnf` and restarted `php-fpm`. |
| **Nginx 404 on Form Submission** | Form `action="register.php"` did not match the initial filename (`registration.php`). | Renamed the handler to `/usr/share/nginx/html/register.php` with `644` permissions. |
| **`SQLSTATE[HY000] [1049]` Unknown database** | MariaDB database was created as `studentdata` while PHP referenced `studentdatabase`. | Aligned `$db = 'studentdata'` in `register.php` and verified with a CLI `php -r` PDO check. |

---

## Future Improvements (Stage 2)
* **Tier Separation:** Migrate MariaDB off the web EC2 instance onto a dedicated private EC2 instance or **Amazon RDS for MariaDB** inside a private VPC subnet.
* **Secrets Management:** Move database credentials out of `register.php` into environment variables or **AWS Systems Manager Parameter Store**.
* **HTTPS Encryption:** Attach a domain name and provision a free TLS certificate using Let's Encrypt (`certbot`) or an Application Load Balancer.

---

## Resource Cleanup
To avoid ongoing AWS charges after completing testing:
1. Open the **AWS EC2 Console** → **Instances**.
2. Select the `project` instance → **Instance state** → **Terminate instance**.