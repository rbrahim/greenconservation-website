<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/app/bootstrap.php';
require_once dirname(__DIR__) . '/app/mailer.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    gc_json(['success' => false, 'message' => 'Method not allowed.'], 405);
}

try {
    $config = gc_config();
    $baseHost = strtolower((string) parse_url((string) ($config['app']['base_url'] ?? ''), PHP_URL_HOST));
    $originHost = strtolower((string) parse_url((string) ($_SERVER['HTTP_ORIGIN'] ?? ''), PHP_URL_HOST));
    if ($originHost !== '' && $baseHost !== '' && $originHost !== $baseHost) {
        gc_json(['success' => false, 'message' => 'This submission source is not allowed.'], 403);
    }
    if (trim((string) ($_POST['website'] ?? '')) !== '') {
        gc_json(['success' => true, 'reference' => 'RECEIVED'], 201);
    }
    $type = (string) ($_POST['formType'] ?? '');
    if (!in_array($type, ['research', 'contact'], true)) {
        gc_json(['success' => false, 'message' => 'Unknown form type.'], 422);
    }
    $data = gc_filter_fields($type, gc_clean_post($_POST));
    gc_validate_submission($type, $data);
    gc_enforce_public_rate_limit();
    $pdo = gc_db();

    $attachment = gc_store_attachment($type);
    $reference = gc_reference($type);
    $subject = preg_replace('/[\r\n]+/', ' ', $type === 'research' ? (string) $data['projectTitle'] : (string) $data['subject']);
    $statement = $pdo->prepare("INSERT INTO submissions (reference, type, name, email, subject, payload, attachment_stored, attachment_name, attachment_mime, attachment_size) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
    $statement->execute([$reference, $type, $data['fullName'], $data['email'], $subject, json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), $attachment['stored'], $attachment['name'], $attachment['mime'], $attachment['size']]);
    $id = (int) $pdo->lastInsertId();
    $submission = $pdo->query('SELECT * FROM submissions WHERE id = ' . $id)->fetch();
    $mail = gc_send_submission_email($submission);
    $mailUpdate = $pdo->prepare('UPDATE submissions SET mail_status = ?, mail_message_id = ?, mail_error = ? WHERE id = ?');
    $mailUpdate->execute([$mail['ok'] ? 'sent' : 'failed', $mail['message_id'] ?? null, $mail['error'] ?? null, $id]);
    gc_json(['success' => true, 'reference' => $reference], 201);
} catch (GcRateLimitException $error) {
    gc_json(['success' => false, 'message' => $error->getMessage()], 429);
} catch (InvalidArgumentException $error) {
    gc_json(['success' => false, 'message' => $error->getMessage()], 422);
} catch (Throwable $error) {
    error_log('Green Conservation submission error: ' . $error->getMessage());
    gc_json(['success' => false, 'message' => 'The form service is temporarily unavailable. Please try again later.'], 503);
}

function gc_validate_submission(string $type, array $data): void
{
    $required = $type === 'contact'
        ? ['fullName', 'email', 'topic', 'subject', 'message', 'contactPermission']
        : ['fullName', 'email', 'telephone', 'country', 'institution', 'department', 'role', 'projectLeader', 'projectTitle', 'researchQuestion', 'researchObjective', 'summary', 'relationship', 'startDate', 'endDate', 'fieldworkDates', 'participants', 'duration', 'locations', 'methods', 'species', 'dataMethods', 'equipment', 'hasSamples', 'hasHazards', 'hasInterviews', 'hasCommunity', 'accurate', 'noGuarantee', 'requirements', 'contactPermission'];
    foreach ($required as $field) {
        if (!isset($data[$field]) || trim((string) $data[$field]) === '') {
            throw new InvalidArgumentException('Please complete all required fields.');
        }
    }
    if (!filter_var($data['email'], FILTER_VALIDATE_EMAIL) || strlen($data['email']) > 254) {
        throw new InvalidArgumentException('Please enter a valid email address.');
    }
    if (strlen($data['fullName']) > 190) {
        throw new InvalidArgumentException('The name is too long.');
    }
    $subjectField = $type === 'contact' ? 'subject' : 'projectTitle';
    if (strlen($data[$subjectField]) > 250) {
        throw new InvalidArgumentException('The subject or project title is too long.');
    }
    foreach ($data as $value) {
        if (strlen((string) $value) > 10000) {
            throw new InvalidArgumentException('One or more fields are too long.');
        }
    }
    if ($type === 'contact' && strlen($data['message']) > 5000) {
        throw new InvalidArgumentException('The message is too long.');
    }
    if ($type === 'research') {
        if (!in_array($data['role'], ['Student', 'Researcher', 'Academic supervisor', 'Institutional representative', 'Other'], true)
            || !in_array($data['relationship'], ['Biodiversity research', 'Testing green technology', 'Both', 'Other relevant conservation research'], true)) {
            throw new InvalidArgumentException('Please select a valid applicant role and research relationship.');
        }
        if (!filter_var($data['participants'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 100]])) {
            throw new InvalidArgumentException('Estimated participants must be between 1 and 100.');
        }
        if (strtotime($data['startDate']) === false || strtotime($data['endDate']) === false || strtotime($data['endDate']) < strtotime($data['startDate'])) {
            throw new InvalidArgumentException('Please enter a valid project date range.');
        }
        foreach (['hasSamples' => 'samplesDetail', 'hasHazards' => 'hazardsDetail', 'hasInterviews' => 'interviewsDetail', 'hasCommunity' => 'communityDetail'] as $choice => $detail) {
            if (!in_array($data[$choice], ['yes', 'no'], true) || ($data[$choice] === 'yes' && empty($data[$detail]))) {
                throw new InvalidArgumentException('Please complete the details for each Yes answer.');
            }
        }
    } elseif (!in_array($data['topic'], ['General inquiry', 'Partnership', 'Education', 'Conservation support', 'Media', 'Other'], true)) {
        throw new InvalidArgumentException('Please select a valid topic.');
    }
}

