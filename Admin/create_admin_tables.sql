-- Create database if not exists
CREATE DATABASE IF NOT EXISTS nepalcart;
USE nepalcart;

-- Create seller_applications table (enhanced version)
CREATE TABLE IF NOT EXISTS seller_applications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    
    -- Business Information
    business_name VARCHAR(255) NOT NULL,
    business_type VARCHAR(100) NOT NULL,
    business_description TEXT,
    business_email VARCHAR(255) NOT NULL UNIQUE,
    business_phone VARCHAR(20) NOT NULL,
    website_url VARCHAR(255),
    established_year YEAR,
    
    -- Owner Information
    owner_name VARCHAR(255) NOT NULL,
    owner_phone VARCHAR(20),
    owner_email VARCHAR(255),
    owner_address TEXT,
    
    -- Business Registration
    registration_number VARCHAR(50) NOT NULL,
    pan_number VARCHAR(20) NOT NULL,
    vat_number VARCHAR(20),
    registration_date DATE,
    
    -- Location Information
    province VARCHAR(100) NOT NULL,
    district VARCHAR(100) NOT NULL,
    municipality VARCHAR(100) NOT NULL,
    ward_number INT NOT NULL,
    street_address TEXT NOT NULL,
    latitude DECIMAL(10, 8),
    longitude DECIMAL(11, 8),
    
    -- Document Paths
    business_certificate_path VARCHAR(500),
    citizenship_certificate_path VARCHAR(500),
    pan_certificate_path VARCHAR(500),
    vat_certificate_path VARCHAR(500),
    business_logo_path VARCHAR(500),
    
    -- Verification Status
    email_verified BOOLEAN DEFAULT FALSE,
    phone_verified BOOLEAN DEFAULT FALSE,
    documents_verified BOOLEAN DEFAULT FALSE,
    verification_notes TEXT,
    
    -- Application Status
    status ENUM('pending', 'approved', 'rejected', 'suspended', 'under_review') DEFAULT 'pending',
    status_reason TEXT,
    reviewed_by VARCHAR(255),
    reviewed_at TIMESTAMP NULL,
    
    -- Timestamps
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    -- Indexes
    INDEX idx_status (status),
    INDEX idx_email (business_email),
    INDEX idx_created (created_at),
    INDEX idx_location (province, district, municipality)
);

-- Create seller_status_logs table for tracking status changes
CREATE TABLE IF NOT EXISTS seller_status_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    seller_id INT NOT NULL,
    old_status VARCHAR(50),
    new_status VARCHAR(50) NOT NULL,
    reason TEXT,
    changed_by VARCHAR(255) NOT NULL,
    changed_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    FOREIGN KEY (seller_id) REFERENCES seller_applications(id) ON DELETE CASCADE,
    INDEX idx_seller_id (seller_id),
    INDEX idx_changed_at (changed_at)
);

-- Create admin_users table
CREATE TABLE IF NOT EXISTS admin_users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    email VARCHAR(255) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    full_name VARCHAR(255) NOT NULL,
    role ENUM('super_admin', 'admin', 'moderator') DEFAULT 'admin',
    is_active BOOLEAN DEFAULT TRUE,
    last_login TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    INDEX idx_email (email),
    INDEX idx_role (role)
);

-- Insert default admin user
INSERT IGNORE INTO admin_users (email, password_hash, full_name, role) 
VALUES ('admindon@gmail.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Admin Don', 'super_admin');

-- Create admin_activity_logs table
CREATE TABLE IF NOT EXISTS admin_activity_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    admin_email VARCHAR(255) NOT NULL,
    action VARCHAR(100) NOT NULL,
    target_type VARCHAR(50),
    target_id INT,
    details JSON,
    ip_address VARCHAR(45),
    user_agent TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    INDEX idx_admin_email (admin_email),
    INDEX idx_action (action),
    INDEX idx_created_at (created_at)
);

