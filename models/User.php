<?php
/**
 * ODIN9 - Multi-Sport Analytics Platform
 * User Model
 * Version: 1.0.0
 * 
 * This file contains the User model class for database operations.
 */

class User {
    
    /**
     * @var PDO Database connection
     */
    private $db;
    
    /**
     * @var int User ID
     */
    public $id;
    
    /**
     * @var string Username
     */
    public $username;
    
    /**
     * @var string Email
     */
    public $email;
    
    /**
     * @var string Password hash
     */
    public $password_hash;
    
    /**
     * @var string First name
     */
    public $first_name;
    
    /**
     * @var string Last name
     */
    public $last_name;
    
    /**
     * @var string Full name (generated)
     */
    public $full_name;
    
    /**
     * @var string User role (user, admin, super_admin)
     */
    public $role;
    
    /**
     * @var bool Is active
     */
    public $is_active;
    
    /**
     * @var bool Is verified
     */
    public $is_verified;
    
    /**
     * @var string Verification token
     */
    public $verification_token;
    
    /**
     * @var string Password reset token
     */
    public $reset_token;
    
    /**
     * @var string Reset token expiry
     */
    public $reset_token_expiry;
    
    /**
     * @var string Last login timestamp
     */
    public $last_login;
    
    /**
     * @var array Preferences (JSON)
     */
    public $preferences;
    
    /**
     * @var string Created at timestamp
     */
    public $created_at;
    
    /**
     * @var string Updated at timestamp
     */
    public $updated_at;
    
    /**
     * @var array Cache for related data
     */
    private $cache = [];
    
    /**
     * Constructor
     * 
     * @param int|null $id User ID to load
     */
    public function __construct($id = null) {
        $this->db = db();
        
        if ($id !== null) {
            $this->load($id);
        }
    }
    
    /**
     * Load user by ID
     * 
     * @param int $id User ID
     * @return bool Success
     */
    public function load($id) {
        $query = "SELECT * FROM users WHERE id = ?";
        $result = dbFetchOne($query, [$id]);
        
        if ($result) {
            $this->hydrate($result);
            return true;
        }
        
        return false;
    }
    
    /**
     * Load user by username
     * 
     * @param string $username Username
     * @return bool Success
     */
    public function loadByUsername($username) {
        $query = "SELECT * FROM users WHERE username = ?";
        $result = dbFetchOne($query, [$username]);
        
        if ($result) {
            $this->hydrate($result);
            return true;
        }
        
        return false;
    }
    
    /**
     * Load user by email
     * 
     * @param string $email Email
     * @return bool Success
     */
    public function loadByEmail($email) {
        $query = "SELECT * FROM users WHERE email = ?";
        $result = dbFetchOne($query, [$email]);
        
        if ($result) {
            $this->hydrate($result);
            return true;
        }
        
        return false;
    }
    
    /**
     * Load user by verification token
     * 
     * @param string $token Verification token
     * @return bool Success
     */
    public function loadByVerificationToken($token) {
        $query = "SELECT * FROM users WHERE verification_token = ?";
        $result = dbFetchOne($query, [$token]);
        
        if ($result) {
            $this->hydrate($result);
            return true;
        }
        
        return false;
    }
    
    /**
     * Load user by reset token
     * 
     * @param string $token Reset token
     * @return bool Success
     */
    public function loadByResetToken($token) {
        $query = "SELECT * FROM users WHERE reset_token = ? AND reset_token_expiry > NOW()";
        $result = dbFetchOne($query, [$token]);
        
        if ($result) {
            $this->hydrate($result);
            return true;
        }
        
        return false;
    }
    
