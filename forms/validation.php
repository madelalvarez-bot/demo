<?php
session_start();
require_once "../config/database.php";

$db = new Database();

// Update
if($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] == 'update'){
    
    $user_id = $_POST['user_id'];
    $username = trim($_POST['username']);
    $email = trim($_POST['email']);
    $age = trim($_POST['age']);
    $website = trim($_POST['website']);
    $gender = trim($_POST['gender']);

    // Check permission
    $currentUser = $db->getUserById($_SESSION['user_id']);
    $isAdmin = ($currentUser && $currentUser['role'] == 'admin');
    $targetUser = $db->getUserById($user_id);
    $isOwnProfile = ($targetUser['id'] == $_SESSION['user_id']);

    if(!$isAdmin && !$isOwnProfile){
        $_SESSION['error'] = "Permission denied";
        header("Location: home.php");
        exit;
    }

    // Simple validation
    $errors = [];
    
    if(empty($username)) $errors[] = 'Username is required.';
    if(empty($email)) $errors[] = 'Email is required.';
    if(empty($age)) $errors[] = 'Age is required.';
    
    if(!filter_var($email, FILTER_VALIDATE_EMAIL)){
        $errors[] = "Invalid email address.";
    }   

    if(!filter_var($age, FILTER_VALIDATE_INT)){
        $errors[] = "Age must be a number.";
    }

    if(!empty($website) && !filter_var($website, FILTER_VALIDATE_URL)){
        $errors[] = "Invalid website URL.";
    }

    if(!in_array($gender, ['male','female'])){
        $errors[] = "Invalid gender selection.";
    }

    // Check if email exists for other users
    $stmt = $db->conn->prepare("SELECT COUNT(*) FROM users WHERE email = ? AND id != ?");
    $stmt->execute([$email, $user_id]);
    if($stmt->fetchColumn() > 0){
        $errors[] = 'Email already exists for another user.';
    }

        // Handle password change (only for own profile)
    $passwordToUpdate = null;
    if($isOwnProfile) {
        $new_password = $_POST['new_password'] ?? '';
        $confirm_new_password = $_POST['confirm_new_password'] ?? '';
        
        // If new password is provided, validate and update
        if(!empty($new_password)) {
            
            // Check if confirm password is provided
            if(empty($confirm_new_password)) {
                $errors[] = "Please confirm your new password.";
            }
            
            // Check password length (at least 4 characters)
            if(strlen($new_password) < 4) {
                $errors[] = "New password must be at least 4 characters.";
            }
            
            // Check if new password matches confirm
            if($new_password !== $confirm_new_password) {
                $errors[] = "New passwords do not match.";
            }
            
            // If no errors, hash the new password
            if(empty($errors)) {
                $passwordToUpdate = password_hash($new_password, PASSWORD_DEFAULT);
            }
        }
    }

    if(!empty($errors)){
        $_SESSION['errors'] = $errors;
        header("Location: edit_user.php?id=" . $user_id);
        exit;
    }

    // Update user (with or without password)
    try {
        if($passwordToUpdate) {
            // Update with new password
            $stmt = $db->conn->prepare("UPDATE users SET username=?, email=?, age=?, website=?, gender=?, password=? WHERE id=?");
            $stmt->execute([$username, $email, $age, $website, $gender, $passwordToUpdate, $user_id]);
        } else {
            // Update without password
            $db->updateUser($user_id, $username, $email, $age, $website, $gender);
        }
        
        $_SESSION['success'] = "Profile updated successfully!";
        header("Location: home.php");
        exit;
    } catch (PDOException $e) {
        $_SESSION['error'] = "Update failed: " . $e->getMessage();
        header("Location: edit_user.php?id=" . $user_id);
        exit;
    }
}

