<?php
require_once __DIR__ . '/app/bootstrap.php';

use App\Core\Database;
use App\Core\Csrf;
use App\Core\Validator;
use App\Services\NotificationService;

$contactSent = false;
$contactError = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['home_contact_form'] ?? '') === '1') {
    Csrf::requireValid();
    $contactName = trim($_POST['contact_name'] ?? '');
    $contactMobile = Validator::normalizeMobile($_POST['contact_mobile'] ?? '');
    $contactEmail = trim($_POST['contact_email'] ?? '');
    $contactMessage = trim($_POST['contact_message'] ?? '');

    if ($contactName === '' || $contactMessage === '') {
        $contactError = 'Please enter your name and message.';
    } elseif (!Validator::isIndianMobile($contactMobile)) {
        $contactError = 'Please enter a valid 10-digit Indian mobile number.';
    } elseif ($contactEmail !== '' && !Validator::isValidEmail($contactEmail)) {
        $contactError = 'Please enter a valid email address.';
    } else {
        $contactDb = Database::pdo();
        $contactStmt = $contactDb->prepare("INSERT INTO contact_messages (name, mobile, email, message) VALUES (?, ?, ?, ?)");
        $contactStmt->execute([$contactName, $contactMobile, $contactEmail ?: null, $contactMessage]);
        NotificationService::create('admin', 'contact_message', "New Contact Message from $contactName", "$contactMobile: " . mb_substr($contactMessage, 0, 80), 'messages.php');
        $contactSent = true;
    }
}

$pdo = Database::pdo();
$banners = $pdo->query("SELECT * FROM banners WHERE is_active = 1 ORDER BY display_order ASC")->fetchAll();
$categories = $pdo->query("SELECT * FROM service_categories WHERE is_active = 1 ORDER BY display_order ASC")->fetchAll();
$services = $pdo->query("SELECT s.*, sc.name AS cat_name FROM services s JOIN service_categories sc ON sc.id = s.category_id WHERE s.is_published = 1 AND s.deleted_at IS NULL ORDER BY s.is_featured DESC, s.display_order ASC LIMIT 8")->fetchAll();
$doctors = $pdo->query("SELECT * FROM doctors WHERE is_published = 1 AND is_active = 1 ORDER BY display_order ASC")->fetchAll();
$publicStaff = $pdo->query("SELECT * FROM staff WHERE show_on_website = 1 AND is_active = 1 AND deleted_at IS NULL ORDER BY display_order ASC")->fetchAll();
$allServicesForQuick = $pdo->query("SELECT id, name, original_price, offer_price, show_offer_price, is_published FROM services WHERE deleted_at IS NULL ORDER BY is_published DESC, display_order ASC")->fetchAll();

$docMode = get_setting('doctors_display_mode', 'grid');
$instantEnabled = get_setting('instant_booking_enabled', '1') === '1';
$phone = get_setting('phone_primary', '9835455204');
$whatsapp = get_setting('whatsapp_number', '919835455204');
$hours = get_setting('opening_hours', '9:00 AM – 9:00 PM');
$mapsUrl = get_setting('maps_url', 'https://www.google.com/maps/place/Prakash+Digital+X-Ray+%26+Ultrasound/@25.5782826,85.0788108');

$pageTitle = get_setting('business_name', 'Prakash Digital X-Ray & Ultrasound') . ' — Phulwari Sharif, Patna';
$activeNav = 'home';
require __DIR__ . '/app/Views/layout_header.php';
?>

