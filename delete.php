<?php
// ============================================================
//  delete.php — Delete Student (Admin)
// ============================================================
require_once 'auth.php';
require_admin(); // Security guard
require_once 'db.php';

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($id > 0) {
    // Fetch name first to show success message
    $stmt = $conn->prepare("SELECT name FROM students WHERE id = ? LIMIT 1");
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if ($row) {
        $del = $conn->prepare("DELETE FROM students WHERE id = ?");
        $del->bind_param('i', $id);
        if ($del->execute()) {
            $_SESSION['success'] = "Student '{$row['name']}' deleted.";
        }
        $del->close();
    }
}

header('Location: index.php');
exit;
?>
