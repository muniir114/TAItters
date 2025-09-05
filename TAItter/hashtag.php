<?php
include 'config.php';

if (!isset($_GET['tag'])) {
    header("Location: index.php");
    exit();
}

$tag = $_GET['tag'];
$logged_in = isset($_SESSION['user_id']);

// Get posts with this hashtag
$sql = "
    SELECT p.*, u.username 
    FROM posts p 
    JOIN users u ON p.user_id = u.id 
    JOIN post_hashtags ph ON p.id = ph.post_id 
    JOIN hashtags h ON ph.hashtag_id = h.id 
    WHERE h.tag = ? 
    ORDER BY p.created_at DESC
";

$stmt = $conn->prepare($sql);
$stmt->bind_param("s", $tag);
$stmt->execute();
$result = $stmt->get_result();
$posts = $result->fetch_all(MYSQLI_ASSOC);
?>

<!DOCTYPE html>
<html>
<head>
    <title>#<?php echo $tag; ?> - TAItter</title>
    <link rel="stylesheet" href="styles.css">
</head>
<body>
    <div class="container">
        <header>
            <h1>#<?php echo $tag; ?></h1>
            <a href="index.php">Back to Home</a>
        </header>
        
        <?php if (empty($posts)): ?>
            <p>No posts found with this hashtag.</p>
        <?php else: ?>
            <?php foreach ($posts as $post): ?>
                <div class="post">
                    <div class="post-header">
                        <div class="post-username">@<?php echo $post['username']; ?></div>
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