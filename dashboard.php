<?php
session_start();
require 'db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// جلب إحصائيات المهام تلقائياً
$total_tasks_query = $conn->query("SELECT COUNT(*) as total FROM tasks WHERE user_id = $user_id");
$total_tasks = $total_tasks_query->fetch_assoc()['total'];

$pending_tasks_query = $conn->query("SELECT COUNT(*) as pending FROM tasks WHERE user_id = $user_id AND status = 'قيد التنفيذ'");
$pending_tasks = $pending_tasks_query->fetch_assoc()['pending'];

// إضافة مهمة جديدة
if (isset($_POST['add_task'])) {
    $task_text = trim($_POST['task_text']);
    $task_date = $_POST['task_date'];

    if (!empty($task_text) && !empty($task_date)) {
        $stmt = $conn->prepare("INSERT INTO tasks (user_id, task_text, task_date) VALUES (?, ?, ?)");
        $stmt->bind_param("iss", $user_id, $task_text, $task_date);
        $stmt->execute();
        header("Location: dashboard.php");
        exit();
    }
}

// التحكم بالمهام (حذف أو تعديل حالة)
if (isset($_GET['action_type']) && isset($_GET['task_id'])) {
    $task_id = $_GET['task_id'];
    $action = $_GET['action_type'];
    $new_status = '';

    if ($action == 'complete') { $new_status = 'منجزة'; }
    elseif ($action == 'postpone') { $new_status = 'مؤجلة'; }
    elseif ($action == 'reset') { $new_status = 'قيد التنفيذ'; }

    if (!empty($new_status)) {
        $stmt = $conn->prepare("UPDATE tasks SET status = ? WHERE id = ? AND user_id = ?");
        $stmt->bind_param("sii", $new_status, $task_id, $user_id);
        $stmt->execute();
    } elseif ($action == 'delete') {
        $stmt = $conn->prepare("DELETE FROM tasks WHERE id = ? AND user_id = ?");
        $stmt->bind_param("ii", $task_id, $user_id);
        $stmt->execute();
    }
    header("Location: dashboard.php");
    exit();
}

