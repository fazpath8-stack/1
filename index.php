<?php
$page_title = 'الرئيسية';
require_once 'includes/header.php';

// Get services from database
$db = getDB();
$stmt = $db->query("SELECT * FROM services WHERE isActive = 1 ORDER BY id LIMIT 8");
$services = $stmt->fetchAll();
?>

    <!-- Hero Section -->
    <section class="hero">
        <div class="container">
            <h2><?php echo t('landing.subtitle'); ?></h2>
            <p><?php echo t('landing.description'); ?></p>
            <div class="hero-actions">
                <a href="register.php?type=client" class="btn btn-primary btn-lg"><?php echo t('landing.cta.client'); ?></a>
                <a href="register.php?type=designer" class="btn btn-outline btn-lg"><?php echo t('landing.cta.designer'); ?></a>
            </div>
        </div>
    </section>

    <!-- Features Section -->
    <section class="features">
        <div class="container">
            <h3 class="section-title"><?php echo t('landing.features.title'); ?></h3>
            <div class="features-grid">
                <div class="feature-card">
                    <div class="feature-icon">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 3v4M3 5h4M6 17v4m-2-2h4m5-16l2.286 6.857L21 12l-5.714 2.143L13 21l-2.286-6.857L5 12l5.714-2.143L13 3z" />
                        </svg>
                    </div>
                    <h3><?php echo t('landing.feature1.title'); ?></h3>
                    <p><?php echo t('landing.feature1.desc'); ?></p>
                </div>
                <div class="feature-card">
                    <div class="feature-icon">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z" />
                        </svg>
                    </div>
                    <h3><?php echo t('landing.feature2.title'); ?></h3>
                    <p><?php echo t('landing.feature2.desc'); ?></p>
                </div>
                <div class="feature-card">
                    <div class="feature-icon">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                    </div>
                    <h3><?php echo t('landing.feature3.title'); ?></h3>
                    <p><?php echo t('landing.feature3.desc'); ?></p>
                </div>
            </div>
        </div>
    </section>

    <!-- Services Section -->
    <section class="services">
        <div class="container">
            <h3 class="section-title"><?php echo t('landing.services.title'); ?></h3>
            <div class="services-grid">
                <?php foreach ($services as $service): ?>
                    <div class="service-card" onclick="location.href='register.php'">
                        <h4><?php echo $lang === 'ar' ? $service['nameAr'] : $service['name']; ?></h4>
                        <p><?php echo $lang === 'ar' ? $service['descriptionAr'] : $service['description']; ?></p>
                        <div class="service-price">
                            <?php echo number_format($service['price'] / 100, 0); ?> <?php echo t('services.sar'); ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
            <div class="text-center mt-20">
                <a href="register.php" class="btn btn-primary btn-lg"><?php echo t('nav.register'); ?></a>
            </div>
        </div>
    </section>

<?php require_once 'includes/footer.php'; ?>