<!-- LIGHT FUTURISTIC MEDICAL HERO -->
<section class="py-3 py-md-4">
  <div class="container">
    <div id="prxHeroCarousel" class="carousel slide prx-hero-light prx-home-hero" data-bs-ride="carousel">
      <div class="carousel-inner">
        <?php if (empty($banners)): ?>
          <div class="carousel-item active p-4 p-lg-5">
            <div class="row align-items-center g-4">
              <div class="col-lg-7">
                <span class="prx-hero-badge-light mb-3"><i data-lucide="shield-check" style="width:16px;height:16px"></i>Phulwari Sharif, Patna</span>
                <h1 class="display-5 fw-extrabold mb-3" style="color:var(--prx-dark);">On a Pursuit of<br>Better Medicine</h1>
                <p class="lead text-muted mb-4">Advanced Digital X-Ray, Ultrasound, CT Scan &amp; Pathology services with attentive care, accurate imaging and secure online reports.</p>
                <div class="d-flex flex-wrap gap-3">
                  <a href="<?= e(base_url('book.php')) ?>" class="btn btn-prx-primary px-4 py-2">Book Appointment &rarr;</a>
                  <a href="<?= e(base_url('check-report.php')) ?>" class="btn btn-prx-glass px-4 py-2">Check Report &rarr;</a>
                </div>
              </div>
              <div class="col-lg-5 text-center">
                <img src="<?= e(base_url('assets/images/hero-diagnostic.svg')) ?>" alt="Diagnostic Imaging" class="img-fluid" style="max-height:310px;">
              </div>
            </div>
          </div>
        <?php else: ?>
          <?php foreach ($banners as $idx => $b): ?>
            <div class="carousel-item <?= $idx === 0 ? 'active' : '' ?> p-4 p-lg-5">
              <div class="row align-items-center g-4">
                <div class="col-lg-7">
                  <?php if (!empty($b['badge_text'])): ?>
                    <span class="prx-hero-badge-light mb-3"><i data-lucide="sparkles" style="width:15px;height:15px"></i><?= e($b['badge_text']) ?></span>
                  <?php endif; ?>
                  <h1 class="display-5 fw-bold mb-3" style="color:var(--prx-dark);"><?= e($b['title']) ?></h1>
                  <p class="fs-5 text-muted mb-4"><?= e($b['subtitle']) ?></p>
                  <div class="d-flex flex-wrap gap-3">
                    <a href="<?= e(base_url($b['cta_primary_link'] ?: 'book.php')) ?>" class="btn btn-prx-primary px-4 py-2"><?= e($b['cta_primary_text'] ?: 'Book Appointment') ?> &rarr;</a>
                    <a href="<?= e(base_url($b['cta_secondary_link'] ?: 'check-report.php')) ?>" class="btn btn-prx-glass px-4 py-2"><?= e($b['cta_secondary_text'] ?: 'Check Report') ?> &rarr;</a>
                  </div>
                </div>
                <div class="col-lg-5 text-center">
                  <?php $imgSrc = !empty($b['image_path']) ? base_url($b['image_path']) : base_url('assets/images/hero-diagnostic.svg'); ?>
                  <img src="<?= e($imgSrc) ?>" alt="<?= e($b['title']) ?>" class="img-fluid rounded-4" style="max-height:310px; object-fit:cover;">
                </div>
              </div>
            </div>
          <?php endforeach; ?>
        <?php endif; ?>
      </div>
      <?php if (count($banners) > 1): ?>
        <button class="carousel-control-prev" type="button" data-bs-target="#prxHeroCarousel" data-bs-slide="prev" style="width:44px;"><span class="carousel-control-prev-icon bg-primary rounded-circle p-2"></span></button>
        <button class="carousel-control-next" type="button" data-bs-target="#prxHeroCarousel" data-bs-slide="next" style="width:44px;"><span class="carousel-control-next-icon bg-primary rounded-circle p-2"></span></button>
      <?php endif; ?>
    </div>

    <!-- 4 FLOATING 3D QUICK-FEATURE PILLS (Reference Image Style) -->
    <div class="row g-3 mt-3">
      <div class="col-6 col-lg-3">
        <a href="<?= e(base_url('services.php?category=digital-x-ray')) ?>" class="prx-quick-pill text-decoration-none">
          <div class="prx-icon-box flex-shrink-0"><i data-lucide="scan" style="width:22px;height:22px"></i></div>
          <div><div class="fw-bold text-dark small">Digital X-Ray</div><div class="text-muted" style="font-size:12px;">High-Res Imaging</div></div>
        </a>
      </div>
      <div class="col-6 col-lg-3">
        <a href="<?= e(base_url('services.php?category=ultrasound')) ?>" class="prx-quick-pill text-decoration-none">
          <div class="prx-icon-box flex-shrink-0"><i data-lucide="waves" style="width:22px;height:22px"></i></div>
          <div><div class="fw-bold text-dark small">Ultrasound</div><div class="text-muted" style="font-size:12px;">Sonography &amp; Doppler</div></div>
        </a>
      </div>
      <div class="col-6 col-lg-3">
        <a href="<?= e(base_url('services.php?category=ct-scan')) ?>" class="prx-quick-pill text-decoration-none">
          <div class="prx-icon-box flex-shrink-0"><i data-lucide="cpu" style="width:22px;height:22px"></i></div>
          <div><div class="fw-bold text-dark small">CT Scan &amp; Path</div><div class="text-muted" style="font-size:12px;">Complete Diagnostics</div></div>
        </a>
      </div>
      <div class="col-6 col-lg-3">
        <a href="<?= e(base_url('check-report.php')) ?>" class="prx-quick-pill text-decoration-none">
          <div class="prx-icon-box flex-shrink-0"><i data-lucide="clock" style="width:22px;height:22px"></i></div>
          <div><div class="fw-bold text-dark small"><?= e($hours) ?></div><div class="text-muted" style="font-size:12px;">Online Report Portal</div></div>
        </a>
      </div>
    </div>

    <!-- QUICK APPOINTMENT BAR -->
    <div class="prx-quick-book p-3 p-md-4 mt-4">
      <form action="<?= e(base_url('book.php')) ?>" method="get" class="row g-3 align-items-end">
        <div class="col-md-4">
          <label class="form-label small fw-semibold text-muted mb-1">Select Diagnostic Service</label>
          <select name="service_id" class="form-select">
            <option value="">Choose test / scan...</option>
            <?php foreach ($allServicesForQuick as $qs): ?>
              <?php
                $p = ($qs['show_offer_price'] && $qs['offer_price'] > 0) ? $qs['offer_price'] : $qs['original_price'];
                $label = $qs['name'] . ($qs['is_published'] ? ' — ' . format_inr($p) : ' (Price at Centre)');
              ?>
              <option value="<?= (int) $qs['id'] ?>"><?= e($label) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-md-3">
          <label class="form-label small fw-semibold text-muted mb-1">Preferred Date</label>
          <input type="date" name="date" class="form-control" min="<?= date('Y-m-d') ?>" value="<?= date('Y-m-d') ?>">
        </div>
        <div class="col-md-2">
          <?php if ($instantEnabled): ?>
            <div class="form-check mb-2">
              <input class="form-check-input" type="checkbox" name="instant" value="1" id="quickInstant">
              <label class="form-check-label small fw-semibold" for="quickInstant">At Centre Now</label>
            </div>
          <?php else: ?>
            <span class="small text-muted d-block mb-2"><?= e($hours) ?></span>
          <?php endif; ?>
        </div>
        <div class="col-md-3">
          <button type="submit" class="btn btn-prx-primary w-100 py-2">BOOK APPOINTMENT &rarr;</button>
        </div>
      </form>
    </div>
  </div>
