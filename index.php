<?php
session_start();
require 'db.php';

if (isset($_SESSION['user_id'])) {
    header("Location: dashboard.php");
    exit();
}

$error = "";
$success = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username = trim($_POST['username']);
    $password = trim($_POST['password']);
    $action = $_POST['action'];

    if ($action == "register") {
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $conn->prepare("INSERT INTO users (username, password) VALUES (?, ?)");
        $stmt->bind_param("ss", $username, $hashed_password);
        
        if ($stmt->execute()) {
            $success = "تم إنشاء الحساب بنجاح! يمكنكِ الآن تسجيل الدخول.";
        } else {
            $error = "اسم المستخدم موجود مسبقاً، اختر اسماً آخر.";
        }
    } elseif ($action == "login") {
        $stmt = $conn->prepare("SELECT id, password FROM users WHERE username = ?");
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($user = $result->fetch_assoc()) {
            if (password_verify($password, $user['password'])) {
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['username'] = $username;
                header("Location: dashboard.php");
                exit();
            } else {
                $error = "كلمة المرور غير صحيحة.";
            }
        } else {
            $error = "اسم المستخدم غير موجود.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <title>نظام إدارة المهام - الدخول</title>
    <style>
        body { font-family: Arial, sans-serif; background-color: #fcfaf2; display: flex; justify-content: center; align-items: center; height: 100vh; margin: 0; color: #1a2b4c; }
        .auth-container { background: white; padding: 30px; border-radius: 12px; box-shadow: 0 4px 15px rgba(26,43,76,0.1); width: 100%; max-width: 400px; text-align: center; border: 1px solid #e6dfcf; }
        input[type="text"], input[type="password"] { width: 100%; padding: 12px; margin: 10px 0; border: 2px solid #1a2b4c; border-radius: 6px; box-sizing: border-box; color: #1a2b4c; }
        button { width: 100%; padding: 12px; background-color: #1a2b4c; color: white; border: none; border-radius: 6px; cursor: pointer; font-size: 16px; font-weight: bold; }
        button.toggle-btn { background-color: transparent; color: #1a2b4c; margin-top: 15px; border: 1px solid #1a2b4c; }
        .alert { color: #dc3545; margin-bottom: 10px; font-weight: bold; }
        .success { color: #28a745; margin-bottom: 10px; font-weight: bold; }
    </style>
</head>
<body>

<div class="auth-container">
    <h2 id="form-title">تسجيل الدخول</h2>
    
    <?php if($error): ?> <div class="alert"><?php echo $error; ?></div> <?php endif; ?>
    <?php if($success): ?> <div class="success"><?php echo $success; ?></div> <?php endif; ?>
    <div id="js-alert" class="alert" style="display:none;"></div>

    <form id="auth-form" method="POST" action="">
        <input type="text" name="username" id="username" placeholder="اسم المستخدم">
        <input type="password" name="password" id="password" placeholder="كلمة المرور">
        <input type="hidden" name="action" id="action-input" value="login">
        <button type="submit" id="submit-btn">دخول</button>
    </form>
    
    <button class="toggle-btn" onclick="toggleForm()">إنشاء حساب جديد</button>
</div>

<script>
function toggleForm() {
    const title = document.getElementById('form-title');
    const actionInput = document.getElementById('action-input');
    const submitBtn = document.getElementById('submit-btn');
    const toggleBtn = document.querySelector('.toggle-btn');
    
    if (actionInput.value === 'login') {
        title.innerText = 'إنشاء حساب جديد';
        actionInput.value = 'register';
        submitBtn.innerText = 'تسجيل الحساب';
        toggleBtn.innerText = 'لديك حساب? سجل دخولك';
    } else {
        title.innerText = 'تسجيل الدخول';
        actionInput.value = 'login';
        submitBtn.innerText = 'دخول';
        toggleBtn.innerText = 'إنشاء حساب جديد';
    }
}

document.getElementById('auth-form').addEventListener('submit', function(e) {
    const user = document.getElementById('username').value.trim();
    const pass = document.getElementById('password').value.trim();
    const jsAlert = document.getElementById('js-alert');

    if (user === '' || pass === '') {
        e.preventDefault();
        jsAlert.innerText = 'الرجاء تعبئة جميع الحقول!';
        jsAlert.style.display = 'block';
    }
});
</script>
</body>
</html> 