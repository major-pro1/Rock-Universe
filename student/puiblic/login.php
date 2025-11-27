<?php
session_start();
include_once 'config/database.php';
include_once 'models/User.php';

$database = new Database();
$db = $database->getConnection();
$user = new User($db);

$error = '';

if($_POST){
    $user->email = $_POST['email'];
    $email_exists = $user->emailExists();
    
    if($email_exists && password_verify($_POST['password'], $user->password)){
        $_SESSION['user_id'] = $user->id;
        $_SESSION['user_type'] = $user->user_type;
        $_SESSION['user_name'] = $user->name;
        $_SESSION['user_program'] = $user->program;
        $_SESSION['user_year'] = $user->year;
        
        header("Location: dashboard.php");
        exit;
    } else {
        $error = "Invalid email or password.";
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Login</title>
    <style>
        .error { color: red; }
        .form-group { margin: 10px 0; }
        label { display: block; margin-bottom: 5px; }
        input { padding: 8px; width: 300px; }
    </style>
</head>
<body>
    <h2>Login</h2>
    
    <?php if($error): ?>
        <div class="error"><?php echo $error; ?></div>
    <?php endif; ?>

    <form method="POST">
        <div class="form-group">
            <label>Email:</label>
            <input type="email" name="email" required>
        </div>

        <div class="form-group">
            <label>Password:</label>
            <input type="password" name="password" required>
        </div>

        <button type="submit">Login</button>
    </form>

    <p>Don't have an account? <a href="register.php">Register here</a></p>
</body>
</html>