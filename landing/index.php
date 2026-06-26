<?php
/**
 * Time Shop Save - Landing Page
 * 
 * Professional public homepage with hero, about, how it works, features, CTA.
 * 
 * @package TimeShopSave
 */

require_once __DIR__ . '/../config/config.php';

define('PAGE_TITLE', 'Shop Smarter. Save Time.');
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/navbar.php';
?>

<!-- Hero Section -->
<section id="hero" class="hero-section d-flex align-items-center">
    <div class="container">
        <div class="row align-items-center">
            <div class="col-lg-6" data-aos="fade-right">
                <h1 class="display-3 fw-bold mb-3">Shop Smarter.<br><span class="text-success">Save Time.</span></h1>
                <p class="lead mb-4">Order from your favorite local shops, schedule pickup, and save hours every week. Time Shop Save connects you with nearby merchants for fast, convenient shopping.</p>
                <div class="d-flex gap-3 flex-wrap">
                    <a href="/signup.php" class="btn btn-success btn-lg rounded-pill px-4">
                        <i class="bi bi-person-plus me-2"></i>Get Started Free
                    </a>
                    <a href="/login.php" class="btn btn-outline-light btn-lg rounded-pill px-4">
                        <i class="bi bi-box-arrow-in-right me-2"></i>Sign In
                    </a>
                </div>
                <div class="mt-4 d-flex gap-4 text-white-50">
                    <div><i class="bi bi-shop me-1"></i> 500+ Shops</div>
                    <div><i class="bi bi-people me-1"></i> 10K+ Customers</div>
                    <div><i class="bi bi-truck me-1"></i> Instant Pickup</div>
                </div>
            </div>
            <div class="col-lg-6 text-center" data-aos="fade-left">
                <img src="https://picsum.photos/seed/timeshop/600/500" alt="Shopping illustration" class="img-fluid rounded-4 shadow-lg">
            </div>
        </div>
    </div>
</section>

<!-- About Section -->
<section id="about" class="section-padding">
    <div class="container">
        <div class="row align-items-center">
            <div class="col-lg-5 mb-4 mb-lg-0" data-aos="fade-right">
                <img src="https://picsum.photos/seed/aboutshop/500/400" alt="About Time Shop Save" class="img-fluid rounded-4 shadow">
            </div>
            <div class="col-lg-6 offset-lg-1" data-aos="fade-left">
                <h6 class="text-success fw-semibold text-uppercase letter-spacing">About Us</h6>
                <h2 class="fw-bold mb-3">What is Time Shop Save?</h2>
                <p class="text-muted mb-4">Time Shop Save is a smart shopping platform that connects customers with local merchants. Browse products, place orders, and schedule convenient pickup times — all from your phone or computer.</p>
                <div class="row g-3">
                    <div class="col-sm-6">
                        <div class="d-flex">
                            <i class="bi bi-bullseye text-success fs-3 me-3"></i>
                            <div>
                                <h6 class="fw-bold">Our Mission</h6>
                                <p class="small text-muted mb-0">Make everyday shopping fast, local, and hassle-free.</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-sm-6">
                        <div class="d-flex">
                            <i class="bi bi-eye text-success fs-3 me-3"></i>
                            <div>
                                <h6 class="fw-bold">Our Vision</h6>
                                <p class="small text-muted mb-0">A world where shopping takes minutes, not hours.</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- How It Works -->
