<!-- Enhanced Footer -->
    <footer>
        <div class="container">
            <div class="footer-content">
                <div class="footer-column">
                    <h3>MediAssist</h3>
                    <ul>
                        <li><a href="about.php">About Us</a></li>
                        <li><a href="contact.php">Contact</a></li>
                        <li><a href="careers.php">Careers</a></li>
                        <li><a href="press.php">Press</a></li>
                    </ul>
                </div>
                
                <div class="footer-column">
                    <h3>Features</h3>
                    <ul>
                        <li><a href="symptom-checker.php">Symptom Checker</a></li>
                        <li><a href="book-appointment.php">Appointments</a></li>
                        <li><a href="medicine-tracker-spa.php">Medicine Tracker</a></li>
                        <li><a href="diet-plan.php">Diet Plans</a></li>
                    </ul>
                </div>
                
                <div class="footer-column">
                    <h3>Resources</h3>
                    <ul>
                        <li><a href="health-articles.php">Health Articles</a></li>
                        <li><a href="faq.php">FAQs</a></li>
                        <li><a href="support.php">Support</a></li>
                        <li><a href="tutorials.php">Tutorials</a></li>
                    </ul>
                </div>
                
                <div class="footer-column">
                    <h3>Legal</h3>
                    <ul>
                        <li><a href="terms.php">Terms of Service</a></li>
                        <li><a href="privacy.php">Privacy Policy</a></li>
                        <li><a href="disclaimer.php">Medical Disclaimer</a></li>
                        <li><a href="cookies.php">Cookie Policy</a></li>
                    </ul>
                </div>
            </div>
            
            <div class="footer-bottom">
                <p>&copy; <?php echo date('Y'); ?> MediAssist. All rights reserved. MediAssist is not a substitute for professional medical advice, diagnosis, or treatment.</p>
            </div>
        </div>
    </footer>

    <!-- Enhanced Login Required Modal -->
    <div id="loginRequiredModal" class="modal">
        <div class="modal-content">
            <span class="close-modal">&times;</span>
            <div class="modal-header">
                <h2><i class="fas fa-lock" style="margin-right: 0.5rem; color: var(--primary);"></i>Login Required</h2>
            </div>
            <div class="modal-body">
                <p>You need to login or create an account to access this feature.</p>
                <div id="featureInfo" class="feature-preview">
                    <!-- Feature info will be inserted here -->
                </div>
                <div class="modal-actions">
                    <a href="login.php" class="btn btn-primary">
                        <i class="fas fa-sign-in-alt" style="margin-right: 0.5rem;"></i>
                        Login
                    </a>
                    <a href="login.php?action=signup" class="btn btn-outline">
                        <i class="fas fa-user-plus" style="margin-right: 0.5rem;"></i>
                        Sign Up
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- Enhanced Feature Card Modal -->
    <div id="featureCardModal" class="feature-card-modal">
        <div class="feature-card-container">
            <span class="close-feature-card">&times;</span>
            <div class="feature-card-header">
                <h2>Choose a Feature to Get Started</h2>
                <p>Select one of our healthcare tools to begin your health journey</p>
            </div>
            <div class="feature-card-grid">
                <?php foreach ($features as $feature): ?>
                <div class="feature-item <?php echo $feature['color']; ?>" data-url="<?php echo $feature['url']; ?>">
                    <div class="feature-item-icon"><?php echo $feature['icon']; ?></div>
                    <h3><?php echo htmlspecialchars($feature['title']); ?></h3>
                    <p><?php echo htmlspecialchars($feature['description']); ?></p>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <script>
        // Enhanced scroll animation functionality
        document.addEventListener('DOMContentLoaded', function() {
            // Make hero elements visible immediately
            document.querySelector('.hero-text').classList.add('visible');
            document.querySelector('.hero-image').classList.add('visible');
            
            // Function to check if element is in viewport
            function isInViewport(element) {
                const rect = element.getBoundingClientRect();
                return (
                    rect.top <= (window.innerHeight || document.documentElement.clientHeight) * 0.85 &&
                    rect.bottom >= 0
                );
            }
            
            // Function to handle scroll animations
            function handleScrollAnimations() {
                const scrollElements = document.querySelectorAll('.scroll-element');
                
                scrollElements.forEach(element => {
                    if (isInViewport(element) && !element.classList.contains('visible')) {
                        // Get delay if specified
                        const delay = element.getAttribute('data-delay') || 0;
                        
                        // Add visible class after delay
                        setTimeout(() => {
                            element.classList.add('visible');
                        }, delay);
                    }
                });
                
                // Enhanced parallax effect for backgrounds
                document.querySelectorAll('.parallax').forEach(parallax => {
                    const scrollPosition = window.pageYOffset;
                    const parallaxSpeed = 0.3;
                    
                    // Move the section based on scroll position
                    if (parallax.classList.contains('cta')) {
                        parallax.style.backgroundPositionY = (scrollPosition - parallax.offsetTop) * parallaxSpeed + 'px';
                    }
                });
            }
            
            // Initial check for elements in viewport
            handleScrollAnimations();
            
            // Listen for scroll events with throttling
            let ticking = false;
            window.addEventListener('scroll', function() {
                if (!ticking) {
                    requestAnimationFrame(function() {
                        handleScrollAnimations();
                        ticking = false;
                    });
                    ticking = true;
                }
            });
            
            // Enhanced accordion functionality
            document.querySelectorAll('.accordion-header').forEach(button => {
                button.addEventListener('click', () => {
                    const content = button.nextElementSibling;
                    const isActive = content.classList.contains('active');
                    
                    // Close all other accordion items
                    document.querySelectorAll('.accordion-content').forEach(item => {
                        item.classList.remove('active');
                    });
                    document.querySelectorAll('.accordion-header span:last-child').forEach(icon => {
                        icon.textContent = '+';
                    });
                    
                    // Toggle current item
                    if (!isActive) {
                        content.classList.add('active');
                        button.querySelector('span:last-child').textContent = '-';
                    }
                });
            });
            
            // Enhanced mobile menu toggle
            document.querySelector('.mobile-menu-btn').addEventListener('click', function() {
                const nav = document.querySelector('nav ul');
                const isVisible = nav.style.display === 'flex';
                
                if (isVisible) {
                    nav.style.display = 'none';
                } else {
                    nav.style.display = 'flex';
                    nav.style.flexDirection = 'column';
                    nav.style.position = 'absolute';
                    nav.style.top = '100%';
                    nav.style.left = '0';
                    nav.style.width = '100%';
                    nav.style.backgroundColor = 'rgba(255, 255, 255, 0.95)';
                    nav.style.backdropFilter = 'blur(20px)';
                    nav.style.padding = '1rem';
                    nav.style.boxShadow = 'var(--shadow-lg)';
                    nav.style.zIndex = '50';
                    nav.style.borderRadius = '0 0 var(--radius-lg) var(--radius-lg)';
                    nav.style.gap = '0.5rem';
                }
            });

            // Feature access restriction for non-logged-in users
            const isLoggedIn = <?php echo $isLoggedIn ? 'true' : 'false'; ?>;
            const featureLinks = document.querySelectorAll('a[href$=".php"]:not([href="index.php"]):not([href="login.php"]):not([href="logout.php"])');
            const loginModal = document.getElementById('loginRequiredModal');
            const closeLoginModal = document.querySelector('.close-modal');
            const featureInfo = document.getElementById('featureInfo');

            // Enhanced Feature Card Modal
            const featureCardModal = document.getElementById('featureCardModal');
            const getStartedBtn = document.getElementById('get-started-btn');
            const closeFeatureCard = document.querySelector('.close-feature-card');
            const featureItems = document.querySelectorAll('.feature-item');

            // Feature information
            const featureDetails = {
                'symptom-checker.php': {
                    title: 'Symptom Checker',
                    description: 'Check your symptoms with our AI-powered tool to get preliminary insights about your health condition.',
                    icon: '🔍'
                },
                'book-appointment.php': {
                    title: 'Appointment Booking',
                    description: 'Schedule appointments with healthcare providers quickly and easily, with reminders and follow-ups.',
                    icon: '📅'
                },
                'health-articles.php': {
                    title: 'Health Articles',
                    description: 'Stay informed with the latest health news, tips, and research findings.',
                    icon: '📚'
                },
                'chatbot.php': {
                    title: 'Health Assistant',
                    description: 'Chat with our AI health assistant for quick answers to your health-related questions.',
                    icon: '💬'
                },
                'medicine-tracker-spa.php': {
                    title: 'Medicine Tracker',
                    description: 'Never miss a dose with our medication tracking system that sends timely reminders.',
                    icon: '💊'
                },
                'diet-plan.php': {
                    title: 'Diet Planning',
                    description: 'Get personalized diet recommendations based on your health profile and goals.',
                    icon: '🍎'
                }
            };

            // Open Feature Card Modal when Get Started button is clicked
            getStartedBtn.addEventListener('click', function() {
                if (!isLoggedIn) {
                    // Hide modal before redirect
                    featureCardModal.classList.remove('show');
                    featureCardModal.style.display = 'none';

                    // Optional: Wait a tiny delay to apply hiding before redirect
                    setTimeout(() => {
                        window.location.href = 'login.php';
                    }, 10);

                    return; // Stop further execution
                }

                featureCardModal.style.display = 'block';
                setTimeout(() => {
                    featureCardModal.classList.add('show');
                }, 10);
            });

            // Close Feature Card Modal
            closeFeatureCard.addEventListener('click', function() {
                featureCardModal.classList.remove('show');
                setTimeout(() => {
                    featureCardModal.style.display = 'none';
                }, 300);
            });

            // Handle feature item clicks
            featureItems.forEach(item => {
                item.addEventListener('click', function() {
                    const url = this.getAttribute('data-url');
                    window.location.href = url;
                });
            });

            // Add event listeners to feature links
            featureLinks.forEach(link => {
                link.addEventListener('click', function(e) {
                    if (!isLoggedIn) {
                        e.preventDefault();
                        const href = this.getAttribute('href');
                        
                        // Find feature details
                        let feature = featureDetails[href] || {
                            title: 'MediAssist Feature',
                            description: 'Access this feature by logging in to your account.',
                            icon: '🏥'
                        };
                        
                        // Update modal content
                        featureInfo.innerHTML = `
                            <div style="display: flex; align-items: center; margin-bottom: 10px;">
                                <span style="font-size: 2rem; margin-right: 15px;">${feature.icon}</span>
                                <h3>${feature.title}</h3>
                            </div>
                            <p>${feature.description}</p>
                        `;
                        
                        // Show modal
                        loginModal.style.display = 'block';
                        setTimeout(() => {
                            loginModal.classList.add('show');
                        }, 10);
                    }
                });
            });

            // Close login modal
            closeLoginModal.addEventListener('click', function() {
                loginModal.classList.remove('show');
                setTimeout(() => {
                    loginModal.style.display = 'none';
                }, 300);
            });

            // Close modals when clicking outside
            window.addEventListener('click', function(e) {
                if (e.target === loginModal) {
                    loginModal.classList.remove('show');
                    setTimeout(() => {
                        loginModal.style.display = 'none';
                    }, 300);
                }
                
                if (e.target === featureCardModal) {
                    featureCardModal.classList.remove('show');
                    setTimeout(() => {
                        featureCardModal.style.display = 'none';
                    }, 300);
                }
            });

            // Enhanced smooth scrolling for anchor links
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
        });
    </script>
</body>
</html>
