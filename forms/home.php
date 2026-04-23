<?php
session_start();
require_once "../config/database.php";

if(!isset($_SESSION['logged']) || $_SESSION['logged'] != true){
    header('Location: login.php');
    exit;
}

$db = new Database();
$users = $db->getAllUsers();
$currentUser = $db->getUserById($_SESSION['user_id']);
$isAdmin = ($currentUser && $currentUser['role'] == 'admin');
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Home</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
    <div class="container">
        <div class="welcome">
            <h1>Welcome <?php echo $_SESSION['username']; ?></h1>
            <a href="logout.php" class="logout-btn">Logout</a>
        </div>

        <?php if(isset($_SESSION['success'])): ?>
            <div class="success"><?php echo $_SESSION['success']; unset($_SESSION['success']); ?></div>
        <?php endif; ?>

        <?php if(isset($_SESSION['error'])): ?>
            <div class="error"><?php echo $_SESSION['error']; unset($_SESSION['error']); ?></div>
        <?php endif; ?>

        <!-- just testing for github, dont mind this part po -->
         <!-- just another test, one more time -->

        <table class="user-table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Username</th>
                    <th>Email</th>
                    <th>Age</th>
                    <th>Gender</th>
                    <?php if($isAdmin): ?>
                        <th>Role</th>
                    <?php endif; ?>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach($users as $user): ?>
                <tr>
                    <td><?php echo $user['id']; ?></td>
                    <td><?php echo htmlspecialchars($user['username']); ?></td>
                    
                    <!-- no, hear me out 
                    Republic Act 10173 - Data Privacy Act of 2012 -->

                    <td>
                        <?php 
                        if($isAdmin || $user['id'] == $_SESSION['user_id']) {
                            echo htmlspecialchars($user['email']); 
                        } else {
                            echo str_repeat('*', strlen($user['email']));
                        }
                        ?>
                    </td>
                    
                    <td>
                        <?php 
                        if($isAdmin || $user['id'] == $_SESSION['user_id']) {
                            echo $user['age']; 
                        } else {
                            echo str_repeat('*', strlen((string)$user['age']));
                        }
                        ?>
                    </td>
                    
                    <td>
                        <?php 
                        if($isAdmin || $user['id'] == $_SESSION['user_id']) {
                            echo ucfirst($user['gender']); 
                        } else {
                            echo "*";
                        }
                        ?>
                    </td>
                    
                    <?php if($isAdmin): ?>
                        <td>
                            <span class="role-badge <?php echo $user['role'] == 'admin' ? 'role-admin' : 'role-user'; ?>">
                                <?php echo ucfirst($user['role']); ?>
                            </span>
                        </td>
                    <?php endif; ?>
                    
                    <td>
                        <?php if($isAdmin || $user['id'] == $_SESSION['user_id']): ?>
                            <form action="edit_user.php" method="POST" style="display: inline;">
                                <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                                <button type="submit" class="action-btn edit-btn">Edit</button>
                            </form>
                        <?php endif; ?>
                        
                        <?php if($isAdmin && $user['id'] != $_SESSION['user_id']): ?>
                            <button type="button" 
                                    class="action-btn delete-btn" 
                                    onclick="openDeleteModal(<?php echo $user['id']; ?>, '<?php echo htmlspecialchars($user['username']); ?>')">
                                Delete
                            </button>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <div id="deleteModal" class="modal">
        <div class="modal-content">
            <div class="warning-icon">⚠️</div>
            <h3>Delete User</h3>
            <p>Are you sure you want to delete <strong id="deleteUsername"></strong>?</p>
            <p style="font-size: 13px; color: #999;">This action cannot be undone.</p>
            <div class="modal-buttons">
                <button class="modal-btn cancel" onclick="closeDeleteModal()">Cancel</button>
                <button class="modal-btn delete" id="confirmDeleteBtn">Delete</button>
            </div>
        </div>
    </div>

    <script>
    let deleteUserId = null;

    function openDeleteModal(userId, username) {
        deleteUserId = userId;
        document.getElementById('deleteUsername').textContent = username;
        document.getElementById('deleteModal').classList.add('show');
    }

    function closeDeleteModal() {
        document.getElementById('deleteModal').classList.remove('show');
        deleteUserId = null;
    }

    window.onclick = function(event) {
        const modal = document.getElementById('deleteModal');
        if (event.target == modal) {
            closeDeleteModal();
        }
    }

    document.getElementById('confirmDeleteBtn').onclick = function() {
        if (deleteUserId) {
            window.location.href = 'validation.php?delete=' + deleteUserId;
        }
    };
    </script>
</body>
</html>