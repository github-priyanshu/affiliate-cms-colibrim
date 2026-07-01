<?php
define('IN_PUBLIC', true);
define('INNER_PAGE', true);
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/helpers-public.php';

$siteName  = setting('site_name') ?: SITE_NAME;
$metaTitle = 'Expert Panel — Qualified Reviewers Behind ' . $siteName;
$metaDesc  = 'Meet the registered nutritionists, sports scientists, biochemists, and medical writers who independently evaluate every supplement on ' . $siteName . '. Credentials, specialisations, and editorial roles disclosed in full.';
$canonical = SITE_URL . '/expert-panel';

$experts = [
  ['Dr. Ananya Sharma', 'MD, Clinical Nutrition', 'S', 'Leads our clinical evidence review process. 14 years of experience in metabolic medicine and micronutrient deficiency research. Reviews ingredient-dose relationships against peer-reviewed literature.'],
  ['Rohan Mehta', 'MSc Sports Science, CSCS', 'R', 'Specialises in performance supplementation — protein, creatine, pre-workout, and recovery formulas. Former national-level athletics coach with 10 years of practical application research.'],
  ['Dr. Priya Nair', 'PhD Biochemistry', 'P', 'Oversees our third-party lab analysis review and Certificate of Analysis verification process. Expert in heavy metal contaminant assessment and ingredient bioavailability research.'],
  ['Kavita Iyer', 'BSc Pharmacy, RNutritionist', 'K', 'Evaluates women\'s health, hormonal support, and prenatal supplementation categories. Special focus on dose safety thresholds and interaction screening.'],
  ['Arjun Patel', 'MSc Human Nutrition, RD', 'A', 'General nutrition specialist covering weight management, gut health, and immune support niches. Author of several peer-reviewed nutrition education publications.'],
  ['Sneha Kapoor', 'Health Journalist, MSc Science Communication', 'S', 'Senior editorial reviewer responsible for consumer-facing content quality, readability, and accuracy. Ensures that technical findings are communicated clearly without losing scientific rigour.'],
];

