<?php
declare(strict_types=1);

/**
 * Quiz Controller - Quiz engine with scoring and feedback
 * @package CyberShield\Controllers
 */
class QuizController
{
    private Quiz $quizModel;
    private Module $moduleModel;
    private Progress $progressModel;

    public function __construct()
    {
        $this->quizModel = new Quiz();
        $this->moduleModel = new Module();
        $this->progressModel = new Progress();
    }

    /** Start/show quiz */
    public function start(string $slug): void
    {
        Auth::check();
        $userId = Auth::userId();
        $module = $this->moduleModel->findBySlug($slug);

        if (!$module) {
            Auth::setFlash('error', 'Module not found.');
            header('Location: ' . APP_URL . '/modules');
            exit;
        }

        // Check daily attempt limit
        $todayAttempts = $this->quizModel->getTodayAttemptCount($userId, (int) $module['id']);
        $attemptsRemaining = max(0, 3 - $todayAttempts);

        $progress = $this->progressModel->get($userId, (int) $module['id']);
        $questions = $this->quizModel->getQuestions((int) $module['id']);
        
        // Prepare questions with shuffled options
        $preparedQuestions = [];
        $questionIds = [];
        foreach ($questions as $q) {
            $options = $this->quizModel->getOptions((int) $q['id']);
            $q['options'] = $options;
            $preparedQuestions[] = $q;
            $questionIds[] = (int) $q['id'];
        }

        // Store question IDs in session
        $_SESSION['quiz_questions_' . $module['id']] = $questionIds;

        $csrfToken = Auth::csrfToken();
        $previousAttempts = $this->quizModel->getUserAttempts($userId, (int) $module['id']);
        $pageTitle = $module['title'] . ' - Quiz';
        require APP_ROOT . '/src/views/quiz/start.php';
    }

    /** Submit quiz answers */
    public function submit(string $slug): void
    {
        Auth::check();
        header('Content-Type: application/json');

        if (!Auth::validateCsrfToken($_POST['csrf_token'] ?? null)) {
            echo json_encode(['success' => false, 'message' => 'Invalid security token']);
            exit;
        }

        $userId = Auth::userId();
        $module = $this->moduleModel->findBySlug($slug);

        if (!$module) {
            echo json_encode(['success' => false, 'message' => 'Module not found']);
            exit;
        }

        $moduleId = (int) $module['id'];

        // Check daily attempt limit
        $todayAttempts = $this->quizModel->getTodayAttemptCount($userId, $moduleId);
        if ($todayAttempts >= 3) {
            echo json_encode(['success' => false, 'message' => 'Daily attempt limit reached (3). Try again tomorrow.']);
            exit;
        }

        // Validate question IDs from session
        $sessionKey = 'quiz_questions_' . $moduleId;
        $validQuestionIds = $_SESSION[$sessionKey] ?? [];

        $answers = $_POST['answers'] ?? [];
        if (!is_array($answers) || empty($answers)) {
            echo json_encode(['success' => false, 'message' => 'No answers submitted']);
            exit;
        }

        $correct = 0;
        $total = count($validQuestionIds);
        $feedback = [];

        foreach ($validQuestionIds as $questionId) {
            $question = $this->quizModel->getQuestionById($questionId);
            $correctOption = $this->quizModel->getCorrectOption($questionId);
            $selectedOptionId = isset($answers[$questionId]) ? Sanitizer::int($answers[$questionId]) : 0;
            $isCorrect = $selectedOptionId > 0 && $this->quizModel->isCorrectOption($selectedOptionId);

            if ($isCorrect) {
                $correct++;
            }

            $feedback[] = [
                'question' => $question['question_text'],
                'correct' => $isCorrect,
                'correct_answer' => $correctOption['option_text'] ?? '',
                'explanation' => $question['explanation'] ?? '',
            ];
        }

        $scorePercent = $total > 0 ? (int) round(($correct / $total) * 100) : 0;
        $passed = $scorePercent >= MIN_QUIZ_PASS_SCORE;

        // Record attempt
        $this->quizModel->recordAttempt($userId, $moduleId, $correct, $total, $passed);

        // Update progress
        if ($passed) {
            $this->progressModel->markQuizPassed($userId, $moduleId, $scorePercent);
            $userModel = new User();
            $userModel->addPoints($userId, (int) $module['points_reward']);
            $this->progressModel->checkBadges($userId);
        } else {
            $this->progressModel->updateBestScore($userId, $moduleId, $scorePercent);
        }

        // Clear session quiz data
        unset($_SESSION[$sessionKey]);

        echo json_encode([
            'success' => true,
            'passed' => $passed,
            'score' => $correct,
            'total' => $total,
            'percentage' => $scorePercent,
            'points_earned' => $passed ? (int) $module['points_reward'] : 0,
            'feedback' => $feedback,
        ]);
        exit;
    }
}
