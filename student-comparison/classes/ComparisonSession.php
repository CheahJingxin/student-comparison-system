<?php
/**
 * ComparisonSession.php
 * Persists comparison sessions (history) and their results so users can
 * re-open previous comparisons, per the "Bonus Features" requirement.
 */

class ComparisonSession
{
    public static function create(array $data): int
    {
        $db = Database::getInstance();
        $stmt = $db->prepare(
            'INSERT INTO comparison_sessions
                (session_name, file_a_name, file_b_name, mapping_json, rules_json, match_mode,
                 total_a, total_b, matched, not_matched, missing_in_a, missing_in_b,
                 duplicate_records, invalid_records, modified_records, matching_percentage,
                 comparison_hash, created_at)
             VALUES
                (:session_name, :file_a_name, :file_b_name, :mapping_json, :rules_json, :match_mode,
                 :total_a, :total_b, :matched, :not_matched, :missing_in_a, :missing_in_b,
                 :duplicate_records, :invalid_records, :modified_records, :matching_percentage,
                 :comparison_hash, NOW())'
        );
        $stmt->execute([
            'session_name' => $data['session_name'],
            'file_a_name' => $data['file_a_name'],
            'file_b_name' => $data['file_b_name'],
            'mapping_json' => json_encode($data['mapping']),
            'rules_json' => json_encode($data['rules']),
            'match_mode' => $data['match_mode'],
            'total_a' => $data['summary']['total_a'],
            'total_b' => $data['summary']['total_b'],
            'matched' => $data['summary']['matched'],
            'not_matched' => $data['summary']['not_matched'],
            'missing_in_a' => $data['summary']['missing_in_a'],
            'missing_in_b' => $data['summary']['missing_in_b'],
            'duplicate_records' => $data['summary']['duplicate_records'],
            'invalid_records' => $data['summary']['invalid_records'],
            'modified_records' => $data['summary']['modified_records'],
            'matching_percentage' => $data['summary']['matching_percentage'],
            'comparison_hash' => self::generateHash($data),
        ]);
        $sessionId = (int) $db->lastInsertId();

        self::saveResults($sessionId, $data['results']);

        return $sessionId;
    }

    private static function saveResults(int $sessionId, array $results): void
    {
        $db = Database::getInstance();
        $db->beginTransaction();
        try {
            $stmt = $db->prepare(
                'INSERT INTO comparison_results
                    (session_id, row_no, name_a, name_b, ic_a, ic_b, student_id_a, student_id_b, status, difference, remarks)
                 VALUES
                    (:session_id, :row_no, :name_a, :name_b, :ic_a, :ic_b, :student_id_a, :student_id_b, :status, :difference, :remarks)'
            );
            foreach ($results as $row) {
                $stmt->execute([
                    'session_id' => $sessionId,
                    'row_no' => $row['no'],
                    'name_a' => $row['name_a'],
                    'name_b' => $row['name_b'],
                    'ic_a' => $row['ic_a'],
                    'ic_b' => $row['ic_b'],
                    'student_id_a' => $row['student_id_a'],
                    'student_id_b' => $row['student_id_b'],
                    'status' => $row['status'],
                    'difference' => $row['difference'],
                    'remarks' => $row['remarks'],
                ]);
            }
            $db->commit();
        } catch (Throwable $e) {
            $db->rollBack();
            ErrorLogger::log('saveResults failed: ' . $e->getMessage());
            throw $e;
        }
    }

    public static function generateHash(array $data): string
    {
        return hash('sha256', json_encode([
            $data['file_a_name'], $data['file_b_name'], $data['mapping'], $data['rules'],
            $data['match_mode'], $data['summary'],
        ]));
    }

    public static function listRecent(int $limit = 20): array
    {
        $db = Database::getInstance();
        $stmt = $db->prepare('SELECT * FROM comparison_sessions ORDER BY created_at DESC LIMIT :limit');
        $stmt->bindValue('limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public static function find(int $id): ?array
    {
        $db = Database::getInstance();
        $stmt = $db->prepare('SELECT * FROM comparison_sessions WHERE id = :id');
        $stmt->execute(['id' => $id]);
        $session = $stmt->fetch();
        return $session ?: null;
    }

    public static function getResults(int $sessionId): array
    {
        $db = Database::getInstance();
        $stmt = $db->prepare('SELECT * FROM comparison_results WHERE session_id = :id ORDER BY row_no ASC');
        $stmt->execute(['id' => $sessionId]);
        return $stmt->fetchAll();
    }

    public static function delete(int $id): bool
    {
        $db = Database::getInstance();
        $db->beginTransaction();
        try {
            $db->prepare('DELETE FROM comparison_results WHERE session_id = :id')->execute(['id' => $id]);
            $db->prepare('DELETE FROM comparison_sessions WHERE id = :id')->execute(['id' => $id]);
            $db->commit();
            return true;
        } catch (Throwable $e) {
            $db->rollBack();
            ErrorLogger::log('ComparisonSession::delete failed: ' . $e->getMessage());
            return false;
        }
    }
}
