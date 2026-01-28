<?php
session_start();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>GymMate - Fitness Booking System</title>
  <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@600;700;800&family=Poppins:wght@300;400;500;600&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  <script src="https://cdnjs.cloudflare.com/ajax/libs/gsap/3.12.2/gsap.min.js"></script>
  <script src="https://cdnjs.cloudflare.com/ajax/libs/gsap/3.12.2/ScrollTrigger.min.js"></script>
  
  <style>
    :root {
      --primary: #f85a40;
      --primary-light: #ff7b65;
      --secondary: #1f1f1f;
      --light: #f8f9fa;
      --dark: #12141d;
      --dark-light: #1a1c27;
      --text: #6f6f6f;
      --text-light: #a0a0a0;
      --accent: #3b5d50;
      --transition: all 0.4s cubic-bezier(0.23, 1, 0.32, 1);
      --shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
      --shadow-hover: 0 15px 40px rgba(0, 0, 0, 0.15);
    }

    * {
      margin: 0;
      padding: 0;
      box-sizing: border-box;
    }

    html, body {
      width: 100%;
      overflow-x: hidden;
      scroll-behavior: smooth;
      background-color: var(--dark);
    }

    body {
      font-family: 'Poppins', sans-serif;
      line-height: 1.7;
      color: var(--text);
      background: linear-gradient(135deg, var(--dark) 0%, var(--dark-light) 100%);
      margin: 0;
      padding: 0;
      position: relative;
    }

    body::before {
      content: '';
      position: absolute;
      top: 0;
      left: 0;
      width: 100%;
      height: 100%;
      background: radial-gradient(circle at 10% 20%, rgba(248, 90, 64, 0.08) 0%, rgba(18, 20, 29, 0) 30%);
      z-index: -1;
    }

    h1, h2, h3, h4 {
      font-family: 'Montserrat', sans-serif;
      font-weight: 700;
      color: white;
      line-height: 1.3;
    }

    a {
      text-decoration: none;
      transition: var(--transition);
    }

    /* Header */
    header {
      background: rgba(18, 20, 29, 0.9);
      padding: 20px 5%;
      text-align: center;
      position: fixed;
      width: 100%;
      top: 0;
      z-index: 1000;
      display: flex;
      justify-content: space-between;
      align-items: center;
      backdrop-filter: blur(8px);
      box-shadow: 0 4px 20px rgba(0, 0, 0, 0.2);
      transition: var(--transition);
    }

    .logo {
      display: flex;
      align-items: center;
    }

    .logo h1 {
      font-size: 24px;
      margin: 0;
      background: linear-gradient(to right, var(--primary), #ff9a8b);
      -webkit-background-clip: text;
      background-clip: text;
      color: transparent;
    }

    .logo i {
      color: var(--primary);
      margin-right: 10px;
      font-size: 26px;
    }

    nav {
      display: flex;
      gap: 25px;
    }

    nav a {
      color: rgba(255, 255, 255, 0.85);
      font-size: 16px;
      font-weight: 500;
      position: relative;
      padding: 8px 0;
    }

    nav a:hover {
      color: white;
    }

    nav a::after {
      content: '';
      position: absolute;
      width: 0;
      height: 3px;
      background: var(--primary);
      bottom: 0;
      left: 0;
      transition: var(--transition);
      border-radius: 3px;
    }

    nav a:hover::after {
      width: 100%;
    }

    /* Hero Section */
    .hero {
      min-height: 100vh;
      display: flex;
      flex-direction: column;
      justify-content: center;
      align-items: center;
      text-align: center;
      padding: 120px 5% 80px;
      position: relative;
      overflow: hidden;
    }

    .hero-content {
      max-width: 800px;
      position: relative;
      z-index: 2;
    }

    .hero h2 {
      font-size: 3.5rem;
      margin-bottom: 20px;
      letter-spacing: -0.5px;
      opacity: 0;
      transform: translateY(30px);
    }

    .hero p {
      font-size: 1.25rem;
      max-width: 600px;
      margin: 0 auto 40px;
      color: rgba(255, 255, 255, 0.85);
      opacity: 0;
      transform: translateY(30px);
    }

    .cta-button {
      display: inline-flex;
      align-items: center;
      justify-content: center;
      background: var(--primary);
      color: white;
      padding: 16px 40px;
      border-radius: 50px;
      font-weight: 600;
      font-size: 16px;
      transition: var(--transition);
      border: none;
      cursor: pointer;
      box-shadow: 0 10px 25px rgba(248, 90, 64, 0.3);
      opacity: 0;
      transform: translateY(30px);
    }

    .cta-button:hover {
      transform: translateY(-5px);
      box-shadow: 0 15px 35px rgba(248, 90, 64, 0.4);
      background: var(--primary-light);
    }

    .cta-button i {
      margin-left: 8px;
      transition: var(--transition);
    }

    .cta-button:hover i {
      transform: translateX(5px);
    }

    /* Section Styling */
    .section {
      padding: 100px 5%;
      max-width: 1300px;
      margin: 0 auto;
    }

    .section-header {
      text-align: center;
      margin-bottom: 70px;
    }

    .section-title {
      font-size: 2.8rem;
      margin-bottom: 15px;
      position: relative;
      display: inline-block;
    }

    .section-title::after {
      content: '';
      position: absolute;
      width: 80px;
      height: 5px;
      background: var(--primary);
      bottom: -15px;
      left: 50%;
      transform: translateX(-50%);
      border-radius: 5px;
    }

    .section-subtitle {
      font-size: 1.2rem;
      color: var(--text-light);
      max-width: 600px;
      margin: 0 auto;
    }

    /* Features Grid */
    .features-grid {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
      gap: 30px;
    }

    .feature-card {
      background: rgba(255, 255, 255, 0.05);
      border-radius: 16px;
      padding: 40px 30px;
      text-align: center;
      transition: var(--transition);
      backdrop-filter: blur(8px);
      border: 1px solid rgba(255, 255, 255, 0.08);
      transform: perspective(1000px) rotateY(0) rotateX(0);
      transform-style: preserve-3d;
      will-change: transform;
    }

    .feature-card:hover {
      transform: perspective(1000px) rotateY(5deg) rotateX(5deg) translateY(-15px);
      box-shadow: var(--shadow-hover);
      background: rgba(255, 255, 255, 0.08);
      border-color: rgba(248, 90, 64, 0.3);
    }

    .feature-icon {
      width: 80px;
      height: 80px;
      background: rgba(248, 90, 64, 0.1);
      border-radius: 50%;
      display: flex;
      align-items: center;
      justify-content: center;
      margin: 0 auto 25px;
      transition: var(--transition);
    }

    .feature-card:hover .feature-icon {
      background: var(--primary);
      transform: scale(1.1) translateY(-5px);
    }

    .feature-icon i {
      font-size: 36px;
      color: var(--primary);
    }

    .feature-card:hover .feature-icon i {
      color: white;
    }

    .feature-card h3 {
      font-size: 1.6rem;
      margin-bottom: 15px;
      color: white;
    }

    .feature-card p {
      color: var(--text-light);
    }

    /* Benefits Section */
    .benefits {
      background: linear-gradient(to bottom, var(--dark) 0%, var(--dark-light) 100%);
      position: relative;
      overflow: hidden;
    }

    .benefits::before {
      content: '';
      position: absolute;
      top: -200px;
      right: -200px;
      width: 600px;
      height: 600px;
      border-radius: 50%;
      background: radial-gradient(circle, rgba(248, 90, 64, 0.1) 0%, rgba(18, 20, 29, 0) 70%);
      z-index: 0;
    }

    .benefits-grid {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
      gap: 25px;
    }

    .benefit-card {
      background: rgba(255, 255, 255, 0.03);
      border-radius: 16px;
      padding: 35px;
      display: flex;
      flex-direction: column;
      transition: var(--transition);
      backdrop-filter: blur(8px);
      border: 1px solid rgba(255, 255, 255, 0.05);
      transform: translateZ(0);
      position: relative;
      overflow: hidden;
      z-index: 1;
    }

    .benefit-card::before {
      content: '';
      position: absolute;
      top: 0;
      left: 0;
      width: 100%;
      height: 0;
      background: var(--primary);
      transition: var(--transition);
      z-index: -1;
      opacity: 0.1;
    }

    .benefit-card:hover {
      transform: translateY(-10px);
      box-shadow: var(--shadow-hover);
      border-color: rgba(248, 90, 64, 0.2);
    }

    .benefit-card:hover::before {
      height: 100%;
    }

    .benefit-number {
      font-size: 3rem;
      font-weight: 800;
      color: rgba(255, 255, 255, 0.05);
      margin-bottom: 15px;
      transition: var(--transition);
    }

    .benefit-card:hover .benefit-number {
      color: rgba(255, 255, 255, 0.1);
    }

    .benefit-card h3 {
      font-size: 1.4rem;
      margin-bottom: 15px;
      color: white;
    }

    /* Instructors Section */
    .instructors-grid {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
      gap: 30px;
    }

    .instructor-card {
      background: rgba(255, 255, 255, 0.05);
      border-radius: 16px;
      overflow: hidden;
      transition: var(--transition);
      transform: perspective(1000px) rotateY(0) rotateX(0);
      transform-style: preserve-3d;
      will-change: transform;
      box-shadow: var(--shadow);
      position: relative;
    }

    .instructor-card:hover {
      transform: perspective(1000px) rotateY(5deg) rotateX(5deg) translateY(-10px);
      box-shadow: var(--shadow-hover);
    }

    .instructor-image {
      height: 280px;
      overflow: hidden;
      position: relative;
    }

    .instructor-image img {
      width: 100%;
      height: 100%;
      object-fit: cover;
      transition: var(--transition);
    }

    .instructor-card:hover .instructor-image img {
      transform: scale(1.05);
    }

    .instructor-overlay {
      position: absolute;
      bottom: 0;
      left: 0;
      width: 100%;
      padding: 20px;
      background: linear-gradient(to top, rgba(18, 20, 29, 0.9), transparent);
    }

    .instructor-overlay h3 {
      font-size: 1.5rem;
      margin-bottom: 5px;
    }

    .instructor-overlay p {
      color: var(--primary);
      font-weight: 500;
    }

    .instructor-info {
      padding: 25px;
    }

    .instructor-info p {
      margin-bottom: 15px;
      color: var(--text-light);
    }

    .specialty {
      display: flex;
      flex-wrap: wrap;
      gap: 10px;
      margin-top: 15px;
    }

    .specialty span {
      background: rgba(248, 90, 64, 0.15);
      color: var(--primary-light);
      padding: 5px 15px;
      border-radius: 50px;
      font-size: 0.85rem;
      font-weight: 500;
    }

    /* Testimonials */
    .testimonials {
      background: linear-gradient(to bottom, var(--dark-light) 0%, var(--dark) 100%);
      position: relative;
      overflow: hidden;
    }

    .testimonials::before {
      content: '';
      position: absolute;
      bottom: -200px;
      left: -200px;
      width: 600px;
      height: 600px;
      border-radius: 50%;
      background: radial-gradient(circle, rgba(248, 90, 64, 0.1) 0%, rgba(18, 20, 29, 0) 70%);
      z-index: 0;
    }

    .testimonial-grid {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(320px, 1fr));
      gap: 30px;
    }

    .testimonial-card {
      background: rgba(255, 255, 255, 0.03);
      border-radius: 16px;
      padding: 35px;
      transition: var(--transition);
      backdrop-filter: blur(8px);
      border: 1px solid rgba(255, 255, 255, 0.05);
      transform: translateZ(0);
    }

    .testimonial-card:hover {
      transform: translateY(-10px);
      box-shadow: var(--shadow-hover);
      border-color: rgba(248, 90, 64, 0.2);
    }

    .testimonial-content {
      font-size: 1.1rem;
      font-style: italic;
      margin-bottom: 25px;
      position: relative;
    }

    .testimonial-content::before {
      content: '"';
      position: absolute;
      top: -20px;
      left: -15px;
      font-size: 4rem;
      color: rgba(248, 90, 64, 0.2);
      font-family: serif;
    }

    .testimonial-author {
      display: flex;
      align-items: center;
    }

    .author-avatar {
      width: 50px;
      height: 50px;
      border-radius: 50%;
      overflow: hidden;
      margin-right: 15px;
      border: 2px solid var(--primary);
    }

    .author-avatar img {
      width: 100%;
      height: 100%;
      object-fit: cover;
    }

    .author-info h4 {
      font-size: 1.1rem;
      margin-bottom: 5px;
    }

    .author-info p {
      color: var(--text-light);
      font-size: 0.9rem;
    }

    /* Steps Section */
    .steps-container {
      display: flex;
      flex-wrap: wrap;
      justify-content: center;
      gap: 30px;
      position: relative;
    }

    .step-card {
      flex: 1;
      min-width: 250px;
      max-width: 300px;
      background: rgba(255, 255, 255, 0.05);
      border-radius: 16px;
      padding: 40px 30px;
      text-align: center;
      transition: var(--transition);
      backdrop-filter: blur(8px);
      border: 1px solid rgba(255, 255, 255, 0.08);
      position: relative;
      z-index: 1;
    }

    .step-card::before {
      content: '';
      position: absolute;
      top: 0;
      left: 0;
      width: 100%;
      height: 0;
      background: var(--primary);
      transition: var(--transition);
      z-index: -1;
      opacity: 0.1;
    }

    .step-card:hover {
      transform: translateY(-10px);
      box-shadow: var(--shadow-hover);
      border-color: rgba(248, 90, 64, 0.3);
    }

    .step-card:hover::before {
      height: 100%;
    }

    .step-number {
      display: inline-flex;
      align-items: center;
      justify-content: center;
      width: 60px;
      height: 60px;
      background: rgba(248, 90, 64, 0.15);
      border-radius: 50%;
      font-size: 1.5rem;
      font-weight: 700;
      color: var(--primary);
      margin-bottom: 25px;
      transition: var(--transition);
    }

    .step-card:hover .step-number {
      background: var(--primary);
      color: white;
      transform: scale(1.1);
    }

    .step-card h3 {
      font-size: 1.4rem;
      margin-bottom: 15px;
    }

    /* Footer */
    footer {
      background: var(--dark);
      color: rgba(255, 255, 255, 0.7);
      padding: 80px 5% 40px;
      text-align: center;
      position: relative;
    }

    .footer-content {
      max-width: 800px;
      margin: 0 auto;
    }

    .footer-logo {
      font-size: 2rem;
      font-weight: 700;
      margin-bottom: 20px;
      background: linear-gradient(to right, var(--primary), #ff9a8b);
      -webkit-background-clip: text;
      background-clip: text;
      color: transparent;
      display: inline-block;
    }

    .footer-links {
      display: flex;
      justify-content: center;
      flex-wrap: wrap;
      gap: 20px;
      margin: 30px 0;
    }

    .footer-links a {
      color: rgba(255, 255, 255, 0.7);
      transition: var(--transition);
    }

    .footer-links a:hover {
      color: var(--primary);
    }

    .copyright {
      font-size: 0.9rem;
      color: var(--text-light);
      margin-top: 30px;
      padding-top: 20px;
      border-top: 1px solid rgba(255, 255, 255, 0.1);
    }

    /* Animations */
    .animate-on-scroll {
      opacity: 0;
      transform: translateY(30px);
      transition: opacity 0.6s ease-out, transform 0.6s ease-out;
    }

    .animate-on-scroll.visible {
      opacity: 1;
      transform: translateY(0);
    }

    /* Responsive Design */
    @media (max-width: 992px) {
      .hero h2 {
        font-size: 2.8rem;
      }
      
      .section-title {
        font-size: 2.4rem;
      }
    }

    @media (max-width: 768px) {
      header {
        flex-direction: column;
        padding: 15px 5%;
      }
      
      .logo {
        margin-bottom: 15px;
      }
      
      nav {
        width: 100%;
        justify-content: center;
        flex-wrap: wrap;
        gap: 15px;
      }
      
      .hero {
        padding: 150px 5% 60px;
      }
      
      .hero h2 {
        font-size: 2.4rem;
      }
      
      .hero p {
        font-size: 1.1rem;
      }
      
      .section {
        padding: 80px 5%;
      }
    }

    @media (max-width: 480px) {
      .hero h2 {
        font-size: 2rem;
      }
      
      .section-title {
        font-size: 2rem;
      }
      
      nav a {
        font-size: 14px;
      }
    }
  </style>
</head>
<body>
  <!-- Header -->
  <header>
    <div class="logo">
      <i class="fas fa-dumbbell"></i>
      <h1>GymMate</h1>
    </div>
    <nav>
      <a href="student_login.php">User Login</a>
      <a href="student_register.php">User Registration</a>
      <a href="instructor_login.php">Instructor Login</a>   
      <a href="admin_login.php">Admin Login</a>
      <a href="about.php">About Us</a>
    </nav>
  </header>

  <!-- Hero Section -->
  <section class="hero">
    <div class="hero-content">
      <h2 class="animate-on-scroll">Your Fitness, Your Schedule</h2>
      <p class="animate-on-scroll">Book gym sessions easily and train with certified instructors at UiTM Shah Alam.</p>
      <a href="student_register.php" class="cta-button animate-on-scroll">
        Get Started <i class="fas fa-arrow-right"></i>
      </a>
    </div>
  </section>

  <!-- Features Section -->
  <section class="section">
    <div class="section-header">
      <h2 class="section-title animate-on-scroll">Our Features</h2>
      <p class="section-subtitle animate-on-scroll">Everything you need for a successful fitness journey</p>
    </div>
    
    <div class="features-grid">
      <div class="feature-card animate-on-scroll">
        <div class="feature-icon">
          <i class="fas fa-calendar-check"></i>
        </div>
        <h3>Instructor Booking</h3>
        <p>Choose from a variety of instructors and schedule your sessions at your convenience.</p>
      </div>
      
      <div class="feature-card animate-on-scroll">
        <div class="feature-icon">
          <i class="fas fa-comments"></i>
        </div>
        <h3>Feedback System</h3>
        <p>Rate and review instructors to help others make informed decisions.</p>
      </div>
      
      <div class="feature-card animate-on-scroll">
        <div class="feature-icon">
          <i class="fas fa-chart-line"></i>
        </div>
        <h3>Progress Tracking</h3>
        <p>Log your weekly workouts and monitor your fitness journey with detailed analytics.</p>
      </div>
    </div>
  </section>

  <!-- Benefits Section -->
  <section class="section benefits">
    <div class="section-header">
      <h2 class="section-title animate-on-scroll">Why Choose GymMate?</h2>
      <p class="section-subtitle animate-on-scroll">The smart way to achieve your fitness goals</p>
    </div>
    
    <div class="benefits-grid">
      <div class="benefit-card animate-on-scroll">
        <div class="benefit-number">01</div>
        <h3>Affordable Training</h3>
        <p>High-quality on-campus training at student-friendly prices.</p>
      </div>
      
      <div class="benefit-card animate-on-scroll">
        <div class="benefit-number">02</div>
        <h3>Certified Instructors</h3>
        <p>Train with experienced and certified UiTM instructors.</p>
      </div>
      
      <div class="benefit-card animate-on-scroll">
        <div class="benefit-number">03</div>
        <h3>Flexible Booking</h3>
        <p>Book sessions anytime that fits your busy student schedule.</p>
      </div>
      
    </div>
  </section>

  <!-- Instructors Section -->
  <section class="section">
    <div class="section-header">
      <h2 class="section-title animate-on-scroll">Meet Our Instructors</h2>
      <p class="section-subtitle animate-on-scroll">Professional trainers dedicated to your success</p>
    </div>
    
    <div class="instructors-grid">
      <div class="instructor-card animate-on-scroll">
        <div class="instructor-image">
          <img src="images/ins_nadiaazmi.jpg" alt="Coach Nadia Azmi">
          <div class="instructor-overlay">
            <h3>Coach Nadia Azmi</h3>
            <p>
              Weight Loss & Nutritio
            </p>
          </div>
        </div>
        <div class="instructor-info">
          <p>Nutrition expert with a passion for helping students achieve sustainable weight loss.</p>
          <div class="specialty">
            <span>Cardio</span>
            <span>Focusing on Weight Loss</span>
            <span>Intermediate Training</span>
          </div>
        </div>
      </div>
      
      <div class="instructor-card animate-on-scroll">
        <div class="instructor-image">
          <img src="images/ins_haikalyusoff.jpg" alt="Coach Haikal">
          <div class="instructor-overlay">
            <h3>Coach Haikal</h3>
            <p>Strength & Core Specialist</p>
          </div>
        </div>
        <div class="instructor-info">
          <p>With 8 years of experience, Haikal specializes in strength training and core development.</p>
          <div class="specialty">
            <span>Strength Training</span>
            <span>Focus on Gain Muscle</span>
            <span>Intermediate Training</span>
          </div>
        </div>
      </div>
      
      <div class="instructor-card animate-on-scroll">
        <div class="instructor-image">
          <img src="images/ins_raniazahra.jpg" alt="Coach Rania">
          <div class="instructor-overlay">
            <h3>Coach Rania</h3>
            <p>Yoga & Functional Training</p>
          </div>
        </div>
        <div class="instructor-info">
          <p>Student-focused yoga training for better flexibility, focus, and fitness.</p>
          <div class="specialty">
            <span>Yoga</span>
            <span>Focus on Maintain Fitness</span>
            <span>Intermediate Training</span>
          </div>
        </div>
      </div>
    </div>
  </section>

  <!-- Testimonials Section -->
  <section class="section testimonials">
    <div class="section-header">
      <h2 class="section-title animate-on-scroll">Student Success Stories</h2>
      <p class="section-subtitle animate-on-scroll">Hear from students who transformed their fitness</p>
    </div>
    
    <div class="testimonial-grid">
      <div class="testimonial-card animate-on-scroll">
        <div class="testimonial-content">
          With GymMate, I finally got the structure I needed. The instructors are supportive and the booking system is super easy! I've lost 12kg in 4 months.
        </div>
        <div class="testimonial-author">
          <div class="author-avatar">
            <img src="images/stud_ameerafatin.jpg" alt="Ameera">
          </div>
          <div class="author-info">
            <h4>Ameera Fatin</h4>
            <p>Computer Science Student</p>
          </div>
        </div>
      </div>
      
      <div class="testimonial-card animate-on-scroll">
        <div class="testimonial-content">
          My energy and motivation improved a lot after tracking my workouts weekly. GymMate made it easy to stay consistent even during exams.
        </div>
        <div class="testimonial-author">
          <div class="author-avatar">
            <img src="images/stud_zulkifli.jpg" alt="Zulkifli">
          </div>
          <div class="author-info">
            <h4>Zulkifli</h4>
            <p>Business Administration</p>
          </div>
        </div>
      </div>
      
      <div class="testimonial-card animate-on-scroll">
        <div class="testimonial-content">
          As a final year student, I needed efficient workouts. Coach Sara's HIIT sessions through GymMate helped me stay fit in just 30 minutes a day!
        </div>
        <div class="testimonial-author">
          <div class="author-avatar">
            <img src="images/stud_nursabrina.jpg" alt="NurSabrina">
          </div>
          <div class="author-info">
            <h4>Nur Sabrina</h4>
            <p>Engineering Student</p>
          </div>
        </div>
      </div>
    </div>
  </section>

  <!-- How It Works -->
  <section class="section">
    <div class="section-header">
      <h2 class="section-title animate-on-scroll">How It Works</h2>
      <p class="section-subtitle animate-on-scroll">Get started in just 4 simple steps</p>
    </div>
    
    <div class="steps-container">
      <div class="step-card animate-on-scroll">
        <div class="step-number">1</div>
        <h3>Register</h3>
        <p>Create your GymMate account in seconds with your student ID.</p>
      </div>
      
      <div class="step-card animate-on-scroll">
        <div class="step-number">2</div>
        <h3>Book</h3>
        <p>Choose your preferred instructor and available time slot.</p>
      </div>
      
      <div class="step-card animate-on-scroll">
        <div class="step-number">3</div>
        <h3>Train</h3>
        <p>Attend your session and follow your personalized plan.</p>
      </div>
      
      <div class="step-card animate-on-scroll">
        <div class="step-number">4</div>
        <h3>Track Progress</h3>
        <p>Monitor your sessions and achievements through our dashboard.</p>
      </div>
    </div>
  </section>


  <section class="section" style="padding: 80px 5%">
    <div class="section-header">
      <h2 class="section-title animate-on-scroll">Ready to Transform Your Fitness?</h2>
      <p class="section-subtitle animate-on-scroll">Join hundreds of UiTM students achieving their fitness goals</p>
      <a href="student_register.php" class="cta-button animate-on-scroll" style="margin-top: 30px">
        Sign Up Now <i class="fas fa-arrow-right"></i>
      </a>
    </div>
  </section>

  <!-- Footer -->
  <footer>
    <div class="footer-content">
      <div class="footer-logo">GymMate</div>
      <p>Your personal fitness companion at UiTM Shah Alam</p>
      
      <div class="footer-links">
        <a href="student_login.php">User Login</a>
        <a href="student_register.php">Registration</a>
        <a href="instructor_login.php">Instructor Login</a>
        <a href="admin_login.php">Admin Login</a>
        <a href="about.php">About Us</a>
      </div>
      
      <div class="copyright">
        <p>&copy; <?php echo date('Y'); ?> GymMate - All rights reserved.</p>
        <p>Developed for UiTM Shah Alam Students | Final Year Project CSP600</p>
      </div>
    </div>
  </footer>


  <script>
    // Initialize GSAP and ScrollTrigger
    gsap.registerPlugin(ScrollTrigger);
    
    // Set up animations for elements with the "animate-on-scroll" class
    document.querySelectorAll('.animate-on-scroll').forEach(el => {
      gsap.fromTo(el, 
        { opacity: 0, y: 30 },
        {
          opacity: 1,
          y: 0,
          duration: 0.8,
          ease: "power2.out",
          scrollTrigger: {
            trigger: el,
            start: "top 90%",
            toggleActions: "play none none none"
          }
        }
      );
    });
    
    // Header scroll effect
    window.addEventListener('scroll', function() {
      const header = document.querySelector('header');
      if (window.scrollY > 50) {
        header.style.padding = "15px 5%";
        header.style.boxShadow = "0 5px 25px rgba(0, 0, 0, 0.25)";
      } else {
        header.style.padding = "20px 5%";
        header.style.boxShadow = "0 4px 20px rgba(0, 0, 0, 0.2)";
      }
    });
    
    // 3D hover effects for cards
    document.querySelectorAll('.feature-card, .instructor-card').forEach(card => {
      card.addEventListener('mousemove', (e) => {
        const rect = card.getBoundingClientRect();
        const x = e.clientX - rect.left;
        const y = e.clientY - rect.top;
        
        const centerX = rect.width / 2;
        const centerY = rect.height / 2;
        
        const rotateY = (x - centerX) / 20;
        const rotateX = (centerY - y) / 20;
        
        card.style.transform = `perspective(1000px) rotateY(${rotateY}deg) rotateX(${rotateX}deg) translateY(-15px)`;
      });
      
      card.addEventListener('mouseleave', () => {
        gsap.to(card, {
          duration: 0.5,
          ease: "power2.out",
          transform: 'perspective(1000px) rotateY(0) rotateX(0) translateY(-15px)'
        });
      });
    });
  </script>
</body>
</html>