<section id="how-it-works" class="section-padding bg-light">
    <div class="container">
        <div class="text-center mb-5" data-aos="fade-up">
            <h6 class="text-success fw-semibold text-uppercase letter-spacing">Simple Process</h6>
            <h2 class="fw-bold">How It Works</h2>
            <p class="text-muted mx-auto" style="max-width:600px;">Get started in three easy steps and start saving time today.</p>
        </div>
        <div class="row g-4">
            <div class="col-md-4" data-aos="fade-up" data-aos-delay="100">
                <div class="card border-0 shadow-sm h-100 text-center p-4 rounded-4">
                    <div class="step-number mx-auto mb-3">1</div>
                    <i class="bi bi-person-plus display-5 text-success mb-3"></i>
                    <h5 class="fw-bold">Sign Up</h5>
                    <p class="text-muted mb-0">Create your free account in under a minute. Choose customer or merchant.</p>
                </div>
            </div>
            <div class="col-md-4" data-aos="fade-up" data-aos-delay="200">
                <div class="card border-0 shadow-sm h-100 text-center p-4 rounded-4">
                    <div class="step-number mx-auto mb-3">2</div>
                    <i class="bi bi-shop display-5 text-success mb-3"></i>
                    <h5 class="fw-bold">Browse Shops</h5>
                    <p class="text-muted mb-0">Explore nearby shops, browse products, and add to your cart.</p>
                </div>
            </div>
            <div class="col-md-4" data-aos="fade-up" data-aos-delay="300">
                <div class="card border-0 shadow-sm h-100 text-center p-4 rounded-4">
                    <div class="step-number mx-auto mb-3">3</div>
                    <i class="bi bi-bag-check display-5 text-success mb-3"></i>
                    <h5 class="fw-bold">Place Order</h5>
                    <p class="text-muted mb-0">Schedule pickup, pay with your wallet, and collect your order.</p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Promotion Section -->
<section id="benefits" class="section-padding">
    <div class="container">
        <div class="row g-4">
            <div class="col-md-3 col-6" data-aos="fade-up">
                <div class="text-center p-3">
                    <i class="bi bi-clock display-5 text-success mb-2"></i>
                    <h3 class="fw-bold mb-0">Save Time</h3>
                    <p class="text-muted small">Skip the queues</p>
                </div>
            </div>
            <div class="col-md-3 col-6" data-aos="fade-up" data-aos-delay="100">
                <div class="text-center p-3">
                    <i class="bi bi-geo-alt display-5 text-success mb-2"></i>
                    <h3 class="fw-bold mb-0">Nearby Stores</h3>
                    <p class="text-muted small">Shop local</p>
                </div>
            </div>
            <div class="col-md-3 col-6" data-aos="fade-up" data-aos-delay="200">
                <div class="text-center p-3">
                    <i class="bi bi-calendar-check display-5 text-success mb-2"></i>
                    <h3 class="fw-bold mb-0">Pickup Scheduling</h3>
                    <p class="text-muted small">Choose your time</p>
                </div>
            </div>
            <div class="col-md-3 col-6" data-aos="fade-up" data-aos-delay="300">
                <div class="text-center p-3">
                    <i class="bi bi-wallet2 display-5 text-success mb-2"></i>
                    <h3 class="fw-bold mb-0">Secure Wallet</h3>
                    <p class="text-muted small">CashDrop payments</p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Growth Counters -->
<section id="stats" class="section-padding bg-success text-white">
    <div class="container">
        <div class="row text-center g-4">
            <div class="col-md-3 col-6" data-aos="zoom-in">
                <h2 class="display-4 fw-bold counter" data-target="12500">0</h2>
                <p class="mb-0 opacity-75">Happy Customers</p>
            </div>
            <div class="col-md-3 col-6" data-aos="zoom-in" data-aos-delay="100">
                <h2 class="display-4 fw-bold counter" data-target="850">0</h2>
                <p class="mb-0 opacity-75">Active Merchants</p>
            </div>
            <div class="col-md-3 col-6" data-aos="zoom-in" data-aos-delay="200">
                <h2 class="display-4 fw-bold counter" data-target="45000">0</h2>
                <p class="mb-0 opacity-75">Orders Completed</p>
            </div>
            <div class="col-md-3 col-6" data-aos="zoom-in" data-aos-delay="300">
                <h2 class="display-4 fw-bold counter" data-target="520">0</h2>
                <p class="mb-0 opacity-75">Partner Shops</p>
            </div>
        </div>
    </div>
</section>

