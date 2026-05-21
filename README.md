# Reuniões AL

A CRUD web application for scheduling meetings, inspired by Google Calendar.  
The application allows users to create, edit, and delete meetings while providing a guest mode for view-only access to schedules.


## Features

- User authentication system
- CRUD operations for meetings
- Guest mode with read-only access
- Authorization control for meeting ownership
- Schedule visualization
- Responsive and simple UI
- Session-based authentication
- SQL database integration

---

## Tech Stack

- **Frontend:** HTML, CSS, JavaScript
- **Backend:** PHP
- **Database:** Maria DB/MySQL
- **Server:** Windows Server 2022

---

## Screenshots

### Homepage
![Screenshot 2](./details.jpeg)

### Scheduling Page
![Screenshot 1](./schedule.jpeg)

### Meetings Management
![Screenshot 3](./edit.jpeg)

---

## Installation

### Requirements

- PHP
- SQL Database
- Web server (i used xampp that has apache + mysql)

### Guest Mode

Guests can view the meeting schedule without authentication.

---

### Authenticated Users

Logged-in users can:

- Create meetings
- Edit their own meetings
- Delete their own meetings

Users cannot modify meetings created by others.

---

## Security

- Basic authentication system implemented
- Authorization validation for meeting ownership
- Session-based login handling

---

Made by me at my first internship at Escola António Augusto Louro :)
