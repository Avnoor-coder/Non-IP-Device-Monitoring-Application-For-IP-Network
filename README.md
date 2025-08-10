# Non-IP Device Monitoring Application for IP Network

##  Overview
This project enables **monitoring of a non-IP serial-only device** (Cisco 2811 router) over an IP-based network using a **MOXA NPort 5650-16 Serial-to-IP converter**.  
The application communicates with the router via **UDP sockets in Python**, parses CLI output, stores the data in **MariaDB**, and displays it on a **PHP + Bootstrap** web dashboard.

---

##  Features
- **IP-based monitoring** for legacy serial-only Cisco routers.
- Automatic **login automation** for devices with username/password prompts.
- **UDP socket communication** with MOXA NPort.
- Batch execution of Cisco CLI commands (`show version`, `show ip interface brief`).
- **Data parsing** to extract IOS version, uptime, and interface statuses.
- **MariaDB database storage** for historical logs.
- Web dashboard with:
  - **Full Logs View** (with filters: 1 Day, 2 Days, 7 Days, custom date range)
  - **Latest Interface Snapshot**
- Responsive frontend built with **PHP, Bootstrap 5, and JavaScript**.

---

##  Tech Stack
- **Hardware**:
  - Cisco 2811 Router (Serial CLI access)
  - RS232 Serial Cable
  - MOXA NPort 5650-16
  - Ethernet Switch
- **Software**:
  - OS: Red Hat Enterprise Linux 8 (server), Windows 10 (development)
  - Python 3.x (UDP Client, Data Parsing)
  - MariaDB (Database)
  - PHP 8.x + Bootstrap 5 + JavaScript (Frontend)
  - Apache HTTP Server

---


## Flow Of Project
Cisco 2811 Router
│ (RS232 Serial)
▼
MOXA NPort 5650-16
│ (Ethernet via Switch)
▼
Python UDP Client (Command Sender & Parser)
│
MariaDB (Logs CLI Output)
│
PHP + Bootstrap Web Dashboard
