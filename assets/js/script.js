/**
 * Enhanced Professional JavaScript for Vehicle Breakdown Assistance
 * Adds smooth animations, scroll effects, and interactive features
 */

// DOM Content Loaded Event
document.addEventListener('DOMContentLoaded', function() {
    // Initialize all animations and features
    initPageLoader();
    initScrollAnimations();
    initSmoothScroll();
    initParallaxEffect();
    initCardHoverEffects();
    initButtonAnimations();
    initCounterAnimations();
    initTypewriterEffect();
    initBackgroundParticles();
    initTestimonialCarousel();

    console.log('✅ Enhanced animations initialized successfully!');
});

/**
 * Page Loader Animation
 */
function initPageLoader() {
    const loader = document.querySelector('.page-loader');
    if (!loader) return;
    
    // Hide loader after page is loaded
    window.addEventListener('load', function() {
        setTimeout(() => {
            loader.classList.add('hidden');
            document.querySelector('.page-transition').classList.add('active');
            setTimeout(() => {
                loader.remove();
            }, 500);
        }, 1000);
    });
}

/**
 * Scroll Animations with Intersection Observer
 */
function initScrollAnimations() {
    const animatedElements = document.querySelectorAll('.scroll-animate');
    
    // Create intersection observer
    const observer = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                entry.target.classList.add('active');
                
                // Add staggered animation delay for elements in the same row
                if (entry.target.parentElement && entry.target.parentElement.children) {
                    const siblings = Array.from(entry.target.parentElement.children);
                    const index = siblings.indexOf(entry.target);
                    entry.target.style.transitionDelay = `${index * 0.1}s`;
                }
            }
        });
    }, {
        threshold: 0.1,
        rootMargin: '0px 0px -50px 0px'
    });

    // Observe all animated elements
    animatedElements.forEach(el => {
        observer.observe(el);
    });
}

/**
 * Smooth Scroll for Navigation
 */
function initSmoothScroll() {
    document.querySelectorAll('a[href^="#"]').forEach(anchor => {
        anchor.addEventListener('click', function (e) {
            e.preventDefault();
            
            const target = document.querySelector(this.getAttribute('href'));
            if (target) {
                target.scrollIntoView({
                    behavior: 'smooth',
                    block: 'start'
                });
            }
        });
    });
}

/**
 * Parallax Effect for Hero Section
 */
function initParallaxEffect() {
    const heroSection = document.querySelector('.hero-section');
    const heroImg = document.querySelector('.hero-image');
    
    if (heroSection && heroImg) {
        window.addEventListener('scroll', () => {
            const scrolled = window.pageYOffset;
            const parallax = scrolled * 0.5;
            
            heroImg.style.transform = `translateY(${parallax}px) rotate(0deg)`;
        });
    }
}

/**
 * Enhanced Card Hover Effects
 */
function initCardHoverEffects() {
    const cards = document.querySelectorAll('.card');
    
    cards.forEach(card => {
        // Add magnetic effect on mouse move
        card.addEventListener('mousemove', (e) => {
            const rect = card.getBoundingClientRect();
            const x = e.clientX - rect.left;
            const y = e.clientY - rect.top;
            
            const centerX = rect.width / 2;
            const centerY = rect.height / 2;
            
            const rotateX = (y - centerY) / 20;
            const rotateY = (centerX - x) / 20;
            
            card.style.transform = `perspective(1000px) rotateX(${rotateX}deg) rotateY(${rotateY}deg) translateZ(10px)`;
        });
        
        // Reset on mouse leave
        card.addEventListener('mouseleave', () => {
            card.style.transform = 'perspective(1000px) rotateX(0deg) rotateY(0deg) translateZ(0px)';
        });
        
        // Add click ripple effect
        card.addEventListener('click', function(e) {
            createRipple(e, this);
        });
    });
}

/**
 * Create Ripple Effect
 */
function createRipple(event, element) {
    const ripple = document.createElement('span');
    const rect = element.getBoundingClientRect();
    const size = Math.max(rect.width, rect.height);
    const x = event.clientX - rect.left - size / 2;
    const y = event.clientY - rect.top - size / 2;
    
    ripple.style.cssText = `
        position: absolute;
        border-radius: 50%;
        background: rgba(255, 255, 255, 0.6);
        transform: scale(0);
        animation: ripple 0.6s linear;
        width: ${size}px;
        height: ${size}px;
        left: ${x}px;
        top: ${y}px;
        pointer-events: none;
        z-index: 1;
    `;
    
    element.style.position = 'relative';
    element.style.overflow = 'hidden';
    element.appendChild(ripple);
    
    // Remove ripple after animation
    setTimeout(() => {
        ripple.remove();
    }, 600);
}

/**
 * Enhanced Button Animations
 */
