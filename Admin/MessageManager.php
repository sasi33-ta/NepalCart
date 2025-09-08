<?php
/**
 * MessageManager Class
 * Handles all messaging functionality for NepalCart admin system
 */

class MessageManager {
    private $db;
    private $admin_id;

    public function __construct($db, $admin_id = null) {
        $this->db = $db;
        $this->admin_id = $admin_id;
    }

    /**
     * Send a message to a user or seller
     */
    public function sendMessage($recipient_id, $recipient_type, $subject, $message, $message_type = 'general', $related_entity_id = null, $related_entity_type = null, $priority = 'normal') {
        try {
            $stmt = $this->db->prepare("
                INSERT INTO messages (sender_id, sender_type, recipient_id, recipient_type, subject, message, message_type, related_entity_id, related_entity_type, priority)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");

            $stmt->execute([
                $this->admin_id,
                'admin',
                $recipient_id,
                $recipient_type,
                $subject,
                $message,
                $message_type,
                $related_entity_id,
                $related_entity_type,
                $priority
            ]);

            return [
                'success' => true,
                'message_id' => $this->db->lastInsertId(),
                'message' => 'Message sent successfully'
            ];
        } catch (PDOException $e) {
            error_log("Error sending message: " . $e->getMessage());
            return [
                'success' => false,
                'message' => 'Failed to send message: ' . $e->getMessage()
            ];
        }
    }

    /**
     * Send message using a template
     */
    public function sendTemplateMessage($recipient_id, $recipient_type, $template_id, $variables = [], $related_entity_id = null, $related_entity_type = null) {
        try {
            // Get template
            $stmt = $this->db->prepare("SELECT * FROM message_templates WHERE id = ? AND is_active = 1");
            $stmt->execute([$template_id]);
            $template = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$template) {
                return [
                    'success' => false,
                    'message' => 'Template not found or inactive'
                ];
            }

            // Replace variables in template
            $subject = $this->replaceTemplateVariables($template['subject'], $variables);
            $message = $this->replaceTemplateVariables($template['message'], $variables);

            // Send message
            return $this->sendMessage(
                $recipient_id,
                $recipient_type,
                $subject,
                $message,
                $template['message_type'],
                $related_entity_id,
                $related_entity_type
            );
        } catch (PDOException $e) {
            error_log("Error sending template message: " . $e->getMessage());
            return [
                'success' => false,
                'message' => 'Failed to send template message: ' . $e->getMessage()
            ];
        }
    }

    /**
     * Replace template variables with actual values
     */
    private function replaceTemplateVariables($text, $variables) {
        foreach ($variables as $key => $value) {
            $text = str_replace('{{' . $key . '}}', $value, $text);
        }
        return $text;
    }

    /**
     * Get all message templates
     */
    public function getMessageTemplates($message_type = null) {
        try {
            $sql = "SELECT * FROM message_templates WHERE is_active = 1";
            $params = [];

            if ($message_type) {
                $sql .= " AND message_type = ?";
                $params[] = $message_type;
            }

            $sql .= " ORDER BY name ASC";
            $stmt = $this->db->prepare($sql);
            $stmt->execute($params);

            return [
                'success' => true,
                'templates' => $stmt->fetchAll(PDO::FETCH_ASSOC)
            ];
        } catch (PDOException $e) {
            error_log("Error getting message templates: " . $e->getMessage());
            return [
                'success' => false,
                'message' => 'Failed to get templates: ' . $e->getMessage()
            ];
        }
    }

