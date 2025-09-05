<?php
include 'config.php';
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

if (!isset($_GET['username'])) {
    header("Location: index.php");
    exit();
}

$username = $_GET['username'];
$current_user_id = $_SESSION['user_id'];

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

// Get followers
$sql = "
    SELECT u.id, u.username 
    FROM users u 
    JOIN follows f ON u.id = f.follower_id 
    WHERE f.followed_id = ?
    ORDER BY u.username
";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $user['id']);
$stmt->execute();
$followers_result = $stmt->get_result();
$followers = $followers_result->fetch_all(MYSQLI_ASSOC);

// Get following
$sql = "
    SELECT u.id, u.username 
    FROM users u 
    JOIN follows f ON u.id = f.followed_id 
    WHERE f.follower_id = ?
    ORDER BY u.username
";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $user['id']);
$stmt->execute();
$following_result = $stmt->get_result();
$following = $following_result->fetch_all(MYSQLI_ASSOC);
?>

<!DOCTYPE html>
<html>
<head>
    <title>@<?php echo $username; ?> - Followers - TAItter</title>
    <link rel="stylesheet" href="styles.css">
</head>
<body>
    <div class="container">
        <header>
            <h1>@<?php echo $username; ?>'s Followers & Following</h1>
            <a href="profile.php?username=<?php echo $username; ?>">Back to Profile</a>
        </header>
        
        <div class="followers-list">
            <h2>Followers (<?php echo count($followers); ?>)</h2>
            <?php if (empty($followers)): ?>
                <p>No followers yet.</p>
            <?php else: ?>
                <?php foreach ($followers as $follower): ?>
                    <div class="follower-item">
                        <a href="profile.php?username=<?php echo $follower['username']; ?>" class="user-link">
                            @<?php echo $follower['username']; ?>
                        </a>
                        <?php if ($current_user_id != $follower['id']): ?>
                            <a href="follow.php?username=<?php echo $follower['username']; ?>" class="follow-button">Follow</a>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
        
        <div class="following-list">
            <h2>Following (<?php echo count($following); ?>)</h2>
            <?php if (empty($following)): ?>
                <p>Not following anyone yet.</p>
            <?php else: ?>
                <?php foreach ($following as $followed): ?>
                    <div class="following-item">
                        <a href="profile.php?username=<?php echo $followed['username']; ?>" class="user-link">
                            @<?php echo $followed['username']; ?>
                        </a>
                        <?php if ($current_user_id != $followed['id']): ?>
                            <a href="follow.php?username=<?php echo $followed['username']; ?>" class="follow-button">Follow</a>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>