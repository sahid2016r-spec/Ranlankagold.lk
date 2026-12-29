<?php
require_once __DIR__ . '/includes/app.php';

$meta = rl_page_meta('track', 'Track Your Gold Valuation Request | Ran Lanka', 'Track your gold valuation status or customer inquiry in real-time using your Ran Lanka request code.');
rl_track_event('page_view', 'track');

$trackCode = strtoupper(trim((string) ($_GET['code'] ?? '')));
$trackPhone = trim((string) ($_GET['phone'] ?? ''));
$trackResult = null;
$trackError = '';

if ($trackCode !== '') {
        try {
                $trackResult = rl_customer_inquiry_by_code($trackCode);
                if (!$trackResult) {
                        $trackError = 'No request found for this code. Please check and try again.';
                } else {
                        $savedPhone = preg_replace('/\D+/', '', (string) ($trackResult['phone'] ?? ''));
                        $inputPhone = preg_replace('/\D+/', '', $trackPhone);
                        if ($inputPhone === '' || $savedPhone === '' || $savedPhone !== $inputPhone) {
                                $trackResult = null;
                                $trackError = 'Phone number does not match this request code.';
                        }
                }
        } catch (Throwable $exception) {
                $trackError = 'Tracking service is unavailable right now. Please try again later.';
        }
}
?>
<!DOCTYPE html>
<html lang="en-LK">
<head>
    <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <?php include __DIR__ . '/includes/pwa-head.php'; ?>
    <title><?php echo rl_h($meta['title']); ?></title>
    <meta name="description" content="<?php echo rl_h($meta['description']); ?>">
    <?php if ($meta['canonical'] !== ''): ?><link rel="canonical" href="<?php echo rl_h(rtrim($meta['canonical'], '/')); ?>/track"><?php endif; ?>
    <meta name="robots" content="<?php echo rl_h($meta['robots']); ?>">
    <link rel="stylesheet" href="assets/css/bootstrap.min.css">
    <link rel="stylesheet" href="assets/bootstrap-icons/bootstrap-icons.min.css">
    <link rel="stylesheet" href="assets/css/common.css?v=20260410-6">
    <link rel="stylesheet" href="assets/css/navbar.css?v=<?php echo filemtime(__DIR__ . '/assets/css/navbar.css'); ?>">
    <link rel="stylesheet" href="assets/css/responsive.css?v=<?php echo filemtime(__DIR__ . '/assets/css/responsive.css'); ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        .track-request-section { padding: 92px 0 72px; background: linear-gradient(180deg, #D4CBC4 0%, #D4CBC4 100%); }
        .track-shell { max-width: 920px; margin: 0 auto; }
        .track-form-card,
        .track-result-card { background: #D4CBC4; border: 1px solid rgba(242, 201, 76, 0.32); border-radius: 24px; box-shadow: var(--shadow-sm); }
        .track-form-card { padding: 30px; margin-bottom: 24px; }
        .track-result-card { padding: 26px 30px; }
        .track-title h1 { font-size: 40px; margin-bottom: 10px; color: var(--primary); }
        .track-title p { margin-bottom: 28px; color: #5a0336; }
        .track-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 14px; }
        .track-field { display: flex; flex-direction: column; gap: 8px; }
        .track-field label { font-weight: 600; color: var(--primary); }
        .track-field input { border: 1px solid rgba(122, 6, 73, 0.16); border-radius: 12px; padding: 12px 14px; font-size: 15px; }
        .track-cta { margin-top: 16px; }
        .track-meta { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 14px; margin-top: 16px; }
        .track-meta-item { background: #D4CBC4; border: 1px solid rgba(242, 201, 76, 0.35); border-radius: 14px; padding: 12px 14px; }
        .track-meta-item span { display: block; font-size: 12px; color: #5a0336; text-transform: uppercase; letter-spacing: .04em; }
        .track-meta-item strong { font-size: 16px; color: var(--primary); }
        .track-status-badge { display: inline-flex; align-items: center; padding: 6px 12px; border-radius: 999px; font-size: 12px; font-weight: 700; text-transform: uppercase; letter-spacing: .05em; background: rgba(46, 125, 50, .12); color: #1b5e20; }
        .track-alert { border-radius: 14px; margin-bottom: 16px; }
        @media (max-width: 768px) {
            .track-request-section { padding: 76px 0 58px; }
            .track-title h1 { font-size: 30px; }
            .track-grid,
            .track-meta { grid-template-columns: 1fr; }
            .track-form-card,
            .track-result-card { padding: 22px; }
        }
    </style>
</head>
<body>
    <?php include 'includes/navbar.php'; ?>
    <main>
        <section class="track-request-section">
            <div class="container">
                <div class="track-shell">
                    <div class="track-title text-center">
                        <h1>Track Your Request</h1>
                        <p>Enter your request code and phone number to see the latest status of your valuation or customer inquiry.</p>
                    </div>

                    <div class="track-form-card">
                        <form action="track" method="get">
                            <div class="track-grid">
                                <div class="track-field">
                                    <label for="code">Request Code</label>
                                    <input id="code" name="code" type="text" maxlength="24" value="<?php echo rl_h($trackCode); ?>" placeholder="Example: RL-1A2B3C4D" required>
                                </div>
                                <div class="track-field">
                                    <label for="phone">Phone Number</label>
                                    <input id="phone" name="phone" type="text" maxlength="20" value="<?php echo rl_h($trackPhone); ?>" placeholder="Enter your phone number" required>
                                </div>
                            </div>
                            <div class="track-cta">
                                <button type="submit" class="btn btn-brand"><i class="bi bi-search"></i> Check Status</button>
                            </div>
                        </form>
                    </div>

                    <?php if ($trackError !== ''): ?>
                        <div class="alert alert-danger track-alert" role="alert"><?php echo rl_h($trackError); ?></div>
                    <?php endif; ?>

                    <?php if ($trackResult): ?>
                        <div class="track-result-card">
                            <h2 class="h4 mb-2">Request Found: <?php echo rl_h((string) $trackResult['inquiry_code']); ?></h2>
                            <p class="mb-2">Current Status: <span class="track-status-badge"><?php echo rl_h((string) $trackResult['status_label']); ?></span></p>
                            <div class="track-meta">
                                <div class="track-meta-item"><span>Customer</span><strong><?php echo rl_h((string) $trackResult['full_name']); ?></strong></div>
                                <div class="track-meta-item"><span>Service Type</span><strong><?php echo rl_h((string) $trackResult['service_type']); ?></strong></div>
                                <div class="track-meta-item"><span>Branch</span><strong><?php echo rl_h((string) $trackResult['branch_name']); ?></strong></div>
                                <div class="track-meta-item"><span>Submitted On</span><strong><?php echo rl_h(date('F j, Y g:i A', strtotime((string) $trackResult['created_at']))); ?></strong></div>
                            </div>
                            <?php if (!empty($trackResult['admin_note'])): ?>
                                <div class="alert alert-info mt-3 mb-0" role="status" aria-live="polite">
                                    <strong>Update from team:</strong> <?php echo rl_h((string) $trackResult['admin_note']); ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </section>
    </main>


    <?php include 'includes/footer.php'; ?>
    <script src="assets/js/bootstrap.bundle.min.js"></script>
</body>
</html>
