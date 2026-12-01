<?php
require_once __DIR__ . '/../../config_loader.php';
require_once __DIR__ . '/../../helpers.php';
require_once __DIR__ . '/../../auth/middleware.php';

handleCors();
requireMethod('POST');
$user = requireAuth();
requireCsrfToken();
$input = getJsonInput();
$quizId = filter_var($input['quiz_id'] ?? getParam('id'), FILTER_VALIDATE_INT);
if ($quizId === false || $quizId < 1) errorResponse('Invalid quiz ID.', 422);
$answers = $input['answers'] ?? null;
if (!is_array($answers)) errorResponse('Answers must be submitted as an object or array.', 422);
$timeTaken = filter_var($input['time_taken_seconds'] ?? 0, FILTER_VALIDATE_INT);
if ($timeTaken === false || $timeTaken < 0) $timeTaken = 0;

try {
    $db = Database::getInstance();
    $studentStmt = $db->prepare('SELECT id, status FROM classroom_students WHERE user_id = :user_id LIMIT 1');
    $studentStmt->execute([':user_id' => $user['id']]);
    $student = $studentStmt->fetch(PDO::FETCH_ASSOC);
    if (!$student || $student['status'] !== 'approved') errorResponse('An approved student profile is required.', 403);
    $classroomStudentId = (int) $student['id'];

    $quizStmt = $db->prepare(
        'SELECT q.*, c.id AS course_id '
        . 'FROM classroom_quizzes q '
        . 'JOIN classroom_courses c ON c.id = q.course_id '
        . 'WHERE q.id = :id LIMIT 1'
    );
    $quizStmt->execute([':id' => $quizId]);
    $quiz = $quizStmt->fetch(PDO::FETCH_ASSOC);
    if (!$quiz) errorResponse('Quiz not found.', 404);
    if ((int) $quiz['is_published'] !== 1) errorResponse('This quiz is not available.', 403);

    $enrollmentStmt = $db->prepare(
        "SELECT id FROM classroom_enrollments WHERE student_id = :student AND course_id = :course AND status IN ('enrolled','completed') LIMIT 1"
    );
    $enrollmentStmt->execute([':student' => $classroomStudentId, ':course' => $quiz['course_id']]);
    if (!$enrollmentStmt->fetchColumn()) errorResponse('You are not enrolled in this course.', 403);

    $attemptStmt = $db->prepare('SELECT COUNT(*) FROM classroom_quiz_attempts WHERE quiz_id = :quiz AND student_id = :student');
    $attemptStmt->execute([':quiz' => $quizId, ':student' => $classroomStudentId]);
    if ((int) $attemptStmt->fetchColumn() >= (int) $quiz['attempts_allowed']) {
        errorResponse('You have reached the maximum number of quiz attempts.', 422);
    }

    $questionsStmt = $db->prepare(
        'SELECT qq.id, qq.points, qq.explanation, qq.explanation_bn '
        . 'FROM classroom_quiz_questions qq WHERE qq.quiz_id = :quiz ORDER BY qq.order_index ASC'
    );
    $questionsStmt->execute([':quiz' => $quizId]);
    $questions = $questionsStmt->fetchAll(PDO::FETCH_ASSOC);
    if (!$questions) errorResponse('This quiz has no questions.', 422);

    $db->beginTransaction();
    $totalPossible = 0;
    $earnedPoints = 0;
    $feedback = [];
    $answerRows = [];

    foreach ($questions as $question) {
        $questionId = (int) $question['id'];
        $points = (int) $question['points'];
        $totalPossible += $points;
        $selected = isset($answers[$questionId]) ? (int) $answers[$questionId]
            : (isset($answers[(string) $questionId]) ? (int) $answers[(string) $questionId] : 0);

        $optionStmt = $db->prepare(
            'SELECT id, is_correct FROM classroom_quiz_options WHERE id = :option AND question_id = :question LIMIT 1'
        );
        $optionStmt->execute([':option' => $selected, ':question' => $questionId]);
        $selectedOption = $optionStmt->fetch(PDO::FETCH_ASSOC);
        $isCorrect = $selectedOption && (int) $selectedOption['is_correct'] === 1;
        if ($isCorrect) $earnedPoints += $points;
        $answerRows[] = [$questionId, $selected > 0 ? $selected : null, $isCorrect ? 1 : 0];
        if ((int) $quiz['show_explanations'] === 1) {
            $feedback[] = [
                'question_id' => $questionId,
                'is_correct' => $isCorrect,
                'explanation' => $question['explanation'] ?: null,
                'explanation_bn' => $question['explanation_bn'] ?: null,
            ];
        }
    }

    $percentage = $totalPossible > 0 ? round(($earnedPoints / $totalPossible) * 100, 2) : 0.00;
    $passed = $percentage >= (float) $quiz['passing_score'];
    $attemptInsert = $db->prepare(
        'INSERT INTO classroom_quiz_attempts '
        . '(student_id,quiz_id,score,percentage,passed,started_at,submitted_at,time_taken_seconds,ip_address,user_agent) '
        . 'VALUES (:student,:quiz,:score,:percentage,:passed,CURRENT_TIMESTAMP,CURRENT_TIMESTAMP,:time,:ip,:agent)'
    );
    $attemptInsert->execute([
        ':student' => $classroomStudentId,
        ':quiz' => $quizId,
        ':score' => $earnedPoints,
        ':percentage' => $percentage,
        ':passed' => $passed ? 1 : 0,
        ':time' => $timeTaken,
        ':ip' => $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1',
        ':agent' => $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown',
    ]);
    $attemptId = (int) $db->lastInsertId();

    $answerInsert = $db->prepare(
        'INSERT INTO classroom_quiz_student_answers '
        . '(attempt_id,question_id,selected_option_id,is_correct,answered_at) '
        . 'VALUES (:attempt,:question,:option,:correct,CURRENT_TIMESTAMP)'
    );
    foreach ($answerRows as [$questionId, $selectedOptionId, $isCorrect]) {
        $answerInsert->execute([
            ':attempt' => $attemptId,
            ':question' => $questionId,
            ':option' => $selectedOptionId,
            ':correct' => $isCorrect,
        ]);
    }

    $db->commit();
    logAudit((int) $user['id'], null, 'quiz_submit', 'classroom_quiz', $quizId, null, [
        'attempt_id' => $attemptId, 'percentage' => $percentage, 'passed' => $passed,
    ]);
    successResponse([
        'attempt_id' => $attemptId,
        'score' => $earnedPoints,
        'percentage' => $percentage,
        'passed' => $passed,
        'total_possible' => $totalPossible,
        'feedback' => (int) $quiz['show_explanations'] === 1 ? $feedback : [],
    ], 'Quiz submitted successfully');
} catch (Throwable $e) {
    if (isset($db) && $db->inTransaction()) $db->rollBack();
    error_log('Quiz submit error: ' . $e->getMessage());
    errorResponse('Failed to submit quiz.', 500);
}
