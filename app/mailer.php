<?php
declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

function gc_send_submission_email(array $submission): array
{
    $postmark = gc_config()['postmark'] ?? [];
    $token = (string) ($postmark['token'] ?? '');
    $from = (string) ($postmark['from'] ?? '');
    $to = (string) ($postmark['to'] ?? '');
    if ($token === '' || $from === '' || $to === '') {
        return ['ok' => false, 'error' => 'Postmark configuration is incomplete.'];
    }
    if (!function_exists('curl_init')) {
        return ['ok' => false, 'error' => 'The PHP cURL extension is unavailable.'];
    }

    $payload = json_decode((string) $submission['payload'], true) ?: [];
    $labels = gc_field_labels();
    $rows = '';
    foreach ($payload as $key => $value) {
        if ($key === 'formType' || !is_scalar($value)) {
            continue;
        }
        $label = $labels[$key] ?? ucwords((string) preg_replace('/(?<!^)[A-Z]/', ' $0', $key));
        $rows .= '<tr><th style="padding:10px 12px;text-align:left;vertical-align:top;border-bottom:1px solid #dfe7e1;width:34%;color:#315444">' . gc_escape($label) . '</th><td style="padding:10px 12px;border-bottom:1px solid #dfe7e1;white-space:pre-wrap">' . nl2br(gc_escape((string) $value)) . '</td></tr>';
    }
    if (!empty($submission['attachment_name'])) {
        $rows .= '<tr><th style="padding:10px 12px;text-align:left;border-bottom:1px solid #dfe7e1;color:#315444">Attachment</th><td style="padding:10px 12px;border-bottom:1px solid #dfe7e1">' . gc_escape((string) $submission['attachment_name']) . ' (stored securely in the CMS)</td></tr>';
    }
    $typeLabel = $submission['type'] === 'research' ? 'Research request' : 'Contact message';
    $baseUrl = rtrim((string) (gc_config()['app']['base_url'] ?? ''), '/');
    $html = '<!doctype html><html><body style="margin:0;background:#edf2ee;font-family:Arial,sans-serif;color:#18372b"><div style="max-width:760px;margin:0 auto;padding:28px 16px"><div style="background:#09291e;color:#fff;padding:28px;border-radius:14px 14px 0 0"><div style="color:#cde995;font-size:12px;font-weight:bold;letter-spacing:1.5px;text-transform:uppercase">Green Conservation Foundation</div><h1 style="margin:8px 0 0;font-family:Georgia,serif;font-size:30px">' . gc_escape($typeLabel) . '</h1><p style="margin:10px 0 0;color:#dce9e1">Reference ' . gc_escape((string) $submission['reference']) . '</p></div><div style="background:#fff;padding:22px;border-radius:0 0 14px 14px"><table style="width:100%;border-collapse:collapse">' . $rows . '</table><p style="margin:22px 0 0"><a href="' . gc_escape($baseUrl . '/cms/submission.php?id=' . $submission['id']) . '" style="display:inline-block;background:#173f31;color:#fff;text-decoration:none;padding:12px 18px;border-radius:999px;font-weight:bold">View in CMS</a></p></div></div></body></html>';
    $text = $typeLabel . "\nReference: " . $submission['reference'] . "\n\n";
    foreach ($payload as $key => $value) {
        if ($key !== 'formType' && is_scalar($value)) {
            $text .= ($labels[$key] ?? $key) . ': ' . $value . "\n";
        }
    }
    $request = [
        'From' => $from,
        'To' => $to,
        'ReplyTo' => (string) $submission['email'],
        'Subject' => '[GCF ' . $submission['reference'] . '] ' . $submission['subject'],
        'HtmlBody' => $html,
        'TextBody' => $text,
        'MessageStream' => 'outbound',
        'Tag' => 'website-' . $submission['type'],
    ];
    $curl = curl_init('https://api.postmarkapp.com/email');
    curl_setopt_array($curl, [CURLOPT_POST => true, CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 20, CURLOPT_HTTPHEADER => ['Accept: application/json', 'Content-Type: application/json', 'X-Postmark-Server-Token: ' . $token], CURLOPT_POSTFIELDS => json_encode($request)]);
    $response = curl_exec($curl);
    $status = (int) curl_getinfo($curl, CURLINFO_HTTP_CODE);
    $curlError = curl_error($curl);
    curl_close($curl);
    $decoded = is_string($response) ? json_decode($response, true) : null;
    if ($status >= 200 && $status < 300 && is_array($decoded)) {
        return ['ok' => true, 'message_id' => (string) ($decoded['MessageID'] ?? '')];
    }
    return ['ok' => false, 'error' => (string) (($decoded['Message'] ?? null) ?: $curlError ?: 'Postmark returned HTTP ' . $status)];
}

function gc_field_labels(): array
{
    return [
        'fullName' => 'Full name', 'email' => 'Email address', 'telephone' => 'Telephone', 'country' => 'Country',
        'institution' => 'Institution or university', 'department' => 'Department or programme', 'role' => 'Applicant role',
        'projectLeader' => 'Project leader', 'funder' => 'Funder', 'projectTitle' => 'Project title',
        'researchQuestion' => 'Research question', 'researchObjective' => 'Research objective', 'summary' => 'Project summary',
        'relationship' => 'Relationship to foundation objectives', 'startDate' => 'Project start date', 'endDate' => 'Project end date',
        'fieldworkDates' => 'Preferred fieldwork dates', 'participants' => 'Estimated participants', 'duration' => 'Fieldwork duration',
        'locations' => 'Locations or zones', 'methods' => 'Methods and protocols', 'species' => 'Species or habitats',
        'dataMethods' => 'Data collection methods', 'equipment' => 'Equipment and installations', 'hasSamples' => 'Collecting samples',
        'samplesDetail' => 'Sample details', 'hasHazards' => 'Chemicals or hazardous substances', 'hazardsDetail' => 'Hazard details',
        'hasInterviews' => 'Human participants or interviews', 'interviewsDetail' => 'Participant and ethics details',
        'hasCommunity' => 'Community or traditional knowledge', 'communityDetail' => 'Community involvement details',
        'accurate' => 'Information confirmed accurate', 'noGuarantee' => 'No approval guarantee accepted',
        'requirements' => 'Requirements acknowledged', 'contactPermission' => 'Permission to contact',
        'topic' => 'Topic', 'subject' => 'Subject', 'message' => 'Message',
    ];
}
