<?php
// promise-detail.php

$team_members = [
  1 => [
    'name' => 'H.M.M IMTHIAS',
    'title' => 'CEO',
    'desc' => 'Guiding Ran Lanka with a vision for trust and innovation.',
    'img' => 'assets/images/Imthiyas.webp',
    'long_content' => '<h4 style="color:#7A0649;">About H.M.M IMTHIAS</h4><p>H.M.M IMTHIAS is the driving force behind Ran Lanka’s reputation for trust and innovation. With over two decades of experience in the gold and finance sector, he has built a company culture centered on transparency, customer care, and ethical business. H.M.M IMTHIAS is known for his hands-on leadership and his commitment to empowering both customers and staff.</p><h5 style="color:#7A0649;">My Promise</h5><p>"I promise to uphold the highest standards of integrity and customer care in every transaction. Your trust is my greatest asset, and I am committed to earning it every day."</p>'
  ],
  2 => [
    'name' => 'Nadeesha Fernando',
    'title' => 'Head of Operations',
    'desc' => 'Ensuring smooth, transparent, and efficient service at all branches.',
    'img' => 'assets/images/team/nadeesha.jpg',
    'long_content' => '<h4 style="color:#7A0649;">About Nadeesha Fernando</h4><p>Nadeesha Fernando ensures that every Ran Lanka branch delivers a seamless, transparent, and efficient experience. Her attention to detail and dedication to service excellence have made her a pillar of the company. Nadeesha is always looking for ways to improve processes and customer satisfaction.</p><h5 style="color:#7A0649;">My Promise</h5><p>"My commitment is to make your experience seamless and secure, every time you visit. I am always working to improve our service for you."</p>'
  ],
  3 => [
    'name' => 'Chamath Karunaratne',
    'title' => 'Senior Appraiser',
    'desc' => 'Expert in gold and diamond valuation.',
    'img' => 'assets/images/team/chamath.jpg',
    'long_content' => '<h4 style="color:#7A0649;">About Chamath Karunaratne</h4><p>Chamath Karunaratne brings over 15 years of expertise in gold and diamond appraisal. He is known for his accuracy, honesty, and willingness to explain every detail to customers, ensuring they feel confident and informed. Chamath’s approach is always customer-first, making sure you understand every step of the process.</p><h5 style="color:#7A0649;">My Promise</h5><p>"I guarantee honest, accurate appraisals and clear explanations for your peace of mind. Your valuables are always in safe hands with me."</p>'
  ],
  4 => [
    'name' => 'Ishara Jayasinghe',
    'title' => 'Customer Service Manager',
    'desc' => 'Dedicated to making every customer feel valued and informed.',
    'img' => 'assets/images/team/ishara.jpg',
    'long_content' => '<h4 style="color:#7A0649;">About Ishara Jayasinghe</h4><p>Ishara Jayasinghe is passionate about customer care and goes the extra mile to ensure every visitor feels welcome and respected. Her friendly approach and problem-solving skills have earned her praise from countless customers. Ishara believes that every customer deserves to feel heard and supported.</p><h5 style="color:#7A0649;">My Promise</h5><p>"I promise to listen, support, and ensure your satisfaction at every step. Your happiness is my priority."</p>'
  ],
];
$id = isset($_GET['id']) ? intval($_GET['id']) : 0;
$member = $team_members[$id] ?? null;
if (!$member) {
  header('Location: promises');
  exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= htmlspecialchars($member['name']) ?> - Promise | Ran Lanka</title>
  <link rel="stylesheet" href="assets/css/bootstrap.min.css">
  <link rel="stylesheet" href="assets/bootstrap-icons/bootstrap-icons.min.css">
  <link rel="stylesheet" href="assets/css/common.css">
  <link rel="stylesheet" href="assets/css/navbar.css?v=<?php echo filemtime(__DIR__ . '/assets/css/navbar.css'); ?>">
  <link rel="stylesheet" href="assets/css/promises.css">
  <link rel="stylesheet" href="assets/css/responsive.css?v=<?php echo filemtime(__DIR__ . '/assets/css/responsive.css'); ?>">
  <style>
    .promise-profile-card {
      background: #D4CBC4;
      border: 2.5px solid #7A0649;
      border-radius: 22px;
      box-shadow: 0 4px 24px rgba(122,6,73,0.10);
      padding: 2.5rem 2rem 2rem 2rem;
      margin: 0 auto 2.5rem auto;
      max-width: 700px;
    }
    .promise-profile-img {
      border: 4px solid #7A0649;
      width: 170px;
      height: 170px;
      object-fit: cover;
      margin-bottom: 1.2rem;
      box-shadow: 0 2px 12px rgba(122,6,73,0.10);
    }
    .promise-profile-name {
      color: #7A0649;
      font-weight: 700;
      font-size: 2.1rem;
      margin-bottom: 0.2rem;
    }
    .promise-profile-title {
      color: #6c757d;
      font-size: 1.1rem;
      margin-bottom: 1.1rem;
      font-weight: 500;
    }
    .promise-profile-content {
      background: #D4CBC4;
      border-radius: 14px;
      border: 1.5px solid #7A0649;
      padding: 1.5rem 1.2rem;
      margin-bottom: 0.5rem;
      font-size: 1.08rem;
    }
    @media (max-width: 767px) {
      .promise-profile-card { padding: 1.2rem 0.5rem; }
      .promise-profile-img { width: 120px; height: 120px; }
      .promise-profile-name { font-size: 1.3rem; }
    }
  </style>
</head>
<body>
<?php include 'includes/navbar.php'; ?>
<div class="container py-5">
  <div class="promise-profile-card text-center">
    <img src="<?= $member['img'] ?>" alt="<?= htmlspecialchars($member['name']) ?>" class="rounded-circle promise-profile-img">
    <div class="promise-profile-name"><?= htmlspecialchars($member['name']) ?></div>
    <div class="promise-profile-title"><?= htmlspecialchars($member['title']) ?></div>
    <div class="promise-profile-content mx-auto text-start">
      <?= $member['long_content'] ?>
    </div>
  </div>
</div>
<?php include 'includes/footer.php'; ?>
</body>
</html>
