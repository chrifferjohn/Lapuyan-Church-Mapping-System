# 🏛️ Lapuyan Church Mapping System

A comprehensive web-based mapping system designed to help users locate churches, view activities, and connect with the religious community in Lapuyan, Zamboanga del Sur, Philippines.

![Church Mapping System](assets/images/Church-mapping.png)

## 📋 Table of Contents

- [Overview](#overview)
- [Features](#features)
- [Screenshots](#screenshots)
- [Installation](#installation)
- [Configuration](#configuration)
- [Usage](#usage)
- [User Types](#user-types)
- [Technology Stack](#technology-stack)
- [File Structure](#file-structure)
- [API Documentation](#api-documentation)
- [Contributing](#contributing)
- [License](#license)

## 🎯 Overview

The Lapuyan Church Mapping System is a modern web application that provides an interactive platform for church discovery, community engagement, and religious activity management. Built with PHP, JavaScript, and Leaflet.js, it offers a user-friendly interface for both church administrators and community members.

## ✨ Features

### 🗺️ Interactive Mapping
- **Real-time Map Display**: Interactive maps with church locations
- **Multiple Map Views**: Street and satellite view options
- **Church Markers**: Visual indicators for all registered churches
- **Geographic Bounds**: Restricted to Lapuyan area for accuracy

### 👥 Multi-User System
- **Church Administrators**: Full management capabilities
- **Church Members**: Access to church-specific features
- **Visitors**: Public access to church information
- **Super Admin**: System-wide administration

### 📱 Responsive Design
- **Mobile-First**: Optimized for all device sizes
- **Touch-Friendly**: Gesture support for mobile users
- **Progressive Web App**: Works offline with cached data

### 💬 Communication Features
- **Real-time Chat**: Direct messaging between users and church admins
- **Activity Updates**: Live notifications for church events
- **Announcement System**: Broadcast important messages

### 📊 Activity Management
- **Event Calendar**: Schedule and manage church events
- **Activity Tracking**: Record and display church activities
- **Officer Directory**: Contact information for church leaders
- **Member Management**: Registration and approval system

## 📸 Screenshots

### Login Interface
![Login System](assets/images/login.png)

### Main Dashboard
The system features a clean, modern interface with:
- **Left Panel**: Church directory with search functionality
- **Center**: Interactive map with church markers
- **Right Panel**: Activities and announcements
- **Mobile**: Hamburger menu for activities panel

## 🚀 Installation

### Prerequisites
- PHP 7.4 or higher
- MySQL 5.7 or higher
- Apache/Nginx web server
- Composer (for dependency management)

### Step 1: Clone the Repository
```bash
git clone https://github.com/your-username/church-mapping.git
cd church-mapping
```

### Step 2: Database Setup
1. Create a MySQL database
2. Import the database schema:
```bash
mysql -u username -p database_name < church_mapping.sql
```

### Step 3: Configuration
1. Copy `config/database.php.example` to `config/database.php`
2. Update database credentials:
```php
<?php
$host = 'localhost';
$dbname = 'church_mapping';
$username = 'your_username';
$password = 'your_password';
?>
```

### Step 4: File Permissions
```bash
chmod 755 uploads/
chmod 755 uploads/members/
chmod 755 uploads/officers/
chmod 755 uploads/activities/
chmod 755 uploads/churches/
```

### Step 5: Web Server Configuration
Configure your web server to point to the project directory and ensure PHP has write permissions to the uploads folder.

## ⚙️ Configuration

### Environment Variables
Create a `.env` file in the root directory:
```env
DB_HOST=localhost
DB_NAME=church_mapping
DB_USER=your_username
DB_PASS=your_password
APP_URL=http://localhost/church-mapping
```

### Upload Settings
Configure upload limits in `php.ini`:
```ini
upload_max_filesize = 10M
post_max_size = 10M
max_execution_time = 300
```

## 📖 Usage

### For Church Administrators
1. **Registration**: Register your church through the admin portal
2. **Church Management**: Add church details, location, and contact information
3. **Event Management**: Create and manage church events
4. **Member Approval**: Review and approve member registrations
5. **Communication**: Respond to visitor messages and inquiries

### For Church Members
1. **Registration**: Register with your church affiliation
2. **Activity Access**: View church-specific events and announcements
3. **Communication**: Chat with church administrators
4. **Profile Management**: Update personal information

### For Visitors
1. **Church Discovery**: Browse churches on the interactive map
2. **Information Access**: View church details and activities
3. **Communication**: Send messages to church administrators
4. **Activity Updates**: Stay informed about community events

## 👥 User Types

### 🏛️ Church Administrators
- **Full Access**: Complete control over church information
- **Member Management**: Approve/reject member registrations
- **Event Creation**: Schedule and manage church events
- **Communication**: Respond to visitor inquiries
- **Analytics**: View church statistics and member data

### 👤 Church Members
- **Limited Access**: Church-specific features only
- **Event Participation**: Register for church events
- **Communication**: Chat with church administrators
- **Profile Management**: Update personal information

### 👥 Visitors
- **Public Access**: Browse church information
- **Map Navigation**: Explore church locations
- **Activity Viewing**: See public church events
- **Messaging**: Contact church administrators

### 🔧 Super Administrators
- **System Management**: Full system control
- **Church Approval**: Approve new church registrations
- **User Management**: Manage all user accounts
- **System Analytics**: View system-wide statistics

## 🛠️ Technology Stack

### Backend
- **PHP 7.4+**: Server-side scripting
- **MySQL**: Database management
- **PDO**: Database abstraction layer
- **Session Management**: User authentication

### Frontend
- **HTML5**: Semantic markup
- **CSS3**: Styling and animations
- **JavaScript (ES6+)**: Client-side functionality
- **Tailwind CSS**: Utility-first CSS framework
- **Font Awesome**: Icon library

### Mapping & Visualization
- **Leaflet.js**: Interactive mapping library
- **OpenStreetMap**: Free map tiles
- **Custom Markers**: Church location indicators

### Additional Libraries
- **SweetAlert2**: Beautiful notifications
- **Chart.js**: Data visualization (if needed)

## 📁 File Structure

```
church-mapping/
├── admin/                 # Administrator panel
│   ├── dashboard.php     # Admin dashboard
│   ├── manage-church.php # Church management
│   ├── events.php        # Event management
│   └── chat.php          # Communication system
├── member/               # Member portal
│   ├── dashboard.php     # Member dashboard
│   ├── events.php        # Event viewing
│   └── chat.php          # Member communication
├── visitor/              # Public visitor interface
│   ├── visitor-map.php   # Interactive map
│   ├── dashboard.php     # Visitor dashboard
│   └── chat_guide.php    # Help documentation
├── api/                  # API endpoints
│   ├── chat_api.php      # Chat functionality
│   └── visitor_chat_api.php # Visitor chat
├── assets/               # Static resources
│   ├── css/             # Stylesheets
│   ├── images/          # Images and icons
│   └── js/              # JavaScript files
├── config/              # Configuration files
│   ├── database.php     # Database connection
│   └── database.sql     # Database schema
├── uploads/             # File uploads
│   ├── members/         # Member photos
│   ├── officers/        # Officer photos
│   ├── activities/      # Activity images
│   └── churches/        # Church images
├── sql/                 # Database scripts
├── index.php            # Main entry point
└── README.md           # This file
```

## 🔌 API Documentation

### Chat API Endpoints

#### Send Message
```
POST /api/chat_api.php
Content-Type: application/x-www-form-urlencoded

action=send_message
message=Hello
sender_id=123
sender_type=visitor
```

#### Get Messages
```
GET /api/chat_api.php?action=get_messages&church_id=1
```

### Visitor Chat API

#### Send Visitor Message
```
POST /api/visitor_chat_api.php
Content-Type: application/x-www-form-urlencoded

action=send_visitor_message
message=Hello
church_id=1
visitor_name=John Doe
visitor_email=john@example.com
```

## 🤝 Contributing

We welcome contributions! Please follow these steps:

1. **Fork** the repository
2. **Create** a feature branch (`git checkout -b feature/AmazingFeature`)
3. **Commit** your changes (`git commit -m 'Add some AmazingFeature'`)
4. **Push** to the branch (`git push origin feature/AmazingFeature`)
5. **Open** a Pull Request

### Development Guidelines
- Follow PSR-12 coding standards
- Add comments for complex functions
- Test thoroughly before submitting
- Update documentation as needed

## 📄 License

This project is licensed under the MIT License - see the [LICENSE](LICENSE) file for details.

## 🙏 Acknowledgments

- **OpenStreetMap** for providing free map data
- **Leaflet.js** for the mapping library
- **Tailwind CSS** for the styling framework
- **Font Awesome** for the icon library
- **SweetAlert2** for beautiful notifications

## 📞 Support

For support and questions:
- **Email**: support@churchmapping.com
- **Documentation**: [User Guide](USER_GUIDE.md)
- **Issues**: [GitHub Issues](https://github.com/your-username/church-mapping/issues)

---

**Made with ❤️ for the Lapuyan community** 