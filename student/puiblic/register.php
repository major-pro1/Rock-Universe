<?php
session_start();
include_once 'config/database.php';
include_once 'models/User.php';

$database = new Database();
$db = $database->getConnection();
$user = new User($db);

$error = '';
$success = '';

if($_POST){
    // Set user properties from form
    $user->user_type = $_POST['user_type'];
    $user->name = $_POST['name'];
    $user->program = $_POST['program'];
    $user->year = $_POST['year'];
    $user->date_of_birth = $_POST['date_of_birth'];
    $user->email = $_POST['email'];
    $user->password = $_POST['password'];

    // Check if email exists
    if($user->emailExists()){
        $error = "Email already registered!";
    } else {
        // Create the user
        if($user->create()){
            $success = "User registered successfully!";
            // Clear form
            $_POST = array();
        } else {
            $error = "Unable to register user.";
        }
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>User Registration</title>
    <style>
        .error { color: red; }
        .success { color: green; }
        .form-group { margin: 10px 0; }
        label { display: block; margin-bottom: 5px; }
        input, select { padding: 8px; width: 300px; }
    </style>
</head>
<body>
    <h2>User Registration</h2>
    
    <?php if($error): ?>
        <div class="error"><?php echo $error; ?></div>
    <?php endif; ?>
    
    <?php if($success): ?>
        <div class="success"><?php echo $success; ?></div>
    <?php endif; ?>

    <form method="POST">
        <div class="form-group">
            <label>User Type:</label>
            <select name="user_type" required>
                <option value="">Select Type</option>
                <option value="student" <?php echo isset($_POST['user_type']) && $_POST['user_type'] == 'student' ? 'selected' : ''; ?>>Student</option>
                <option value="lecturer" <?php echo isset($_POST['user_type']) && $_POST['user_type'] == 'lecturer' ? 'selected' : ''; ?>>Lecturer</option>
            </select>
        </div>

        <div class="form-group">
            <label>Full Name:</label>
            <input type="text" name="name" value="<?php echo isset($_POST['name']) ? $_POST['name'] : ''; ?>" required>
        </div>

        <div class="form-group">
            <label>Program/Course:</label>
            <input type="text" name="program" value="<?php echo isset($_POST['program']) ? $_POST['program'] : ''; ?>">
        </div>

        <div class="form-group">
            <label>Year:</label>
            <input type="number" name="year" min="1" max="5" value="<?php echo isset($_POST['year']) ? $_POST['year'] : ''; ?>">
        </div>

        <div class="form-group">
            <label>Date of Birth:</label>
            <input type="date" name="date_of_birth" value="<?php echo isset($_POST['date_of_birth']) ? $_POST['date_of_birth'] : ''; ?>">
        </div>

        <div class="form-group">
            <label>Email:</label>
            <input type="email" name="email" value="<?php echo isset($_POST['email']) ? $_POST['email'] : ''; ?>" required>
        </div>

        <div class="form-group">
            <label>Password:</label>
            <input type="password" name="password" required>
        </div>

        <button type="submit">Register</button>
    </form>

    <p>Already have an account? <a href="login.php">Login here</a></p>
</body>
</html>