function gc_filter_fields(string $type, array $data): array
{
    $common = ['formType', 'fullName', 'email', 'telephone', 'contactPermission'];
    $contact = ['topic', 'subject', 'message'];
    $research = ['country', 'institution', 'department', 'role', 'projectLeader', 'funder', 'projectTitle', 'researchQuestion', 'researchObjective', 'summary', 'relationship', 'startDate', 'endDate', 'fieldworkDates', 'participants', 'duration', 'locations', 'methods', 'species', 'dataMethods', 'equipment', 'hasSamples', 'samplesDetail', 'hasHazards', 'hazardsDetail', 'hasInterviews', 'interviewsDetail', 'hasCommunity', 'communityDetail', 'accurate', 'noGuarantee', 'requirements'];
    return array_intersect_key($data, array_flip(array_merge($common, $type === 'contact' ? $contact : $research)));
}

function gc_store_attachment(string $type): array
{
    $empty = ['stored' => null, 'name' => null, 'mime' => null, 'size' => null];
    if ($type !== 'research' || !isset($_FILES['attachment']) || (int) $_FILES['attachment']['error'] === UPLOAD_ERR_NO_FILE) {
        return $empty;
    }
    $file = $_FILES['attachment'];
    if ((int) $file['error'] !== UPLOAD_ERR_OK || (int) $file['size'] > 10 * 1024 * 1024) {
        throw new InvalidArgumentException('The attachment could not be uploaded or is larger than 10 MB.');
    }
    $extension = strtolower(pathinfo((string) $file['name'], PATHINFO_EXTENSION));
    $allowedExtensions = ['pdf', 'doc', 'docx', 'odt'];
    if (!in_array($extension, $allowedExtensions, true)) {
        throw new InvalidArgumentException('Please attach a PDF, Word or OpenDocument file.');
    }
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file((string) $file['tmp_name']);
    $allowedMimes = [
        'pdf' => ['application/pdf'],
        'doc' => ['application/msword', 'application/CDFV2', 'application/octet-stream'],
        'docx' => ['application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'application/zip'],
        'odt' => ['application/vnd.oasis.opendocument.text', 'application/zip'],
    ];
    if (!in_array($mime, $allowedMimes[$extension], true)) {
        throw new InvalidArgumentException('Please attach a PDF, Word or OpenDocument file.');
    }
    $directory = dirname(__DIR__) . '/storage/uploads';
    if (!is_dir($directory) && !mkdir($directory, 0750, true) && !is_dir($directory)) {
        throw new RuntimeException('Upload storage is unavailable.');
    }
    $stored = bin2hex(random_bytes(18)) . '.' . $extension;
    if (!move_uploaded_file((string) $file['tmp_name'], $directory . '/' . $stored)) {
        throw new RuntimeException('The attachment could not be stored.');
    }
    $originalName = preg_replace('/[^\pL\pN._() -]+/u', '_', basename((string) $file['name'])) ?: 'attachment.' . $extension;
    $originalName = function_exists('mb_substr') ? mb_substr($originalName, 0, 240) : substr($originalName, 0, 240);
    return ['stored' => $stored, 'name' => $originalName, 'mime' => $mime, 'size' => (int) $file['size']];
}