    /**
     * Hydrate object from array
     * 
     * @param array $data Data array
     * @return void
     */
    public function hydrate($data) {
        $this->id = $data['id'] ?? null;
        $this->username = $data['username'] ?? null;
        $this->email = $data['email'] ?? null;
        $this->password_hash = $data['password_hash'] ?? null;
        $this->first_name = $data['first_name'] ?? null;
        $this->last_name = $data['last_name'] ?? null;
        $this->full_name = $data['full_name'] ?? null;
        $this->role = $data['role'] ?? 'user';
        $this->is_active = isset($data['is_active']) ? (bool)$data['is_active'] : true;
        $this->is_verified = isset($data['is_verified']) ? (bool)$data['is_verified'] : false;
        $this->verification_token = $data['verification_token'] ?? null;
        $this->reset_token = $data['reset_token'] ?? null;
        $this->reset_token_expiry = $data['reset_token_expiry'] ?? null;
        $this->last_login = $data['last_login'] ?? null;
        $this->preferences = $data['preferences'] ?? null;
        $this->created_at = $data['created_at'] ?? null;
        $this->updated_at = $data['updated_at'] ?? null;
        
        // Clear cache
        $this->cache = [];
    }
    
    /**
     * Save user to database
     * 
     * @return bool Success
     */
    public function save() {
        if ($this->id) {
            return $this->update();
        } else {
            return $this->insert();
        }
    }
    
    /**
     * Insert new user
     * 
     * @return bool Success
     */
    private function insert() {
        $query = "INSERT INTO users (username, email, password_hash, first_name, last_name, 
                  role, is_active, is_verified, verification_token, preferences) 
                  VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
        
        $params = [
            $this->username,
            $this->email,
            $this->password_hash,
            $this->first_name,
            $this->last_name,
            $this->role ?? 'user',
            $this->is_active ? 1 : 0,
            $this->is_verified ? 1 : 0,
            $this->verification_token,
            is_array($this->preferences) ? json_encode($this->preferences) : $this->preferences
        ];
        
        $result = dbExecute($query, $params);
        
        if ($result) {
            $this->id = dbLastInsertId();
            return true;
        }
        
