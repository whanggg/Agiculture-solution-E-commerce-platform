<?php

namespace App\Models;

use App\Core\Model;
use PDO;

class User extends Model {
    protected static string $table = 'users';
    protected array $data = [];

    /**
     * Find a user by their email
     */
    public static function findByEmail(string $email): ?array {
        $sql = "SELECT * FROM users WHERE email = :email LIMIT 1";
        $stmt = self::getConnection()->prepare($sql);
        $stmt->execute(['email' => $email]);
        return $stmt->fetch(\PDO::FETCH_ASSOC) ?: null;
    }

    /**
     * Find a user by their ID
     */
    public static function findById(int $id): ?array {
        $sql = "SELECT * FROM users WHERE id = :id LIMIT 1";
        $stmt = self::getConnection()->prepare($sql);
        $stmt->execute(['id' => $id]);
        return $stmt->fetch(\PDO::FETCH_ASSOC) ?: null;
    }

    /**
     * Create a new user
     * @param array $data
     * @return int
     */
    public function create(array $data): int {
        try {
            // Start transaction
            self::getConnection()->beginTransaction();

            if (isset($data['password'])) {
                $data['password'] = password_hash($data['password'], PASSWORD_DEFAULT);
            }
            
            // Prepare fields and values
            $fields = array_keys($data);
            $placeholders = array_map(function($field) {
                return ":{$field}";
            }, $fields);
            
            $sql = sprintf(
                "INSERT INTO users (%s) VALUES (%s)",
                implode(', ', $fields),
                implode(', ', $placeholders)
            );

            $stmt = self::getConnection()->prepare($sql);
            
            // Bind each value with its appropriate type
            foreach ($data as $field => $value) {
                $type = is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR;
                $stmt->bindValue(":{$field}", $value, $type);
            }
            
            $stmt->execute();
            $userId = (int) self::getConnection()->lastInsertId();

            // Commit transaction
            self::getConnection()->commit();
            
            return $userId;
        } catch (\Exception $e) {
            // Rollback transaction on error
            self::getConnection()->rollBack();
            error_log("Failed to create user: " . $e->getMessage());
            throw new \Exception("Failed to create user account");
        }
    }

    /**
     * Update user data
     * @param int $id
     * @param array $data
     * @return bool
     */
    public function update(int $id, array $data): bool {
        try {
            // Start transaction
            self::getConnection()->beginTransaction();

            if (isset($data['password'])) {
                $data['password'] = password_hash($data['password'], PASSWORD_DEFAULT);
            }
            
            $fields = array_map(function($field) {
                return "{$field} = :{$field}";
            }, array_keys($data));
            
            $sql = sprintf(
                "UPDATE users SET %s WHERE id = :id",
                implode(', ', $fields)
            );

            $stmt = self::getConnection()->prepare($sql);
            
            // Bind each value with its appropriate type
            foreach ($data as $field => $value) {
                $type = is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR;
                $stmt->bindValue(":{$field}", $value, $type);
            }
            $stmt->bindValue(':id', $id, PDO::PARAM_INT);

            $result = $stmt->execute();

            // Commit transaction
            self::getConnection()->commit();
            
            return $result;
        } catch (\Exception $e) {
            // Rollback transaction on error
            self::getConnection()->rollBack();
            error_log("Failed to update user: " . $e->getMessage());
            throw new \Exception("Failed to update user account");
        }
    }

    /**
     * Authenticate a user
     */
    public function authenticate(string $email, string $password): ?array {
        $user = self::findByEmail($email);
        
        if ($user && password_verify($password, $user['password'])) {
            unset($user['password']);
            return $user;
        }
        
        return null;
    }

    /**
     * Verify if the given password matches the user's password
     */
    public function verifyPassword(string $password): bool {
        return isset($this->data['password']) && password_verify($password, $this->data['password']);
    }

    /**
     * Check if user is admin
     */
    public function isAdmin(): bool {
        return isset($this->data['role']) && $this->data['role'] === 'admin';
    }

    /**
     * Check if user is vendor
     */
    public function isVendor(): bool {
        return isset($this->data['role']) && $this->data['role'] === 'vendor';
    }

    /**
     * Check if user is staff
     */
    public function isStaff(): bool {
        return isset($this->data['role']) && $this->data['role'] === 'staff';
    }

    /**
     * Check if user is customer
     */
    public function isCustomer(): bool {
        return isset($this->data['role']) && $this->data['role'] === 'customer';
    }