</section>

<!-- OUR SERVICES -->
<section class="py-5">
  <div class="container">
    <div class="d-flex justify-content-between align-items-end flex-wrap gap-2 mb-4">
      <div>
        <span class="badge bg-primary-subtle text-primary rounded-pill px-3 py-2 mb-2">Our Services</span>
        <h2 class="fw-bold mb-1">Advanced Care for Accurate Diagnosis</h2>
        <p class="text-muted mb-0">CT Scan, Ultrasound, Digital X-Ray &amp; Pathology with owner-approved transparent pricing.</p>
      </div>
      <a href="<?= e(base_url('services.php')) ?>" class="btn btn-prx-glass btn-sm px-4">View All &rarr;</a>
    </div>

    <?php if (!empty($services)): ?>
      <div class="row g-4">
        <?php foreach ($services as $i => $svc): ?>
          <?php $isFeat = ($i === 1); ?>
          <div class="col-sm-6 col-lg-3">
            <div class="prx-card <?= $isFeat ? 'prx-card-featured' : '' ?> p-4 h-100 d-flex flex-column">
              <div class="d-flex justify-content-between align-items-start mb-3">
                <div class="prx-icon-box <?= $isFeat ? 'bg-white text-primary' : '' ?>">
                  <i data-lucide="<?= e($svc['icon'] ?: 'activity') ?>" style="width:22px;height:22px"></i>
                </div>
                <span class="badge <?= $isFeat ? 'bg-white text-primary' : 'bg-light text-primary' ?> rounded-pill"><?= e($svc['cat_name']) ?></span>
              </div>
              <h5 class="fw-bold mb-2"><?= e($svc['name']) ?></h5>
              <p class="small text-muted flex-grow-1"><?= e($svc['short_description']) ?></p>
              <div class="mb-3">
                <?php if ($svc['is_price_approved']): ?>
                  <?php if ($svc['show_offer_price'] && $svc['offer_price'] > 0): ?>
                    <span class="fs-5 fw-bold"><?= format_inr($svc['offer_price']) ?></span>
                    <?php if ($svc['show_original_price'] && $svc['original_price'] > $svc['offer_price']): ?>
                      <span class="small text-decoration-line-through opacity-75 ms-1"><?= format_inr($svc['original_price']) ?></span>
                    <?php endif; ?>
                  <?php else: ?>
                    <span class="fs-5 fw-bold"><?= format_inr($svc['original_price']) ?></span>
                  <?php endif; ?>
                <?php else: ?>
                  <span class="badge bg-warning-subtle text-dark">Price on Confirmation</span>
                <?php endif; ?>
              </div>
              <div class="d-flex gap-2">
                <a href="<?= e(base_url('book.php?service_id=' . $svc['id'])) ?>" class="btn btn-sm <?= $isFeat ? 'btn-light text-primary fw-bold' : 'btn-prx-primary' ?> flex-grow-1">Book Now</a>
                <a href="<?= e(base_url('services/' . $svc['slug'] . '.php')) ?>" class="btn btn-sm <?= $isFeat ? 'btn-outline-light' : 'btn-outline-primary' ?>">Details</a>
              </div>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    <?php else: ?>
      <div class="row g-4">
        <?php foreach ($categories as $i => $cat): ?>
          <?php $isFeat = ($i === 1); ?>
          <div class="col-sm-6 col-lg-3">
            <div class="prx-card <?= $isFeat ? 'prx-card-featured' : '' ?> p-4 h-100 d-flex flex-column">
              <div class="prx-icon-box <?= $isFeat ? 'bg-white text-primary' : '' ?> mb-3">
                <i data-lucide="<?= e($cat['icon'] ?: 'activity') ?>" style="width:24px;height:24px"></i>
              </div>
              <h5 class="fw-bold mb-2"><?= e($cat['name']) ?></h5>
              <p class="small text-muted flex-grow-1"><?= e($cat['description']) ?></p>
              <a href="<?= e(base_url('services.php?category=' . $cat['slug'])) ?>" class="btn btn-sm <?= $isFeat ? 'btn-light text-primary fw-bold' : 'btn-prx-primary' ?> mt-2">Explore <?= e($cat['name']) ?> &rarr;</a>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
