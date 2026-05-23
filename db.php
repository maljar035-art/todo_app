<?php
$host = "localhost";
$user = "root";
$pass = "";

// 1. الاتصال بالسيرفر الرئيسي أولاً
$conn = new mysqli($host, $user, $pass);

if ($conn->connect_error) {
    die("فشل الاتصال بالسيرفر: " . $conn->connect_error);
}

// 2. إنشاء قاعدة البيانات تلقائياً إذا لم تكن موجودة
$conn->query("CREATE DATABASE IF NOT EXISTS todo_db");

// 3. الدخول إلى قاعدة البيانات
$conn->select_db("todo_db");

// 4. إنشاء جدول المستخدمين تلقائياً
$conn->query("CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL
)");

// 5. إنشاء جدول المهام تلقائياً
$conn->query("CREATE TABLE IF NOT EXISTS tasks (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    task_text TEXT NOT NULL,
    task_date DATE NOT NULL,
    status VARCHAR(20) DEFAULT 'قيد التنفيذ',
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
)");
?>