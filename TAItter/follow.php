<?php
include 'config.php';
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

if (isset($_GET['username'])) {
    $username = $_GET['username'];
    $follower_id = $_SESSION['user_id'];
    
    // Get the user to follow
    $sql = "SELECT id FROM users WHERE username = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $user = $result->fetch_assoc();
        $followed_id = $user['id'];
        
        // Check if already following
        $check_sql = "SELECT * FROM follows WHERE follower_id = ? AND followed_id = ?";
        $check_stmt = $conn->prepare($check_sql);
        $check_stmt->bind_param("ii", $follower_id, $followed_id);
        $check_stmt->execute();
        $check_result = $check_stmt->get_result();
        
        if ($check_result->num_rows == 0) {
            // Follow the user
            $insert_sql = "INSERT INTO follows (follower_id, followed_id) VALUES (?, ?)";
            $insert_stmt = $conn->prepare($insert_sql);
            $insert_stmt->bind_param("ii", $follower_id, $followed_id);
            $insert_stmt->execute();
            
            $_SESSION['message'] = "You are now following @$username";
        } else {
            $_SESSION['message'] = "You are already following @$username";
        }
    }
}

// Redirect back to the previous page
header("Location: " . $_SERVER['HTTP_REFERER']);
exit();
?>