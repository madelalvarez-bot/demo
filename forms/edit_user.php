<?php
session_start();
require_once "../config/database.php";

if(!isset($_SESSION['logged']) || $_SESSION['logged'] != true){
    header('Location: login.php');
    exit;
}

$db = new Database();

// Get user ID from POST instead of GET
if($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['user_id'])) {
    $id = $_POST['user_id'];
} else {
    // If someone tries to access directly, redirect to home
    header('Location: home.php');
    exit;
}

$user = $db->getUserById($id);
$currentUser = $db->getUserById($_SESSION['user_id']);
$isAdmin = ($currentUser && $currentUser['role'] == 'admin');
$isOwnProfile = ($user['id'] == $_SESSION['user_id']);

if(!$user || (!$isAdmin && !$isOwnProfile)){
    $_SESSION['error'] = "Permission denied";
    header('Location: home.php');
    exit;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit User</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
    <div class="edit-container">
        <form action="validation.php" method="POST">
            <h2>Edit Profile: <?php echo htmlspecialchars($user['username']); ?></h2>
            
            <?php if(isset($_SESSION['errors'])): ?>
                <div class="error">
                    <?php 
                    foreach($_SESSION['errors'] as $error){
                        echo htmlspecialchars($error) . "<br>";
                    }
                    unset($_SESSION['errors']);
                    ?>
                </div>
            <?php endif; ?>

            <input type="hidden" name="action" value="update">
            <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">

            <label for="username">Username:</label>
            <input type="text" name="username" id="username" value="<?php echo htmlspecialchars($user['username']); ?>" required>

            <label for="email">Email:</label>
            <input type="email" name="email" id="email" value="<?php echo htmlspecialchars($user['email']); ?>" required>

            <label for="age">Age:</label>
            <input type="number" name="age" id="age" value="<?php echo $user['age']; ?>" required min="1" max="120">

            <label for="website">Website (optional):</label>
            <input type="text" name="website" id="website" value="<?php echo htmlspecialchars($user['website'] ?? ''); ?>" placeholder="https://example.com">

            <label for="gender">Gender:</label>
            <select name="gender" id="gender" required>
                <option value="male" <?php echo $user['gender'] == 'male' ? 'selected' : ''; ?>>Male</option>
                <option value="female" <?php echo $user['gender'] == 'female' ? 'selected' : ''; ?>>Female</option>
            </select>

            <!-- Password change section - only visible when editing own profile -->
            <?php if($isOwnProfile): ?>
                <hr style="margin: 20px 0; border: 1px solid #eee;">
                <h3 style="margin-bottom: 15px;">Change Password (Optional)</h3>
                
                <label for="new_password">New Password:</label>
                <input type="password" name="new_password" id="new_password" placeholder="Enter new password (min. 4 characters)">

                <label for="confirm_new_password">Confirm New Password:</label>
                <input type="password" name="confirm_new_password" id="confirm_new_password" placeholder="Confirm new password">
                
                <p style="font-size: 12px; color: #666; margin-top: -10px; margin-bottom: 20px;">
                    Leave both fields blank to keep current password
                </p>
            <?php endif; ?>

            <div class="btn-group">
                <button type="submit" class="btn-update">Update Profile</button>
                <a href="home.php" class="btn-cancel">Cancel</a>
            </div>
        </form>
    </div>
</body>
</html>