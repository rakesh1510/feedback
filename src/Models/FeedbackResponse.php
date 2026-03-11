<?php
declare(strict_types=1);
namespace App\Models;
use App\Core\Database;
class FeedbackResponse {
    public function __construct(private Database $db) {}
    public function create(int $formId, ?string $respondentName, ?string $respondentEmail, ?int $rating, ?int $npsScore, string $comment, string $sentiment, string $source='web', ?string $attachmentPath=null, ?string $attachmentName=null): void {
        $this->db->query('INSERT INTO feedback_responses (form_id, respondent_name, respondent_email, rating, nps_score, comment, sentiment, source, attachment_path, attachment_original_name, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())',
            [$formId, $respondentName, $respondentEmail, $rating, $npsScore, $comment, $sentiment, $source, $attachmentPath, $attachmentName]);
    }
    public function statsByTenant(int $tenantId): array {
        return $this->db->query("SELECT COUNT(r.id) AS total_responses, ROUND(AVG(r.rating),2) AS avg_rating, ROUND(AVG(r.nps_score),2) AS avg_nps,
            SUM(CASE WHEN r.sentiment='happy' THEN 1 ELSE 0 END) AS happy_count,
            SUM(CASE WHEN r.sentiment='neutral' THEN 1 ELSE 0 END) AS neutral_count,
            SUM(CASE WHEN r.sentiment='unhappy' THEN 1 ELSE 0 END) AS unhappy_count
            FROM feedback_responses r JOIN feedback_forms f ON f.id=r.form_id WHERE f.tenant_id = ?", [$tenantId])->fetch() ?: [];
    }
    public function recentByTenant(int $tenantId): array {
        return $this->db->query("SELECT r.*, f.title FROM feedback_responses r JOIN feedback_forms f ON f.id=r.form_id WHERE f.tenant_id = ? ORDER BY r.id DESC LIMIT 15", [$tenantId])->fetchAll();
    }
    public function dailyTrendByTenant(int $tenantId, int $days = 14): array {
        return $this->db->query("SELECT DATE(r.created_at) AS day, COUNT(*) AS responses,
            SUM(CASE WHEN r.sentiment='happy' THEN 1 ELSE 0 END) AS happy_count,
            SUM(CASE WHEN r.sentiment='unhappy' THEN 1 ELSE 0 END) AS unhappy_count
            FROM feedback_responses r
            JOIN feedback_forms f ON f.id = r.form_id
            WHERE f.tenant_id = ? AND r.created_at >= DATE_SUB(NOW(), INTERVAL ? DAY)
            GROUP BY DATE(r.created_at) ORDER BY day ASC", [$tenantId, $days])->fetchAll();
    }
}
