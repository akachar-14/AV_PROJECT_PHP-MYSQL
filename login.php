<?php
include 'config.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $login_type = isset($_POST['login_type']) ? $_POST['login_type'] : 'user';
    $userid = isset($_POST['userid']) ? trim($_POST['userid']) : '';
    $password = isset($_POST['password']) ? trim($_POST['password']) : '';
    
    // Validate inputs
    if (empty($userid) || empty($password)) {
        $error = "Please fill in all fields!";
    } else {
        if ($login_type == 'user') {
            $stmt = $conn->prepare("SELECT * FROM users WHERE user_id = ? AND status = 'approved'");
            $stmt->bind_param("s", $userid);
            $stmt->execute();
            $result = $stmt->get_result();
            
            if ($result->num_rows > 0) {
                $user = $result->fetch_assoc();
                if (password_verify($password, $user['password'])) {
                    $_SESSION['user_id'] = $user['user_id'];
                    $_SESSION['user_type'] = 'user';
                    header("Location: user_dashboard.html");
                    exit();
                } else {
                    $error = "Invalid password!";
                }
            } else {
                $error = "User not found or not approved!";
            }
        } else {
            $stmt = $conn->prepare("SELECT * FROM admins WHERE admin_id = ?");
            $stmt->bind_param("s", $userid);
            $stmt->execute();
            $result = $stmt->get_result();
            
            if ($result->num_rows > 0) {
                $admin = $result->fetch_assoc();
                if (password_verify($password, $admin['password'])) {
                    $_SESSION['admin_id'] = $admin['admin_id'];
                    $_SESSION['user_type'] = 'admin';
                    header("Location: admin_dashboard.html");
                    exit();
                } else {
                    $error = "Invalid password!";
                }
            } else {
                $error = "Admin not found!";
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - AVDB</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family:  'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        body {
            background: linear-gradient(135deg, #ffffffff 0%, #ffffffff 100%);
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
        }
        
        .header {
            width: 100%;
            background: rgba(255, 255, 255, 1);
            height:65px;
            backdrop-filter: blur(10px);
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.35);
            padding: 1rem 1rem;
            position: fixed;
            top: 0;
            display: flex;
            justify-content: space-between;
            align-items: center;
            z-index: 1000;
        }
        
        .logo {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .logo-img {
            height: 35px;
            width: auto;
        }

        .logo-text {
            font-size: 24px;
            font-weight: bold;
            color: #000000;
        }
        
        .logo-text span {
            color: #0099ff;
        }
        
        .back-btn {
            background: rgba(0, 0, 0, 0.55);
            color: white;
            border: none;
            padding: 0.5rem 1rem;
            border-radius: 5px;
            cursor: pointer;
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        .back-btn:hover {
            background: #000000ff;
            color:white;
        }
        
        .card-container {
            display: flex;
            width: 900px;
            background: white;
            border-radius: 15px;
            overflow: hidden;
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.4);
            margin-top: 80px;
        }
        
        .card-image {
            flex: 1;
            background:url('https://images.unsplash.com/photo-1559827260-dc66d52bef19?ixlib=rb-1.2.1&auto=format&fit=crop&w=1350&q=80');
            background-size: cover;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            padding: 2rem;
        }
        
        .card-content {
            flex: 1;
            padding: 3rem;
        }
        
        .card-header {
            text-align: center;
            margin-bottom: 2rem;
        }
        
        .card-header h2 {
            color: #333;
            margin-bottom: 1rem;
        }
        
        .type-selector {
            display: flex;
            gap: 1rem;
            margin-bottom: 2rem;
        }
        
        .type-btn {
            flex: 1;
            padding: 0.75rem;
            border: 2px solid #ddd;
            background: white;
            border-radius: 5px;
            font-weight:bold:
            cursor: pointer;
            transition: all 0.3s;
        }
        
        .type-btn.active {
            border-color: #000000ff;
            background: #000000ff;
            color: white;
        }
        
        .form-group {
            margin-bottom: 1.5rem;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 0.5rem;
            color: #000000ff;
            font-weight: bold;
        }
        
        .form-group input {
            width: 100%;
            padding: 0.75rem;
            border: 2px solid #00000096;
            border-radius: 5px;
            font-size: 1rem;
        }
        
        .login-btn {
            width: 100%;
            padding: 0.75rem;
            background: #00000096;
            color: white;
            border: none;
            border-radius: 5px;
            font-size: 1rem;
            cursor: pointer;
            transition: background 0.3s;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
        }
        
        .login-btn:hover {
            background: #000000ff;
            color:white;
        }
        
        .card-links {
            text-align: center;
            margin-top: 1rem;
        }
        
        .card-links a {
            color: #000000ff;
            text-decoration: none;
        }
        
        .footer {
            width: 100%;
            text-align: center;
            padding: 1rem;
            color: white;
            margin-top:2rem;
            bottom: 0;
            background: rgba(0, 0, 0, 1);
        }
        
        .error {
            background: #ffebee;
            color: #c62828;
            padding: 0.75rem;
            border-radius: 5px;
            margin-bottom: 1rem;
            text-align: center;
        }
        
        .card-image-content {
            text-align: center;
        }
        
        .card-image-content i {
            font-size: 4rem;
            margin-bottom: 1rem;
        }
    </style>
</head>
<body>
    <header class="header">
        <div class="container header-content">
            <div class="logo">
                <img src="LOGO.jpg" alt="AquaVessels Logo" class="logo-img">
                <div class="logo-text">Aqua<span>Vessels</span></div>
            </div>
        </div>
        <a href="AV.html" class="back-btn">
            <i class="fas fa-arrow-left"></i>
            Back
        </a>
    </header>
    
    <main class="card-container">
        <section class="card-image">
            <div class="card-image-content">
                <i class="fas fa-sign-in-alt"></i>
                <h2>Welcome Back!</h2>
                <p>Sign in to access your account</p>
            </div>
        </section>
        
        <section class="card-content">
            <article class="card-header">
                <h2>LOGIN</h2>
                <div class="type-selector">
                    <button type="button" class="type-btn active" data-type="user">USER</button>
                    <button type="button" class="type-btn" data-type="admin">ADMIN</button>
                </div>
            </article>
            
            <?php if (!empty($error)): ?>
                <div class="error"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>
            
            <form method="POST" action="">
                <input type="hidden" name="login_type" id="login_type" value="user">
                
                <div class="form-group">
                    <label id="id_label">User ID</label>
                    <input type="text" name="userid" required placeholder="Enter your User ID" value="<?php echo isset($_POST['userid']) ? htmlspecialchars($_POST['userid']) : ''; ?>">
                </div>
                
                <div class="form-group">
                    <label>Password</label>
                    <input type="password" name="password" required placeholder="Enter your password">
                </div>
                
                <button type="submit" class="login-btn">
                    <i class="fas fa-lock"></i>
                    Login
                </button>
                
                <div class="card-links">
                    <p id="signup_link">
                        No account? <b><a href="user_signup.php">Create User Account</a></b>
                    </p>
                </div>
            </form>
        </section>
    </main>
    
    <footer class="footer">
        <p>&copy; 2025 Aqua Vessels. All rights reserved. | Privacy Policy | Terms of Service</p>
    </footer>

    <script>
        document.querySelectorAll('.type-btn').forEach(btn => {
            btn.addEventListener('click', function() {
                document.querySelectorAll('.type-btn').forEach(b => b.classList.remove('active'));
                this.classList.add('active');
                
                const type = this.dataset.type;
                document.getElementById('login_type').value = type;
                document.getElementById('id_label').textContent = type.charAt(0).toUpperCase() + type.slice(1) + ' ID';
                
                const link = document.getElementById('signup_link');
                if (type === 'user') {
                    link.innerHTML = 'No account?<b><a href="user_signup.php">Create User Account</a></b>';
                } else {
                    link.innerHTML = 'No account?<b><a href="admin_signup.php">Create Admin Account</a></b>';
                }
            });
        });

        document.addEventListener('DOMContentLoaded', function() {
            const loginType = document.getElementById('login_type').value;
            const buttons = document.querySelectorAll('.type-btn');
            buttons.forEach(btn => {
                if (btn.dataset.type === loginType) {
                    btn.classList.add('active');
                } else {
                    btn.classList.remove('active');
                }
            });
        });
    </script>
</body>
</html>