    /**
     * Check if user is active
     */
    public function isActive(): bool {
        return isset($this->data['is_active']) && (bool) $this->data['is_active'];
    }

    /**
     * Set user data
     */
    public function setData(array $data): void {
        $this->data = $data;
    }

    /**
     * Get user data
     */
    public function getData(): array {
        return $this->data;
    }

    /**
     * Create a new vendor user with their vendor details
     * @param array $userData User data (email, password, full_name, etc.)
     * @param array $vendorData Vendor data (business_name, business_address, phone, etc.)
     * @return int The user ID of the created vendor
     */
    public function createVendor(array $userData, array $vendorData): int {
        try {
            // Start transaction
            self::getConnection()->beginTransaction();

            // Ensure role is set to vendor
            $userData['role'] = 'vendor';

            // Create user first
            $userId = $this->create($userData);

            // Prepare vendor data
            $vendorData['user_id'] = $userId;
            
            // Insert into vendors table
            $fields = array_keys($vendorData);
            $placeholders = array_map(function($field) {
                return ":{$field}";
            }, $fields);
            
            $sql = sprintf(
                "INSERT INTO vendors (%s) VALUES (%s)",
                implode(', ', $fields),
                implode(', ', $placeholders)
            );

            $stmt = self::getConnection()->prepare($sql);
            
            foreach ($vendorData as $field => $value) {
                $type = is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR;
                $stmt->bindValue(":{$field}", $value, $type);
            }
            
            $stmt->execute();

            // Commit transaction
            self::getConnection()->commit();
            
            return $userId;
        } catch (\Exception $e) {
            // Rollback transaction on error
            self::getConnection()->rollBack();
            error_log("Failed to create vendor: " . $e->getMessage());
            throw new \Exception("Failed to create vendor account");
        }
    }

    /**
     * Find a vendor by their user ID with all their details
     */
    public static function findVendorById(int $id): ?array {
        $sql = "SELECT u.*, v.business_name, v.business_address, v.phone, 
                       v.subscription_tier, v.bio, v.status as vendor_status
                FROM users u
                LEFT JOIN vendors v ON u.id = v.user_id
                WHERE u.id = :id AND u.role = 'vendor'
                LIMIT 1";
        
        $stmt = self::getConnection()->prepare($sql);
        $stmt->execute(['id' => $id]);
        return $stmt->fetch(\PDO::FETCH_ASSOC) ?: null;
    }

    /**
     * Update vendor details
     * @param int $userId
     * @param array $userData User table data to update
     * @param array $vendorData Vendor table data to update
     * @return bool
     */
    public function updateVendor(int $userId, array $userData = [], array $vendorData = []): bool {
        try {
            // Start transaction
            self::getConnection()->beginTransaction();

            // Update user data if provided
            if (!empty($userData)) {
                $this->update($userId, $userData);
            }

            // Update vendor data if provided
            if (!empty($vendorData)) {
                $fields = array_map(function($field) {
                    return "{$field} = :{$field}";
                }, array_keys($vendorData));
                
                $sql = sprintf(
                    "UPDATE vendors SET %s WHERE user_id = :user_id",
                    implode(', ', $fields)
                );

                $stmt = self::getConnection()->prepare($sql);
                
                foreach ($vendorData as $field => $value) {
                    $type = is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR;
                    $stmt->bindValue(":{$field}", $value, $type);
                }
                $stmt->bindValue(':user_id', $userId, PDO::PARAM_INT);

                $stmt->execute();
            }

            // Commit transaction
            self::getConnection()->commit();
            
            return true;
        } catch (\Exception $e) {
            // Rollback transaction on error
            self::getConnection()->rollBack();
            error_log("Failed to update vendor: " . $e->getMessage());
            throw new \Exception("Failed to update vendor account");
        }
    }

    /**
     * Get all vendors with their details
     * @param string|null $status Filter by vendor status
     * @return array
     */
    public static function getAllVendors(?string $status = null): array {
        $sql = "SELECT u.*, v.business_name, v.business_address, v.phone, 
                       v.subscription_tier, v.bio, v.status as vendor_status
                FROM users u
                JOIN vendors v ON u.id = v.user_id
                WHERE u.role = 'vendor'";
        
        if ($status) {
            $sql .= " AND v.status = :status";
        }
        
        $stmt = self::getConnection()->prepare($sql);
        
        if ($status) {
            $stmt->bindValue(':status', $status, PDO::PARAM_STR);
        }
        
        $stmt->execute();
        return $stmt->fetchAll(\PDO::FETCH_ASSOC);
    }
} 