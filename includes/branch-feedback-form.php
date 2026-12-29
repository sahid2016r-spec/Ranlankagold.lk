<?php
$feedbackStatus = trim((string) ($_GET['feedback_status'] ?? ''));
$feedbackBranchPage = basename((string) ($_SERVER['PHP_SELF'] ?? ''));
$feedbackBranchSlug = preg_replace('/\.php$/', '', $feedbackBranchPage);
$feedbackBranchName = ucwords(str_replace('-', ' ', str_replace('-branch', '', $feedbackBranchSlug))) . ' Branch';
?>

<section class="branch-feedback-submit-section" id="feedback-form">
  <div class="container">
    <div class="branch-feedback-submit-card">
      <div class="branch-feedback-submit-head">
        <span class="feedback-badge">Share Your Experience</span>
        <h3>Submit Your Feedback for <?php echo rl_h($feedbackBranchName); ?></h3>
        <p>Your feedback helps us improve branch service quality and response speed.</p>
      </div>

      <?php if ($feedbackStatus === 'success'): ?>
        <div class="alert alert-success mb-3" role="status" aria-live="polite">Thank you. Your feedback has been submitted successfully.</div>
      <?php elseif ($feedbackStatus === 'error'): ?>
        <div class="alert alert-danger mb-3" role="alert">Feedback submission failed. Please check your details and try again.</div>
      <?php endif; ?>

      <form action="submit-branch-feedback.php" method="post" class="branch-feedback-submit-form">
        <?php echo rl_csrf_field(); ?>
        <input type="hidden" name="redirect" value="<?php echo rl_h($feedbackBranchPage); ?>">
        <input type="hidden" name="branch_slug" value="<?php echo rl_h($feedbackBranchSlug); ?>">
        <input type="hidden" name="branch_name" value="<?php echo rl_h($feedbackBranchName); ?>">

        <div class="branch-feedback-form-grid">
          <div class="branch-feedback-field">
            <label for="branchFeedbackName">Your Name</label>
            <input id="branchFeedbackName" type="text" name="customer_name" maxlength="150" required>
          </div>
          <div class="branch-feedback-field">
            <label for="branchFeedbackPhone">Phone Number</label>
            <input id="branchFeedbackPhone" type="text" name="customer_phone" maxlength="20" required>
          </div>
        </div>

        <div class="branch-feedback-form-grid branch-feedback-form-grid-narrow">
          <div class="branch-feedback-field">
            <label for="branchFeedbackRating">Rating</label>
            <select id="branchFeedbackRating" name="rating" required>
              <option value="5">5 - Excellent</option>
              <option value="4">4 - Very Good</option>
              <option value="3">3 - Good</option>
              <option value="2">2 - Needs Improvement</option>
              <option value="1">1 - Poor</option>
            </select>
          </div>
        </div>

        <div class="branch-feedback-field">
          <label for="branchFeedbackText">Feedback</label>
          <textarea id="branchFeedbackText" name="feedback_text" rows="4" minlength="8" maxlength="1200" required></textarea>
        </div>

        <button type="submit" class="btn btn-brand">Submit Feedback</button>
      </form>
    </div>
  </div>
</section>


