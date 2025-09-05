<?php
include 'config.php';

// Check if user is logged in
$logged_in = isset($_SESSION['user_id']);

// Check for success message from post creation
if (isset($_GET['success']) && $_GET['success'] == 'post') {
    $_SESSION['message'] = "Post created successfully!";
}

// Handle logout
if (isset($_GET['logout'])) {
    session_destroy();
    header("Location: index.php");
    exit();
}

// Handle post creation
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action']) && $_POST['action'] == 'create_post') {
    if (!$logged_in) {
        header("Location: login.php");
        exit();
    }
    
    $content = trim($_POST['content']);
    $user_id = $_SESSION['user_id'];
    
    if (strlen($content) > 0 && strlen($content) <= 144) {
        // Insert post
        $sql = "INSERT INTO posts (user_id, content) VALUES (?, ?)";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("is", $user_id, $content);
        $stmt->execute();
        $post_id = $stmt->insert_id;
        
        // Parse hashtags
        preg_match_all('/#(\w+)/', $content, $tags);
        foreach ($tags[1] as $tag) {
            $tag = strtolower($tag);
            
            // Insert or get hashtag
            $sql = "INSERT IGNORE INTO hashtags (tag) VALUES (?)";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("s", $tag);
            $stmt->execute();
            
            $hashtag_id = $stmt->insert_id;
            if (!$hashtag_id) {
                $result = $conn->query("SELECT id FROM hashtags WHERE tag='$tag'");
                $row = $result->fetch_assoc();
                $hashtag_id = $row['id'];
            }
            
            // Link post to hashtag
            $sql = "INSERT IGNORE INTO post_hashtags (post_id, hashtag_id) VALUES (?, ?)";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("ii", $post_id, $hashtag_id);
            $stmt->execute();
        }
        
        // Parse mentions
        preg_match_all('/@(\w+)/', $content, $mentions);
        foreach ($mentions[1] as $mention) {
            $result = $conn->query("SELECT id FROM users WHERE username='$mention'");
            if ($result->num_rows > 0) {
                $row = $result->fetch_assoc();
                $mentioned_id = $row['id'];
                
                // Link post to mention
                $sql = "INSERT IGNORE INTO mentions (post_id, user_id) VALUES (?, ?)";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("ii", $post_id, $mentioned_id);
                $stmt->execute();
            }
        }
        
        header("Location: index.php?success=post");
        exit();
    }
}

