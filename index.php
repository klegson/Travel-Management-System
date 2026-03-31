<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo isset($page_title) ? $page_title : "Travel Authority System"; ?></title>
    <link  rel="stylesheet" href="css/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Roboto', sans-serif;
        }

        .top-header {
            color: rgb(121, 0, 0);
            padding: 15px 60px;
            display: flex;
            align-items: center;
            background-color: white;
        }

        .logo img {
            width: 110px;
            height: 110px;
            border-radius: 50%;
            object-fit: cover;
            border: 2px solid rgb(102, 99, 99);
            margin-right: 25px;
            background-color: white;
        }

        .header-text {
            display: flex;
            flex-direction: column;
        }

        .header-text .republic {
            font-size: 14px;
            font-weight: 600;
            letter-spacing: 0.5px;
        }

        .header-line {
            border-top: 1px solid rgba(51, 2, 2, 0.6);
            margin: 4px 0;
            width: 430px;
        }

        .header-text h1 {
            font-size: 32px;
            margin: 0;
            font-weight: 800;
            line-height: 1.1;
        }

        .header-text .region {
            font-size: 16px;
            font-weight: 700;
            margin-top: 2px;
        }

        .header-text .slogan {
            font-size: 11px;
            font-style: italic;
            margin-top: 5px;
        }

        .hero {
            background: url("image/background.jpg") no-repeat center center/cover;
            height: 700px;
            color: white;
            text-align: center;
        }

        .overlay {
            background: rgba(0, 0, 0, 0.6);
            width: 100%;
            height: 100%;
            display: flex;
            justify-content: center;
            align-items: center;
        }

        .hero-content h2 {
            font-size: 40px;
            letter-spacing: 2px;
        }

        .short-hr {
            width: 300px;
            margin: 15px auto;
            border: 1px solid white;
            opacity: 1;
        }

        .btn-login {
            background-color: #8B0000;
            color: white !important;
            border: none;
            padding: 12px 60px;
            font-size: 18px;
            font-weight: bold;
            border-radius: 6px;
            text-decoration: none;
            display: inline-block;
        }

        .btn-register {
            background-color: transparent;
            color: white !important;
            border: 1.5px solid white;
            padding: 12px 60px;
            font-size: 18px;
            font-weight: bold;
            border-radius: 6px;
            text-decoration: none;
            display: inline-block;
        }

        .short-hr-red {
            width: 400px;
            margin: 10px auto 40px;
            border: 1.5px solid #800000;
            opacity: 1;
        }

        /* FAQ Logic */
        .faq-item {
            border: 1px solid #ddd;
            margin-bottom: 10px;
            cursor: pointer;
            background: #fff;
            transition: 0.3s;
            overflow: hidden;
        }

        .faq-answer {
            max-height: 0;
            padding: 0 15px;
            color: #666;
            font-size: 15px;
            transition: max-height 0.3s ease-out, padding 0.3s ease;
        }

        .faq-item.active .faq-answer {
            max-height: 200px;
            padding: 15px;
            padding-bottom: 15px;
        }

        .main-footer {
            background-color: #800000;
            color: white;
            padding: 40px 0 20px 0;
            font-family: 'Roboto', sans-serif;
        }

        .footer-logo-img {
            width: 65px; 
            height: 65px; 
            border-radius: 50%;
            background-color: white;
            padding: 2px;
            object-fit: cover;
        }

        /* Ensures the divider line looks like the one in your image */
        .footer-hr {
            border-top: 1px solid rgba(255, 255, 255, 0.6);
            opacity: 1;
            margin: 30px 0 15px 0;
        }

        .contact-title {
            font-size: 18px;
            font-weight: bold;
            margin-bottom: 10px;
            display: block;
        }

        .contact-item {
            display: flex;
            align-items: flex-start;
            gap: 10px;
            margin-bottom: 5px;
            font-size: 12px;
        }
        
        /* Bootstrap Bridge Styles */
        .step-container-custom {
            border: 1px solid #eee;
            padding: 40px;
            border-radius: 8px;
        }
        
        .step-number {
            background-color: #800000;
            color: white;
            width: 30px;
            height: 30px;
            border-radius: 50%;
            margin: 0 auto 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
        }

        .icon-custom {
            font-size: 50px;
            color: #800000;
            margin: 20px 0;
            display: block;
        }
    </style>