</section>

<!-- ABOUT OUR CENTRE (3D Layered Frame Style) -->
<section class="py-5 bg-white border-top border-bottom">
  <div class="container">
    <div class="row align-items-center g-5">
      <div class="col-lg-6">
        <span class="badge bg-primary-subtle text-primary rounded-pill px-3 py-2 mb-2">About Our Centre</span>
        <h2 class="fw-bold mb-3"><?= e(get_setting('about_title', 'A trusted name in diagnostic services at Phulwari Sharif, Patna.')) ?></h2>
        <p class="text-muted mb-4"><?= e(get_setting('about_text')) ?></p>
        <div class="d-flex flex-wrap gap-3">
          <a href="<?= e(base_url('about.php')) ?>" class="btn btn-prx-glass px-4">Know More &rarr;</a>
          <a href="<?= e($mapsUrl) ?>" target="_blank" rel="noopener" class="btn btn-outline-primary px-4">Get Directions</a>
        </div>
      </div>
      <div class="col-lg-6">
        <div class="prx-about-frame">
          <img src="<?= e(base_url('assets/images/hero-diagnostic.svg')) ?>" alt="Prakash Digital X-Ray & Ultrasound" class="img-fluid rounded-4 w-100">
        </div>
      </div>
    </div>
  </div>
</section>

<!-- TICKER STRIP -->
<div class="prx-ticker">
  <div class="prx-ticker-track fw-semibold small">
    <span>&bull; Digital X-Ray</span>
    <span>&bull; Ultrasound / Sonography</span>
    <span>&bull; CT Scan</span>
    <span>&bull; Clinical Pathology</span>
    <span>&bull; Private PDF Report Portal</span>
    <span>&bull; Phulwari Sharif, Patna</span>
    <span>&bull; Open <?= e($hours) ?></span>
    <span>&bull; Digital X-Ray</span>
    <span>&bull; Ultrasound / Sonography</span>
    <span>&bull; CT Scan</span>
    <span>&bull; Clinical Pathology</span>
  </div>
