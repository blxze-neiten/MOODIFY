
# 🌈 MOODIFY – Daily Motivation & Mood-Based Quotes

**MOODIFY** is a web-based motivation and mood-support application designed to help users discover inspirational quotes based on their current emotions and moods. 💭✨

The platform allows users to explore motivational content, save their favourite quotes, track their moods, and build a more positive daily routine. 🌱

## 🚀 Features

### 👤 User Features
- 📝 User registration and login.
- 📖 Browse motivational and inspirational quotes.
- 🎭 Discover quotes based on selected moods.
- 🔍 View individual quote details.
- ❤️ Save and manage favourite quotes.
- 🧠 Record daily moods and personal notes.
- 📅 View mood history.
- 🔎 Search and explore quotes.
- ⚙️ Personalise application settings.
- 🎨 Switch between available themes.

### 🛡️ Administrator Features
- 📊 Admin dashboard.
- 👥 Manage users and accounts.
- ✍️ Add, edit, and delete quotes.
- 🗂️ Manage quote categories.
- 🎭 Manage available moods.
- 📈 View application analytics.
- 📋 Monitor administrator activity logs.
- ⚙️ Manage application settings.
- 👨‍💻 Manage administrator profile.

## 🛠️ Technologies Used

| Technology | Purpose |
|---|---|
| 🐘 PHP | Backend development |
| 🐬 MySQL | Database management |
| 🌐 HTML5 | Page structure |
| 🎨 CSS3 | Styling |
| ⚡ JavaScript | Interactive functionality |
| 🅱️ Bootstrap 5 | Responsive interface |
| 🔌 PDO | Database connectivity |
| 🖥️ XAMPP | Local development environment |
| 🌿 Git & GitHub | Version control |

## 📁 Project Structure

```text
moodify/
│
├── admin/              # 🛡️ Administrator panel
│   ├── index.php
│   ├── users.php
│   ├── quotes.php
│   ├── moods.php
│   ├── categories.php
│   ├── analytics.php
│   ├── activity-logs.php
│   ├── profile.php
│   └── settings.php
│
├── ajax/               # ⚡ AJAX functionality
│   ├── favorite.php
│   └── theme.php
│
├── assets/             # 🎨 CSS and JavaScript assets
│   ├── css/
│   │   └── style.css
│   └── js/
│       └── app.js
│
├── config/             # ⚙️ Application configuration
│   ├── config.php
│   └── database.php
│
├── database/           # 🗄️ Database files
│   ├── moodify_db.sql
│   └── password_reset.sql
│
├── includes/           # 🧩 Reusable PHP components
│   ├── auth.php
│   ├── functions.php
│   ├── quotes.php
│   ├── moods.php
│   ├── header.php
│   ├── footer.php
│   ├── flash.php
│   ├── quote-card.php
│   └── app-settings.php
│
├── index.php
├── login.php
├── register.php
├── dashboard.php
├── mood.php
├── quotes.php
├── quote.php
├── favorites.php
├── mood-history.php
├── settings.php
├── change-password.php
├── forgot-password.php
├── reset-password.php
├── logout.php
├── maintenance.php
│
└── README.md           # 📖 Project documentation
```

## 📋 Requirements

Before installing MOODIFY, ensure you have:

- 🐘 PHP 8.0 or later.
- 🐬 MySQL or MariaDB.
- 🌐 Apache web server.
- 🖥️ XAMPP.
- 🌍 A modern web browser.

## ⚙️ Installation and Setup

### 1️⃣ Clone the Repository

Open your terminal and navigate to the XAMPP `htdocs` directory.

```bash
cd C:\xampp\htdocs
```

Clone the repository:

```bash
git clone https://github.com/blxze-neiten/MOODIFY.git
```

### 2️⃣ Start XAMPP

Open the XAMPP Control Panel and start:

- Apache
- MySQL

### 3️⃣ Create the Database 🗄️

1. Open phpMyAdmin.
2. Create a database named `moodify_db`.
3. Select the newly created database.
4. Open the Import tab.
5. Import `database/moodify_db.sql`.

If password-reset functionality requires its additional tables, also import:

```text
database/password_reset.sql
```

### 4️⃣ Configure Database Connection 🔌

Open:

```text
config/database.php
```

Configure the database credentials to match your local MySQL setup.

Example:

```php
$host = 'localhost';
$dbname = 'moodify_db';
$username = 'root';
$password = '';
```

Adjust these values if your MySQL configuration is different.

### 5️⃣ Run the Application 🚀

Open your browser and visit:

```text
http://localhost/moodify/
```

## 🗄️ Database

MOODIFY uses MySQL to store application information, including:

- 👥 User accounts.
- 💬 Inspirational quotes.
- 🗂️ Quote categories.
- 🎭 Available moods.
- 📅 User mood records.
- ❤️ Favourite quotes.
- ⚙️ Application settings.

## 🌿 Version Control

MOODIFY is managed using Git and hosted on GitHub.

🔗 **Repository:** https://github.com/blxze-neiten/MOODIFY

To update the repository:

```bash
git add .
git commit -m "Update MOODIFY application"
git push origin main
```

## 🎯 Project Purpose

The purpose of MOODIFY is to provide a simple and accessible platform where individuals can find encouragement, explore their emotions, and discover motivational content that reflects how they feel.

## 👨‍💻 Developer

**Blxze Wilson**

🐙 **GitHub:** https://github.com/blxze-neiten

---

<div align="center">

### 🌈 MOODIFY
**Find your mood. Find your motivation.** 💙

*Every mood deserves a little motivation.* ✨

</div>