<!-- Why Choose Us -->
<section id="why-us" class="section-padding">
    <div class="container">
        <div class="text-center mb-5" data-aos="fade-up">
            <h6 class="text-success fw-semibold text-uppercase letter-spacing">Why Choose Us</h6>
            <h2 class="fw-bold">The Time Shop Save Advantage</h2>
        </div>
        <div class="row g-4">
            <div class="col-md-4" data-aos="fade-up">
                <div class="card border-0 shadow-sm h-100 p-4 rounded-4 text-center">
                    <i class="bi bi-clock-history display-5 text-success mb-3"></i>
                    <h5 class="fw-bold">Saves Time</h5>
                    <p class="text-muted mb-0">Order ahead and pick up when it's convenient for you. No more waiting in line.</p>
                </div>
            </div>
            <div class="col-md-4" data-aos="fade-up" data-aos-delay="100">
                <div class="card border-0 shadow-sm h-100 p-4 rounded-4 text-center">
                    <i class="bi bi-geo display-5 text-success mb-3"></i>
                    <h5 class="fw-bold">Local Shopping</h5>
                    <p class="text-muted mb-0">Support your neighborhood shops and discover hidden gems near you.</p>
                </div>
            </div>
            <div class="col-md-4" data-aos="fade-up" data-aos-delay="200">
                <div class="card border-0 shadow-sm h-100 p-4 rounded-4 text-center">
                    <i class="bi bi-shield-check display-5 text-success mb-3"></i>
                    <h5 class="fw-bold">Secure Wallet</h5>
                    <p class="text-muted mb-0">Pay seamlessly with CashDrop. Your funds are always safe and trackable.</p>
                </div>
            </div>
            <div class="col-md-4" data-aos="fade-up" data-aos-delay="300">
                <div class="card border-0 shadow-sm h-100 p-4 rounded-4 text-center">
                    <i class="bi bi-hand-index-thumb display-5 text-success mb-3"></i>
                    <h5 class="fw-bold">Easy Pickup</h5>
                    <p class="text-muted mb-0">Schedule pickup at your preferred time. Your order will be ready and waiting.</p>
                </div>
            </div>
            <div class="col-md-4" data-aos="fade-up" data-aos-delay="400">
                <div class="card border-0 shadow-sm h-100 p-4 rounded-4 text-center">
                    <i class="bi bi-star display-5 text-success mb-3"></i>
                    <h5 class="fw-bold">Trusted Merchants</h5>
                    <p class="text-muted mb-0">All merchants are verified. Shop with confidence every time.</p>
                </div>
            </div>
            <div class="col-md-4" data-aos="fade-up" data-aos-delay="500">
                <div class="card border-0 shadow-sm h-100 p-4 rounded-4 text-center">
                    <i class="bi bi-bell display-5 text-success mb-3"></i>
                    <h5 class="fw-bold">Real-time Updates</h5>
                    <p class="text-muted mb-0">Get notified when your order is ready. Never miss a pickup.</p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- CTA Section -->
<section id="cta" class="section-padding bg-success text-white text-center">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-lg-8" data-aos="fade-up">
                <h2 class="display-5 fw-bold mb-3">Ready to Start Saving Time?</h2>
                <p class="lead mb-4">Join thousands of smart shoppers. Sign up free today.</p>
                <div class="d-flex justify-content-center gap-3 flex-wrap">
                    <a href="/signup.php" class="btn btn-light btn-lg rounded-pill px-5 fw-bold">
                        <i class="bi bi-person-plus me-2"></i>Sign Up Free
                    </a>
                    <a href="/login.php" class="btn btn-outline-light btn-lg rounded-pill px-5">
                        <i class="bi bi-box-arrow-in-right me-2"></i>Sign In
                    </a>
                    <a href="/signup.php?role=merchant" class="btn btn-light btn-lg rounded-pill px-5 fw-bold">
                        <i class="bi bi-shop me-2"></i>Become a Merchant
                    </a>
                </div>
            </div>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>