</head>
<body>

    <div class="container-fluid bg-white">
        <div class="top-header">
            <div class="logo">
                <img src="image/logo.jpg" alt="DepEd Logo">
            </div>
            <div class="header-text">
                <span class="republic">REPUBLIC OF THE PHILIPPINES</span>
                <div class="header-line"></div>
                <h1>DEPARTMENT OF EDUCATION</h1>
                <span class="region">REGION V</span>
                <span class="slogan">"DepEd Bicol CARES, SHARES and SERVES with a SMILE"</span>
            </div>
        </div>
    </div>

    <section class="hero">
        <div class="overlay">
            <div class="container hero-content">
                <h2>TRAVEL AUTHORITY MANAGEMENT SYSTEM</h2>
                <hr class="short-hr">
                <p class="mb-4">Online platform for travel abroad requests, document submission, and tracking for DepEd Region V personnel.</p>
                <div class="d-flex justify-content-center gap-3">
                    <a href="login.php" class="btn-login">LOGIN</a>
                    <a href="register.php" class="btn-register">REGISTER</a>
                </div>
            </div>
        </div>
    </section>

    <section class="container py-5">
        <div class="row align-items-center py-5">
            <div class="col-md-5 text-center">
                <img src="image/log.jpg" alt="Illustration" class="img-fluid" style="max-width: 400px;">
            </div>
            <div class="col-md-7">
                <h3 style="color: #800000;">About Travel Authority Management System</h3>
                <hr class="border-danger border-2 opacity-100 mb-4" style="width: 500px; margin: 0;">
                <p class="text-secondary" style="line-height: 1.8; color: black;">Travel Authority Management System (TAMS) is a digital platform designed to streamline the process of requesting, reviewing, and approving travel authorizations. It enables users to submit travel authority applications, track the status of their requests in real time, and receive notifications on approvals or required actions. The system improves efficiency, ensures compliance with travel policies, and reduces paperwork by automating the approval workflow.</p>
            </div>
        </div>
    </section>

    <section class="bg-light py-5">
        <div class="container text-center">
            <h3 style="color: #800000;">How the Travel Authority Works</h3>
            <hr class="short-hr-red">
            
            <div class="row step-container-custom bg-white g-4">
                <div class="col-md-3">
                    <div class="step-number">1</div>
                    <i class="fa-solid fa-clipboard-check icon-custom"></i>
                    <h4 class="h5 fw-bold">Submit Application</h4>
                    <p class="small text-muted">Fill out the Travel Authority form and upload required documents.</p>
                </div>
                <div class="col-md-3">
                    <div class="step-number">2</div>
                    <i class="fa-solid fa-user-check icon-custom"></i>
                    <h4 class="h5 fw-bold">SDO & RO Review</h4>
                    <p class="small text-muted">Your request is reviewed by the School Division Office and Regional Office.</p>
                </div>
                <div class="col-md-3">
                    <div class="step-number">3</div>
                    <i class="fa-solid fa-file-signature icon-custom"></i>
                    <h4 class="h5 fw-bold">Approval Process</h4>
                    <p class="small text-muted">The application undergoes administrative and final approval.</p>
                </div>
                <div class="col-md-3">
                    <div class="step-number">4</div>
                    <i class="fa-solid fa-circle-check icon-custom"></i>
                    <h4 class="h5 fw-bold">Track & Complete</h4>
                    <p class="small text-muted">Monitor application status until approval is completed.</p>
                </div>
            </div>
        </div>
    </section>

    <section class="container py-5">
        <div class="row py-5 g-5">
            <div class="col-md-7">
                <h3 style="color: #800000;" class="mb-4">Frequently Asked Questions</h3>
                
                <div class="faq-item" onclick="toggleFAQ(this)">
                    <div class="faq-question p-3 d-flex justify-content-between align-items-center fw-bold">
                        <span>Who can apply for a Travel Authority?</span>
                        <span class="faq-icon">+</span>
                    </div>
                    <div class="faq-answer">
                        <p>All DepEd Region V personnel required to travel for official purposes may apply through the system.</p>
                    </div>
                </div>

                <div class="faq-item" onclick="toggleFAQ(this)">
                    <div class="faq-question p-3 d-flex justify-content-between align-items-center fw-bold">
                        <span>What happens if my documents are incomplete?</span>
                        <span class="faq-icon">+</span>
                    </div>
                    <div class="faq-answer">
                        <p>Incomplete submissions will be returned for revision, and you will be notified to upload missing document.</p>
                    </div>
                </div>

                <div class="faq-item" onclick="toggleFAQ(this)">
                    <div class="faq-question p-3 d-flex justify-content-between align-items-center fw-bold">
                        <span>How can I track the status of my application?</span>
                        <span class="faq-icon">+</span>
                    </div>
                    <div class="faq-answer">
                        <p>You can track application by logging in and checking the Application Tracker section.</p>
                    </div>
                </div>
            </div>
            <div class="col-md-5 text-center">
                <img src="image/lus.jpg" alt="FAQ" class="img-fluid" style="max-width: 300px;">
            </div>
        </div>
    </section>

<footer class="main-footer">
    <div class="container">
        <div class="row align-items-center">
            <div class="col-md-7">
                <div class="d-flex align-items-center gap-3">
                    <img src="image/logo.jpg" class="footer-logo-img">
                    <p class="m-0 fw-bold fs-5">Department of Education Region Office V</p>
                </div>
            </div>

            <div class="col-md-5 mt-4 mt-md-0">
                <span class="contact-title">Contact</span>
                <div class="contact-item">
                    <span>📍</span>
                    <p class="m-0">Regional Government Center, Legazpi City - Tiwi Coastal Rd, Legazpi City, 4500 Albay</p>
                </div>
                <div class="contact-item">
                    <span>📧</span>
                    <p class="m-0">legazpicity@deped.gov.ph</p>
                </div>
            </div>
        </div>
        <hr class="footer-hr">
        <div class="text-center small fw-bold">
            Copyright @ 2026. Deped RO V - Travel Authority Management System. All rights reserved.
        </div>
    </div>
</footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

    <script>
        function toggleFAQ(element) {
            element.classList.toggle("active");
            const icon = element.querySelector(".faq-icon");
            if (element.classList.contains("active")) {
                icon.innerText = "-";
            } else {
                icon.innerText = "+";
            }
        }
    </script>
</body>
</html>