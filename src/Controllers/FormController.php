<?php
declare(strict_types=1);
namespace App\Controllers;
use App\Core\App;
use App\Models\FeedbackForm;
use App\Models\FeedbackResponse;
use App\Models\QueueJob;

class FormController {
    public function __construct(private App $app) {}

    public function showCreate(array $params=[]): void {
        $this->app->requireRole(['owner','admin','editor']);
        $this->app->view('forms/create');
    }

    public function create(array $params=[]): void {
        $this->app->requireRole(['owner','admin','editor']);
        $this->app->verifyCsrf();
        $user = $this->app->user();
        $title = trim($_POST['title'] ?? '');
        $industryType = trim($_POST['industry_type'] ?? 'general');
        $audienceType = trim($_POST['audience_type'] ?? 'customer');
        $scoreType = trim($_POST['score_type'] ?? 'csat');
        $customQuestions = trim($_POST['custom_questions'] ?? '');
        if ($title === '') { $this->app->setFlash('Title is required.','error'); $this->app->redirect('/forms/create'); }

        $formModel = new FeedbackForm($this->app->db);
        $baseSlug = strtolower(trim((string)preg_replace('/[^a-z0-9]+/i', '-', $title), '-'));
        $slug = $baseSlug ?: 'feedback-form'; $i = 1;
        while ($formModel->slugExists($slug)) { $slug = $baseSlug . '-' . $i++; }
        $formId = $formModel->create((int)$user['tenant_id'], $title, $slug, $industryType, $audienceType, $scoreType,
            $customQuestions !== '' ? json_encode(array_values(array_filter(array_map('trim', explode("\n", $customQuestions))))) : null);
        $this->app->logAudit((int)$user['tenant_id'], 'create', 'feedback_form', $formId, ['title' => $title, 'slug' => $slug]);
        $this->app->setFlash('Feedback form created.');
        $this->app->redirect('/dashboard');
    }

    public function publicForm(array $params): void {
        $formModel = new FeedbackForm($this->app->db);
        $form = $formModel->findBySlug($params['slug'] ?? '');
        if (!$form) { http_response_code(404); echo 'Form not found'; return; }
        $questions = $form['custom_questions_json'] ? json_decode((string)$form['custom_questions_json'], true) : [];
        $this->app->view('forms/public', compact('form','questions'));
    }

    private function uploadAttachment(): array {
        if (empty($_FILES['attachment']) || !is_uploaded_file($_FILES['attachment']['tmp_name'])) {
            return [null, null];
        }
        $file = $_FILES['attachment'];
        if (($file['size'] ?? 0) > 5 * 1024 * 1024) {
            throw new \RuntimeException('Attachment must be 5MB or smaller.');
        }
        $allowed = [
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp',
            'application/pdf' => 'pdf',
            'text/plain' => 'txt',
        ];
        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->file($file['tmp_name']) ?: 'application/octet-stream';
        if (!isset($allowed[$mime])) {
            throw new \RuntimeException('Only JPG, PNG, WEBP, PDF, or TXT attachments are allowed.');
        }
        [$clean, $scanMessage] = $this->app->scanUploadedFile($file['tmp_name']);
        if (!$clean) {
            throw new \RuntimeException('Attachment blocked by malware scanner: ' . $scanMessage);
        }
        $dir = rtrim((string)$this->app->config['app']['upload_dir'], '/');
        if (!is_dir($dir)) @mkdir($dir, 0775, true);
        $filename = bin2hex(random_bytes(12)) . '.' . $allowed[$mime];
        $target = $dir . '/' . $filename;
        if (!move_uploaded_file($file['tmp_name'], $target)) {
            throw new \RuntimeException('Failed to save attachment.');
        }
        return ['/uploads/' . $filename, (string)$file['name']];
    }

    public function submitResponse(array $params): void {
        $formModel = new FeedbackForm($this->app->db);
        $responseModel = new FeedbackResponse($this->app->db);
        $form = $formModel->findBySlug($params['slug'] ?? '');
        if (!$form) { http_response_code(404); echo 'Form not found'; return; }
        $this->app->verifyCsrf();
        $name = trim($_POST['respondent_name'] ?? '') ?: null;
        $email = trim($_POST['respondent_email'] ?? '') ?: null;
        $rating = ($_POST['rating'] ?? '') !== '' ? (int)$_POST['rating'] : null;
        $nps = ($_POST['nps_score'] ?? '') !== '' ? (int)$_POST['nps_score'] : null;
        $comment = trim($_POST['comment'] ?? '');
        if ($comment === '') { $comment = 'No additional comment'; }

        $sentiment = 'neutral';
        if ($rating !== null) {
            $sentiment = $rating >= 4 ? 'happy' : ($rating <= 2 ? 'unhappy' : 'neutral');
        } elseif ($nps !== null) {
            $sentiment = $nps >= 9 ? 'happy' : ($nps <= 6 ? 'unhappy' : 'neutral');
        }

        [$attachmentPath, $attachmentName] = $this->uploadAttachment();
        $responseModel->create((int)$form['id'], $name, $email, $rating, $nps, $comment, $sentiment, 'web', $attachmentPath, $attachmentName);

        if ($sentiment === 'unhappy') {
            (new QueueJob($this->app->db))->create((int)$form['tenant_id'], 'unhappy_feedback_alert', [
                'form_title' => $form['title'],
                'respondent_name' => $name,
                'respondent_email' => $email,
                'comment' => $comment,
            ]);
        }

        $this->app->logAudit((int)$form['tenant_id'], 'submit', 'feedback_response', null, ['form_id' => $form['id'], 'sentiment' => $sentiment]);
        $this->app->redirect('/thanks');
    }

    public function thanks(array $params=[]): void {
        $this->app->view('forms/thanks');
    }
}
