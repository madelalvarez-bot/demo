<?php 
session_start();

// Redirect to home if already logged in
if(isset($_SESSION['logged']) && $_SESSION['logged'] == true){
    header('Location: home.php');
    exit;
}

require_once "../config/database.php";

try {
    $db = new Database();
    $conns = $db->conn;
} catch (PDOException $th) {
    echo "Failed " . $th->getMessage();
}

$errors = $_SESSION['errors'] ?? [];
$old = $_SESSION['old'] ?? [];
$success = $_SESSION['success'] ?? '';
unset($_SESSION['errors'], $_SESSION['old'], $_SESSION['success']);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
    <form action="validation.php" method="POST">
        <h2>Create an Account</h2>
        
        <?php if($success): ?>
            <div class="success"><?= htmlspecialchars($success) ?></div>
        <?php endif; ?>
        
        <?php if(!empty($errors['db_error'])): ?>
            <div class="error"><?= $errors['db_error'] ?></div>
        <?php endif; ?>

        <label for="username">Username:</label>
        <input type="text" name="username" id="username" value="<?= htmlspecialchars($old['username'] ?? '') ?>" placeholder="Enter your username" required>
        <?php if(!empty($errors['username'])): ?>
            <div class="error"><?= $errors['username'] ?></div>
        <?php endif; ?>

        <label for="email">Email:</label>
        <input type="email" name="email" id="email" value="<?= htmlspecialchars($old['email'] ?? '') ?>" placeholder="Enter your email" required>
        <?php if(!empty($errors['email'])): ?>
            <div class="error"><?= $errors['email'] ?></div>
        <?php endif; ?>

        <label for="age">Age:</label>
        <input type="number" name="age" id="age" value="<?= htmlspecialchars($old['age'] ?? '') ?>" placeholder="Enter your age" required min="1" max="120">
        <?php if(!empty($errors['age'])): ?>
            <div class="error"><?= $errors['age'] ?></div>
        <?php endif; ?>

        <label for="password">Password:</label>
        <input type="password" name="password" id="password" placeholder="Enter your password" required>
        <?php if(!empty($errors['password'])): ?>
            <div class="error"><?= $errors['password'] ?></div>
        <?php endif; ?>

        <label for="confirm_password">Confirm Password:</label>
        <input type="password" name="confirm_password" id="confirm_password" placeholder="Confirm your password" required>
        <?php if(!empty($errors['confirm_password'])): ?>
            <div class="error"><?= $errors['confirm_password'] ?></div>
        <?php endif; ?>

        <label for="website">Website (optional):</label>
        <input type="text" name="website" id="website" value="<?= htmlspecialchars($old['website'] ?? '') ?>" placeholder="https://example.com">

        <label for="gender">Gender:</label>
        <select name="gender" id="gender" required>
            <option value="">Select your gender</option>
            <option value="male" <?= (isset($old['gender']) && $old['gender']=='male') ? 'selected' : '' ?>>Male</option>
            <option value="female" <?= (isset($old['gender']) && $old['gender']=='female') ? 'selected' : '' ?>>Female</option>
        </select>
        <?php if(!empty($errors['gender'])): ?>
            <div class="error"><?= $errors['gender'] ?></div>
        <?php endif; ?>

        <button type="submit">Register</button>
        
        <div class="register-link">
            Already have an account? <a href="login.php">Login here</a>
        </div>
    </form>
</body>
</html>