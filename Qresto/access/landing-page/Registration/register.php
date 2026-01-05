<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register - Dine Smart</title>
    <link rel="stylesheet" href="register.css">
    <Style>
        .role-selection {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 10px;
            margin-bottom: 24px;
        }

        .role-option {
            position: relative;
        }

        .role-option input[type="radio"] {
            position: absolute;
            opacity: 0;
        }

        .role-card {
            border: 2px solid rgba(219, 142, 66, 0.3);
            border-radius: 8px;
            padding: 12px;
            text-align: center;
            cursor: pointer;
            transition: all 0.3s ease;
            background: rgba(42, 28, 18, 0.5);
        }

        .role-card:hover {
            border-color: #db8e42;
            background: rgba(42, 28, 18, 0.8);
            box-shadow: 0 0 15px rgba(219, 142, 66, 0.2);
        }

        .role-option input[type="radio"]:checked + .role-card {
            border-color: #d97236;
            background: linear-gradient(135deg, #d97236 0%, #c85a1f 100%);
            box-shadow: 0 5px 15px rgba(217, 114, 54, 0.3);
        }

        .role-title {
            font-weight: 600;
            font-size: 14px;
            color: #f5e6d3;
            letter-spacing: 0.5px;
        }

        .role-option input[type="radio"]:checked + .role-card .role-title {
            color: #fff;
        }

        .form-section-title {
            font-size: 14px;
            font-weight: 600;
            color: #db8e42;
            margin-bottom: 12px;
            letter-spacing: 0.5px;
        }

        @media (max-width: 480px) {
            .role-selection {
                grid-template-columns: 1fr;
            }
        }
    </Style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>Dine Smart</h1>
            <p>Register Now</p>
        </div>

        <div class="form-container">
            <form action="signup-customer.php" method="POST" id="registrationForm">

                <div class="form-group">
                    <label for="name">Full Name</label>
                    <input type="text" id="name" name="name" placeholder="Enter your full name" required>
                </div>

                <div class="form-group">
                    <label for="email">Email</label>
                    <input type="email" id="email" name="email" placeholder="your.email@example.com" required>
                </div>

                <div class="form-group">
                    <label for="password">Password</label>
                    <input type="password" id="password" name="password" placeholder="Create a secure password" required>
                </div>

                <div class="form-group">
                    <label for="phone">Phone Number</label>
                    <input type="tel" id="phone" name="phone" placeholder="+961 0 000 000" required>
                </div>

                 <div class="form-group">
                    <label for="dob">Date of Birth</label>
                    <input type="date" id="dob" name="dob" required>
                </div>

                <button type="submit" class="btn-submit">CREATE ACCOUNT</button>

                <button type="button" class="btn-guest" onclick="window.location.href='menu.php?guest=true'">
                    CONTINUE AS A GUEST
                </button>

                <div class="divider">
                    <span>or</span>
                </div>

                <div class="social-login">
                    Already have an account? <a href="../login/login.html">Sign In</a>
                </div>
            </form>
        </div>
    </div>
</body>
</html>