// جلب المهام لعرضها
$tasks_query = $conn->prepare("SELECT * FROM tasks WHERE user_id = ? ORDER BY task_date ASC");
$tasks_query->bind_param("i", $user_id);
$tasks_query->execute();
$tasks = $tasks_query->get_result();
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <title>لوحة إدارة المهام - النسخة المتقدمة</title>
    <style>
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background-color: #f8f9fa; margin: 0; padding: 20px; color: #333; }
        .container { max-width: 850px; background: white; margin: 20px auto; padding: 30px; border-radius: 12px; box-shadow: 0 4px 15px rgba(0,0,0,0.05); }
        .header-section { display: flex; justify-content: space-between; align-items: center; border-bottom: 2px solid #0f2c59; padding-bottom: 15px; margin-bottom: 25px; }
        h2 { color: #0f2c59; margin: 0; }
        .logout-btn { background-color: #dc3545; color: white; padding: 8px 16px; text-decoration: none; border-radius: 6px; font-weight: bold; font-size: 14px; }
        
        /* تصميم الصناديق الإحصائية الجديدة */
        .stats-container { display: flex; gap: 20px; margin-bottom: 25px; }
        .stat-card { flex: 1; padding: 15px; border-radius: 8px; text-align: center; color: white; font-weight: bold; }
        .stat-total { background-color: #0f2c59; }
        .stat-pending { background-color: #ffc107; color: #333; }
        .stat-number { font-size: 24px; display: block; margin-top: 5px; }

        .task-form { display: flex; gap: 10px; margin-bottom: 25px; background: #f1f3f5; padding: 15px; border-radius: 8px; }
        .task-form input[type="text"] { flex: 2; padding: 10px; border: 1px solid #ccc; border-radius: 6px; font-size: 16px; }
        .task-form input[type="date"] { flex: 1; padding: 10px; border: 1px solid #ccc; border-radius: 6px; font-size: 16px; }
        .task-form button { background-color: #0f2c59; color: white; border: none; padding: 10px 20px; border-radius: 6px; cursor: pointer; font-weight: bold; font-size: 16px; }
        
        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        th, td { padding: 12px 15px; text-align: right; border-bottom: 1px solid #ddd; }
        th { background-color: #f1f3f5; color: #0f2c59; font-weight: bold; }
        .badge { padding: 5px 10px; border-radius: 20px; font-size: 12px; font-weight: bold; }
        .badge-pending { background-color: #ffeeba; color: #856404; }
        .badge-done { background-color: #d4edda; color: #155724; }
        .badge-delay { background-color: #f8d7da; color: #721c24; }
        .action-link { text-decoration: none; margin-left: 8px; font-size: 14px; font-weight: bold; }
        .btn-complete { color: #28a745; }
        .btn-postpone { color: #ffc107; }
        .btn-delete { color: #dc3545; }
        .btn-reset { color: #007bff; }
    </style>
</head>
<body>

<div class="container">
    <div class="header-section">
        <h2>📋 لوحة التحكم وإدارة المهام الذكية</h2>
        <a href="index.php" class="logout-btn">تسجيل الخروج</a>
    </div>

    <div class="stats-container">
        <div class="stat-card stat-total">
            إجمالي المهام المضافة
            <span class="stat-number"><?php echo $total_tasks; ?></span>
        </div>
        <div class="stat-card stat-pending">
            مهام قيد التنفيذ حالياً
            <span class="stat-number"><?php echo $pending_tasks; ?></span>
        </div>
    </div>

    <form class="task-form" method="POST">
        <input type="text" name="task_text" placeholder="ما هي مهمتك القادمة؟" required>
        <input type="date" name="task_date" value="<?php echo date('Y-m-d'); ?>" required>
        <button type="submit" name="add_task">حفظ المهمة</button>
    </form>

    <table>
        <thead>
            <tr>
                <th>المهمة</th>
                <th>التاريخ المحدد</th>
                <th>الحالة</th>
                <th>إجراءات التحكم</th>
            </tr>
        </thead>
        <tbody>
            <?php if ($tasks->num_rows == 0): ?>
                <tr>
                    <td colspan="4" style="text-align: center; color: #777; padding: 20px;">جدولكِ فارغ، أضيفي مهامكِ الآن!</td>
                </tr>
            <?php else: ?>
                <?php while($row = $tasks->fetch_assoc()): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($row['task_text']); ?></td>
                        <td><?php echo $row['task_date']; ?></td>
                        <td>
                            <?php 
                            if ($row['status'] == 'قيد التنفيذ') echo '<span class="badge badge-pending">قيد التنفيذ</span>';
                            elseif ($row['status'] == 'منجزة') echo '<span class="badge badge-done">منجزة 🎉</span>';
                            else echo '<span class="badge badge-delay">مؤجلة</span>';
                            ?>
                        </td>
                        <td>
                            <?php if ($row['status'] == 'قيد التنفيذ'): ?>
                                <a href="dashboard.php?action_type=complete&task_id=<?php echo $row['id']; ?>" class="action-link btn-complete">إنجاز</a>
                                <a href="dashboard.php?action_type=postpone&task_id=<?php echo $row['id']; ?>" class="action-link btn-postpone">تأجيل</a>
                            <?php else: ?>
                                <a href="dashboard.php?action_type=reset&task_id=<?php echo $row['id']; ?>" class="action-link btn-reset">إعادة تفعيل</a>
                            <?php endif; ?>
                            <a href="dashboard.php?action_type=delete&task_id=<?php echo $row['id']; ?>" class="action-link btn-delete" onclick="return confirm('هل أنتِ متأكدة من حذف هذه المهمة؟')">حذف</a>
                        </td>
                    </tr>
                <?php endwhile; ?>
            <?php endif; ?>
        </tbody>
    </table>
</div>
</body>
</html>