<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
	  <link href="assets/css/dashboard.css" rel="stylesheet">
  <link rel="stylesheet" href="assets/css/all.min.css">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Vehicle Breakdown Assistance Management System</title>
    <style>
        :root {
            --primary: #2563eb;
            --primary-dark: #1d4ed8;
            --primary-light: #3b82f6;
            --secondary: #64748b;
            --success: #10b981;
            --warning: #f59e0b;
            --danger: #ef4444;
            --info: #06b6d4;
            --light: #f8fafc;
            --dark: #0f172a;
            --white: #ffffff;
            --gradient-primary: linear-gradient(135deg, #2563eb 0%, #1d4ed8 50%, #1e40af 100%);
            --gradient-hero: linear-gradient(135deg, #1e3a8a 0%, #2563eb 50%, #3b82f6 100%);
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: var(--light);
            color: var(--dark);
            overflow-x: hidden;
            line-height: 1.6;
        }

        .container {
            width: 100%;
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 15px;
        }

        .row {
            display: flex;
            flex-wrap: wrap;
            margin: 0 -15px;
        }

        .col-lg-6, .col-md-4, .col-md-3, .col-sm-6, .col-6 {
            padding: 0 15px;
        }

        .col-lg-6 { width: 50%; }
        .col-md-4 { width: 33.333%; }
        .col-md-3 { width: 25%; }
        .col-sm-6 { width: 50%; }
        .col-6 { width: 50%; }

        @media (max-width: 768px) {
            .col-lg-6, .col-md-4, .col-md-3, .col-sm-6 { width: 100%; }
            .col-6 { width: 50%; }
        }

        /* Navigation */
        .navbar {
            background-color: var(--dark);
            padding: 1rem 0;
            position: sticky;
            top: 0;
            z-index: 1000;
        }

        .navbar-brand {
            color: var(--white);
            text-decoration: none;
            font-size: 1.5rem;
            font-weight: bold;
            display: flex;
            align-items: center;
        }

        .navbar-nav {
            display: flex;
            list-style: none;
            margin-left: auto;
            align-items: center;
        }

        .nav-item {
            margin-left: 1rem;
        }

        .nav-link {
            color: rgba(255, 255, 255, 0.8);
            text-decoration: none;
            transition: color 0.3s;
        }

        .nav-link:hover, .nav-link.active {
            color: var(--white);
        }

        .btn {
            display: inline-block;
            padding: 0.5rem 1rem;
            border-radius: 0.25rem;
            text-decoration: none;
            font-weight: 500;
            transition: all 0.3s;
            border: none;
            cursor: pointer;
        }

        .btn-primary {
            background-color: var(--primary);
            color: var(--white);
        }

        .btn-primary:hover {
            background-color: var(--primary-dark);
        }

        .btn-outline-light {
            background-color: transparent;
            color: var(--white);
            border: 1px solid var(--white);
        }

        .btn-outline-light:hover {
            background-color: var(--white);
            color: var(--dark);
        }

        .btn-lg {
            padding: 0.75rem 1.5rem;
            font-size: 1.1rem;
        }

        /* Hero Section */
        .hero-section {
            background: var(--gradient-hero);
            min-height: 100vh;
            display: flex;
            align-items: center;
            padding: 80px 0;
            color: var(--white);
        }

        .hero-title {
            font-size: 3.5rem;
            font-weight: 700;
            margin-bottom: 1.5rem;
            text-shadow: 0 2px 10px rgba(0,0,0,0.2);
        }

        .hero-subtitle {
            font-size: 1.25rem;
            margin-bottom: 2rem;
            color: rgba(255,255,255,0.9);
        }

        .btn-hero {
            border-radius: 50px;
            padding: 12px 30px;
            font-weight: 600;
            transition: all 0.3s ease;
        }

        .floating {
            animation: float 6s ease-in-out infinite;
        }

        @keyframes float {
            0%, 100% { transform: translateY(0px); }
            50% { transform: translateY(-20px); }
        }

        .img-fluid {
            max-width: 100%;
            height: auto;
        }

        /* Stats Section */
        .stats-section {
            padding: 80px 0;
            background-color: var(--white);
        }

        .text-center {
            text-align: center;
        }

        .mb-4 {
            margin-bottom: 1.5rem;
        }

        .stat-number {
            font-size: 3rem;
            font-weight: 700;
            margin-bottom: 0.5rem;
            background: var(--gradient-primary);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        /* Features & Services */
        .features-section, .services-section {
            padding: 80px 0;
        }

        .features-section {
            background-color: var(--light);
        }

        .services-section {
            background-color: var(--white);
        }

        .section-header {
            margin-bottom: 3rem;
        }

        .section-title {
            font-size: 2.5rem;
            margin-bottom: 1rem;
        }

        .lead {
            font-size: 1.25rem;
            color: var(--secondary);
        }

        .card {
            background: var(--white);
            border-radius: 0.5rem;
            overflow: hidden;
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }

        .feature-card, .service-card {
            height: 100%;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        }

        .feature-card:hover, .service-card:hover {
            transform: translateY(-10px);
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.15);
        }

        .card-body {
            padding: 2rem;
        }

        .feature-icon, .service-icon {
            width: 80px;
            height: 80px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 50%;
            margin: 0 auto 20px;
            transition: all 0.3s ease;
        }

        .feature-icon {
            background-color: var(--primary);
            color: var(--white);
        }

        .service-icon {
            background-color: var(--light);
            color: var(--primary);
        }

        .feature-card:hover .feature-icon {
            transform: scale(1.1) rotate(10deg);
        }

        .service-card:hover .service-icon {
            background: var(--gradient-primary);
            color: white;
            transform: scale(1.1);
        }

        .h4, .h5 {
            margin-bottom: 1rem;
        }

        .h4 { font-size: 1.5rem; }
        .h5 { font-size: 1.25rem; }

        .text-muted {
            color: var(--secondary);
        }

        .small {
            font-size: 0.875rem;
        }

        /* Testimonials */
        .testimonials-section {
            padding: 80px 0;
            background-color: var(--light);
        }

        .testimonial-card {
            height: 100%;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        }

        .testimonial-card:hover {
            transform: translateY(-5px);
        }

        .d-flex {
            display: flex;
        }

        .align-items-center {
            align-items: center;
        }

        .mt-4 {
            margin-top: 1.5rem;
        }

        .mb-0 {
            margin-bottom: 0;
        }

        .text-warning {
            color: var(--warning);
        }

        /* Footer */
        footer {
            background-color: var(--dark);
            color: var(--white);
            padding: 3rem 0;
        }

        footer h5 {
            margin-bottom: 1rem;
        }

        footer ul {
            list-style: none;
        }

        footer a {
            color: var(--white);
            text-decoration: none;
        }

        footer a:hover {
            text-decoration: underline;
        }

        hr {
            border: 0;
            border-top: 1px solid rgba(255, 255, 255, 0.1);
            margin: 2rem 0;
        }

        .text-md-end {
            text-align: right;
        }

        @media (max-width: 768px) {
            .text-md-end {
                text-align: left;
            }
        }

        /* Animations */
        .scroll-animate {
            opacity: 0;
            transform: translateY(50px);
            transition: all 0.6s ease;
        }

        .scroll-animate.active {
            opacity: 1;
            transform: translateY(0);
        }

        .pulse {
            animation: pulse 2s infinite;
        }

        @keyframes pulse {
            0%, 100% { 
                transform: scale(1); 
                box-shadow: 0 0 0 0 rgba(37, 99, 235, 0.7);
            }
            50% { 
                transform: scale(1.05);
                box-shadow: 0 0 0 10px rgba(37, 99, 235, 0);
            }
        }

        /* Responsive adjustments */
        @media (max-width: 768px) {
            .hero-title {
                font-size: 2.5rem;
            }
            
            .hero-subtitle {
                font-size: 1.1rem;
            }
            
            .stat-number {
                font-size: 2rem;
            }
            
            .btn-hero {
                padding: 10px 20px;
                margin-bottom: 10px;
            }

            .navbar-nav {
                flex-direction: column;
                align-items: flex-start;
                margin-top: 1rem;
            }

            .nav-item {
                margin: 0.5rem 0;
            }
        }

        /* Custom Icons */
        .icon {
            display: inline-block;
            width: 1em;
            height: 1em;
            margin-right: 0.5rem;
        }

        .icon-car-crash::before { content: "🚗"; }
        .icon-user-plus::before { content: "👤"; }
        .icon-sign-in::before { content: "🔑"; }
        .icon-map-marker::before { content: "📍"; }
        .icon-tools::before { content: "🛠️"; }
        .icon-check-circle::before { content: "✅"; }
        .icon-truck-loading::before { content: "🚚"; }
        .icon-car-battery::before { content: "🔋"; }
        .icon-gas-pump::before { content: "⛽"; }
        .icon-wrench::before { content: "🔧"; }
        .icon-star::before { content: "⭐"; }
        .icon-star-half::before { content: "⭐½"; }
        .icon-phone::before { content: "📞"; }
        .icon-envelope::before { content: "✉️"; }
        .icon-map::before { content: "📍"; }
    </style>
</head>
<body>
    <!-- Header -->
    <nav class="navbar">
        <div class="container">
            <a class="navbar-brand" href="#">
                <span class="icon icon-car-crash"></span> Breakdown Assistance
            </a>
            <ul class="navbar-nav">
                <li class="nav-item">
                    <a class="nav-link active" href="index.php">Home</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="auth/login.php">Login</a>
                </li>
                <li class="nav-item">
                    <a class="btn btn-primary" href="auth/register.php">Register</a>
                </li>
            </ul>
        </div>
    </nav>

    <!-- Hero Section -->
    <section class="hero-section">
        <div class="container">
            <div class="row">
                <div class="col-lg-6">
                    <h1 class="hero-title scroll-animate">24/7 Vehicle Breakdown Assistance</h1>
                    <p class="hero-subtitle scroll-animate">Get immediate help when your vehicle breaks down. Our certified mechanics are just a click away.</p>
                    <div class="hero-buttons">
                        <a href="auth/register.php" class="btn btn-primary btn-lg btn-hero pulse">
                            <span class="icon icon-user-plus"></span>Sign Up
                        </a>
                        <a href="auth/login.php" class="btn btn-outline-light btn-lg btn-hero">
                            <span class="icon icon-sign-in"></span>Login
                        </a>
                    </div>
                </div>
                <div class="col-lg-6 hero-image-container scroll-animate">
                    <!-- Local image path -->
                    <img src="img/logo.jpg" alt="Roadside Assistance" class="img-fluid floating" 
                         onerror="this.onerror=null; this.src='data:image/svg+xml;base64,PHN2ZyB3aWR0aD0iNTAwIiBoZWlnaHQ9IjMwMCIgeG1sbnM9Imh0dHA6Ly93d3cudzMub3JnLzIwMDAvc3ZnIj4KICA8cmVjdCB3aWR0aD0iMTAwJSIgaGVpZ2h0PSIxMDAlIiBmaWxsPSIjMWUzYThhIi8+CiAgPHRleHQgeD0iNTAlIiB5PSI1MCUiIGZvbnQtZmFtaWx5PSJBcmlhbCwgc2Fucy1zZXJpZiIgZm9udC1zaXplPSIyNCIgZmlsbD0id2hpdGUiIHRleHQtYW5jaG9yPSJtaWRkbGUiIGR5PSIuM2VtIj5CcmVha2Rvd24gQXNzaXN0YW5jZTwvdGV4dD4KICA8dGV4dCB4PSI1MCUiIHk9IjU1JSIgZm9udC1mYW1pbHk9IkFyaWFsLCBzYW5zLXNlcmlmIiBmb250LXNpemU9IjE2IiBmaWxsPSJyZ2JhKDI1NSwyNTUsMjU1LDAuOCkiIHRleHQtYW5jaG9yPSJtaWRkbGUiIGR5PSIuM2VtIj5Mb2dvIEltYWdlPC90ZXh0Pgo8L3N2Zz4K';">
                </div>
            </div>
        </div>
    </section>

    <!-- Stats Section -->
    <section class="stats-section">
        <div class="container">
            <div class="row text-center">
                <div class="col-md-3 col-6 mb-4">
                    <div class="stat-item">
                        <h3 class="stat-number" data-count="5000">0</h3>
                        <p class="stat-label">Happy Customers</p>
                    </div>
                </div>
                <div class="col-md-3 col-6 mb-4">
                    <div class="stat-item">
                        <h3 class="stat-number" data-count="250">0</h3>
                        <p class="stat-label">Certified Mechanics</p>
                    </div>
                </div>
                <div class="col-md-3 col-6 mb-4">
                    <div class="stat-item">
                        <h3 class="stat-number" data-count="10000">0</h3>
                        <p class="stat-label">Services Rendered</p>
                    </div>
                </div>
                <div class="col-md-3 col-6 mb-4">
                    <div class="stat-item">
                        <h3 class="stat-number" data-count="15">0</h3>
                        <p class="stat-label">Cities Covered</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Features Section -->
    <section class="features-section">
        <div class="container">
            <div class="section-header text-center">
                <h2 class="section-title scroll-animate">How It Works</h2>
                <p class="lead scroll-animate">Quick and easy assistance in three simple steps</p>
            </div>
            <div class="row">
                <div class="col-md-4 feature-item scroll-animate">
                    <div class="feature-card card">
                        <div class="card-body text-center">
                            <div class="feature-icon-container">
                                <div class="feature-icon">
                                    <span class="icon icon-map-marker"></span>
                                </div>
                            </div>
                            <h3 class="h4">Request Assistance</h3>
                            <p class="text-muted">Submit a request with your location and vehicle details with just a few clicks.</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-4 feature-item scroll-animate">
                    <div class="feature-card card">
                        <div class="card-body text-center">
                            <div class="feature-icon-container">
                                <div class="feature-icon">
                                    <span class="icon icon-tools"></span>
                                </div>
                            </div>
                            <h3 class="h4">Mechanic Dispatch</h3>
                            <p class="text-muted">We'll match you with the nearest available mechanic to assist you.</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-4 feature-item scroll-animate">
                    <div class="feature-card card">
                        <div class="card-body text-center">
                            <div class="feature-icon-container">
                                <div class="feature-icon">
                                    <span class="icon icon-check-circle"></span>
                                </div>
                            </div>
                            <h3 class="h4">Problem Solved</h3>
                            <p class="text-muted">Get back on the road quickly with professional assistance.</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Services Section -->
    <section class="services-section">
        <div class="container">
            <div class="section-header text-center">
                <h2 class="section-title scroll-animate">Our Services</h2>
                <p class="lead scroll-animate">Comprehensive roadside assistance for all your needs</p>
            </div>
            <div class="row">
                <div class="col-md-3 col-sm-6 service-item scroll-animate">
                    <div class="service-card card text-center">
                        <div class="card-body">
                            <div class="service-icon">
                                <span class="icon icon-truck-loading"></span>
                            </div>
                            <h4 class="h5">Towing Service</h4>
                            <p class="text-muted small">Quick towing to the nearest repair facility</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-3 col-sm-6 service-item scroll-animate">
                    <div class="service-card card text-center">
                        <div class="card-body">
                            <div class="service-icon">
                                <span class="icon icon-car-battery"></span>
                            </div>
                            <h4 class="h5">Jump Start</h4>
                            <p class="text-muted small">Get your battery jumped quickly</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-3 col-sm-6 service-item scroll-animate">
                    <div class="service-card card text-center">
                        <div class="card-body">
                            <div class="service-icon">
                                <span class="icon icon-gas-pump"></span>
                            </div>
                            <h4 class="h5">Fuel Delivery</h4>
                            <p class="text-muted small">Emergency fuel when you run out</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-3 col-sm-6 service-item scroll-animate">
                    <div class="service-card card text-center">
                        <div class="card-body">
                            <div class="service-icon">
                                <span class="icon icon-wrench"></span>
                            </div>
                            <h4 class="h5">Tire Change</h4>
                            <p class="text-muted small">Professional tire replacement service</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Testimonials Section -->
    <section class="testimonials-section">
        <div class="container">
            <div class="section-header text-center">
                <h2 class="section-title scroll-animate">What Our Customers Say</h2>
                <p class="lead scroll-animate">Real stories from real customers</p>
            </div>
            <div class="row">
                <div class="col-md-4 scroll-animate">
                    <div class="testimonial-card card">
                        <div class="card-body">
                            <div class="d-flex">
                                <div class="rating text-warning">
                                    <span class="icon icon-star"></span>
                                    <span class="icon icon-star"></span>
                                    <span class="icon icon-star"></span>
                                    <span class="icon icon-star"></span>
                                    <span class="icon icon-star"></span>
                                </div>
                            </div>
                            <p class="testimonial-text">"Amazing service! The mechanic arrived within 20 minutes and had my car fixed in no time. Highly recommended!"</p>
                            <div class="d-flex align-items-center mt-4">
                                <div class="user-info">
                                    <h6 class="mb-0">Sarah Johnson</h6>
                                    <small class="text-muted">Premium Member</small>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-4 scroll-animate">
                    <div class="testimonial-card card">
                        <div class="card-body">
                            <div class="d-flex">
                                <div class="rating text-warning">
                                    <span class="icon icon-star"></span>
                                    <span class="icon icon-star"></span>
                                    <span class="icon icon-star"></span>
                                    <span class="icon icon-star"></span>
                                    <span class="icon icon-star-half"></span>
                                </div>
                            </div>
                            <p class="testimonial-text">"I was stranded on the highway at night, and these guys came to my rescue quickly. Professional and friendly service."</p>
                            <div class="d-flex align-items-center mt-4">
                                <div class="user-info">
                                    <h6 class="mb-0">Michael Chen</h6>
                                    <small class="text-muted">Business Customer</small>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-4 scroll-animate">
                    <div class="testimonial-card card">
                        <div class="card-body">
                            <div class="d-flex">
                                <div class="rating text-warning">
                                    <span class="icon icon-star"></span>
                                    <span class="icon icon-star"></span>
                                    <span class="icon icon-star"></span>
                                    <span class="icon icon-star"></span>
                                    <span class="icon icon-star"></span>
                                </div>
                            </div>
                            <p class="testimonial-text">"The app makes it so easy to request help. The mechanic was knowledgeable and fixed my issue on the spot."</p>
                            <div class="d-flex align-items-center mt-4">
                                <div class="user-info">
                                    <h6 class="mb-0">Emily Rodriguez</h6>
                                    <small class="text-muted">New Customer</small>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer>
        <div class="container">
            <div class="row">
                <div class="col-md-4">
                    <h5>Breakdown Assistance</h5>
                    <p>24/7 roadside assistance for all your vehicle emergency needs.</p>
                </div>
                <div class="col-md-2">
                    <h5>Quick Links</h5>
                    <ul>
                        <li><a href="#">Home</a></li>
                        <li><a href="#">Login</a></li>
                        <li><a href="#">Register</a></li>
                    </ul>
                </div>
                <div class="col-md-3">
                    <h5>Services</h5>
                    <ul>
                        <li><a href="#">Towing</a></li>
                        <li><a href="#">Jump Start</a></li>
                        <li><a href="#">Tire Change</a></li>
                        <li><a href="#">Fuel Delivery</a></li>
                    </ul>
                </div>
                <div class="col-md-3">
                    <h5>Contact Us</h5>
                    <ul>
                        <li><span class="icon icon-phone"></span> +91 9012394567</li>
                        <li><span class="icon icon-envelope"></span> shinu@breakdown.com</li>
                        <li><span class="icon icon-map"></span> malankara catholic college mariagiri</li>
                    </ul>
                </div>
            </div>
            <hr>
            <div class="row">
                <div class="col-md-6">
                    <p>&copy; 2025 Vehicle Breakdown Assistance. All rights reserved.</p>
                </div>
                <div class="col-md-6 text-md-end">
                    <a href="#" class="me-3">Privacy Policy</a>
                    <a href="#">Terms of Service</a>
                </div>
            </div>
        </div>
    </footer>

    <script>
        // Simplified JavaScript for animations and functionality
        document.addEventListener('DOMContentLoaded', function() {
            // Scroll animations
            const scrollElements = document.querySelectorAll('.scroll-animate');
            
            const elementInView = (el, dividend = 1) => {
                const elementTop = el.getBoundingClientRect().top;
                return (
                    elementTop <= (window.innerHeight || document.documentElement.clientHeight) / dividend
                );
            };
            
            const displayScrollElement = (element) => {
                element.classList.add('active');
            };
            
            const handleScrollAnimation = () => {
                scrollElements.forEach((el) => {
                    if (elementInView(el, 1.2)) {
                        displayScrollElement(el);
                    }
                });
            };
            
            window.addEventListener('scroll', () => {
                handleScrollAnimation();
            });
            
            // Initial check on page load
            handleScrollAnimation();
            
            // Counter animation
            const counters = document.querySelectorAll('[data-count]');
            const speed = 200;
            
            counters.forEach(counter => {
                const updateCount = () => {
                    const target = +counter.getAttribute('data-count');
                    const count = +counter.innerText;
                    
                    const inc = target / speed;
                    
                    if (count < target) {
                        counter.innerText = Math.ceil(count + inc);
                        setTimeout(updateCount, 15);
                    } else {
                        counter.innerText = target;
                    }
                };
                
                // Start counting when element is in view
                const observer = new IntersectionObserver(entries => {
                    entries.forEach(entry => {
                        if (entry.isIntersecting) {
                            updateCount();
                            observer.unobserve(entry.target);
                        }
                    });
                });
                
                observer.observe(counter);
            });
        });
    </script>
</body>
</html>