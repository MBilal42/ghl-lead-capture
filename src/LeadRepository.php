<?php

declare(strict_types=1);

namespace LeadCapture;

use PDO;

class LeadRepository
{
    private PDO $db;

    public function __construct(?PDO $db = null)
    {
        $this->db = $db ?? Database::connection();
    }

    public function create(array $lead): int
    {
        $stmt = $this->db->prepare('
            INSERT INTO leads
                (full_name, email, phone, source, form_name, custom_fields, ghl_contact_id, ghl_synced, created_at)
            VALUES
                (:full_name, :email, :phone, :source, :form_name, :custom_fields, NULL, 0, NOW())
        ');

        $stmt->execute([
            'full_name'     => $lead['full_name'],
            'email'         => $lead['email'],
            'phone'         => $lead['phone'],
            'source'        => $lead['source'] ?? 'website',
            'form_name'     => $lead['form_name'] ?? 'default',
            'custom_fields' => json_encode($lead['custom_fields'] ?? [], JSON_THROW_ON_ERROR),
        ]);

        return (int) $this->db->lastInsertId();
    }

    public function markSynced(int $leadId, string $ghlContactId): void
    {
        $stmt = $this->db->prepare('
            UPDATE leads SET ghl_contact_id = :contact_id, ghl_synced = 1 WHERE id = :id
        ');
        $stmt->execute(['contact_id' => $ghlContactId, 'id' => $leadId]);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function recent(int $limit = 100, ?string $source = null): array
    {
        $sql = 'SELECT * FROM leads';
        $params = [];

        if ($source !== null && $source !== '') {
            $sql .= ' WHERE source = :source';
            $params['source'] = $source;
        }

        $sql .= ' ORDER BY created_at DESC LIMIT :limit';

        $stmt = $this->db->prepare($sql);
        foreach ($params as $key => $value) {
            $stmt->bindValue(":$key", $value);
        }
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll();
    }

    public function countBySource(): array
    {
        $stmt = $this->db->query('SELECT source, COUNT(*) as total FROM leads GROUP BY source ORDER BY total DESC');
        return $stmt->fetchAll();
    }
}