    /**
     * Get messages for a specific recipient
     */
    public function getRecipientMessages($recipient_id, $recipient_type, $limit = 50, $offset = 0) {
        try {
            // Cast limit and offset to integers to avoid SQL syntax errors
            $limit = (int)$limit;
            $offset = (int)$offset;
            
            $stmt = $this->db->prepare("
                SELECT m.*, 
                       CASE 
                           WHEN m.sender_type = 'admin' THEN 'Admin'
                           ELSE 'System'
                       END as sender_name
                FROM messages m
                WHERE m.recipient_id = ? AND m.recipient_type = ?
                ORDER BY m.created_at DESC
                LIMIT ? OFFSET ?
            ");

            // Bind parameters with explicit types
            $stmt->bindParam(1, $recipient_id, PDO::PARAM_INT);
            $stmt->bindParam(2, $recipient_type, PDO::PARAM_STR);
            $stmt->bindParam(3, $limit, PDO::PARAM_INT);
            $stmt->bindParam(4, $offset, PDO::PARAM_INT);
            $stmt->execute();

            return [
                'success' => true,
                'messages' => $stmt->fetchAll(PDO::FETCH_ASSOC)
            ];
        } catch (PDOException $e) {
            error_log("Error getting recipient messages: " . $e->getMessage());
            return [
                'success' => false,
                'message' => 'Failed to get messages: ' . $e->getMessage()
            ];
        }
    }

    /**
     * Get unread message count for a recipient
     */
    public function getUnreadCount($recipient_id, $recipient_type) {
        try {
            $stmt = $this->db->prepare("
                SELECT COUNT(*) as count
                FROM messages
                WHERE recipient_id = ? AND recipient_type = ? AND is_read = 0
            ");

            $stmt->execute([$recipient_id, $recipient_type]);
            $result = $stmt->fetch(PDO::FETCH_ASSOC);

            return [
                'success' => true,
                'count' => (int)$result['count']
            ];
        } catch (PDOException $e) {
            error_log("Error getting unread count: " . $e->getMessage());
            return [
                'success' => false,
                'count' => 0
            ];
        }
    }

    /**
     * Mark message as read
     */
    public function markAsRead($message_id, $recipient_id, $recipient_type) {
        try {
            $stmt = $this->db->prepare("
                UPDATE messages 
                SET is_read = 1 
                WHERE id = ? AND recipient_id = ? AND recipient_type = ?
            ");

            $stmt->execute([$message_id, $recipient_id, $recipient_type]);

            return [
                'success' => true,
                'message' => 'Message marked as read'
            ];
        } catch (PDOException $e) {
            error_log("Error marking message as read: " . $e->getMessage());
            return [
                'success' => false,
                'message' => 'Failed to mark message as read: ' . $e->getMessage()
            ];
        }
    }

    /**
     * Get message statistics for admin dashboard
     */
    public function getMessageStats() {
        try {
            $stats = [];

            // Total messages sent today
            $stmt = $this->db->prepare("
                SELECT COUNT(*) as count
                FROM messages
                WHERE sender_type = 'admin' 
                AND DATE(created_at) = CURDATE()
            ");
            $stmt->execute();
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            $stats['sent_today'] = (int)$result['count'];

            // Total unread messages
            $stmt = $this->db->prepare("
                SELECT COUNT(*) as count
                FROM messages
                WHERE is_read = 0
            ");
            $stmt->execute();
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            $stats['total_unread'] = (int)$result['count'];

            // Messages by type
            $stmt = $this->db->prepare("
                SELECT message_type, COUNT(*) as count
                FROM messages
                WHERE sender_type = 'admin'
                AND created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
                GROUP BY message_type
            ");
            $stmt->execute();
            $stats['by_type'] = $stmt->fetchAll(PDO::FETCH_ASSOC);

            return [
                'success' => true,
                'stats' => $stats
            ];
        } catch (PDOException $e) {
            error_log("Error getting message stats: " . $e->getMessage());
            return [
                'success' => false,
                'message' => 'Failed to get message statistics: ' . $e->getMessage()
            ];
        }
    }

    /**
     * Archive a message
     */
    public function archiveMessage($message_id, $recipient_id, $recipient_type) {
        try {
            $stmt = $this->db->prepare("
                UPDATE messages 
                SET is_archived = 1 
                WHERE id = ? AND recipient_id = ? AND recipient_type = ?
            ");

            $stmt->execute([$message_id, $recipient_id, $recipient_type]);

            return [
                'success' => true,
                'message' => 'Message archived successfully'
            ];
        } catch (PDOException $e) {
            error_log("Error archiving message: " . $e->getMessage());
            return [
                'success' => false,
                'message' => 'Failed to archive message: ' . $e->getMessage()
            ];
        }
    }

    /**
     * Delete a message (soft delete by archiving)
     */
    public function deleteMessage($message_id, $recipient_id, $recipient_type) {
        return $this->archiveMessage($message_id, $recipient_id, $recipient_type);
    }

    /**
     * Get recent messages for admin dashboard
     */
    public function getRecentMessages($limit = 10) {
        try {
            // Cast limit to integer to avoid SQL syntax errors
            $limit = (int)$limit;
            
            $stmt = $this->db->prepare("
                SELECT m.*, 
                       CASE 
                           WHEN m.recipient_type = 'user' THEN 'User'
                           ELSE 'Seller'
                       END as recipient_type_name
                FROM messages m
                WHERE m.sender_type = 'admin'
                ORDER BY m.created_at DESC
                LIMIT ?
            ");

            // Bind parameter with explicit type
            $stmt->bindParam(1, $limit, PDO::PARAM_INT);
            $stmt->execute();

            return [
                'success' => true,
                'messages' => $stmt->fetchAll(PDO::FETCH_ASSOC)
            ];
        } catch (PDOException $e) {
            error_log("Error getting recent messages: " . $e->getMessage());
            return [
                'success' => false,
                'message' => 'Failed to get recent messages: ' . $e->getMessage()
            ];
        }
    }
}
?>

