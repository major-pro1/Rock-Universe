<?php
session_start();
if(!isset($_SESSION['user_id'])){
    header("Location: login.php");
    exit;
}

include_once 'config/database.php';
include_once 'models/User.php';

$database = new Database();
$db = $database->getConnection();
$user = new User($db);
$user->id = $_SESSION['user_id'];
$user->readOne();
?>

<!DOCTYPE html>
<html>
<head>
    <title>Dashboard</title>
    <style>
        .profile-info { background: #f5f5f5; padding: 20px; margin: 20px 0; }
        .info-item { margin: 10px 0; }
    </style>
</head>
<body>
    <h1>Welcome to Dashboard, <?php echo $_SESSION['user_name']; ?>!</h1>
    
    <div class="profile-info">
        <h2>Your Profile</h2>
        <div class="info-item"><strong>User Type:</strong> <?php echo ucfirst($_SESSION['user_type']); ?></div>
        <div class="info-item"><strong>Name:</strong> <?php echo $_SESSION['user_name']; ?></div>
        <div class="info-item"><strong>Program:</strong> <?php echo $_SESSION['user_program'] ?: 'Not specified'; ?></div>
        <div class="info-item"><strong>Year:</strong> <?php echo $_SESSION['user_year'] ?: 'Not specified'; ?></div>
        <div class="info-item"><strong>Email:</strong> <?php echo $user->email; ?></div>
        <div class="info-item"><strong>Date of Birth:</strong> <?php echo $user->date_of_birth ?: 'Not specified'; ?></div>
        <div class="info-item"><strong>Member since:</strong> <?php echo $user->created_at; ?></div>
    </div>

    <div>
        <h3>Quick Actions</h3>
        <ul>
            <li><a href="edit-profile.php">Edit Profile</a></li>
            <li><a href="create-post.php">Create Post</a></li>
            <li><a href="view-posts.php">View Posts</a></li>
            <li><a href="logout.php">Logout</a></li>
        </ul>
    </div>
</body>
</html>