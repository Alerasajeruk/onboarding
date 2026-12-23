<?php
/**
 * GET / POST / PUT / DELETE /api/admin/questions.php
 * CRUD, quick toggles, and drag-and-drop reordering for dynamic questions.
 */

require_once __DIR__ . '/../../core/Database.php';
require_once __DIR__ . '/../../core/Response.php';
require_once __DIR__ . '/../../core/Auth.php';

$admin = Auth::requireAdminApi();
Rbac::requirePermissionApi($admin, 'builder.manage');
$method = $_SERVER['REQUEST_METHOD'];

const ALLOWED_FIELD_TYPES = [
    'text', 'textarea', 'number', 'email', 'phone', 'url', 'date', 'time',
    'select', 'radio_cards', 'facility_toggle', 'checkbox_group',
    'document_item', 'photo_checklist',
];

try {
    $pdo = Database::getConnection();

    if ($method === 'GET') {
        $sectionId = (int) ($_GET['section_id'] ?? 0);
        if ($sectionId <= 0) {
            Response::jsonError('section_id wajib diisi.', 400);
        }

        $stmt = $pdo->prepare(
            'SELECT * FROM form_questions WHERE section_id = ? ORDER BY sort_order ASC, id ASC'
        );
        $stmt->execute([$sectionId]);
        $rows = $stmt->fetchAll();

        foreach ($rows as &$r) {
            $r['id'] = (int) $r['id'];
            $r['section_id'] = (int) $r['section_id'];
            $r['is_required'] = (int) $r['is_required'] === 1;
            $r['is_active'] = (int) $r['is_active'] === 1;
            $r['is_system'] = (int) $r['is_system'] === 1;
            $r['column_span'] = (int) $r['column_span'];
            $r['sort_order'] = (int) $r['sort_order'];
            $r['options'] = !empty($r['options_json']) ? (json_decode($r['options_json'], true) ?: []) : [];
            $r['conditional'] = !empty($r['conditional_json']) ? (json_decode($r['conditional_json'], true) ?: null) : null;
            unset($r['options_json'], $r['conditional_json']);
        }
        unset($r);

        Response::jsonSuccess($rows);
    }

    if ($method === 'POST') {
        $input     = Response::getJsonInput();
        $sectionId = (int) ($input['section_id'] ?? 0);
        $label     = trim((string) ($input['label'] ?? ''));
        $fieldType = (string) ($input['field_type'] ?? 'text');

        if ($sectionId <= 0 || $label === '') {
            Response::jsonError('Section dan label pertanyaan wajib diisi.', 400);
        }
        if (!in_array($fieldType, ALLOWED_FIELD_TYPES, true)) {
            Response::jsonError('Tipe input tidak valid.', 400);
        }

        $slug = strtolower(preg_replace('/[^a-zA-Z0-9]+/', '_', $label));
        $slug = trim($slug, '_') ?: 'field';
        $fieldKey = substr($slug, 0, 60) . '_' . bin2hex(random_bytes(3));

        $options = is_array($input['options'] ?? null) ? array_values(array_filter(array_map('trim', $input['options']))) : null;
        $optionsJson = !empty($options) ? json_encode($options, JSON_UNESCAPED_UNICODE) : null;

        $conditional = null;
        if (!empty($input['cond_field_key']) && trim((string) $input['cond_field_key']) !== '') {
            $conditional = json_encode([
                'field_key' => trim((string) $input['cond_field_key']),
                'operator'  => 'equals',
                'value'     => trim((string) ($input['cond_value'] ?? '')),
            ], JSON_UNESCAPED_UNICODE);
        }

        $stmtMax = $pdo->prepare('SELECT COALESCE(MAX(sort_order), 0) FROM form_questions WHERE section_id = ?');
        $stmtMax->execute([$sectionId]);
        $maxOrder = (int) $stmtMax->fetchColumn();

        $colSpan = (int) ($input['column_span'] ?? 6);
        if (!in_array($colSpan, [3, 4, 6, 8, 12], true)) {
            $colSpan = 6;
        }

        $stmt = $pdo->prepare(
            'INSERT INTO form_questions
             (section_id, group_label, field_key, label, placeholder, help_text, field_type, options_json, is_required, is_active, column_span, conditional_json, sort_order, is_system)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 1, ?, ?, ?, 0)'
        );
        $stmt->execute([
            $sectionId,
            trim((string) ($input['group_label'] ?? '')) ?: null,
            $fieldKey,
            $label,
            trim((string) ($input['placeholder'] ?? '')) ?: null,
            trim((string) ($input['help_text'] ?? '')) ?: null,
            $fieldType,
            $optionsJson,
            !empty($input['is_required']) ? 1 : 0,
            $colSpan,
            $conditional,
            $maxOrder + 10,
        ]);

        Response::jsonSuccess([
            'id'        => (int) $pdo->lastInsertId(),
            'field_key' => $fieldKey,
        ], 'Pertanyaan baru berhasil ditambahkan.', 201);
    }

    if ($method === 'PUT') {
        $input  = Response::getJsonInput();
        $action = $input['action'] ?? 'update';

        if ($action === 'reorder' && is_array($input['ids'] ?? null)) {
            $stmt = $pdo->prepare('UPDATE form_questions SET sort_order = ? WHERE id = ?');
            $order = 10;
            foreach ($input['ids'] as $id) {
                $stmt->execute([$order, (int) $id]);
                $order += 10;
            }
            Response::jsonSuccess(null, 'Urutan pertanyaan diperbarui.');
        }

        $id = (int) ($input['id'] ?? 0);
        if ($id <= 0) {
            Response::jsonError('ID pertanyaan tidak valid.', 400);
        }

        if ($action === 'toggle_flags') {
            $isRequired = !empty($input['is_required']) ? 1 : 0;
            $isActive   = !empty($input['is_active']) ? 1 : 0;
            $stmt = $pdo->prepare('UPDATE form_questions SET is_required = ?, is_active = ? WHERE id = ?');
            $stmt->execute([$isRequired, $isActive, $id]);
            Response::jsonSuccess(null, 'Status pertanyaan diperbarui.');
        }

        $label     = trim((string) ($input['label'] ?? ''));
        $fieldType = (string) ($input['field_type'] ?? 'text');
        if ($label === '' || !in_array($fieldType, ALLOWED_FIELD_TYPES, true)) {
            Response::jsonError('Label dan tipe pertanyaan wajib valid.', 400);
        }

        $options = is_array($input['options'] ?? null) ? array_values(array_filter(array_map('trim', $input['options']))) : null;
        $optionsJson = !empty($options) ? json_encode($options, JSON_UNESCAPED_UNICODE) : null;

        $conditional = null;
        if (!empty($input['cond_field_key']) && trim((string) $input['cond_field_key']) !== '') {
            $conditional = json_encode([
                'field_key' => trim((string) $input['cond_field_key']),
                'operator'  => 'equals',
                'value'     => trim((string) ($input['cond_value'] ?? '')),
            ], JSON_UNESCAPED_UNICODE);
        }

        $colSpan = (int) ($input['column_span'] ?? 6);
        if (!in_array($colSpan, [3, 4, 6, 8, 12], true)) {
            $colSpan = 6;
        }

        $stmt = $pdo->prepare(
            'UPDATE form_questions
             SET group_label = ?, label = ?, placeholder = ?, help_text = ?,
                 field_type = ?, options_json = ?, is_required = ?, is_active = ?,
                 column_span = ?, conditional_json = ?
             WHERE id = ?'
        );
        $stmt->execute([
            trim((string) ($input['group_label'] ?? '')) ?: null,
            $label,
            trim((string) ($input['placeholder'] ?? '')) ?: null,
            trim((string) ($input['help_text'] ?? '')) ?: null,
            $fieldType,
            $optionsJson,
            !empty($input['is_required']) ? 1 : 0,
            !empty($input['is_active']) ? 1 : 0,
            $colSpan,
            $conditional,
            $id,
        ]);

        Response::jsonSuccess(null, 'Pertanyaan berhasil diperbarui.');
    }

    if ($method === 'DELETE') {
        $input = Response::getJsonInput();
        $id = (int) ($input['id'] ?? 0);
        if ($id <= 0) {
            Response::jsonError('ID pertanyaan tidak valid.', 400);
        }
        $stmt = $pdo->prepare('DELETE FROM form_questions WHERE id = ?');
        $stmt->execute([$id]);
        Response::jsonSuccess(null, 'Pertanyaan berhasil dihapus.');
    }

    Response::jsonError('Method not allowed.', 405);
} catch (Throwable $e) {
    Response::jsonError('Kesalahan server: ' . $e->getMessage(), 500);
}
