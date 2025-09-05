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
    
    // Get the user to unfollow
    $sql = "SELECT id FROM users WHERE username = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $user = $result->fetch_assoc();
        $followed_id = $user['id'];
        
        // Unfollow the user
        $delete_sql = "DELETE FROM follows WHERE follower_id = ? AND followed_id = ?";
        $delete_stmt = $conn->prepare($delete_sql);
        $delete_stmt->bind_param("ii", $follower_id, $followed_id);
        $delete_stmt->execute();
        
        $_SESSION['message'] = "You have unfollowed @$username";
    }
}

// Redirect back to the previous page
header("Location: " . $_SERVER['HTTP_REFERER']);
exit();
?>