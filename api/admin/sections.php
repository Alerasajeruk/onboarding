<?php
/**
 * GET / POST / PUT / DELETE /api/admin/sections.php
 * CRUD and reordering for dynamic form sections.
 */

require_once __DIR__ . '/../../core/Database.php';
require_once __DIR__ . '/../../core/Response.php';
require_once __DIR__ . '/../../core/Auth.php';

$admin = Auth::requireAdminApi();
Rbac::requirePermissionApi($admin, 'builder.manage');
$method = $_SERVER['REQUEST_METHOD'];

try {
    $pdo = Database::getConnection();

    if ($method === 'GET') {
        $sql = 'SELECT s.*, COUNT(q.id) AS question_count
                FROM form_sections s
                LEFT JOIN form_questions q ON q.section_id = s.id
                GROUP BY s.id
                ORDER BY s.sort_order ASC, s.id ASC';
        $rows = $pdo->query($sql)->fetchAll();
        foreach ($rows as &$r) {
            $r['id'] = (int) $r['id'];
            $r['sort_order'] = (int) $r['sort_order'];
            $r['is_active'] = (int) $r['is_active'] === 1;
            $r['question_count'] = (int) $r['question_count'];
        }
        unset($r);
        Response::jsonSuccess($rows);
    }

    if ($method === 'POST') {
        $input = Response::getJsonInput();
        $code  = strtoupper(trim((string) ($input['code'] ?? '')));
        $title = trim((string) ($input['title'] ?? ''));

        if ($code === '' || $title === '') {
            Response::jsonError('Kode dan judul section wajib diisi.', 400);
        }

        $sectionType = $input['section_type'] ?? 'standard';
        if (!in_array($sectionType, ['standard', 'room_repeater', 'rate_table', 'supervisor_only'], true)) {
            $sectionType = 'standard';
        }

        $slug = strtolower(preg_replace('/[^a-zA-Z0-9]+/', '_', $title));
        $slug = trim($slug, '_') ?: 'section';
        $sectionKey = substr($slug, 0, 45) . '_' . bin2hex(random_bytes(3));

        $maxOrder = (int) $pdo->query('SELECT COALESCE(MAX(sort_order), 0) FROM form_sections')->fetchColumn();

        $stmt = $pdo->prepare(
            'INSERT INTO form_sections (code, section_key, title, description, icon, section_type, sort_order, is_active)
             VALUES (?, ?, ?, ?, ?, ?, ?, 1)'
        );
        $stmt->execute([
            mb_substr($code, 0, 10),
            $sectionKey,
            $title,
            trim((string) ($input['description'] ?? '')) ?: null,
            'layers',
            $sectionType,
            $maxOrder + 10,
        ]);

        Response::jsonSuccess(['id' => (int) $pdo->lastInsertId()], 'Section baru berhasil ditambahkan.', 201);
    }

    if ($method === 'PUT') {
        $input  = Response::getJsonInput();
        $action = $input['action'] ?? 'update';

        if ($action === 'reorder' && is_array($input['ids'] ?? null)) {
            $stmt = $pdo->prepare('UPDATE form_sections SET sort_order = ? WHERE id = ?');
            $order = 10;
            foreach ($input['ids'] as $id) {
                $stmt->execute([$order, (int) $id]);
                $order += 10;
            }
            Response::jsonSuccess(null, 'Urutan section diperbarui.');
        }

        $id = (int) ($input['id'] ?? 0);
        if ($id <= 0) {
            Response::jsonError('ID section tidak valid.', 400);
        }

        $code  = strtoupper(trim((string) ($input['code'] ?? '')));
        $title = trim((string) ($input['title'] ?? ''));
        if ($code === '' || $title === '') {
            Response::jsonError('Kode dan judul section wajib diisi.', 400);
        }

        $isActive = !empty($input['is_active']) ? 1 : 0;
        $desc = trim((string) ($input['description'] ?? '')) ?: null;

        $stmt = $pdo->prepare(
            'UPDATE form_sections SET code = ?, title = ?, description = ?, is_active = ? WHERE id = ?'
        );
        $stmt->execute([mb_substr($code, 0, 10), $title, $desc, $isActive, $id]);

        Response::jsonSuccess(null, 'Section berhasil diperbarui.');
    }

    if ($method === 'DELETE') {
        $input = Response::getJsonInput();
        $id = (int) ($input['id'] ?? 0);
        if ($id <= 0) {
            Response::jsonError('ID section tidak valid.', 400);
        }

        $stmt = $pdo->prepare('DELETE FROM form_sections WHERE id = ?');
        $stmt->execute([$id]);
        Response::jsonSuccess(null, 'Section dan pertanyaannya berhasil dihapus.');
    }

    Response::jsonError('Method not allowed.', 405);
} catch (Throwable $e) {
    Response::jsonError('Kesalahan server: ' . $e->getMessage(), 500);
}
