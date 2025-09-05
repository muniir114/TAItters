<?php
include 'config.php';

if (!isset($_GET['username'])) {
    header("Location: index.php");
    exit();
}

$username = $_GET['username'];
$logged_in = isset($_SESSION['user_id']);

// Get user profile
$sql = "SELECT * FROM users WHERE username = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("s", $username);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();

if (!$user) {
    die("User not found");
}

// Check if current user is following this user
$is_following = false;
if ($logged_in) {
    $current_user_id = $_SESSION['user_id'];
    $check_sql = "SELECT * FROM follows WHERE follower_id = ? AND followed_id = ?";
    $check_stmt = $conn->prepare($check_sql);
    $check_stmt->bind_param("ii", $current_user_id, $user['id']);
    $check_stmt->execute();
    $check_result = $check_stmt->get_result();
    $is_following = $check_result->num_rows > 0;
}

// Get follower count
$sql = "SELECT COUNT(*) as count FROM follows WHERE followed_id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $user['id']);
$stmt->execute();
$result = $stmt->get_result();
$follower_count = $result->fetch_assoc()['count'];

// Get following count
$sql = "SELECT COUNT(*) as count FROM follows WHERE follower_id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $user['id']);
$stmt->execute();
$result = $stmt->get_result();
$following_count = $result->fetch_assoc()['count'];

// Get user's posts
$sql = "SELECT * FROM posts WHERE user_id = ? ORDER BY created_at DESC";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $user['id']);
$stmt->execute();
$result = $stmt->get_result();
$posts = $result->fetch_all(MYSQLI_ASSOC);
?>

<!DOCTYPE html>
<html>
<head>
    <title>@<?php echo $username; ?> - TAItter</title>
    <link rel="stylesheet" href="styles.css">
</head>
<body>
    <div class="container">
        <header>
            <h1>@<?php echo $username; ?></h1>
            <a href="index.php">Back to Home</a>
        </header>
        
        <?php if (isset($_SESSION['message'])): ?>
            <div class="message success"><?php echo $_SESSION['message']; unset($_SESSION['message']); ?></div>
        <?php endif; ?>
        
        <div class="profile-card">
            <div class="profile-header">
                <div class="profile-avatar"><?php echo strtoupper(substr($username, 0, 1)); ?></div>
                <div>
                    <div class="profile-username">@<?php echo $username; ?></div>
                    <div><?php echo htmlspecialchars($user['description']); ?></div>
                </div>
            </div>
            <div class="profile-stats">
    <div class="profile-stat">
        <a href="followers.php?username=<?php echo $username; ?>" class="user-link">
            <div class="profile-stat-number"><?php echo $follower_count; ?></div>
            <div class="profile-stat-label">Followers</div>
        </a>
    </div>
    <div class="profile-stat">
        <a href="followers.php?username=<?php echo $username; ?>" class="user-link">
            <div class="profile-stat-number"><?php echo $following_count; ?></div>
            <div class="profile-stat-label">Following</div>
        </a>
    </div>
</div>
            <div>Joined: <?php echo date('M j, Y', strtotime($user['created_at'])); ?></div>
            <div>Last login: <?php echo $user['last_login'] ? date('M j, Y g:i A', strtotime($user['last_login'])) : 'Never'; ?></div>
            
            <?php if ($logged_in && $_SESSION['user_id'] != $user['id']): ?>
                <?php if ($is_following): ?>
                    <a href="unfollow.php?username=<?php echo $username; ?>" class="follow-button">Unfollow</a>
                <?php else: ?>
                    <a href="follow.php?username=<?php echo $username; ?>" class="follow-button">Follow</a>
                <?php endif; ?>
            <?php endif; ?>
        </div>
        
        <h2>Posts</h2>
        <?php if (empty($posts)): ?>
            <p>No posts yet.</p>
        <?php else: ?>
            <?php foreach ($posts as $post): ?>
                <div class="post">
                    <div class="post-header">
                        <div class="post-username">@<?php echo $username; ?></div>
                        <div class="post-time"><?php echo date('M j, Y g:i A', strtotime($post['created_at'])); ?></div>
                    </div>
                    <div class="post-content">
                        <?php
                        $content = htmlspecialchars($post['content']);
                        $content = preg_replace('/#(\w+)/', '<span class="hashtag">#$1</span>', $content);
                        $content = preg_replace('/@(\w+)/', '<span class="mention">@$1</span>', $content);
                        echo $content;
                        ?>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</body>
</html>