        return false;
    }
    
    /**
     * Update existing user
     * 
     * @return bool Success
     */
    private function update() {
        $query = "UPDATE users SET 
                  username = ?, 
                  email = ?, 
                  password_hash = ?, 
                  first_name = ?, 
                  last_name = ?, 
                  role = ?, 
                  is_active = ?, 
                  is_verified = ?, 
                  verification_token = ?, 
                  reset_token = ?, 
                  reset_token_expiry = ?, 
                  last_login = ?, 
                  preferences = ? 
                  WHERE id = ?";
        
        $params = [
            $this->username,
            $this->email,
            $this->password_hash,
            $this->first_name,
            $this->last_name,
            $this->role ?? 'user',
            $this->is_active ? 1 : 0,
            $this->is_verified ? 1 : 0,
            $this->verification_token,
            $this->reset_token,
            $this->reset_token_expiry,
            $this->last_login,
            is_array($this->preferences) ? json_encode($this->preferences) : $this->preferences,
            $this->id
        ];
        
        return dbExecute($query, $params) !== false;
    }
    
    /**
     * Delete user
     * 
     * @return bool Success
     */
    public function delete() {
        if (!$this->id) {
            return false;
        }
        
        // Check if user has bets
        $query = "SELECT COUNT(*) FROM user_bets WHERE user_id = ?";
        $count = dbFetchColumn($query, [$this->id]);
        
        if ($count > 0) {
            return false; // Cannot delete user with bets
        }
        
        // Check if user has favorites
        $query = "SELECT COUNT(*) FROM favorites WHERE user_id = ?";
        $count = dbFetchColumn($query, [$this->id]);
        
        if ($count > 0) {
            return false; // Cannot delete user with favorites
        }
        
        $query = "DELETE FROM users WHERE id = ?";
        return dbExecute($query, [$this->id]) !== false;
    }
    
    /**
     * Authenticate user
     * 
     * @param string $password Plain password
     * @return bool Authentication successful
     */
    public function authenticate($password) {
        if (!$this->id || !$this->is_active) {
            return false;
        }
        
        return password_verify($password, $this->password_hash);
    }
    
    /**
     * Set password
     * 
     * @param string $password Plain password
     * @return bool Success
     */
    public function setPassword($password) {
        $this->password_hash = password_hash($password, PASSWORD_DEFAULT, [
            'cost' => defined('PASSWORD_COST') ? PASSWORD_COST : 12
        ]);
        return true;
    }
    
    /**
     * Verify password
     * 
     * @param string $password Plain password
     * @return bool
     */
    public function verifyPassword($password) {
        return password_verify($password, $this->password_hash);
    }
    
    /**
     * Generate verification token
     * 
     * @return string Token
     */
    public function generateVerificationToken() {
        $this->verification_token = bin2hex(random_bytes(32));
        return $this->verification_token;
    }
    
    /**
     * Generate password reset token
     * 
     * @return string Token
     */
    public function generateResetToken() {
        $this->reset_token = bin2hex(random_bytes(32));
        $this->reset_token_expiry = date('Y-m-d H:i:s', time() + 3600); // 1 hour
        return $this->reset_token;
    }
    
    /**
     * Clear reset token
     * 
     * @return void
     */
    public function clearResetToken() {
        $this->reset_token = null;
        $this->reset_token_expiry = null;
    }
    
    /**
     * Verify user
     * 
     * @return bool Success
     */
    public function verify() {
        $this->is_verified = true;
        $this->verification_token = null;
        return $this->update();
    }
    
    /**
     * Update last login
     * 
     * @return bool Success
     */
    public function updateLastLogin() {
        $this->last_login = date('Y-m-d H:i:s');
        return $this->update();
    }
    
    /**
     * Get user bets
     * 
     * @param array $filters Additional filters
     * @return array User bets
     */
    public function getBets($filters = []) {
        if (!$this->id) {
            return [];
        }
        
        $cacheKey = 'bets_' . $this->id . '_' . md5(serialize($filters));
        
        if (isset($this->cache[$cacheKey])) {
            return $this->cache[$cacheKey];
        }
        
        $query = "SELECT * FROM user_bets WHERE user_id = ?";
        $params = [$this->id];
        
        if (isset($filters['status'])) {
            $query .= " AND status = ?";
            $params[] = $filters['status'];
        }
        
        if (isset($filters['date_from'])) {
            $query .= " AND created_at >= ?";
            $params[] = $filters['date_from'];
        }
        
        if (isset($filters['date_to'])) {
            $query .= " AND created_at <= ?";
            $params[] = $filters['date_to'];
        }
        
        $query .= " ORDER BY created_at DESC";
        
        if (isset($filters['limit'])) {
            $query .= " LIMIT ?";
            $params[] = $filters['limit'];
        }
        
        $result = dbFetchAll($query, $params);
        $this->cache[$cacheKey] = $result;
        
        return $result;
    }
    
    /**
     * Get favorites
     * 
     * @param string|null $type Type filter (team, player, league)
     * @return array Favorites
     */
    public function getFavorites($type = null) {
        if (!$this->id) {
            return [];
        }
        
        $cacheKey = 'favorites_' . $this->id . ($type ? '_' . $type : '');
        
        if (isset($this->cache[$cacheKey])) {
            return $this->cache[$cacheKey];
        }
        
        $query = "SELECT * FROM favorites WHERE user_id = ?";
        $params = [$this->id];
        
        if ($type) {
            $query .= " AND entity_type = ?";
            $params[] = $type;
        }
        
        $query .= " ORDER BY created_at DESC";
        
        $result = dbFetchAll($query, $params);
        $this->cache[$cacheKey] = $result;
        
        return $result;
    }
    
    /**
     * Add favorite
     * 
     * @param string $type Entity type (team, player, league)
     * @param int $entityId Entity ID
     * @return bool Success
     */
    public function addFavorite($type, $entityId) {
        if (!$this->id) {
            return false;
        }
        
        // Check if already exists
        $query = "SELECT COUNT(*) FROM favorites WHERE user_id = ? AND entity_type = ? AND entity_id = ?";
        $count = dbFetchColumn($query, [$this->id, $type, $entityId]);
        
        if ($count > 0) {
            return true; // Already exists
        }
        
        $query = "INSERT INTO favorites (user_id, entity_type, entity_id) VALUES (?, ?, ?)";
        return dbExecute($query, [$this->id, $type, $entityId]) !== false;
    }
    
    /**
     * Remove favorite
     * 
     * @param string $type Entity type (team, player, league)
     * @param int $entityId Entity ID
     * @return bool Success
     */
    public function removeFavorite($type, $entityId) {
        if (!$this->id) {
            return false;
        }
        
        $query = "DELETE FROM favorites WHERE user_id = ? AND entity_type = ? AND entity_id = ?";
        return dbExecute($query, [$this->id, $type, $entityId]) !== false;
    }
    
    /**
     * Check if entity is favorited
     * 
     * @param string $type Entity type (team, player, league)
     * @param int $entityId Entity ID
     * @return bool
     */
    public function isFavorited($type, $entityId) {
        if (!$this->id) {
            return false;
        }
        
        $query = "SELECT COUNT(*) FROM favorites WHERE user_id = ? AND entity_type = ? AND entity_id = ?";
        return dbFetchColumn($query, [$this->id, $type, $entityId]) > 0;
    }
    
    /**
     * Get notifications
     * 
     * @param bool $unreadOnly Only unread notifications
     * @param int $limit Result limit
     * @return array Notifications
     */
    public function getNotifications($unreadOnly = false, $limit = 20) {
        if (!$this->id) {
            return [];
        }
        
        $query = "SELECT * FROM notifications WHERE user_id = ?";
        $params = [$this->id];
        
        if ($unreadOnly) {
            $query .= " AND is_read = 0";
        }
        
        $query .= " ORDER BY created_at DESC LIMIT ?";
        $params[] = $limit;
        
        return dbFetchAll($query, $params);
    }
    
    /**
     * Get unread notification count
     * 
     * @return int Unread count
     */
    public function getUnreadNotificationCount() {
        if (!$this->id) {
            return 0;
        }
        
        $query = "SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0";
        return (int)dbFetchColumn($query, [$this->id]);
    }
    
    /**
     * Mark notification as read
     * 
     * @param int $notificationId Notification ID
     * @return bool Success
     */
    public function markNotificationRead($notificationId) {
        if (!$this->id) {
            return false;
        }
        
        $query = "UPDATE notifications SET is_read = 1 WHERE id = ? AND user_id = ?";
        return dbExecute($query, [$notificationId, $this->id]) !== false;
    }
    
    /**
     * Mark all notifications as read
     * 
     * @return bool Success
     */
    public function markAllNotificationsRead() {
        if (!$this->id) {
            return false;
        }
        
        $query = "UPDATE notifications SET is_read = 1 WHERE user_id = ?";
        return dbExecute($query, [$this->id]) !== false;
    }
    
    /**
     * Get user by ID
     * 
     * @param int $id User ID
     * @return User|null User object or null
     */
    public static function getById($id) {
        $user = new self();
        if ($user->load($id)) {
            return $user;
        }
        return null;
    }
    
    /**
     * Get user by username
     * 
     * @param string $username Username
     * @return User|null User object or null
     */
    public static function getByUsername($username) {
        $user = new self();
        if ($user->loadByUsername($username)) {
            return $user;
        }
        return null;
    }
    
    /**
     * Get user by email
     * 
     * @param string $email Email
     * @return User|null User object or null
     */
    public static function getByEmail($email) {
        $user = new self();
        if ($user->loadByEmail($email)) {
            return $user;
        }
        return null;
    }
    
    /**
     * Get user by verification token
     * 
     * @param string $token Verification token
     * @return User|null User object or null
     */
    public static function getByVerificationToken($token) {
        $user = new self();
        if ($user->loadByVerificationToken($token)) {
            return $user;
        }
        return null;
    }
    
    /**
     * Get user by reset token
     * 
     * @param string $token Reset token
     * @return User|null User object or null
     */
    public static function getByResetToken($token) {
        $user = new self();
        if ($user->loadByResetToken($token)) {
            return $user;
        }
        return null;
    }
    
    /**
     * Check if username exists
     * 
     * @param string $username Username
     * @param int $excludeId User ID to exclude
     * @return bool
     */
    public static function usernameExists($username, $excludeId = null) {
        $query = "SELECT COUNT(*) FROM users WHERE username = ?";
        $params = [$username];
        
        if ($excludeId) {
            $query .= " AND id != ?";
            $params[] = $excludeId;
        }
        
        return dbFetchColumn($query, $params) > 0;
    }
    
    /**
     * Check if email exists
     * 
     * @param string $email Email
     * @param int $excludeId User ID to exclude
     * @return bool
     */
    public static function emailExists($email, $excludeId = null) {
        $query = "SELECT COUNT(*) FROM users WHERE email = ?";
        $params = [$email];
        
        if ($excludeId) {
            $query .= " AND id != ?";
            $params[] = $excludeId;
        }
        
        return dbFetchColumn($query, $params) > 0;
    }
    
    /**
     * Get user preference
     * 
     * @param string $key Preference key
     * @param mixed $default Default value
     * @return mixed Preference value
     */
    public function getPreference($key, $default = null) {
        $preferences = $this->getPreferences();
        return $preferences[$key] ?? $default;
    }
    
    /**
     * Get all preferences
     * 
     * @return array Preferences
     */
    public function getPreferences() {
        if (is_array($this->preferences)) {
            return $this->preferences;
        }
        
        if ($this->preferences) {
            $decoded = json_decode($this->preferences, true);
            if ($decoded) {
                return $decoded;
            }
        }
        
        return [];
    }
    
    /**
     * Set preference
     * 
     * @param string $key Preference key
     * @param mixed $value Preference value
     * @return bool Success
     */
    public function setPreference($key, $value) {
        $preferences = $this->getPreferences();
        $preferences[$key] = $value;
        $this->preferences = $preferences;
        return $this->update();
    }
    
    /**
     * Clear cache
     * 
     * @return void
     */
    public function clearCache() {
        $this->cache = [];
    }
    
    /**
     * To array
     * 
     * @return array User data
     */
    public function toArray() {
        return [
            'id' => $this->id,
            'username' => $this->username,
            'email' => $this->email,
            'first_name' => $this->first_name,
            'last_name' => $this->last_name,
            'full_name' => $this->full_name,
            'role' => $this->role,
            'is_active' => $this->is_active,
            'is_verified' => $this->is_verified,
            'last_login' => $this->last_login,
            'preferences' => $this->getPreferences(),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at
        ];
    }
}

// ============================================================
// USAGE EXAMPLE (COMMENTED OUT)
// ============================================================
/*
// Get user by ID
$user = User::getById(1);
if ($user) {
    echo "User: " . $user->username . "\n";
    echo "Email: " . $user->email . "\n";
    echo "Role: " . $user->role . "\n";
    
    // Get user bets
    $bets = $user->getBets(['status' => 'pending']);
    print_r($bets);
    
    // Add favorite
    $user->addFavorite('team', 1);
}

// Create new user
$newUser = new User();
$newUser->username = 'newuser';
$newUser->email = 'newuser@example.com';
$newUser->setPassword('securepassword');
$newUser->first_name = 'New';
$newUser->last_name = 'User';
$newUser->save();
*/