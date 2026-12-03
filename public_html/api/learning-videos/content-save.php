<?php
require_once __DIR__ . '/common.php';

handleCors();
requireMethod('POST');
learningVideoAdmin();
requireCsrfToken();
$input = getJsonInput();
$videoId = filter_var($input['video_id'] ?? null, FILTER_VALIDATE_INT);
$type = $input['type'] ?? '';
if (!$videoId || $videoId < 1 || !in_array($type, ['advice', 'instructions'], true)) {
    errorResponse('Invalid content request.', 422);
}

try {
    $db = Database::getInstance();
    $exists = $db->prepare('SELECT id FROM learning_videos WHERE id = :id AND deleted_at IS NULL');
    $exists->execute([':id' => $videoId]);
    if (!$exists->fetchColumn()) errorResponse('Video not found.', 404);

    $db->beginTransaction();
    if ($type === 'advice') {
        $title = mb_substr(trim((string) ($input['advice_title'] ?? '')), 0, 255) ?: null;
        $content = trim((string) ($input['advice_content'] ?? ''));
        if ($content === '' || mb_strlen($content) > 100000) errorResponse('Advice content is required.', 422);
        $db->prepare('DELETE FROM learning_video_advice WHERE video_id = :id')->execute([':id' => $videoId]);
        $stmt = $db->prepare('INSERT INTO learning_video_advice (video_id, advice_title, advice_content) VALUES (:video_id, :title, :content)');
        $stmt->execute([':video_id' => $videoId, ':title' => $title, ':content' => $content]);
    } else {
        $instructions = $input['instructions'] ?? [];
        if (!is_array($instructions)) errorResponse('Instructions must be a list.', 422);
        $db->prepare('DELETE FROM learning_video_instructions WHERE video_id = :id')->execute([':id' => $videoId]);
        $stmt = $db->prepare(
            'INSERT INTO learning_video_instructions '
            . '(video_id, instruction_title, instruction_content, display_order, is_important, timing) '
            . 'VALUES (:video_id, :title, :content, :position, :important, :timing)'
        );
        foreach (array_slice($instructions, 0, 100) as $position => $instruction) {
            if (!is_array($instruction)) continue;
            $content = trim((string) ($instruction['instruction_content'] ?? ''));
            if ($content === '' || mb_strlen($content) > 5000) continue;
            $stmt->execute([
                ':video_id' => $videoId,
                ':title' => mb_substr(trim((string) ($instruction['instruction_title'] ?? '')), 0, 255) ?: null,
                ':content' => $content,
                ':position' => (int) ($instruction['display_order'] ?? $position),
                ':important' => filter_var($instruction['is_important'] ?? false, FILTER_VALIDATE_BOOLEAN) ? 1 : 0,
                ':timing' => mb_substr(trim((string) ($instruction['timing'] ?? '')), 0, 255) ?: null,
            ]);
        }
    }
    $db->commit();
    successResponse(['video_id' => $videoId], 'Video content saved');
} catch (Throwable $e) {
    if (isset($db) && $db->inTransaction()) $db->rollBack();
    error_log('Learning video content save error: ' . $e->getMessage());
    errorResponse('Could not save video content.', 500);
}
