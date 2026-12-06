<?php
require_once __DIR__ . '/../database.php';
require_once __DIR__ . '/../helpers.php';
require_once __DIR__ . '/../auth/middleware.php';

handleCors();
$user = requireAuth();
$method = strtoupper((string)($_SERVER['REQUEST_METHOD'] ?? 'GET'));

function adviceSanitize(string $html): string {
    $allowed = '<p><br><strong><b><em><i><u><h1><h2><h3><h4><h5><h6>'
        . '<ul><ol><li><blockquote><span><div><table><thead><tbody><tr><th><td>'
        . '<a><img><hr>';
    $clean = strip_tags($html, $allowed);
    $clean = preg_replace('/\s+on[a-zA-Z]+\s*=\s*(["\']).*?\1/i', '', $clean) ?? $clean;
    $clean = preg_replace('/\s+(?:href|src)\s*=\s*(["\'])javascript:[^"\']*\1/i', '', $clean) ?? $clean;
    $clean = preg_replace('/\sstyle\s*=\s*(["\']).*?\1/i', '', $clean) ?? $clean;
    return $clean;
}

try {
    $db = Database::getInstance();
    if ($method === 'GET') {
        if (filter_var(getParam('templates', false), FILTER_VALIDATE_BOOLEAN)) {
            if (!hasPermission($user, 'manage_patient_records')) errorResponse('Access denied.',403);
            $stmt = $db->prepare("SELECT * FROM patient_advice_templates WHERE status!='withdrawn' ORDER BY updated_at DESC");
            $stmt->execute();
            paginatedResponse($stmt->fetchAll(), count($stmt->fetchAll()), 1, 100);
        }
        $adviceId = (int)getParam('id', 0);
        $patientId = ($user['session_type'] ?? '') === 'patient'
            ? (int)($user['patient_id'] ?? 0)
            : (int)getParam('patient_id', 0);

        if ($adviceId > 0) {
            $stmt = $db->prepare('SELECT a.*, u.full_name AS author_name FROM patient_advice_assignments a LEFT JOIN users u ON u.id=a.created_by WHERE a.id=:id');
            $stmt->execute([':id'=>$adviceId]);
            $advice = $stmt->fetch();
            if (!$advice) errorResponse('Advice not found.', 404);
            if (($user['session_type'] ?? '') === 'patient') {
                if ((int)$advice['patient_id'] !== $patientId) errorResponse('Access denied.', 403);
                if ($advice['status'] !== 'published') errorResponse('Advice is not available.', 403);
            } else {
                requirePatientReadScope($user, (int)$advice['patient_id'], 'manage_patient_records');
            }
            successResponse($advice, 'Advice loaded');
        }

        if (($user['session_type'] ?? '') === 'patient') {
            if ($patientId < 1) errorResponse('Patient identity is required.', 403);
        } else {
            if (!hasPermission($user, 'manage_patient_records')) errorResponse('Access denied.', 403);
            if ($patientId < 1) errorResponse('Patient ID is required.', 422);
            requirePatientReadScope($user, $patientId, 'manage_patient_records');
        }

        $where = 'a.patient_id=:patient_id';
        $params = [':patient_id'=>$patientId];
        if (($user['session_type'] ?? '') === 'patient') {
            $where .= " AND a.status='published' AND (a.visible_from IS NULL OR a.visible_from<=NOW()) AND (a.expires_at IS NULL OR a.expires_at>=NOW())";
        }
        $stmt = $db->prepare("SELECT a.*, u.full_name AS author_name FROM patient_advice_assignments a LEFT JOIN users u ON u.id=a.created_by WHERE $where ORDER BY COALESCE(a.published_at,a.assigned_at,a.created_at) DESC");
        $stmt->execute($params);
        $items = $stmt->fetchAll();
        paginatedResponse($items, count($items), 1, 100);
    }

    requireMethod('POST');
    requireCsrfToken();
    requirePermission('manage_patient_records');
    $input = getJsonInput();
    $action = strtolower(trim((string)($input['action'] ?? 'create')));

    if ($action === 'template-save') {
        $title = trim((string)($input['title'] ?? ''));
        $content = trim((string)($input['content'] ?? ''));
        if ($title === '' || $content === '') throw new InvalidArgumentException('Template title and content are required.');
        $db->beginTransaction();
        $templateId = (int)($input['id'] ?? 0);
        $cleanContent = adviceSanitize($content);
        if ($templateId > 0) {
            $stmt = $db->prepare("UPDATE patient_advice_templates SET title=:title,category=:category,content=:content,updated_at=NOW() WHERE id=:id");
            $stmt->execute([':title'=>sanitizeString($title),':category'=>trim((string)($input['category'] ?? '')) ?: null,':content'=>$cleanContent,':id'=>$templateId]);
        } else {
            $stmt = $db->prepare("INSERT INTO patient_advice_templates (title,category,content,created_by,status) VALUES (:title,:category,:content,:created_by,'draft')");
            $stmt->execute([':title'=>sanitizeString($title),':category'=>trim((string)($input['category'] ?? '')) ?: null,':content'=>$cleanContent,':created_by'=>(int)$user['id']]);
            $templateId = (int)$db->lastInsertId();
        }
        logAudit((int)$user['id'],null,'advice_template_saved','advice_template',$templateId);
        $db->commit();
        successResponse(['id'=>$templateId],'Advice template saved');
    }

    if ($action === 'create') {
        $patientId = (int)($input['patient_id'] ?? 0);
        $title = trim((string)($input['title'] ?? ''));
        $content = trim((string)($input['content'] ?? ''));
        if ($patientId < 1 || $title === '' || $content === '') throw new InvalidArgumentException('Patient, title and advice content are required.');
        requirePatientScope($user, $patientId);
        $db->beginTransaction();
        $templateId = (int)($input['template_id'] ?? 0) ?: null;
        $status = 'draft';
        $cleanContent = adviceSanitize($content);
        $stmt = $db->prepare("INSERT INTO patient_advice_assignments
            (patient_id,template_id,title,content_snapshot,category,created_by,assigned_at,status,current_version)
            VALUES (:patient_id,:template_id,:title,:content,:category,:created_by,NOW(),'draft',1)");
        $stmt->execute([
            ':patient_id'=>$patientId, ':template_id'=>$templateId, ':title'=>sanitizeString($title),
            ':content'=>$cleanContent, ':category'=>trim((string)($input['category'] ?? '')) ?: null,
            ':created_by'=>(int)$user['id'],
        ]);
        $id = (int)$db->lastInsertId();
        $db->prepare("INSERT INTO patient_advice_revisions (advice_id,version,title,content_snapshot,category,changed_by,change_note)
            VALUES (:advice_id,1,:title,:content,:category,:changed_by,'Initial draft')")
            ->execute([':advice_id'=>$id,':title'=>sanitizeString($title),':content'=>$cleanContent,
                ':category'=>trim((string)($input['category'] ?? '')) ?: null,':changed_by'=>(int)$user['id']]);
        logAudit((int)$user['id'],$patientId,'advice_drafted','advice',$id);
        $db->commit();
        successResponse(['id'=>$id,'status'=>'draft'],'Advice draft created');
    }

    $id = (int)($input['id'] ?? 0);
    if ($id < 1) throw new InvalidArgumentException('Advice ID is required.');
    $get = $db->prepare('SELECT * FROM patient_advice_assignments WHERE id=:id');
    $get->execute([':id'=>$id]);
    $advice = $get->fetch();
    if (!$advice) throw new InvalidArgumentException('Advice not found.');
    requirePatientScope($user,(int)$advice['patient_id']);

    if ($action === 'withdraw') {
        $db->beginTransaction();
        $db->prepare("UPDATE patient_advice_assignments SET status='withdrawn',withdrawn_at=NOW(),updated_at=NOW() WHERE id=:id")
            ->execute([':id'=>$id]);
        logAudit((int)$user['id'],(int)$advice['patient_id'],'advice_withdrawn','advice',$id);
        $db->commit();
        successResponse(['id'=>$id,'status'=>'withdrawn'],'Advice withdrawn');
    }

    if ($action === 'publish') {
        if ((string)$advice['status'] === 'withdrawn') throw new InvalidArgumentException('Withdrawn advice cannot be published.');
        $db->beginTransaction();
        $db->prepare("UPDATE patient_advice_assignments SET status='published',published_at=COALESCE(published_at,NOW()),visible_from=COALESCE(visible_from,NOW()),updated_at=NOW() WHERE id=:id")
            ->execute([':id'=>$id]);
        logAudit((int)$user['id'],(int)$advice['patient_id'],'advice_published','advice',$id);
        $db->commit();
        successResponse(['id'=>$id,'status'=>'published'],'Advice published');
    }

    if ($action === 'update') {
        if ((string)$advice['status'] === 'withdrawn') throw new InvalidArgumentException('Withdrawn advice cannot be edited.');
        $title = trim((string)($input['title'] ?? $advice['title']));
        $content = trim((string)($input['content'] ?? $advice['content_snapshot']));
        if ($title === '' || $content === '') throw new InvalidArgumentException('Title and content are required.');
        $db->beginTransaction();
        $cleanContent = adviceSanitize($content);
        $version = (int)$advice['current_version'] + 1;
        $db->prepare("UPDATE patient_advice_assignments SET title=:title,content_snapshot=:content,category=:category,current_version=:version,updated_at=NOW() WHERE id=:id")
            ->execute([':title'=>sanitizeString($title),':content'=>$cleanContent,
                ':category'=>trim((string)($input['category'] ?? $advice['category'] ?? '')) ?: null,
                ':version'=>$version,':id'=>$id]);
        $db->prepare("INSERT INTO patient_advice_revisions (advice_id,version,title,content_snapshot,category,changed_by,change_note)
            VALUES (:advice_id,:version,:title,:content,:category,:changed_by,:note)")
            ->execute([':advice_id'=>$id,':version'=>$version,':title'=>sanitizeString($title),':content'=>$cleanContent,
                ':category'=>trim((string)($input['category'] ?? $advice['category'] ?? '')) ?: null,
                ':changed_by'=>(int)$user['id'],':note'=>trim((string)($input['change_note'] ?? 'Updated advice')) ?: null]);
        logAudit((int)$user['id'],(int)$advice['patient_id'],'advice_revised','advice',$id,null,['version'=>$version]);
        $db->commit();
        successResponse(['id'=>$id,'status'=>(string)$advice['status'],'version'=>$version],'Advice updated');
    }

    throw new InvalidArgumentException('Invalid advice action.');
} catch (InvalidArgumentException $e) {
    if (isset($db) && $db->inTransaction()) $db->rollBack();
    errorResponse($e->getMessage(),422);
} catch (Throwable $e) {
    if (isset($db) && $db->inTransaction()) $db->rollBack();
    error_log('Advice API error: '.$e->getMessage());
    errorResponse('Unable to process advice.',500);
}