</div>

<!-- DOCTORS SECTION (Circular Ring Portraits) -->
<section class="py-5">
  <div class="container">
    <div class="d-flex justify-content-between align-items-end flex-wrap gap-2 mb-4">
      <div>
        <span class="badge bg-primary-subtle text-primary rounded-pill px-3 py-2 mb-2">Our Doctors</span>
        <h2 class="fw-bold mb-1">Experienced &amp; Caring Specialists</h2>
      </div>
      <a href="<?= e(base_url('doctors.php')) ?>" class="btn btn-prx-glass btn-sm px-4">View All &rarr;</a>
    </div>

    <?php if (!empty($doctors)): ?>
      <div class="<?= $docMode === 'horizontal' ? 'prx-doctors-scroll' : 'row g-4' ?>">
        <?php foreach ($doctors as $doc): ?>
          <div class="<?= $docMode === 'horizontal' ? '' : 'col-sm-6 col-lg-3' ?>">
            <div class="prx-card prx-doctor-card p-4 h-100 text-center">
              <img src="<?= e($doc['photo'] ? base_url($doc['photo']) : base_url('assets/images/placeholder-doctor.svg')) ?>" alt="<?= e($doc['name']) ?>" class="prx-doc-avatar mb-3" loading="lazy" onerror="this.onerror=null;this.src='<?= e(base_url('assets/images/placeholder-doctor.svg')) ?>';">
              <h6 class="fw-bold mb-1"><?= e($doc['name']) ?></h6>
              <div class="small text-primary fw-semibold mb-2"><?= e($doc['designation']) ?></div>
              <p class="small text-muted mb-3"><?= e($doc['short_intro']) ?></p>
              <a href="<?= e(base_url('doctor.php?slug=' . $doc['slug'])) ?>" class="btn btn-sm btn-outline-primary w-100">View Profile</a>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    <?php else: ?>
      <div class="prx-card p-4 text-center">
        <p class="mb-0 text-muted">Doctor profiles are currently being updated by the centre administration. Call <a href="tel:<?= e($phone) ?>" class="fw-semibold"><?= e($phone) ?></a> for specialist schedules.</p>
      </div>
    <?php endif; ?>
  </div>
</section>

<?php if (!empty($publicStaff)): ?>
<section class="py-4 bg-white border-top">
  <div class="container">
    <h3 class="fw-bold mb-4 text-center">Our Diagnostic Team</h3>
    <div class="row g-4 justify-content-center">
      <?php foreach ($publicStaff as $st): ?>
        <div class="col-6 col-md-3">
          <div class="prx-card prx-doctor-card p-3 text-center h-100">
            <img src="<?= e($st['photo'] ? base_url($st['photo']) : base_url('assets/images/placeholder-doctor.svg')) ?>" alt="<?= e($st['full_name']) ?>" class="prx-doc-avatar mb-2" style="width:90px;height:90px;" loading="lazy" onerror="this.onerror=null;this.src='<?= e(base_url('assets/images/placeholder-doctor.svg')) ?>';">
            <h6 class="fw-bold mb-0"><?= e($st['full_name']) ?></h6>
            <div class="small text-primary mb-1"><?= e($st['designation']) ?></div>
            <p class="small text-muted mb-0"><?= e($st['short_bio']) ?></p>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<!-- HOMEPAGE CONTACT / QUICK ENQUIRY -->
