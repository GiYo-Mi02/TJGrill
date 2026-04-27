<?php
/**
 * TJ Grill — Email Notification Stub
 * 
 * Provides a simple email notification class. Uses PHP's mail()
 * function by default. In production, replace with a proper SMTP
 * library (e.g., PHPMailer or Symfony Mailer).
 * 
 * @author TJ Grill Development Team
 * @version 1.0.0
 */

if (!defined('APP_ROOT')) {
    define('APP_ROOT', dirname(__DIR__));
}

class Mailer
{
    private string $fromName;
    private string $fromAddress;
    private string $logFile;

    public function __construct()
    {
        $config = require APP_ROOT . '/config/app.php';
        $this->fromName    = $config['mail_from_name'] ?? 'TJ Grill';
        $this->fromAddress = $config['mail_from_address'] ?? 'noreply@tjgrill.com';
        $this->logFile     = APP_ROOT . '/logs/mail.log';
    }

    /**
     * Send an order confirmation email.
     */
    public function sendOrderConfirmation(array $order): bool
    {
        $subject = "Order Confirmation — {$order['order_number']} | TJ Grill";
        $body = $this->buildOrderEmail($order);
        return $this->send($order['email'], $subject, $body);
    }

    /**
     * Send a catering inquiry acknowledgement.
     */
    public function sendCateringAcknowledgement(string $email, string $name): bool
    {
        $subject = "Catering Inquiry Received — TJ Grill";
        $body = "
            <h2>Salamat, {$name}!</h2>
            <p>We've received your catering inquiry and will get back to you within 24-48 hours with a customised quote.</p>
            <p>If you have any urgent questions, please call us at (+63) 917 980 7269.</p>
            <p>— The TJ Grill Team</p>
        ";
        return $this->send($email, $subject, $body);
    }

    /**
     * Send a generic email.
     *
     * @param string $to      Recipient email
     * @param string $subject Email subject
     * @param string $body    HTML body
     * @return bool           Whether the email was sent (or logged in dev)
     */
    public function send(string $to, string $subject, string $body): bool
    {
        $config = require APP_ROOT . '/config/app.php';

        // In development, log emails instead of sending
        if (($config['app_env'] ?? 'development') === 'development') {
            return $this->logEmail($to, $subject, $body);
        }

        $headers = [
            "MIME-Version: 1.0",
            "Content-Type: text/html; charset=UTF-8",
            "From: {$this->fromName} <{$this->fromAddress}>",
            "Reply-To: {$this->fromAddress}",
        ];

        return mail($to, $subject, $body, implode("\r\n", $headers));
    }

    /**
     * Build the HTML for an order confirmation email.
     */
    private function buildOrderEmail(array $order): string
    {
        $itemsHtml = '';
        if (!empty($order['items'])) {
            foreach ($order['items'] as $item) {
                $itemsHtml .= "<tr>
                    <td>{$item['item_name']}</td>
                    <td style='text-align:center;'>{$item['quantity']}</td>
                    <td style='text-align:right;'>₱" . number_format($item['line_total'], 2) . "</td>
                </tr>";
            }
        }

        return "
        <div style='font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto;'>
            <div style='background: #d93025; color: #fff; padding: 20px; text-align: center;'>
                <h1 style='margin:0;'>TJ Grill</h1>
                <p style='margin:5px 0 0;'>Order Confirmation</p>
            </div>
            <div style='padding: 20px; background: #f9f9f9;'>
                <h2>Salamat, {$order['first_name']}!</h2>
                <p>Your order <strong>{$order['order_number']}</strong> has been placed successfully.</p>
                <table style='width:100%; border-collapse: collapse; margin: 20px 0;'>
                    <thead>
                        <tr style='background: #eee;'>
                            <th style='padding:8px; text-align:left;'>Item</th>
                            <th style='padding:8px; text-align:center;'>Qty</th>
                            <th style='padding:8px; text-align:right;'>Total</th>
                        </tr>
                    </thead>
                    <tbody>{$itemsHtml}</tbody>
                </table>
                <p><strong>Total: ₱" . number_format($order['total_amount'] ?? 0, 2) . "</strong></p>
                <p>Delivery: {$order['delivery_date']} at {$order['delivery_time']}</p>
                <p style='color:#666; font-size:13px;'>We'll contact you to confirm your order.</p>
            </div>
            <div style='background: #333; color: #aaa; padding: 15px; text-align: center; font-size: 12px;'>
                TJ Grill — Authentic Filipino BBQ<br>
                7624 Guijo St. San Antonio Village, Makati City
            </div>
        </div>";
    }

    /**
     * Log an email to file (development mode).
     */
    private function logEmail(string $to, string $subject, string $body): bool
    {
        $dir = dirname($this->logFile);
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        $log = date('[Y-m-d H:i:s]') . " EMAIL\n"
             . "To: {$to}\n"
             . "Subject: {$subject}\n"
             . "Body: " . strip_tags($body) . "\n"
             . str_repeat('-', 60) . "\n";

        return (bool) file_put_contents($this->logFile, $log, FILE_APPEND);
    }
}