function initButtonAnimations() {
    const buttons = document.querySelectorAll('.btn');
    
    buttons.forEach(button => {
        // Add hover effect
        button.addEventListener('mouseenter', () => {
            button.style.transform = 'translateY(-2px) scale(1.02)';
        });
        
        button.addEventListener('mouseleave', () => {
            button.style.transform = 'translateY(0) scale(1)';
        });
    });
}

/**
 * Counter Animations for Statistics
 */
function initCounterAnimations() {
    const counters = document.querySelectorAll('[data-count]');
    
    const countUp = (element, target) => {
        const increment = target / 100;
        let current = 0;
        
        const timer = setInterval(() => {
            current += increment;
            element.textContent = Math.floor(current);
            
            if (current >= target) {
                element.textContent = target;
                clearInterval(timer);
            }
        }, 20);
    };
    
    // Use Intersection Observer to trigger counter when visible
    const counterObserver = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            if (entry.isIntersecting && !entry.target.classList.contains('counted')) {
                const target = parseInt(entry.target.dataset.count);
                countUp(entry.target, target);
                entry.target.classList.add('counted');
            }
        });
    });
    
    counters.forEach(counter => {
        counterObserver.observe(counter);
    });
}

/**
 * Typewriter Effect for Hero Title
 */
function initTypewriterEffect() {
    const heroTitle = document.querySelector('.hero-title[data-typewriter="true"]');
    
    if (heroTitle) {
        const text = heroTitle.textContent;
        heroTitle.textContent = '';
        
        let i = 0;
        const typeWriter = () => {
            if (i < text.length) {
                heroTitle.textContent += text.charAt(i);
                i++;
                setTimeout(typeWriter, 100);
            }
        };
        
        // Start typewriter effect after a delay
        setTimeout(() => {
            typeWriter();
        }, 1500);
    }
}

/**
 * Add Dynamic Background Particles
 */
function initBackgroundParticles() {
    const heroSection = document.querySelector('.hero-section');
    const particlesContainer = document.querySelector('.particles-container');
    
    if (!heroSection || !particlesContainer) return;
    
    // Create particles
    for (let i = 0; i < 30; i++) {
        createParticle(particlesContainer);
    }
}

function createParticle(container) {
    const particle = document.createElement('div');
    particle.className = 'particle';
    
    const size = Math.random() * 4 + 2;
    const x = Math.random() * 100;
    const animationDuration = Math.random() * 15 + 10;
    const opacity = Math.random() * 0.5 + 0.2;
    
    particle.style.cssText = `
        width: ${size}px;
        height: ${size}px;
        background: rgba(255, 255, 255, ${opacity});
        left: ${x}%;
        animation: particleFloat ${animationDuration}s linear infinite;
        animation-delay: ${Math.random() * 5}s;
    `;
    
    container.appendChild(particle);
    
    // Remove particle after animation completes and create a new one
    setTimeout(() => {
        particle.remove();
        createParticle(container);
    }, animationDuration * 1000);
}

/**
 * Testimonial Carousel
 */
function initTestimonialCarousel() {
    // This would initialize a carousel for testimonials
    // For simplicity, we're just adding a hover effect
    const testimonials = document.querySelectorAll('.testimonial-card');
    
    testimonials.forEach(testimonial => {
        testimonial.addEventListener('mouseenter', () => {
            testimonial.style.transform = 'translateY(-5px)';
            testimonial.style.boxShadow = '0 10px 30px rgba(0, 0, 0, 0.15)';
        });
        
        testimonial.addEventListener('mouseleave', () => {
            testimonial.style.transform = 'translateY(0)';
            testimonial.style.boxShadow = '0 5px 15px rgba(0, 0, 0, 0.08)';
        });
    });
}

/**
 * Performance Optimization
 */
function optimizeAnimations() {
    // Pause animations when tab is not visible
    document.addEventListener('visibilitychange', () => {
        const animatedElements = document.querySelectorAll('*');
        
        animatedElements.forEach(el => {
            if (document.visibilityState === 'hidden') {
                el.style.animationPlayState = 'paused';
            } else {
                el.style.animationPlayState = 'running';
            }
        });
    });
}

// Initialize performance optimization
setTimeout(optimizeAnimations, 2000);

// Utility Functions
const utils = {
    // Debounce function for performance
    debounce: function(func, wait) {
        let timeout;
        return function executedFunction(...args) {
            const later = () => {
                clearTimeout(timeout);
                func(...args);
            };
            clearTimeout(timeout);
            timeout = setTimeout(later, wait);
        };
    },
    
    // Check if element is in viewport
    isInViewport: function(element) {
        const rect = element.getBoundingClientRect();
        return (
            rect.top >= 0 &&
            rect.left >= 0 &&
            rect.bottom <= (window.innerHeight || document.documentElement.clientHeight) &&
            rect.right <= (window.innerWidth || document.documentElement.clientWidth)
        );
    }
};

// Export for global use
window.enhancedAnimations = {
    utils,
    createRipple,
    createParticle
};