// Get posts for feed
$posts = [];
if ($logged_in) {
    $user_id = $_SESSION['user_id'];
    
    $sql = "
        SELECT DISTINCT p.*, u.username 
        FROM posts p 
        JOIN users u ON p.user_id = u.id 
        LEFT JOIN post_hashtags ph ON p.id = ph.post_id 
        LEFT JOIN followed_hashtags fh ON ph.hashtag_id = fh.hashtag_id 
        LEFT JOIN follows f ON p.user_id = f.followed_id 
        LEFT JOIN mentions m ON p.id = m.post_id 
        WHERE fh.user_id = ? OR f.follower_id = ? OR m.user_id = ? OR p.user_id = ?
        ORDER BY p.created_at DESC
    ";
    
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("iiii", $user_id, $user_id, $user_id, $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    while ($row = $result->fetch_assoc()) {
        $posts[] = $row;
    }
}

// Get user profile if logged in
$user_profile = null;
if ($logged_in) {
    $user_id = $_SESSION['user_id'];
    $result = $conn->query("SELECT * FROM users WHERE id = $user_id");
    $user_profile = $result->fetch_assoc();
    
    // Get follower count
    $result = $conn->query("SELECT COUNT(*) as count FROM follows WHERE followed_id = $user_id");
    $follower_count = $result->fetch_assoc()['count'];
    
    // Get following count
    $result = $conn->query("SELECT COUNT(*) as count FROM follows WHERE follower_id = $user_id");
    $following_count = $result->fetch_assoc()['count'];
    
    // Get followed hashtags
    $followed_hashtags = $conn->query("
        SELECT h.tag 
        FROM hashtags h 
        JOIN followed_hashtags fh ON h.id = fh.hashtag_id 
        WHERE fh.user_id = $user_id
    ");
    
    // Get followed users
    $followed_users = $conn->query("
        SELECT u.username 
        FROM users u 
        JOIN follows f ON u.id = f.followed_id 
        WHERE f.follower_id = $user_id
    ");
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>TAItter - Twitter Clone</title>
    <style>
        :root {
            --primary-color: #1da1f2;
            --background-color: #e6ecf0;
            --card-bg: #ffffff;
            --text-color: #14171a;
            --border-color: #e6ecf0;
        }
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Arial, sans-serif;
        }
        
        body {
            background-color: var(--background-color);
            color: var(--text-color);
        }
        
        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 15px;
        }
        
        header {
            background-color: var(--card-bg);
            border-bottom: 1px solid var(--border-color);
            padding: 10px 0;
            position: sticky;
            top: 0;
            z-index: 100;
        }
        
        .header-content {
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .logo {
            color: var(--primary-color);
            font-size: 24px;
            font-weight: bold;
        }
        
        .nav-links {
            display: flex;
            gap: 20px;
        }
        
        .nav-links a {
            color: var(--text-color);
            text-decoration: none;
            font-weight: 500;
        }
        
        .nav-links a:hover {
            color: var(--primary-color);
        }
        
        .main-content {
            display: grid;
            grid-template-columns: 1fr 2fr 1fr;
            gap: 20px;
            margin-top: 20px;
        }
        
        .sidebar {
            background-color: var(--card-bg);
            border-radius: 10px;
            padding: 15px;
        }
        
        .feed {
            background-color: var(--card-bg);
            border-radius: 10px;
            padding: 15px;
        }
        
        .post-form {
            margin-bottom: 20px;
        }
        
        .post-form textarea {
            width: 100%;
            height: 100px;
            border: 1px solid var(--border-color);
            border-radius: 5px;
            padding: 10px;
            resize: none;
            margin-bottom: 10px;
        }
        
        .post-form button {
            background-color: var(--primary-color);
            color: white;
            border: none;
            border-radius: 20px;
            padding: 10px 20px;
            cursor: pointer;
            font-weight: bold;
        }
        
        .post {
            border-bottom: 1px solid var(--border-color);
            padding: 15px 0;
        }
        
        .post-header {
            display: flex;
            align-items: center;
            margin-bottom: 10px;
        }
        
        .post-username {
            font-weight: bold;
            margin-right: 5px;
        }
        
        .post-time {
            color: #657786;
            font-size: 14px;
        }
        
        .post-content {
            margin-bottom: 10px;
            line-height: 1.4;
        }
        
        .hashtag {
            color: var(--primary-color);
            cursor: pointer;
        }
        
        .mention {
            color: var(--primary-color);
            cursor: pointer;
        }
        
        .post-actions {
            display: flex;
            gap: 15px;
        }
        
        .post-action {
            display: flex;
            align-items: center;
            gap: 5px;
            color: #657786;
            cursor: pointer;
        }
        
        .post-action:hover {
            color: var(--primary-color);
        }
        
        .search-box {
            margin-bottom: 20px;
        }
        
        .search-box input {
            width: 100%;
            padding: 10px;
            border: 1px solid var(--border-color);
            border-radius: 20px;
        }
        
        .profile-card {
            background-color: var(--card-bg);
            border-radius: 10px;
            padding: 15px;
            margin-bottom: 20px;
        }
        
        .profile-header {
            display: flex;
            align-items: center;
            margin-bottom: 15px;
        }
        
        .profile-avatar {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            background-color: #ccc;
            margin-right: 15px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 20px;
            color: white;
        }
        
        .profile-stats {
            display: flex;
            gap: 15px;
            margin-bottom: 15px;
        }
        
        .profile-stat {
            text-align: center;
        }
        
        .profile-stat-number {
            font-weight: bold;
            font-size: 18px;
        }
        
        .profile-stat-label {
            font-size: 14px;
            color: #657786;
        }
        
        .auth-forms {
            max-width: 400px;
            margin: 50px auto;
            background-color: var(--card-bg);
            padding: 30px;
            border-radius: 10px;
        }
        
        .auth-forms h2 {
            text-align: center;
            margin-bottom: 20px;
        }
        
        .auth-forms input, .auth-forms textarea {
            width: 100%;
            padding: 10px;
            margin-bottom: 15px;
            border: 1px solid var(--border-color);
            border-radius: 5px;
        }
        
        .auth-forms button {
            width: 100%;
            background-color: var(--primary-color);
            color: white;
            border: none;
            border-radius: 5px;
            padding: 10px;
            cursor: pointer;
            font-weight: bold;
        }
        
        .form-toggle {
            text-align: center;
            margin-top: 15px;
        }
        
        .form-toggle a {
            color: var(--primary-color);
            cursor: pointer;
        }
        
        .hidden {
            display: none;
        }
        
        .message {
            padding: 10px;
            margin-bottom: 15px;
            border-radius: 5px;
        }
        
        .message.success {
            background-color: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        
        .message.error {
            background-color: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        
        .tag-list, .user-list {
            margin-top: 10px;
        }
        
        .tag-item, .user-item {
            padding: 5px 0;
            border-bottom: 1px solid var(--border-color);
        }
        
        .search-button {
            background-color: var(--primary-color);
            color: white;
            border: none;
            border-radius: 20px;
            padding: 10px 15px;
            cursor: pointer;
            margin-top: 10px;
        }
    </style>
</head>
<body>
    <div id="app">
        <?php if ($logged_in): ?>
        <header>
            <div class="container header-content">
                <div class="logo">TAItter</div>
                <div class="nav-links">
                    <span>Welcome, <?php echo htmlspecialchars($_SESSION['username']); ?>!</span>
                    <a href="index.php?logout=1">Logout</a>
                </div>
            </div>
        </header>
        <?php endif; ?>
        
        <main class="container">
            <?php if (isset($_SESSION['message'])): ?>
                <div class="message success"><?php echo $_SESSION['message']; unset($_SESSION['message']); ?></div>
            <?php endif; ?>
            
            <?php if (!$logged_in): ?>
            <div id="auth-forms" class="auth-forms">
                <div id="login-form">
                    <h2>Login to TAItter</h2>
                    <form method="POST" action="login.php">
                        <input type="email" name="email" placeholder="Email" required>
                        <input type="password" name="password" placeholder="Password" required>
                        <button type="submit">Login</button>
                    </form>
                    <div class="form-toggle">
                        Don't have an account? <a href="signup.php">Register</a>
                    </div>
                </div>
            </div>
            <?php else: ?>
            <div class="main-content">
                <div class="sidebar">
                    <div class="profile-card">
                        <div class="profile-header">
                            <div class="profile-avatar"><?php echo strtoupper(substr($user_profile['username'], 0, 1)); ?></div>
                            <div>
                                <div class="profile-username">@<?php echo htmlspecialchars($user_profile['username']); ?></div>
                                <div><?php echo htmlspecialchars($user_profile['description']); ?></div>
                            </div>
                        </div>
                        <div class="profile-stats">
                            <div class="profile-stat">
                                <div class="profile-stat-number"><?php echo $follower_count; ?></div>
                                <div class="profile-stat-label">Followers</div>
                            </div>
                            <div class="profile-stat">
                                <div class="profile-stat-number"><?php echo $following_count; ?></div>
                                <div class="profile-stat-label">Following</div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="search-box">
                        <input type="text" id="search-input" placeholder="Search #hashtags or @users">
                        <button class="search-button" onclick="search()">Search</button>
                    </div>
                    
                    <div id="followed-items">
                        <h3>Followed Tags</h3>
                        <div class="tag-list">
                            <?php if ($followed_hashtags->num_rows === 0): ?>
                                <p>No tags followed yet</p>
                            <?php else: ?>
                                <?php while ($tag = $followed_hashtags->fetch_assoc()): ?>
                                    <div class="tag-item">#<?php echo $tag['tag']; ?></div>
                                <?php endwhile; ?>
                            <?php endif; ?>
                        </div>
                        
                        <h3>Followed Users</h3>
                        <div class="user-list">
                            <?php if ($followed_users->num_rows === 0): ?>
                                <p>No users followed yet</p>
                            <?php else: ?>
                                <?php while ($user = $followed_users->fetch_assoc()): ?>
                                    <div class="user-item">@<?php echo $user['username']; ?></div>
                                <?php endwhile; ?>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                
                <div class="feed">
                    <div class="post-form">
                        <form method="POST">
                            <input type="hidden" name="action" value="create_post">
                            <textarea name="content" placeholder="What's happening? (144 characters max)" required></textarea>
                            <div id="char-count">0/144</div>
                            <button type="submit">Post</button>
                        </form>
                    </div>
                    
                    <div id="feed-posts">
                        <h2>Your Feed</h2>
                        <?php if (empty($posts)): ?>
                            <p>No posts in your feed yet. Follow some users or tags to see more posts here.</p>
                        <?php else: ?>
                            <?php foreach ($posts as $post): ?>
                                <div class="post">
                                    <div class="post-header">
                                        <div class="post-username">@<?php echo $post['username']; ?></div>
                                        <div class="post-time"><?php echo date('M j, Y g:i A', strtotime($post['created_at'])); ?></div>
                                    </div>
                                    <div class="post-content">
                                        <?php
                                        // Process content to highlight hashtags and mentions
                                        $content = htmlspecialchars($post['content']);
                                        $content = preg_replace('/#(\w+)/', '<span class="hashtag" onclick="searchTag(\'$1\')">#$1</span>', $content);
                                        $content = preg_replace('/@(\w+)/', '<span class="mention" onclick="searchUser(\'$1\')">@$1</span>', $content);
                                        echo $content;
                                        ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
                
                <div class="sidebar">
                    <div id="search-results">
                        <h3>Search Results</h3>
                        <div id="results-list">
                            <p>Search for hashtags or users to see results here.</p>
                        </div>
                    </div>
                </div>
            </div>
            <?php endif; ?>
        </main>
    </div>

    <script>
        // Character count for post textarea
        document.querySelector('textarea[name="content"]')?.addEventListener('input', function() {
            const content = this.value;
            document.getElementById('char-count').textContent = `${content.length}/144`;
            
            if (content.length > 144) {
                document.getElementById('char-count').style.color = 'red';
            } else {
                document.getElementById('char-count').style.color = 'inherit';
            }
        });
        
        // Search function
        function search() {
            const query = document.getElementById('search-input').value.trim();
            if (!query) return;
            
            if (query.startsWith('#')) {
                window.location.href = `hashtag.php?tag=${query.substring(1)}`;
            } else if (query.startsWith('@')) {
                window.location.href = `profile.php?username=${query.substring(1)}`;
            } else {
                // Default to hashtag search
                window.location.href = `hashtag.php?tag=${query}`;
            }
        }
        
        // Search for a tag
        function searchTag(tag) {
            document.getElementById('search-input').value = '#' + tag;
            search();
        }
        
        // Search for a user
        function searchUser(user) {
            document.getElementById('search-input').value = '@' + user;
            search();
        }

        // Search function
     function search() {
    const query = document.getElementById('search-input').value.trim();
    if (!query) return;
    
    if (query.startsWith('#')) {
        window.location.href = `hashtag.php?tag=${query.substring(1)}`;
    } else if (query.startsWith('@')) {
        window.location.href = `profile.php?username=${query.substring(1)}`;
    } else {
        // Check if it's a user or hashtag
        // For simplicity, we'll assume it's a user if it doesn't contain spaces
        if (query.indexOf(' ') === -1) {
            window.location.href = `profile.php?username=${query}`;
        } else {
            window.location.href = `hashtag.php?tag=${query}`;
        }
    }
}
    </script>
</body>
</html>