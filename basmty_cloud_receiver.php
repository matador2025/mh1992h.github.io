<?php
/**
 * Basmty Cloud Receiver - نظام بصمتي للمراقبة المركزية
 * --------------------------------------------------
 * هذا الملف يستقبل البيانات من كافة الفروع ويخزنها في قاعدة بيانات واحدة.
 * ارفعه على استضافتك (مثلاً: https://yourdomain.com/sync.php)
 */

$db_file = 'central_attendance.db';

// إنشاء قاعدة البيانات إذا لم تكن موجودة
if (!file_exists($db_file)) {
    $db = new PDO("sqlite:$db_file");
    $db->exec("CREATE TABLE IF NOT EXISTS attendance (
        id TEXT PRIMARY KEY,
        employee_id TEXT,
        employee_name TEXT,
        date TEXT,
        check_in TEXT,
        check_out TEXT,
        total_hours REAL,
        status TEXT,
        branch_name TEXT,
        org_name TEXT,
        received_at DATETIME DEFAULT CURRENT_TIMESTAMP
    )");
} else {
    $db = new PDO("sqlite:$db_file");
}

// استقبال البيانات المرسلة من فروع البرنامج
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $json = file_get_contents('php://input');
    $data = json_decode($json, true);

    if ($data) {
        $stmt = $db->prepare("INSERT OR REPLACE INTO attendance 
            (id, employee_id, employee_name, date, check_in, check_out, total_hours, status, branch_name, org_name) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        
        $stmt->execute([
            $data['id'],
            $data['employee_id'],
            $data['employee_name'],
            $data['date'],
            $data['check_in'],
            $data['check_out'],
            $data['total_hours'],
            $data['status'],
            $data['branch_name'],
            $data['org_name']
        ]);

        echo json_encode(["status" => "success", "message" => "Data synchronized"]);
        exit;
    }
}

// عرض واجهة المراقبة المركزية إذا تم فتح الرابط في المتصفح
?>
<!DOCTYPE html>
<html dir="rtl">
<head>
    <meta charset="UTF-8">
    <title>لوحة المراقبة المركزية - بصمتي</title>
    <style>
        body { font-family: 'Segoe UI', sans-serif; background: #f4f7f6; margin: 0; padding: 20px; }
        .container { max-width: 1200px; margin: auto; background: #fff; padding: 20px; border-radius: 10px; box-shadow: 0 5px 15px rgba(0,0,0,0.1); }
        h1 { color: #2c3e50; text-align: center; }
        table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        th, td { border: 1px solid #ddd; padding: 12px; text-align: center; }
        th { background: #27ae60; color: white; }
        tr:nth-child(even) { background: #f9f9f9; }
        .branch-badge { background: #3498db; color: white; padding: 4px 8px; border-radius: 4px; font-size: 0.9em; }
    </style>
</head>
<body>
    <div class="container">
        <h1>Dashboard - المراقبة المركزية لجميع الفروع</h1>
        <table>
            <thead>
                <tr>
                    <th>المنشأة</th>
                    <th>الفرع</th>
                    <th>اسم الموظف</th>
                    <th>التاريخ</th>
                    <th>حضور</th>
                    <th>انصراف</th>
                    <th>ساعات العمل</th>
                    <th>الحالة</th>
                </tr>
            </thead>
            <tbody>
                <?php
                $stmt = $db->query("SELECT * FROM attendance ORDER BY date DESC, received_at DESC LIMIT 100");
                while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                    echo "<tr>";
                    echo "<td>{$row['org_name']}</td>";
                    echo "<td><span class='branch-badge'>{$row['branch_name']}</span></td>";
                    echo "<td>{$row['employee_name']}</td>";
                    echo "<td>{$row['date']}</td>";
                    echo "<td>{$row['check_in']}</td>";
                    echo "<td>" . ($row['check_out'] ?: '--:--') . "</td>";
                    echo "<td>" . ($row['total_hours'] ?: '-') . "</td>";
                    echo "<td>{$row['status']}</td>";
                    echo "</tr>";
                }
                ?>
            </tbody>
        </table>
    </div>
</body>
</html>