require_once __DIR__ . '/../header.php';
?>
<body class="inner-page">
<?php require_once __DIR__ . '/../header-nav.php'; ?>
<main>
  <section class="pg-hero">
    <svg class="pg-hero-veins" viewBox="0 0 1000 300" preserveAspectRatio="xMidYMid slice" aria-hidden="true">
      <path d="M0,150 Q250,60 500,150 T1000,150" stroke="white" stroke-width="1.5" fill="none"/>
    </svg>
    <div class="pg-container pg-hero-inner">
      <nav class="pg-breadcrumb"><a href="<?= SITE_URL ?>/">Home</a><svg viewBox="0 0 10 10"><path d="M3 1l4 4-4 4" stroke="currentColor" stroke-width="1.5" fill="none"/></svg><span>Expert Panel</span></nav>
      <div class="pg-hero-eyebrow"><svg viewBox="0 0 20 20" fill="white" width="13" height="13"><path d="M13 6a3 3 0 11-6 0 3 3 0 016 0zM18 8a2 2 0 11-4 0 2 2 0 014 0zM6 8a2 2 0 11-4 0 2 2 0 014 0zM16 18v-2a4 4 0 00-8 0v2M4 18v-2a4 4 0 014-4h0"/></svg>Our Experts</div>
      <h1>The Qualified Team Behind Every Review</h1>
      <p class="pg-hero-sub">Every product on this platform has been evaluated by at least two members of our expert panel — qualified professionals with active credentials in their respective fields. No review is published without expert sign-off.</p>
    </div>
  </section>

  <div class="pg-container">
    <div class="pg-main">
      <article>
        <div class="pg-reveal" style="margin-bottom:40px;padding:24px 28px;background:var(--c-paper-100);border-radius:14px;border:1.5px solid var(--surface-border);">
          <h2 style="font-family:var(--font-display);font-size:1.2rem;color:var(--c-green-700);margin:0 0 10px;">Our Editorial Independence Policy</h2>
          <p style="font-size:14.5px;color:var(--c-ink-700);line-height:1.8;margin:0;">All members of our expert panel operate under a strict conflict-of-interest policy. Panel members disclose any current or historical commercial relationships with supplement brands to the editorial board annually. Any panel member with a disclosed relationship is excluded from evaluating products made by, or in direct competition with, that brand. No panel member receives performance-based compensation tied to review outcomes.</p>
        </div>

        <div class="ep-grid pg-reveal">
          <?php foreach ($experts as $i => $e): ?>
          <div class="ep-card" style="transition-delay:<?= $i*50 ?>ms;">
            <div class="ep-avatar"><?= h($e[2]) ?></div>
            <h3><?= h($e[0]) ?></h3>
            <span class="ep-title"><?= h($e[1]) ?></span>
            <p><?= h($e[3]) ?></p>
          </div>
          <?php endforeach; ?>
        </div>

        <div class="st-content pg-reveal" style="margin-top:48px;">
          <h2>How Our Panel Works</h2>
          <p>Each product that enters our evaluation pipeline is assigned to a primary reviewer whose expertise aligns with the product's primary category — a sports scientist reviews performance supplements, a clinical nutritionist reviews therapeutic formulas, and so on. A second panel member then conducts an independent review of the same product, and both assessments are reconciled into a final Sarvabhi Review Score.</p>
          <p>Disagreements between primary and secondary reviewers are resolved through a structured arbitration process involving the editorial board. Where a genuine scientific controversy exists — for example, where the clinical evidence on a specific ingredient is mixed or limited — this is disclosed in the product's review narrative rather than concealed by a confident-looking score.</p>

          <h2>Credentials and Ongoing Education</h2>
          <p>All panel members hold active professional credentials relevant to their role on the platform. We verify credentials at onboarding and on an annual basis. Panel members are also expected to maintain continuing professional development in their field — the clinical and laboratory sciences that underpin supplement evaluation move quickly, and we require our reviewers to move with them.</p>
          <p>If you are a qualified nutrition scientist, registered dietitian, sports scientist, or medical writer interested in joining our expert panel, please reach out via our <a href="<?= SITE_URL ?>/contact-us" style="color:var(--c-green-600);">Contact page</a>.</p>
        </div>
      </article>

      <aside class="pg-aside">
        <div class="pg-widget pg-reveal">
          <h4><svg viewBox="0 0 20 20"><path d="M10 2a8 8 0 100 16A8 8 0 0010 2zm1 11H9V9h2v4zm0-6H9V5h2v2z"/></svg>Company</h4>
          <ul style="list-style:none;margin:0;padding:0;display:flex;flex-direction:column;gap:8px;">
            <?php foreach ([['About Us','about-us'],['Our Mission','our-mission'],['Expert Panel','expert-panel'],['Contact Us','contact-us']] as $l): ?>
            <li><a href="<?= SITE_URL ?>/<?= $l[1] ?>" style="font-size:13.5px;font-weight:600;color:var(--c-ink-900);text-decoration:none;display:flex;align-items:center;gap:6px;padding:5px 0;border-bottom:1px solid var(--surface-border);"><svg viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="2" width="12" height="12"><path d="M5 3l6 5-6 5"/></svg><?= $l[0] ?></a></li>
            <?php endforeach; ?>
          </ul>
        </div>
        <div class="pg-widget pg-widget-cta pg-reveal">
          <h4>Read Our Reviews</h4>
          <p>Every review on this platform carries the expert panel's sign-off.</p>
          <a href="<?= SITE_URL ?>/reviews" class="pg-cta-btn">View Reviews</a>
        </div>
      </aside>
    </div>
  </div>
</main>
<?php require_once __DIR__ . '/../footer.php'; ?>
<script>document.addEventListener('DOMContentLoaded',function(){var io=new IntersectionObserver(function(e){e.forEach(function(x){if(x.isIntersecting){x.target.classList.add('pg-in');io.unobserve(x.target);}});},{threshold:.07});document.querySelectorAll('.pg-reveal').forEach(function(el){io.observe(el);});});</script>
</body>
</html>
