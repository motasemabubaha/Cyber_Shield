<?php declare(strict_types=1); ?>
<?php require APP_ROOT . '/src/views/layout/header.php'; ?>
<div class="quiz-container">
    <div class="breadcrumb">
        <a href="<?= APP_URL ?>/modules">Modules</a>
        <span class="separator">›</span>
        <a href="<?= APP_URL ?>/module/<?= Sanitizer::html($module['slug']) ?>"><?= Sanitizer::html($module['title']) ?></a>
        <span class="separator">›</span>
        <span>Quiz</span>
    </div>

    <?php if ($attemptsRemaining <= 0): ?>
    <div class="alert alert-warning">You've used all 3 attempts for today. Come back tomorrow!</div>
    <?php endif; ?>

    <?php if (!empty($previousAttempts)): ?>
    <div class="quiz-history">
        <h3>Previous Attempts</h3>
        <div class="attempts-list">
            <?php foreach (array_slice($previousAttempts, 0, 5) as $attempt): ?>
            <div class="attempt-row <?= $attempt['passed'] ? 'passed' : 'failed' ?>">
                <span><?= $attempt['passed'] ? '✅' : '❌' ?></span>
                <span><?= $attempt['score'] ?>/<?= $attempt['total_questions'] ?></span>
                <span class="text-muted"><?= date('M j, g:i A', strtotime($attempt['attempted_at'])) ?></span>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endif; ?>

    <?php if ($attemptsRemaining > 0 && !empty($preparedQuestions)): ?>
    <div class="quiz-info">
        <h2>📝 <?= Sanitizer::html($module['title']) ?> Quiz</h2>
        <p class="text-muted"><?= count($preparedQuestions) ?> questions · Pass mark: <?= MIN_QUIZ_PASS_SCORE ?>% · Attempts today: <?= $attemptsRemaining ?> remaining</p>
    </div>

    <form id="quizForm" class="quiz-form">
        <input type="hidden" name="csrf_token" value="<?= $csrfToken ?>">

        <?php foreach ($preparedQuestions as $qi => $q): ?>
        <div class="quiz-question" id="question-<?= $qi ?>" style="<?= $qi > 0 ? 'display:none;' : '' ?>">
            <div class="question-progress">Question <?= $qi + 1 ?> of <?= count($preparedQuestions) ?></div>
            <div class="question-progress-bar"><div class="question-progress-fill" style="width:<?= round((($qi + 1) / count($preparedQuestions)) * 100) ?>%"></div></div>
            <h3 class="question-text"><?= Sanitizer::html($q['question_text']) ?></h3>
            <div class="options-list">
                <?php foreach ($q['options'] as $opt): ?>
                <label class="option-label" id="option-<?= $opt['id'] ?>">
                    <input type="radio" name="answers[<?= $q['id'] ?>]" value="<?= $opt['id'] ?>">
                    <span class="option-text"><?= Sanitizer::html($opt['option_text']) ?></span>
                </label>
                <?php endforeach; ?>
            </div>
            <div class="question-nav">
                <?php if ($qi > 0): ?>
                <button type="button" class="btn btn-outline btn-sm" onclick="showQuestion(<?= $qi - 1 ?>)">← Previous</button>
                <?php endif; ?>
                <?php if ($qi < count($preparedQuestions) - 1): ?>
                <button type="button" class="btn btn-accent btn-sm" onclick="showQuestion(<?= $qi + 1 ?>)">Next →</button>
                <?php else: ?>
                <button type="button" class="btn btn-primary btn-sm" id="submitQuizBtn" onclick="submitQuiz()">Submit Quiz</button>
                <?php endif; ?>
            </div>
        </div>
        <?php endforeach; ?>
    </form>
    <?php endif; ?>

    <!-- Results Modal -->
    <div class="quiz-result-modal" id="quizResultModal" style="display:none;">
        <div class="result-card">
            <div class="result-icon" id="resultIcon"></div>
            <h2 id="resultTitle"></h2>
            <div class="result-score" id="resultScore"></div>
            <div class="result-points" id="resultPoints"></div>
            <div class="result-feedback" id="resultFeedback"></div>
            <div class="result-actions">
                <a href="<?= APP_URL ?>/module/<?= Sanitizer::html($module['slug']) ?>/quiz" class="btn btn-outline">Retake Quiz</a>
                <a href="<?= APP_URL ?>/modules" class="btn btn-primary">Back to Modules</a>
            </div>
        </div>
    </div>
</div>

<script>
function showQuestion(idx) {
    document.querySelectorAll('.quiz-question').forEach(q => q.style.display = 'none');
    const q = document.getElementById('question-' + idx);
    if (q) q.style.display = 'block';
}

function submitQuiz() {
    const btn = document.getElementById('submitQuizBtn');
    btn.disabled = true;
    btn.textContent = '⏳ Submitting...';
    
    const form = document.getElementById('quizForm');
    const formData = new FormData(form);
    
    fetch('<?= APP_URL ?>/module/<?= Sanitizer::html($module['slug']) ?>/quiz', {
        method: 'POST',
        body: formData
    })
    .then(r => r.json())
    .then(data => {
        if (data.success) {
            showResults(data);
        } else {
            showToast('error', data.message || 'Submission failed');
            btn.disabled = false;
            btn.textContent = 'Submit Quiz';
        }
    })
    .catch(err => {
        showToast('error', 'Network error');
        btn.disabled = false;
        btn.textContent = 'Submit Quiz';
    });
}

function showResults(data) {
    document.querySelector('.quiz-form').style.display = 'none';
    document.querySelector('.quiz-info').style.display = 'none';
    const modal = document.getElementById('quizResultModal');
    modal.style.display = 'block';
    
    document.getElementById('resultIcon').textContent = data.passed ? '🎉' : '📚';
    document.getElementById('resultTitle').textContent = data.passed ? 'Quiz Passed!' : 'Keep Learning!';
    document.getElementById('resultScore').innerHTML = '<span class="score-big">' + data.score + '/' + data.total + '</span><br><span class="score-pct">' + data.percentage + '%</span>';
    document.getElementById('resultPoints').textContent = data.points_earned > 0 ? '+' + data.points_earned + ' points earned!' : 'Score ' + <?= MIN_QUIZ_PASS_SCORE ?> + '% or higher to pass.';
    
    let feedbackHtml = '';
    data.feedback.forEach((fb, i) => {
        feedbackHtml += '<div class="feedback-item ' + (fb.correct ? 'correct' : 'incorrect') + '">';
        feedbackHtml += '<div class="fb-header">' + (fb.correct ? '✅' : '❌') + ' Q' + (i+1) + ': ' + escapeHtml(fb.question) + '</div>';
        if (!fb.correct) feedbackHtml += '<div class="fb-answer">Correct: ' + escapeHtml(fb.correct_answer) + '</div>';
        if (fb.explanation) feedbackHtml += '<div class="fb-explain">💡 ' + escapeHtml(fb.explanation) + '</div>';
        feedbackHtml += '</div>';
    });
    document.getElementById('resultFeedback').innerHTML = feedbackHtml;
}

function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}
</script>
<?php require APP_ROOT . '/src/views/layout/footer.php'; ?>
