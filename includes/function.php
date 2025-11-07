<?php 

error_reporting(E_ALL);
ini_set('display_errors', 1);

//require_once 'config/db.php';
require_once dirname(__FILE__) . '/../config/db.php';
require_once dirname(__FILE__) . '/password_compat.php';
date_default_timezone_set('Asia/Kolkata'); 


class UserManager {
    private $conn;
    
    public function __construct() {
        $database = new Database();
        $this->conn = $database->getConnection();
    }
    
    public function login($usercode, $password) {
        
        $query = "SELECT usercode, username, userpass, usertype, display 
                  FROM users WHERE usercode = :usercode AND display = 'Y'";
       
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':usercode', $usercode);
        $stmt->execute();
        
        if ($stmt->rowCount() > 0) {
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
            if (password_verify($password, $user['userpass']) && $user['display'] === 'Y') {
                // password_verify($password, $user['userpass']) && 
                // Update last login
                $this->updateLastLogin($user['usercode']);
                return $user;
            }
        }
        return false;
    }

    public function changepassword ($userId, $newPassword) {
        $query = "SELECT userpass FROM users WHERE usercode = :userId AND display = 'Y'";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':userId', $userId);
        $stmt->execute();
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$user) {
            return array('success' => false, 'message' => 'User not found.');
        }

        // if (!password_verify($oldPassword, $user['userpass'])) {
        //     return array('success' => false, 'message' => 'Old password is incorrect.');
        // }

        $hashedPassword = password_hash($newPassword, PASSWORD_BCRYPT);
       
        // Update in user table
        $updateStmt = $this->conn->prepare("UPDATE users SET userpass = ? WHERE usercode = ?");
        $updateStmt->execute(array($hashedPassword, $userId));

        return array('success' => true, 'message' => 'Password changed successfully.');
    }

    public function changeUserPassword($usertype, $new_password) {
        $query = "SELECT userpass FROM users WHERE usertype = :usertype AND display = 'Y'";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':usertype', $usertype);
        $stmt->execute();
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$user) {
            return array('success' => false, 'message' => 'User not found.');
        }

        // if (!password_verify($old_password, $user['userpass'])) {
        //     return array('success' => false, 'message' => 'Old password is incorrect.');
        // }

        $hashedPassword = password_hash($new_password, PASSWORD_BCRYPT);
       
        // Update in user table
        $updateStmt = $this->conn->prepare("UPDATE users SET userpass = ? WHERE usertype = ?");
        $updateStmt->execute(array($hashedPassword, $usertype));

        return array('success' => true, 'message' => 'Password changed successfully.');
    }
    
    
    public function createUser($username, $password, $usercode, $usertype) {
        // Check if username already exists
        $check_query = "SELECT usercode FROM users WHERE username = :username";
        $check_stmt = $this->conn->prepare($check_query);
        $check_stmt->bindParam(':username', $username);
        $check_stmt->execute();
        
        if ($check_stmt->rowCount() > 0) {
            return array('success' => false, 'message' => 'Username already exists');
        }
        
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
        // $hashed_password = md5($password);

        switch ($usertype) {
        case '2':
            $userside = 'Admin';
            break;
        case '3':
            $userside = 'EntryUser';
            break;
        }
        $display = 'Y';
        $lastlogin = date('Y-m-d H:i:s');
        
        $query = "INSERT INTO users (usercode, username, userpass, usertype, last_login, userside, display) 
                  VALUES (:usercode, :username, :userpass, :usertype, :last_login, :userside, :display)";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':usercode', $usercode);
        $stmt->bindParam(':username', $username);
        $stmt->bindParam(':userpass', $hashed_password);
        $stmt->bindParam(':usertype', $usertype);
        $stmt->bindParam(':last_login', $lastlogin);
        $stmt->bindParam(':userside', $userside);
        $stmt->bindParam(':display', $display);

        if ($stmt->execute()) {
            return array('success' => true, 'message' => 'User created successfully');
        } else {
            // Get error info for debugging
            $error = $stmt->errorInfo();
            return array('success' => false, 'message' => 'Failed to create user. Error: ' . $error[2]);
        }
        // return array('success' => false, 'message' => 'Failed to create user');
    }
    
    public function getAllUsers($exclude_super_admin = false) {
        $query = "SELECT usercode, username, usertype, last_login, userside, display 
                  FROM users";
        if ($exclude_super_admin) {
            $query .= " WHERE usertype != '1'";
        }
        $query .= " ORDER BY last_login DESC";
        
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    public function updateUserStatus($usercode, $status) {
        $query = "UPDATE users SET display = :status WHERE usercode = :usercode";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':status', $status);
        $stmt->bindParam(':usercode', $usercode);
        return $stmt->execute();
    }
    
    private function updateLastLogin($usecode) {
        $query = "UPDATE users SET last_login = NOW() WHERE usercode = :usercode";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':usercode', $usecode);
        $stmt->execute();
    }

    public function getLastUser() {
        $query = "SELECT usercode FROM users ORDER BY usercode DESC LIMIT 1";
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
 
    public function deleteUser($usercode) {
        $query = "DELETE FROM users WHERE usercode = :usercode AND usertype != 'super_admin'";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':usercode', $usercode);
        return $stmt->execute();
    }
}

function sanitize_input($data) {
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data);
    return $data;
}

function base_url() {
    return '/otherpaybill/'; 
}

function redirect($url) {
    header("Location: " . base_url() . $url);
    exit;
}

// function redirect($url) {
//     header("Location: $url");
//     exit();
// }