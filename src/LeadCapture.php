<?php

declare(strict_types=1);

namespace LeadCapture;

/**
 * Orchestrates one lead submission end to end:
 *   validate -> store locally -> push to GoHighLevel -> notify the team
 *
 * The local DB write always happens first and independently of GHL —
 * if the GHL API is down or rate-limited, the lead is never lost.
 * A background/cron re-sync job can pick up any row where ghl_synced = 0.
 */
class LeadCapture
{
    public function __construct(
        private Validator $validator,
        private LeadRepository $repository,
        private GoHighLevelClient $ghl,
        private Notifier $notifier
    ) {
    }

    /**
     * @param array<string, mixed> $input Raw POST data
     * @return array{success: bool, errors?: string[], lead_id?: int}
     */
    public function handle(array $input): array
    {
        if (!$this->validator->validate($input)) {
            return ['success' => false, 'errors' => $this->validator->errors()];
        }

        $phone = $this->validator->normalizePhone($input['phone']);

        $customFields = $this->extractCustomFields($input);

        $leadId = $this->repository->create([
            'full_name'     => trim($input['full_name']),
            'email'         => trim($input['email']),
            'phone'         => $phone,
            'source'        => $input['source'] ?? 'website',
            'form_name'     => $input['form_name'] ?? 'default',
            'custom_fields' => $customFields,
        ]);

        // GHL sync is best-effort: a failure here must never fail the
        // user-facing submission, since the lead is already safely stored.
        try {
            $contactId = $this->ghl->upsertContact(
                trim($input['full_name']),
                trim($input['email']),
                (string) $phone,
                $input['source'] ?? 'website',
                $customFields,
                $this->buildTags($input)
            );
            $this->repository->markSynced($leadId, $contactId);
        } catch (\Throwable $e) {
            error_log("GHL sync failed for lead #$leadId: " . $e->getMessage());
        }

        $this->notifier->notifyNewLead([
            'full_name' => trim($input['full_name']),
            'email'     => trim($input['email']),
            'phone'     => $phone,
            'source'    => $input['source'] ?? 'website',
            'form_name' => $input['form_name'] ?? 'default',
        ]);

        return ['success' => true, 'lead_id' => $leadId];
    }

    /**
     * Anything posted that isn't a known core field is treated as a
     * custom field and forwarded to GHL — this is what lets one endpoint
     * serve many different lead forms without code changes.
     */
    private function extractCustomFields(array $input): array
    {
        $coreFields = ['full_name', 'email', 'phone', 'source', 'form_name', 'website', 'tags'];
        return array_diff_key($input, array_flip($coreFields));
    }

    private function buildTags(array $input): array
    {
        $tags = ['website-lead'];
        if (!empty($input['source'])) {
            $tags[] = 'source:' . $input['source'];
        }
        if (!empty($input['form_name'])) {
            $tags[] = 'form:' . $input['form_name'];
        }
        return $tags;
    }
}
