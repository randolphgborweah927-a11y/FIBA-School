<?php
session_start();
require_once __DIR__ . '/../database/db.php';

function redirect($url) {
    header('Location: ' . $url);
    exit;
}

function current_user() {
    return $_SESSION['user'] ?? null;
}

function is_logged_in() {
    return !empty($_SESSION['user']);
}

function login_user($user) {
    $_SESSION['user'] = [
        'id' => $user['id'],
        'role' => $user['role'],
        'email' => $user['email'],
        'full_name' => $user['full_name'],
        'identifier' => $user['identifier'],
    ];
}

function logout_user() {
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $params['path'], $params['domain'], $params['secure'], $params['httponly']
        );
    }
    session_destroy();
}

function require_role(array $roles = []) {
    if (!is_logged_in()) {
        redirect('/');
    }
    if ($roles && !in_array($_SESSION['user']['role'], $roles, true)) {
        redirect('/');
    }
}

function get_user_by_email($email) {
    $conn = get_db_connection();
    $stmt = $conn->prepare('SELECT * FROM users WHERE email = ? LIMIT 1');
    $stmt->bind_param('s', $email);
    $stmt->execute();
    $result = $stmt->get_result();
    return $result->fetch_assoc() ?: null;
}

function get_user_by_identifier($role, $identifier) {
    $conn = get_db_connection();
    $stmt = $conn->prepare('SELECT * FROM users WHERE role = ? AND identifier = ? LIMIT 1');
    $stmt->bind_param('ss', $role, $identifier);
    $stmt->execute();
    $result = $stmt->get_result();
    return $result->fetch_assoc() ?: null;
}

function create_user($role, $identifier, $full_name, $email, $password) {
    $conn = get_db_connection();
    $hash = password_hash($password, PASSWORD_DEFAULT);
    $stmt = $conn->prepare('INSERT INTO users (role, identifier, full_name, email, password) VALUES (?, ?, ?, ?, ?)');
    $stmt->bind_param('sssss', $role, $identifier, $full_name, $email, $hash);
    return $stmt->execute();
}

function get_student_profile($student_id) {
    $conn = get_db_connection();
    $stmt = $conn->prepare('SELECT * FROM students WHERE student_id = ? LIMIT 1');
    $stmt->bind_param('s', $student_id);
    $stmt->execute();
    return $stmt->get_result()->fetch_assoc() ?: null;
}

function get_teacher_profile($teacher_id) {
    $conn = get_db_connection();
    $stmt = $conn->prepare('SELECT * FROM teachers WHERE teacher_id = ? LIMIT 1');
    $stmt->bind_param('s', $teacher_id);
    $stmt->execute();
    return $stmt->get_result()->fetch_assoc() ?: null;
}