<section id="home-contact" class="prx-home-contact py-5">
  <div class="container">
    <div class="row align-items-stretch g-4">
      <div class="col-lg-5">
        <div class="prx-contact-intro h-100 p-4 p-lg-5">
          <span class="badge rounded-pill mb-3">We're here to help</span>
          <h2 class="fw-bold mb-3">Talk to our diagnostic care team.</h2>
          <p class="mb-4">Have a question about a scan, appointment, report or preparation? Contact the centre using the option that works best for you.</p>
          <div class="prx-contact-method">
            <span class="prx-contact-icon"><i data-lucide="phone"></i></span>
            <div><small>Call our centre</small><a href="tel:<?= e($phone) ?>"><?= e($phone) ?></a></div>
          </div>
          <div class="prx-contact-method">
            <span class="prx-contact-icon"><i data-lucide="message-circle"></i></span>
            <div><small>WhatsApp enquiries</small><a href="https://wa.me/<?= e($whatsapp) ?>" target="_blank" rel="noopener">Chat with our team</a></div>
          </div>
          <div class="prx-contact-method">
            <span class="prx-contact-icon"><i data-lucide="map-pin"></i></span>
            <div><small>Visit the centre</small><span>B Sector, Phulwari Sharif, Patna 801505</span></div>
          </div>
          <div class="prx-contact-method">
            <span class="prx-contact-icon"><i data-lucide="clock-3"></i></span>
            <div><small>Opening hours</small><span><?= e($hours) ?></span></div>
          </div>
          <a href="<?= e($mapsUrl) ?>" target="_blank" rel="noopener" class="btn btn-light rounded-pill px-4 mt-4">Get directions <i data-lucide="arrow-up-right" class="ms-1"></i></a>
        </div>
      </div>
      <div class="col-lg-7">
        <div class="prx-contact-form-card h-100 p-4 p-lg-5">
          <span class="badge bg-primary-subtle text-primary rounded-pill mb-3">Send an enquiry</span>
          <h3 class="fw-bold mb-2">How can we assist you?</h3>
          <p class="text-muted mb-4">Leave your details and our team can get back to you.</p>
          <?php if ($contactSent): ?>
            <div class="alert alert-success">Thank you. Your enquiry has been sent to our centre team.</div>
          <?php endif; ?>
          <?php if ($contactError !== ''): ?>
            <div class="alert alert-danger"><?= e($contactError) ?></div>
          <?php endif; ?>
          <form method="post" action="<?= e(base_url('index.php#home-contact')) ?>" class="row g-3">
            <?= Csrf::field() ?>
            <input type="hidden" name="home_contact_form" value="1">
            <div class="col-md-6">
              <label class="form-label" for="homeContactName">Your name *</label>
              <input id="homeContactName" type="text" name="contact_name" class="form-control" maxlength="120" autocomplete="name" required>
            </div>
            <div class="col-md-6">
              <label class="form-label" for="homeContactMobile">Mobile number *</label>
              <input id="homeContactMobile" type="tel" name="contact_mobile" class="form-control" inputmode="numeric" maxlength="15" autocomplete="tel" required>
            </div>
            <div class="col-12">
              <label class="form-label" for="homeContactEmail">Email address <span class="text-muted fw-normal">(optional)</span></label>
              <input id="homeContactEmail" type="email" name="contact_email" class="form-control" maxlength="190" autocomplete="email">
            </div>
            <div class="col-12">
              <label class="form-label" for="homeContactMessage">How can we help? *</label>
              <textarea id="homeContactMessage" name="contact_message" rows="4" class="form-control" maxlength="3000" required placeholder="Tell us about your query..."></textarea>
            </div>
            <div class="col-12 d-flex flex-wrap align-items-center gap-3">
              <button type="submit" class="btn btn-prx-primary px-4 py-2">Send enquiry <i data-lucide="arrow-right" class="ms-1"></i></button>
              <span class="small text-muted">For urgent assistance, please call the centre.</span>
            </div>
          </form>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- NEED HELP CTA BAR (Reference Image Bottom Blue Strip) -->
<section class="py-4">
  <div class="container">
    <div class="prx-hero-wrap p-4 px-lg-5 d-flex flex-column flex-md-row justify-content-between align-items-center gap-3">
      <div class="d-flex align-items-center gap-3">
        <div class="bg-white text-primary rounded-circle d-flex align-items-center justify-content-center flex-shrink-0" style="width:54px;height:54px;">
          <i data-lucide="phone-call" style="width:24px;height:24px"></i>
        </div>
        <div>
          <div class="small opacity-75">Need Help? Call Us Now</div>
          <a href="tel:<?= e($phone) ?>" class="fs-3 fw-bold text-white text-decoration-none"><?= e($phone) ?></a>
        </div>
      </div>
      <div class="d-flex flex-wrap gap-2">
        <a href="https://wa.me/<?= e($whatsapp) ?>" target="_blank" rel="noopener" class="btn btn-success px-4 py-2">WhatsApp Us</a>
        <a href="<?= e(base_url('book.php')) ?>" class="btn btn-light text-primary fw-bold px-4 py-2">Book Appointment &rarr;</a>
      </div>
    </div>
  </div>
</section>

<?php require __DIR__ . '/app/Views/layout_footer.php'; ?>