-- Insert sample seller applications for testing
INSERT IGNORE INTO seller_applications (
    business_name, business_type, business_description, business_email, business_phone,
    owner_name, owner_phone, owner_email, registration_number, pan_number,
    province, district, municipality, ward_number, street_address,
    latitude, longitude, status, created_at
) VALUES 
(
    'Tech Store Nepal', 'Electronics & Gadgets', 
    'Leading electronics retailer in Nepal offering latest gadgets, smartphones, laptops and accessories.',
    'contact@techstorenepal.com', '9851234567',
    'Ram Sharma', '9841234567', 'ram.sharma@techstorenepal.com',
    'REG-2024-001', '123456789',
    'bagmati', 'kathmandu', 'Kathmandu Metropolitan City', 5,
    'New Road, Kathmandu',
    27.7172, 85.3240, 'pending', '2024-01-15 10:30:00'
),
(
    'Fashion Hub', 'Clothing & Accessories',
    'Trendy fashion store offering latest clothing, shoes and accessories for men and women.',
    'info@fashionhub.com.np', '9812345678',
    'Sita Poudel', '9823456789', 'sita.poudel@fashionhub.com.np',
    'REG-2024-002', '987654321',
    'gandaki', 'kaski', 'Pokhara Metropolitan City', 8,
    'Lakeside, Pokhara',
    28.2096, 83.9856, 'approved', '2024-01-12 14:20:00'
),
(
    'Local Crafts', 'Handicrafts & Art',
    'Authentic Nepali handicrafts, traditional art pieces and handmade products.',
    'hello@localcrafts.np', '9834567890',
    'Hari Thapa', '9845678901', 'hari.thapa@localcrafts.np',
    'REG-2024-003', '456789123',
    'province-1', 'morang', 'Biratnagar Metropolitan City', 3,
    'Traffic Chowk, Biratnagar',
    26.4833, 87.2833, 'rejected', '2024-01-10 09:15:00'
),
(
    'Organic Farm Store', 'Agriculture & Food',
    'Fresh organic vegetables, fruits and dairy products directly from local farms.',
    'orders@organicfarm.com.np', '9856789012',
    'Maya Gurung', '9867890123', 'maya.gurung@organicfarm.com.np',
    'REG-2024-004', '789123456',
    'bagmati', 'lalitpur', 'Lalitpur Metropolitan City', 12,
    'Jawalakhel, Lalitpur',
    27.6667, 85.3167, 'under_review', '2024-01-18 16:45:00'
),
(
    'Mountain Gear Nepal', 'Sports & Outdoor',
    'Professional mountaineering and trekking equipment for adventure enthusiasts.',
    'gear@mountainnepal.com', '9878901234',
    'Pemba Sherpa', '9889012345', 'pemba.sherpa@mountainnepal.com',
    'REG-2024-005', '321654987',
    'bagmati', 'sindhupalchok', 'Chautara Sangachokgadhi Municipality', 7,
    'Chautara Bazaar',
    27.8000, 85.8333, 'pending', '2024-01-20 11:30:00'
);

-- Update some applications with additional details
UPDATE seller_applications 
SET 
    website_url = 'https://techstorenepal.com',
    established_year = 2020,
    vat_number = 'VAT-123456789',
    email_verified = TRUE,
    phone_verified = TRUE,
    status_reason = 'Application under review for document verification'
WHERE business_email = 'contact@techstorenepal.com';

UPDATE seller_applications 
SET 
    website_url = 'https://fashionhub.com.np',
    established_year = 2018,
    vat_number = 'VAT-987654321',
    email_verified = TRUE,
    phone_verified = TRUE,
    documents_verified = TRUE,
    status_reason = 'All requirements met. Welcome to NepalCart!',
    reviewed_by = 'admindon@gmail.com',
    reviewed_at = '2024-01-13 10:00:00'
WHERE business_email = 'info@fashionhub.com.np';

UPDATE seller_applications 
SET 
    email_verified = TRUE,
    phone_verified = FALSE,
    status_reason = 'Incomplete documentation. Please provide valid business registration certificate.',
    reviewed_by = 'admindon@gmail.com',
    reviewed_at = '2024-01-11 15:30:00'
WHERE business_email = 'hello@localcrafts.np';

-- Insert some status change logs
INSERT INTO seller_status_logs (seller_id, old_status, new_status, reason, changed_by) VALUES
(2, 'pending', 'approved', 'All requirements met. Welcome to NepalCart!', 'admindon@gmail.com'),
(3, 'pending', 'rejected', 'Incomplete documentation. Please provide valid business registration certificate.', 'admindon@gmail.com'),
(4, 'pending', 'under_review', 'Additional verification required for organic certification claims.', 'admindon@gmail.com');
