<?php
/**
 * Shared Form Structure, Conditional Logic, Progress & Validation Helper
 */

class FormHelper
{
    public static function getRegistrationByToken(PDO $pdo, string $token): ?array
    {
        $token = trim($token);
        if ($token === '') {
            return null;
        }
        $stmt = $pdo->prepare('SELECT * FROM registrations WHERE token = ? LIMIT 1');
        $stmt->execute([$token]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public static function getActiveFormStructure(PDO $pdo, bool $includeSupervisor = false): array
    {
        $sqlSec = 'SELECT * FROM form_sections WHERE is_active = 1';
        if (!$includeSupervisor) {
            $sqlSec .= " AND section_type != 'supervisor_only'";
        }
        $sqlSec .= ' ORDER BY sort_order ASC, id ASC';
        $sections = $pdo->query($sqlSec)->fetchAll();

        $sqlQ = 'SELECT * FROM form_questions WHERE is_active = 1 ORDER BY sort_order ASC, id ASC';
        $questions = $pdo->query($sqlQ)->fetchAll();

        $questionsBySection = [];
        foreach ($questions as $q) {
            $q['id'] = (int) $q['id'];
            $q['section_id'] = (int) $q['section_id'];
            $q['is_required'] = (int) $q['is_required'];
            $q['is_active'] = (int) $q['is_active'];
            $q['column_span'] = (int) $q['column_span'];
            $q['sort_order'] = (int) $q['sort_order'];
            $q['is_system'] = (int) $q['is_system'];
            $q['options'] = !empty($q['options_json']) ? (json_decode($q['options_json'], true) ?: []) : [];
            $q['conditional'] = !empty($q['conditional_json']) ? (json_decode($q['conditional_json'], true) ?: null) : null;
            unset($q['options_json'], $q['conditional_json']);
            $questionsBySection[$q['section_id']][] = $q;
        }

        $result = [];
        foreach ($sections as $sec) {
            $sec['id'] = (int) $sec['id'];
            $sec['sort_order'] = (int) $sec['sort_order'];
            $sec['is_active'] = (int) $sec['is_active'];
            $sec['conditional'] = !empty($sec['conditional_json']) ? (json_decode($sec['conditional_json'], true) ?: null) : null;
            unset($sec['conditional_json']);
            $sec['questions'] = $questionsBySection[$sec['id']] ?? [];
            $result[] = $sec;
        }

        return $result;
    }

    public static function getFilesForRegistration(PDO $pdo, int $registrationId): array
    {
        $stmt = $pdo->prepare(
            'SELECT id, field_key, original_name, relative_path, mime_type, file_size, uploaded_at
             FROM registration_files WHERE registration_id = ? ORDER BY id DESC'
        );
        $stmt->execute([$registrationId]);
        $rows = $stmt->fetchAll();
        $byField = [];
        foreach ($rows as $row) {
            $row['id'] = (int) $row['id'];
            $row['file_size'] = (int) $row['file_size'];
            $byField[$row['field_key']][] = $row;
        }
        return $byField;
    }

    public static function isConditionMet(?array $conditional, array $answers): bool
    {
        if (empty($conditional) || empty($conditional['field_key'])) {
            return true;
        }
        $targetKey = $conditional['field_key'];
        $operator = $conditional['operator'] ?? 'equals';
        $expected = $conditional['value'] ?? '';
        $actual = $answers[$targetKey] ?? null;

        if ($operator === 'not_equals') {
            return (string) $actual !== (string) $expected;
        }
        if ($operator === 'in' && is_array($expected)) {
            return in_array($actual, $expected, true);
        }
        return (string) $actual === (string) $expected;
    }

    public static function isValueFilled($val, string $fieldType, array $files = []): bool
    {
        if ($fieldType === 'checkbox_group') {
            return is_array($val) && count($val) > 0;
        }
        if ($fieldType === 'document_item') {
            $hasStatus = is_array($val) && trim((string) ($val['available'] ?? '')) !== '';
            $hasFile = count($files) > 0;
            return $hasStatus || $hasFile;
        }
        if ($fieldType === 'photo_checklist') {
            return is_array($val) && trim((string) ($val['status'] ?? '')) !== '';
        }
        if (is_array($val)) {
            return count(array_filter($val, static fn($v) => trim((string) $v) !== '')) > 0;
        }
        return trim((string) $val) !== '';
    }

    public static function calculateProgress(array $sections, array $answers, array $rooms, array $filesByField): int
    {
        $totalPoints = 0;
        $filledPoints = 0;

        foreach ($sections as $sec) {
            if ($sec['section_type'] === 'supervisor_only') {
                continue;
            }
            if (!self::isConditionMet($sec['conditional'] ?? null, $answers)) {
                continue;
            }

            if ($sec['section_type'] === 'room_repeater') {
                $reqQuestions = array_filter($sec['questions'], static fn($q) => !empty($q['is_required']));
                $checkCount = max(1, count($reqQuestions));
                $totalPoints += $checkCount;

                if (count($rooms) > 0) {
                    $firstRoom = $rooms[0];
                    if (count($reqQuestions) === 0) {
                        $filledPoints += 1;
                    } else {
                        foreach ($reqQuestions as $rq) {
                            if (self::isValueFilled($firstRoom[$rq['field_key']] ?? null, $rq['field_type'])) {
                                $filledPoints++;
                            }
                        }
                    }
                }
                continue;
            }

            foreach ($sec['questions'] as $q) {
                if (!self::isConditionMet($q['conditional'] ?? null, $answers)) {
                    continue;
                }
                // Count required fields with weight 2, optional fields with weight 1 (if section has few required)
                $weight = !empty($q['is_required']) ? 2 : 1;
                $totalPoints += $weight;
                $key = $q['field_key'];
                if (self::isValueFilled($answers[$key] ?? null, $q['field_type'], $filesByField[$key] ?? [])) {
                    $filledPoints += $weight;
                }
            }
        }

        if ($totalPoints === 0) {
            return 0;
        }

        return (int) min(100, round(($filledPoints / $totalPoints) * 100));
    }

    public static function validateForSubmit(
        array $sections,
        array $answers,
        array $rooms,
        array $filesByField,
        string $declarantName,
        string $declarantSignature
    ): array {
        $errors = [];

        foreach ($sections as $sec) {
            if ($sec['section_type'] === 'supervisor_only') {
                continue;
            }
            if (!self::isConditionMet($sec['conditional'] ?? null, $answers)) {
                continue;
            }

            if ($sec['section_type'] === 'room_repeater') {
                if (count($rooms) === 0) {
                    $errors[] = [
                        'section_code' => $sec['code'],
                        'field_key'    => 'rooms',
                        'label'        => $sec['title'],
                        'message'      => 'Minimal harus menambahkan 1 tipe kamar / unit.',
                    ];
                    continue;
                }
                foreach ($rooms as $idx => $room) {
                    foreach ($sec['questions'] as $q) {
                        if (empty($q['is_required'])) {
                            continue;
                        }
                        if (!self::isValueFilled($room[$q['field_key']] ?? null, $q['field_type'])) {
                            $errors[] = [
                                'section_code' => $sec['code'],
                                'field_key'    => "room_{$idx}_{$q['field_key']}",
                                'label'        => "Tipe Kamar #" . ($idx + 1) . " — {$q['label']}",
                                'message'      => 'Wajib diisi.',
                            ];
                        }
                    }
                }
                continue;
            }

            foreach ($sec['questions'] as $q) {
                if (empty($q['is_required'])) {
                    continue;
                }
                if (!self::isConditionMet($q['conditional'] ?? null, $answers)) {
                    continue;
                }
                $key = $q['field_key'];
                if (!self::isValueFilled($answers[$key] ?? null, $q['field_type'], $filesByField[$key] ?? [])) {
                    $errors[] = [
                        'section_code' => $sec['code'],
                        'field_key'    => $key,
                        'label'        => $q['label'],
                        'message'      => 'Pertanyaan ini wajib diisi.',
                    ];
                }
            }
        }

        if (trim($declarantName) === '') {
            $errors[] = [
                'section_code' => 'J',
                'field_key'    => 'declarant_name',
                'label'        => 'Nama lengkap pengisi formulir',
                'message'      => 'Wajib diisi pada bagian Pernyataan.',
            ];
        }

        if (trim($declarantSignature) === '' || !str_starts_with($declarantSignature, 'data:image/')) {
            $errors[] = [
                'section_code' => 'J',
                'field_key'    => 'declarant_signature',
                'label'        => 'Tanda tangan digital pengisi',
                'message'      => 'Mohon bubuhkan tanda tangan digital sebelum mengirim formulir.',
            ];
        }

        return $errors;
    }
}
