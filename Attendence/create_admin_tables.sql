-- Admin table
CREATE TABLE IF NOT EXISTS admins (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Add admin_id to teachers table
ALTER TABLE teachers
ADD COLUMN admin_id INT,
ADD FOREIGN KEY (admin_id) REFERENCES admins(id) ON DELETE SET NULL;

-- Add admin_id to subjects table
ALTER TABLE subjects
ADD COLUMN admin_id INT,
ADD FOREIGN KEY (admin_id) REFERENCES admins(id) ON DELETE SET NULL;

-- Add admin_id to students table
ALTER TABLE students
ADD COLUMN admin_id INT,
ADD FOREIGN KEY (admin_id) REFERENCES admins(id) ON DELETE SET NULL;

-- Create admin_activity_log table
CREATE TABLE IF NOT EXISTS admin_activity_log (
    id INT AUTO_INCREMENT PRIMARY KEY,
    admin_id INT NOT NULL,
    action VARCHAR(255) NOT NULL,
    details TEXT,
    ip_address VARCHAR(45),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (admin_id) REFERENCES admins(id) ON DELETE CASCADE
);

-- Insert default admin account (password: admin123)
INSERT INTO admins (name, email, password) VALUES 
('Admin', 'admin@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi');

-- Add role column to teachers table
ALTER TABLE teachers
ADD COLUMN role ENUM('teacher', 'admin') DEFAULT 'teacher';

-- Add status column to teachers table
ALTER TABLE teachers
ADD COLUMN status ENUM('active', 'inactive') DEFAULT 'active';

-- Add status column to students table
ALTER TABLE students
ADD COLUMN status ENUM('active', 'inactive') DEFAULT 'active';

-- Add status column to subjects table
ALTER TABLE subjects
ADD COLUMN status ENUM('active', 'inactive') DEFAULT 'active'; 