// ============ HANDLE DELETE ============
if(isset($_GET['delete'])){
    $user_id = $_GET['delete'];

    $currentUser = $db->getUserById($_SESSION['user_id']);
    $isAdmin = ($currentUser && $currentUser['role'] == 'admin');

    if(!$isAdmin){
        $_SESSION['error'] = "Only admins can delete users";
        header("Location: home.php");
        exit;
    }

    if($user_id == $_SESSION['user_id']){
        $_SESSION['error'] = "You cannot delete your own account";
        header("Location: home.php");
        exit;
    }

    try {
        $db->deleteUser($user_id);
        $_SESSION['success'] = "User deleted successfully!";
    } catch (PDOException $e) {
        $_SESSION['error'] = "Delete failed: " . $e->getMessage();
    }
    
    header("Location: home.php");
    exit;
}

// ============ REGISTRATION ============
if($_SERVER['REQUEST_METHOD'] === 'POST'){
    $username = trim($_POST['username'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $age = trim($_POST['age'] ?? '');
    $password = trim($_POST['password'] ?? '');
    $confirm_password = trim($_POST['confirm_password'] ?? '');
    $website = trim($_POST['website'] ?? '');
    $gender = trim($_POST['gender'] ?? '');

    $errors = [];

    if(empty($username)) $errors['username'] = 'Username is required.';
    if(empty($email)) $errors['email'] = 'Email is required.';
    if(empty($age)) $errors['age'] = 'Age is required.';
    if(empty($password)) $errors['password'] = 'Password is required.';
    if(empty($confirm_password)) $errors['confirm_password'] = 'Confirm Password is required.';
    if(empty($gender)) $errors['gender'] = 'Gender is required.';

    if($password !== $confirm_password){
        $errors['confirm_password'] = 'Passwords do not match.';
    }

    $sanitized_email = filter_var($email, FILTER_SANITIZE_EMAIL);
    $cleanEmail = filter_var($sanitized_email, FILTER_VALIDATE_EMAIL);
    if($cleanEmail === false){
        $errors['email'] = "Invalid email address.";
    }   

    $cleanAge = filter_var($age, FILTER_VALIDATE_INT);
    if($cleanAge === false){
        $errors['age'] = "Age must be a number.";
    }

    if(!empty($website)){
        $cleanWebsite = filter_var($website, FILTER_VALIDATE_URL);
        if(!$cleanWebsite){
            $errors['website'] = "Invalid website URL.";
        }
    } else {
        $cleanWebsite = null;
    }

    $allowedGenders = ['male','female'];
    if(!in_array($gender, $allowedGenders)){
        $errors['gender'] = "Invalid gender selection.";
    }

    if(!empty($errors)){
        $_SESSION['errors'] = $errors;
        $_SESSION['old'] = $_POST;
        header("Location: registration.php");
        exit;
    }

    $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

    try {
        $stmt = $db->conn->prepare("SELECT COUNT(*) FROM users WHERE email = :email");
        $stmt->execute(['email' => $cleanEmail]);
        $emailExists = $stmt->fetchColumn();
        
        if($emailExists > 0){
            $_SESSION['errors'] = ['db_error' => 'Email Already Exists.'];
            header("Location: registration.php");
            exit;
        } else {
            $stmt = $db->conn->prepare(
                "INSERT INTO users (username, email, age, password, website, gender, role)
                VALUES (:username, :email, :age, :password, :website, :gender, 'user')"
            );

            $stmt->execute([
                'username' => $username,
                'email'    => $cleanEmail,
                'age'      => $cleanAge,
                'password' => $hashedPassword,
                'website'  => $cleanWebsite,
                'gender'   => $gender
            ]);

            $_SESSION['success'] = "Registration Successful! Please login.";
            header("Location: login.php");
            exit;
        }
        

    } catch (PDOException $e) {
        $_SESSION['errors'] = ['db_error' => $e->getMessage()];
        header("Location: registration.php");
        exit;
    }

} else {
    header("Location: registration.php");
    exit;
}
?>