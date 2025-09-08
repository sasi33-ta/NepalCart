-- Create messages table for NepalCart messaging system
CREATE TABLE IF NOT EXISTS messages (
    id INT AUTO_INCREMENT PRIMARY KEY,
    sender_id INT NOT NULL,
    sender_type ENUM('admin', 'user', 'seller') NOT NULL,
    recipient_id INT NOT NULL,
    recipient_type ENUM('user', 'seller') NOT NULL,
    subject VARCHAR(255) NOT NULL,
    message TEXT NOT NULL,
    message_type ENUM('general', 'approval', 'rejection', 'suspension', 'notification') NOT NULL DEFAULT 'general',
    related_entity_id INT NULL,
    related_entity_type VARCHAR(50) NULL,
    is_read TINYINT(1) NOT NULL DEFAULT 0,
    is_archived TINYINT(1) NOT NULL DEFAULT 0,
    priority ENUM('low', 'normal', 'high', 'urgent') NOT NULL DEFAULT 'normal',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    -- Indexes
    INDEX idx_recipient (recipient_id, recipient_type),
    INDEX idx_sender (sender_id, sender_type),
    INDEX idx_message_type (message_type),
    INDEX idx_is_read (is_read),
    INDEX idx_created_at (created_at),
    INDEX idx_priority (priority)
);

-- Create message templates table
CREATE TABLE IF NOT EXISTS message_templates (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    subject VARCHAR(255) NOT NULL,
    message TEXT NOT NULL,
    message_type ENUM('general', 'approval', 'rejection', 'suspension', 'notification') NOT NULL DEFAULT 'general',
    variables JSON NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    -- Indexes
    INDEX idx_message_type (message_type),
    INDEX idx_is_active (is_active)
);

-- Create message attachments table (for future use)
CREATE TABLE IF NOT EXISTS message_attachments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    message_id INT NOT NULL,
    file_name VARCHAR(255) NOT NULL,
    file_path VARCHAR(500) NOT NULL,
    file_size INT NOT NULL,
    mime_type VARCHAR(100) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    -- Foreign Key
    FOREIGN KEY (message_id) REFERENCES messages(id) ON DELETE CASCADE,
    
    -- Indexes
    INDEX idx_message_id (message_id)
);

-- Insert default message templates
INSERT INTO message_templates (name, subject, message, message_type, variables) VALUES
('Seller Approval', 'Congratulations! Your Seller Application Has Been Approved', 
'Dear {{business_name}},

We are pleased to inform you that your seller application has been approved!

**Application Details:**
- Business Name: {{business_name}}
- Approval Date: {{approval_date}}

**Next Steps:**
{{next_steps}}

You can now access your seller dashboard and start listing your products on NepalCart.

If you have any questions, please don''t hesitate to contact our support team.

Best regards,
NepalCart Team', 'approval', '["business_name", "approval_date", "next_steps"]'),

('Seller Rejection', 'Update on Your Seller Application', 
'Dear {{business_name}},

We regret to inform you that your seller application has not been approved at this time.

**Rejection Reason:**
{{rejection_reason}}

**Improvement Suggestions:**
{{improvement_suggestions}}

**Reapplication:**
You may reapply after {{reapply_days}} days. Please ensure all required documents are properly uploaded and business information is accurate.

If you have any questions or need clarification, please contact our support team.

Best regards,
NepalCart Team', 'rejection', '["business_name", "rejection_reason", "improvement_suggestions", "reapply_days"]'),

('Account Suspension', 'Important: Your Seller Account Has Been Suspended', 
'Dear {{business_name}},

This is to notify you that your seller account has been suspended.

**Suspension Details:**
- Reason: {{suspension_reason}}
- Duration: {{suspension_duration}}
- Suspension Date: {{suspension_date}}
- Review Date: {{review_date}}

**Restoration Requirements:**
{{restoration_requirements}}

Please contact our support team for further assistance and to discuss account restoration.

Best regards,
NepalCart Team', 'suspension', '["business_name", "suspension_reason", "suspension_duration", "suspension_date", "review_date", "restoration_requirements"]'),

('General Notification', 'Important Information from NepalCart', 
'Dear User,

{{message}}

Best regards,
NepalCart Team', 'notification', '["message"]');

-- Add admin user for messaging (if not exists)
-- Note: You may need to adjust this based on your actual admin user setup
-- INSERT INTO users (user_name, user_email, password, role) VALUES ('Admin', 'admin@nepalcart.com', 'hashed_password', 'admin') ON DUPLICATE KEY UPDATE id=id;

