<?php

declare(strict_types=1);

namespace LeadCapture;

/**
 * Sends the internal "new lead" notification. Uses PHP's built-in mail()
 * by default since that's what most shared-hosting deployments have —
 * swap in PHPMailer/SMTP here for anything beyond a demo.
 */
class Notifier
{
    private string $toAddress;
    private string $fromAddress;

    public function __construct(string $toAddress, string $fromAddress)
    {
        $this->toAddress = $toAddress;
        $this->fromAddress = $fromAddress;
    }

    public function notifyNewLead(array $lead): bool
    {
        $subject = sprintf('New lead: %s (%s)', $lead['full_name'], $lead['source'] ?? 'website');

        $body = "A new lead just came in.\n\n"
            . "Name: {$lead['full_name']}\n"
            . "Email: {$lead['email']}\n"
            . "Phone: {$lead['phone']}\n"
            . "Source: " . ($lead['source'] ?? 'website') . "\n"
            . "Form: " . ($lead['form_name'] ?? 'default') . "\n";

        $headers = "From: {$this->fromAddress}\r\nContent-Type: text/plain; charset=UTF-8";

        return mail($this->toAddress, $subject, $body, $headers);
    }
}
