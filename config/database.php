<?php
class Database {

    private $host = "localhost";
    private $db = "integrative_db";
    private $user = "root";
    private $pass = "thankyoupo"; // iba pass ko ma'am

    public $conn;

    public function __construct() {
        try {
            $this->conn = new PDO(
                "mysql:host=".$this->host.";dbname=".$this->db,
                $this->user,
                $this->pass
            );
            $this->conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        } catch(PDOException $e) {
            die("Connection failed: " . $e->getMessage());
        }
    }

    // Get all users
    public function getAllUsers() {
        $stmt = $this->conn->query("SELECT id, username, email, age, website, gender, role FROM users");
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Get single user by ID
    public function getUserById($id) {
        $stmt = $this->conn->prepare("SELECT * FROM users WHERE id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    // Update user
    public function updateUser($id, $username, $email, $age, $website, $gender) {
        $stmt = $this->conn->prepare(
            "UPDATE users SET username = ?, email = ?, age = ?, website = ?, gender = ? WHERE id = ?"
        );
        return $stmt->execute([$username, $email, $age, $website, $gender, $id]);
    }

    // Delete user
    public function deleteUser($id) {
        $stmt = $this->conn->prepare("DELETE FROM users WHERE id = ?");
        return $stmt->execute([$id]);
    }
}
?>