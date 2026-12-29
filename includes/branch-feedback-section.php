<?php
$liveFeedbackBranchPage = basename((string) ($_SERVER['PHP_SELF'] ?? ''));
$liveFeedbackBranchSlug = preg_replace('/\.php$/', '', $liveFeedbackBranchPage);
$liveFeedbackItems = rl_branch_feedback_public($liveFeedbackBranchSlug, 3);

if (!$liveFeedbackItems) {
    return;
}
?>
<div class="feedback-grid feedback-grid-live" aria-live="polite">
  <?php foreach ($liveFeedbackItems as $feedbackItem): ?>
    <?php
    $feedbackName = trim((string) ($feedbackItem['customer_name'] ?? 'Customer'));
    $feedbackTitle = 'Verified Customer';
    if ((int) ($feedbackItem['rating'] ?? 0) >= 5) {
        $feedbackTitle = '5 Star Experience';
    } elseif ((int) ($feedbackItem['rating'] ?? 0) === 4) {
        $feedbackTitle = 'Highly Rated Visit';
    } elseif ((int) ($feedbackItem['rating'] ?? 0) === 3) {
        $feedbackTitle = 'Positive Branch Visit';
    }
    $feedbackInitial = strtoupper(substr($feedbackName, 0, 1));
    $feedbackDate = trim((string) ($feedbackItem['created_at'] ?? ''));
    ?>
    <article class="feedback-card feedback-card-live">
      <div class="feedback-card-top">
        <div class="feedback-avatar"><?php echo rl_h($feedbackInitial !== '' ? $feedbackInitial : 'C'); ?></div>
        <div>
          <h3><?php echo rl_h($feedbackTitle); ?></h3>
          <span class="feedback-meta"><?php echo rl_h($feedbackName); ?><?php if ($feedbackDate !== ''): ?> • <?php echo rl_h(date('M Y', strtotime($feedbackDate))); ?><?php endif; ?></span>
        </div>
      </div>
      <p>"<?php echo rl_h((string) ($feedbackItem['feedback_text'] ?? '')); ?>"</p>
      <div class="feedback-stars" aria-label="Rated <?php echo (int) ($feedbackItem['rating'] ?? 5); ?> out of 5 stars">
        <?php for ($starIndex = 1; $starIndex <= 5; $starIndex++): ?>
          <span class="feedback-star<?php echo $starIndex <= (int) ($feedbackItem['rating'] ?? 5) ? ' is-active' : ''; ?>">★</span>
        <?php endfor; ?>
      </div>
    </article>
  <?php endforeach; ?>
</div>
<style>
.branch-feedback-section .feedback-grid-live + .feedback-grid {
  display: none;
}

.feedback-card-live {
  position: relative;
}

.feedback-card-top {
  display: flex;
  align-items: center;
  gap: 14px;
  margin-bottom: 16px;
}

.feedback-avatar {
  width: 52px;
  height: 52px;
  border-radius: 50%;
  display: flex;
  align-items: center;
  justify-content: center;
  background: linear-gradient(135deg, #f6cf54, #D4CBC4);
  color: var(--primary);
  font-size: 20px;
  font-weight: 700;
  flex-shrink: 0;
}

.feedback-meta {
  display: block;
  color: #5a0336;
  font-size: 14px;
}

.feedback-stars {
  display: flex;
  gap: 4px;
  margin-top: 18px;
  color: rgba(122, 6, 73, 0.2);
  font-size: 18px;
}

.feedback-star.is-active {
  color: #d4a62a;
}
</style>
