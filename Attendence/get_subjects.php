<?php
session_start();
require_once 'config.php';

header('Content-Type: application/json');

if (!isset($_SESSION['teacher_id'])) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit();
}

if (!isset($_GET['semester'])) {
    http_response_code(400);
    echo json_encode(['error' => 'Semester parameter is required']);
    exit();
}

$semester = $_GET['semester'];

try {
    $stmt = $pdo->prepare("
        SELECT DISTINCT s.* 
        FROM subjects s 
        JOIN teacher_subjects ts ON s.id = ts.subject_id 
        WHERE s.semester = ? AND ts.teacher_id = ?
        ORDER BY s.name
    ");
    $stmt->execute([$semester, $_SESSION['teacher_id']]);
    $subjects = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode($subjects);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Database error']);
}
?> 